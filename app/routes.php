<?php

declare(strict_types=1);

use Store\Controllers\AuthController;
use Store\Controllers\AdminController;
use Store\Controllers\AccountController;
use Store\Controllers\CartController;
use Store\Controllers\CatalogController;
use Store\Controllers\ChatController;
use Store\Controllers\CheckoutController;
use Store\Controllers\ReviewController;
use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Helpers\VietQr;
use Store\Models\Address;
use Store\Models\Cart;
use Store\Models\Catalog;
use Store\Models\Inventory;
use Store\Models\Orders;
use Store\Models\Payments;
use Store\Models\Promotions;
use Store\Models\Reviews;
use Store\Models\Shipping;
use Store\Models\Sql;
use Store\Services\Checkout;
use Store\Services\GeminiClient;

$page = param('page', 'home');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pages = [
    'home'=>['Trang chủ','home'], 'catalog'=>['Danh mục sản phẩm','catalog'],
    'search'=>['Tìm kiếm','catalog'], 'image-search'=>['Tìm kiếm bằng hình ảnh','catalog'],
    'product'=>['Chi tiết sản phẩm','product'],
    'login'=>['Đăng nhập','auth'], 'register'=>['Đăng ký','auth'],
    'logout'=>['Đăng xuất','auth'], 'forgot'=>['Quên mật khẩu','auth'],
    'account'=>['Tài khoản','account'], 'admin'=>['Quản trị','admin'],
    'cart'=>['Giỏ hàng','cart'], 'checkout'=>['Thanh toán','checkout'],
    'order'=>['Chi tiết đơn hàng','order'],
    'chat'=>['Trợ lý AI','home'],
    'about'=>['Giới thiệu','content'], 'news'=>['Tin tức cầu lông','content'], 'contact'=>['Liên hệ','content'],
];

if (!isset($pages[$page])) {
    throw new HttpError(404, 'Không tìm thấy trang.');
}
$allowed = match ($page) {
    'login', 'register', 'account', 'cart', 'checkout', 'order', 'product', 'admin', 'image-search' => ['GET','HEAD','POST'],
    'logout', 'chat' => ['POST'],
    default => ['GET','HEAD'],
};
if (!in_array($method, $allowed, true)) {
    header('Allow: ' . implode(', ', $allowed));
    throw new HttpError(405, 'Phương thức không được hỗ trợ.');
}

[$title, $view] = $pages[$page];

switch ($page) {
    case 'login':
    case 'register':
        extract((new AuthController($database, $access))->form($page, $method), EXTR_SKIP);
        break;
    case 'logout':
        (new AuthController($database, $access))->logout();
        break;
    case 'admin':
        $access->requirePermission('admin.access', 'admin');
        extract((new AdminController(new Sql($database->connection()), $access, $environment))->handle($method));
        return;
    case 'account':
        $access->requirePermission('account.self', param('tab') === 'orders' ? 'orders' : 'account');
        extract((new AccountController($database))->account($currentUser, $method), EXTR_SKIP);
        break;
    case 'checkout':
    case 'order':
        $access->requirePermission('orders.self', 'checkout');
        break;
}

$pdo = $database->connection();
if ($page === 'chat') {
    (new ChatController(new Catalog($pdo), new GeminiClient($environment)))->reply();
}
$sql = new Sql($pdo);
$cart = new Cart($sql);
$userId = $currentUser !== null ? (int) $currentUser['id'] : null;
$cartController = new CartController($cart, $userId);
$cartController->merge();
if ($page === 'cart' && $method === 'POST') {
    $cartController->change();
}
$cartCount = $cart->count($cartController->active());

$catalog = new CatalogController(new Catalog($pdo));
extract($catalog->navigation());
$orders = new Orders($sql, new Inventory($sql));
switch ($page) {
    case 'home':
        extract($catalog->home());
        break;
    case 'catalog':
    case 'search':
        extract($catalog->listing($page));
        break;
    case 'image-search':
        extract($catalog->imageSearch($method, new GeminiClient($environment)));
        break;
    case 'product':
        extract($catalog->product(param('id')));
        $reviews = new Reviews($sql);
        $productId = (int) $product['product_id'];
        if ($method === 'POST') {
            $access->requirePermission('reviews.create', 'account');
            (new ReviewController($reviews))->create($userId, $productId, $product['id']);
        }
        $productReviews = $reviews->published($productId);
        $canReview = $access->allows('reviews.create') && $reviews->canReview($userId, $productId);
        break;
    case 'cart':
        extract($cartController->display());
        break;
    case 'checkout':
        $checkout = new Checkout($sql, $cart, new Shipping($sql), new Promotions($sql), new Payments($sql), $orders);
        extract((new CheckoutController($checkout, $cart, new Address($pdo), $orders, new VietQr($environment)))->show($currentUser, $method));
        break;
    case 'account':
        $orderPage = min(Input::integer($_GET, 'order_page', 1), 100000);
        $showOrders = $access->allows('orders.self');
        extract($showOrders ? $orders->recent($userId, $orderPage) : ['orders'=>[], 'moreOrders'=>false]);
        break;
    case 'order':
        $number = param('number');
        if ($method === 'POST') {
            Session::verifyCsrf();
            $orderAction = Input::raw($_POST, 'action');
            if ($orderAction === 'cancel') {
                $orders->cancel($userId, $number);
                Session::flash('Đơn hàng đã được hủy.');
                Response::redirect('order', ['number'=>$number]);
            } elseif ($orderAction === 'review') {
                $access->requirePermission('reviews.create', 'order');
                $productId = Input::integer($_POST, 'product_id');
                $orderDetail = $orders->detail($userId, $number);
                $inOrder = in_array($productId, array_map(static fn (array $item): int => (int) ($item['product_id'] ?? 0), $orderDetail['orderItems']), true);
                if (!$productId || !$inOrder) {
                    throw new HttpError(404, 'Không tìm thấy sản phẩm trong đơn hàng này.');
                }
                (new ReviewController(new Reviews($sql)))->createFromOrder($userId, $productId, $number);
            }
            throw new HttpError(400, 'Thao tác không hợp lệ.');
        }
        extract($orders->detail($userId, $number));
        $canReviewOrder = $access->allows('reviews.create') && ($order['status'] ?? '') === 'completed';
        header('Cache-Control: no-store');
        $orderQr = null;
        $waitingForTransfer = false;
        if (($order['status'] ?? '') !== 'cancelled') {
            foreach ($orderPayments as $payment) {
                if (($payment['method_code'] ?? '') === 'bank_transfer' && ($payment['status'] ?? '') === 'pending') {
                    $waitingForTransfer = true;
                    $orderQr = (new VietQr($environment))->details((int) $payment['amount'], $order['order_number']);
                    break;
                }
            }
        }
        break;
}

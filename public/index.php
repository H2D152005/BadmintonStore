<?php

declare(strict_types=1);

use Store\Config\Database;
use Store\Config\Environment;
use Store\Controllers\PaymentWebhookController;
use Store\Helpers\HttpError;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Middleware\Access;

if (PHP_VERSION_ID < 80300) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Badminton Store yêu cầu PHP 8.3 trở lên. Apache đang chạy PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.');
}

$root = dirname(__DIR__);
$frontend = $root . '/app/views/frontend';
$page = 'home';
require $root . '/app/bootstrap.php';
require $frontend . '/helpers.php';
$categories = [];
$products = [];
$navigationBrands = [];
$product = null;

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$currentUser = null;
$canAdmin = false;
$notice = '';
$cartCount = 0;
$isPaymentWebhook = param('page') === 'sepay-webhook';
$isJsonApi = $isPaymentWebhook || param('page') === 'chat'
    || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
try {
    $environment = new Environment();
    $database = new Database($environment);
    if ($isPaymentWebhook) {
        (new PaymentWebhookController($environment, $database))
            ->receive($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }
    Session::start($environment);
    $access = new Access($database);
    $currentUser = $access->user;
    $canAdmin = $access->allows('admin.access');
    require $root . '/app/routes.php';
    $notice = Session::takeFlash();
} catch (HttpError $error) {
    if ($isJsonApi) {
        Response::json(['error' => $error->getMessage()], $error->status);
    }
    http_response_code($error->status);
    $title = 'Không thể mở trang';
    $errorMessage = $error->getMessage();
    $view = 'missing';
} catch (Throwable $error) {
    error_log('Badminton Store: request failed (' . get_class($error) . ', ' . $error->getCode() . ')');
    if ($isJsonApi) {
        Response::json(['error' => 'Có lỗi xảy ra. Hãy thử lại sau.'], 500);
    }
    http_response_code(500);
    $title = 'Không thể mở trang';
    $errorMessage = 'Có lỗi xảy ra. Hãy thử lại sau.';
    $view = 'missing';
}

require (isset($adminView) ? $root . '/app/views/admin/layout.php' : $frontend . '/layout.php');

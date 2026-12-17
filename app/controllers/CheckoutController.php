<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Helpers\VietQr;
use Store\Models\Address;
use Store\Models\Cart;
use Store\Models\Orders;
use Store\Services\Checkout;

final class CheckoutController
{
    private const ADDRESS_FIELDS = [
        'recipient_name'=>120, 'phone'=>25, 'address_line'=>255,
        'ward'=>120, 'district'=>120, 'province'=>120, 'country_code'=>2,
    ];

    public function __construct(
        private readonly Checkout $checkout,
        private readonly Cart $cart,
        private readonly Address $addresses,
        private readonly Orders $orders,
        private readonly VietQr $vietQr,
    ) {
    }

    public function show(array $user, string $method): array
    {
        $id = (int) $user['id'];
        $addresses = $this->addresses->all($id);
        $cartId = $this->cart->active($id, null);
        $selectedIds = isset($_SESSION['cart_selected']) && is_array($_SESSION['cart_selected'])
            ? array_values(array_unique(array_filter(array_map('intval', $_SESSION['cart_selected']), static fn (int $v): bool => $v > 0)))
            : null;
        $lines = $this->cart->lines($cartId, false, null, $selectedIds);
        $subtotal = Cart::subtotal($lines);
        $selected = (string) ($addresses[0]['id'] ?? 'manual');
        $entry = array_fill_keys(array_keys(self::ADDRESS_FIELDS), '');
        $entry['recipient_name'] = $user['display_name'];
        $entry['phone'] = $user['phone'] ?? '';
        $entry['country_code'] = 'VN';
        $shippingId = 0;
        $paymentOptions = $this->checkout->paymentMethods($this->vietQr->isConfigured());
        $paymentCode = isset($paymentOptions['cod']) ? 'cod' : (string) (array_key_first($paymentOptions) ?? 'cod');
        $note = $coupon = $error = $key = '';
        $quote = null;
        $resolved = $addresses[0] ?? null;

        if ($method === 'POST') {
            Session::verifyCsrf();
            $action = Input::raw($_POST, 'action');
            // A quick pick can only request a new quote, never place an order.
            if (str_starts_with($action, 'pick:')) {
                $_POST['coupon'] = substr($action, 5);
                $action = 'quote';
            }
            if (!in_array($action, ['quote','place','simulate'], true)) {
                throw new HttpError(400, 'Thao tác thanh toán không hợp lệ.');
            }
            $selected = Input::raw($_POST, 'address_id');
            $entry = $this->manualAddress();
            $shippingId = Input::integer($_POST, 'shipping_id');
            $requestedPayment = Input::raw($_POST, 'payment_method');
            if ($requestedPayment !== '') {
                $paymentCode = $requestedPayment;
            }
            $coupon = strtoupper(Input::field($_POST, 'coupon', 48));
            $note = Input::field($_POST, 'note', 500);
            $resolved = null;
            try {
                if ($action === 'simulate' && $paymentCode === 'demo_qr') {
                    $action = 'place';
                } elseif ($action === 'simulate' || ($paymentCode === 'demo_qr' && $action === 'place')) {
                    throw new HttpError(422, 'Hãy chọn lại phương thức thanh toán.');
                }
                if (!isset($paymentOptions[$paymentCode])) {
                    throw new HttpError(422, 'Chọn phương thức thanh toán khả dụng.');
                }
                if ($action === 'place') {
                    $key = Input::raw($_POST, 'checkout_key');
                    if (!preg_match('/\A[a-f0-9]{64}\z/D', $key)) {
                        throw new HttpError(409, 'Hãy tính lại tổng tiền trước khi đặt hàng.');
                    }
                    if ($number = $this->orders->replay($id, $key)) {
                        Response::redirect('order', ['number'=>$number]);
                    }
                }
                if ((trim(Input::raw($_POST, 'coupon')) !== '' && !preg_match('/\A[A-Z0-9_-]{1,48}\z/D', $coupon))
                    || (trim(Input::raw($_POST, 'note')) !== '' && $note === '')) {
                    throw new HttpError(422, 'Kiểm tra mã giảm giá và ghi chú.');
                }
                $resolved = $this->resolveAddress($id, $selected, $entry);
                if ($action === 'place') {
                    $expected = $_SESSION['checkout_quotes'][$key] ?? '';
                    $number = $this->checkout->place($user, $resolved, $shippingId, $coupon, $note, $key, $expected, $paymentCode, $selectedIds);
                    unset($_SESSION['checkout_quotes'][$key], $_SESSION['cart_selected']);
                    if ($paymentCode === 'demo_qr') {
                        Session::flash('Đã tạo đơn và giữ hàng. Thanh toán QR giả lập thành công, không thu tiền.');
                        Response::redirect('order', ['number'=>$number]);
                    }
                    Session::flash($paymentCode === 'bank_transfer'
                        ? 'Đã tạo đơn hàng. Xem thông tin chuyển khoản ở mục Thanh toán.'
                        : 'Đã đặt hàng.');
                    Response::redirect('order', ['number'=>$number]);
                }
                $quote = $this->checkout->quote($cartId, $id, $resolved, $shippingId, $coupon, false, $paymentCode, $selectedIds);
                $shippingId = (int) $quote['shipping']['id'];
                $key = bin2hex(random_bytes(32));
                $_SESSION['checkout_quotes'][$key] = Checkout::fingerprint($quote, $note);
                $_SESSION['checkout_quotes'] = array_slice($_SESSION['checkout_quotes'], -5, null, true);
            } catch (HttpError $failure) {
                if (!in_array($failure->status, [409,422], true)) {
                    throw $failure;
                }
                $error = $failure->getMessage();
                http_response_code($failure->status);
                $lines = $this->cart->lines($this->cart->active($id, null), false, null, $selectedIds);
                $subtotal = Cart::subtotal($lines);
            }
        }

        $options = $resolved ? $this->checkout->options($resolved, $subtotal) : [];
        $delivery = $shippingId ? ($options[$shippingId] ?? null) : reset($options);
        $fee = (int) ($quote['fee'] ?? $delivery['fee'] ?? 0);
        return [
            'offers'=>$this->checkout->suggestions($lines, $subtotal, $fee, $id),
            'checkoutAddresses'=>$addresses, 'checkoutAddressId'=>$selected, 'checkoutEntry'=>$entry,
            'shippingOptions'=>$options,
            'shippingId'=>$shippingId, 'paymentOptions'=>$paymentOptions, 'paymentCode'=>$paymentCode,
            'coupon'=>$coupon, 'note'=>$note, 'checkoutError'=>$error,
            'checkoutKey'=>$key, 'quote'=>$quote, 'cartLines'=>$lines, 'subtotal'=>$subtotal,
        ];
    }

    private function manualAddress(): array
    {
        $fields = [];
        foreach (self::ADDRESS_FIELDS as $code => $maximum) {
            $fields[$code] = Input::field($_POST, $code, $maximum);
        }
        $fields['country_code'] = strtoupper($fields['country_code']);
        return $fields;
    }

    private function resolveAddress(int $id, string $selected, array $entry): array
    {
        if ($selected !== 'manual') {
            $addressId = Input::integer($_POST, 'address_id');
            if (!$addressId) {
                throw new HttpError(422, 'Chọn địa chỉ nhận hàng.');
            }
            $entry = $this->addresses->find($id, $addressId);
        }
        if ($selected === 'manual') {
            foreach ($entry as $key => $value) {
                if ($value === '' && trim(Input::raw($_POST, $key)) !== '') {
                    throw new HttpError(422, 'Thông tin nhận hàng vượt giới hạn hoặc không hợp lệ.');
                }
            }
        }
        if (!$entry['recipient_name'] || !$entry['address_line'] || !$entry['province'] ||
            !preg_match('/\A\+?[0-9][0-9 .()\-]{6,23}\z/D', $entry['phone']) ||
            !preg_match('/\A[A-Z]{2}\z/D', $entry['country_code'])) {
            throw new HttpError(422, 'Kiểm tra người nhận, điện thoại, địa chỉ, tỉnh/thành và mã nước.');
        }
        $address = [];
        foreach (array_keys(self::ADDRESS_FIELDS) as $key) {
            $address[$key] = $entry[$key] ?: null;
        }
        $address['province_code'] = $entry['province_code'] ?? null;
        return $address;
    }
}

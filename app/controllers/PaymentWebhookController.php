<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Config\Database;
use Store\Config\Environment;
use Store\Helpers\HttpError;
use Store\Helpers\Response;
use Store\Models\Payments;
use Store\Models\Sql;

final class PaymentWebhookController
{
    public function __construct(private readonly Environment $environment, private readonly Database $database)
    {
    }

    public function receive(string $method): never
    {
        if ($method !== 'POST') {
            header('Allow: POST');
            throw new HttpError(405, 'Phương thức không được hỗ trợ.');
        }

        $key = trim($this->environment->get('SEPAY_WEBHOOK_API_KEY'));
        $account = trim($this->environment->get('VIETQR_ACCOUNT_NO'));
        if ($key === '' || $account === '') {
            throw new HttpError(404, 'Chưa bật đối soát tự động.');
        }
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!hash_equals('Apikey ' . $key, $authorization)) {
            throw new HttpError(401, 'Xác thực webhook thất bại.');
        }

        $raw = file_get_contents('php://input', false, null, 0, 16385);
        $data = is_string($raw) && strlen($raw) <= 16384 ? json_decode($raw, true) : null;
        if (!is_array($data) || !in_array($data['transferType'] ?? null, ['in', 'out'], true)) {
            throw new HttpError(400, 'Dữ liệu giao dịch không hợp lệ.');
        }
        if ($data['transferType'] === 'out') {
            Response::json(['success' => true]);
        }
        $gateway = trim($this->environment->get('SEPAY_GATEWAY'));
        if (($data['accountNumber'] ?? null) !== $account ||
            ($gateway !== '' && ($data['gateway'] ?? null) !== $gateway)) {
            throw new HttpError(422, 'Tài khoản nhận không khớp cấu hình VietQR.');
        }
        $content = $data['content'] ?? null;
        if (!is_string($content)) {
            throw new HttpError(400, 'Thiếu nội dung chuyển khoản.');
        }
        preg_match_all('/(?<![A-Z0-9])BS-?([A-F0-9]{16})(?![A-Z0-9])/i', $content, $matches);
        $numbers = array_unique(array_map('strtoupper', $matches[1]));
        if (!$numbers) {
            Response::json(['success' => true]);
        }
        if (count($numbers) !== 1) {
            throw new HttpError(422, 'Giao dịch có nhiều mã đơn hàng.');
        }

        $id = $data['id'] ?? null;
        $amount = $data['transferAmount'] ?? null;
        if (!is_int($id) || $id < 1 || !is_int($amount) || $amount < 1) {
            throw new HttpError(422, 'Mã giao dịch hoặc số tiền không hợp lệ.');
        }
        $orderNumber = 'BS-' . reset($numbers);
        (new Payments(new Sql($this->database->connection())))->settleTransfer($orderNumber, $amount, 'sepay:' . $id);
        Response::json(['success' => true]);
    }
}

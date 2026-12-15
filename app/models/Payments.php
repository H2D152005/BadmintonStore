<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\HttpError;

final class Payments
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function activeMethods(bool $lock = false): array
    {
        $rows = $this->sql->all(
            'SELECT id, code, name FROM payment_methods WHERE is_active = 1 ORDER BY id' .
            ($lock ? ' FOR SHARE' : '')
        );
        return array_column($rows, null, 'code');
    }

    public function method(string $code, bool $lock): array
    {
        $method = $this->sql->one('SELECT id, code, name FROM payment_methods WHERE code = ? AND is_active = 1' .
            ($lock ? ' FOR SHARE' : ''), [$code]);
        return $method ?? throw new HttpError(422, 'Phương thức thanh toán hiện chưa khả dụng.');
    }

    public function settleTransfer(string $number, int $amount, string $reference): void
    {
        try {
            $this->sql->transaction(function () use ($number, $amount, $reference): void {
                $order = $this->sql->one(
                    'SELECT id, status, grand_total FROM orders WHERE order_number = ? FOR UPDATE',
                    [$number]
                );
                if (!$order || (int) $order['grand_total'] !== $amount) {
                    throw new HttpError(422, 'Số tiền hoặc mã đơn không khớp.');
                }
                $payments = $this->sql->all("
                    SELECT p.id, p.status, p.amount, p.provider_reference
                    FROM payments p
                    JOIN payment_methods m ON m.id = p.method_id
                    WHERE p.order_id = ? AND m.code = 'bank_transfer'
                    ORDER BY p.id FOR UPDATE OF p
                ", [$order['id']]);
                foreach ($payments as $payment) {
                    if ($payment['status'] === 'succeeded' && $payment['provider_reference'] === $reference
                        && (int) $payment['amount'] === $amount) {
                        return;
                    }
                }
                $settled = $this->sql->one("
                    SELECT COUNT(*) AS total FROM payments WHERE order_id = ? AND status = 'succeeded'
                ", [$order['id']]);
                $pending = array_values(array_filter($payments, static fn (array $row): bool => $row['status'] === 'pending'));
                if (!in_array($order['status'], ['pending', 'confirmed', 'processing', 'shipped'], true) ||
                    (int) $settled['total'] !== 0 || count($pending) !== 1 || (int) $pending[0]['amount'] !== $amount) {
                    throw new HttpError(409, 'Cần kiểm tra giao dịch với trạng thái đơn và khoản thanh toán.');
                }

                $this->sql->run("
                    UPDATE payments SET status = 'succeeded', succeeded_at = UTC_TIMESTAMP(6), provider_reference = ?
                    WHERE id = ?
                ", [$reference, $pending[0]['id']]);
            });
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new HttpError(409, 'Mã giao dịch đã được dùng cho khoản thanh toán khác.');
            }
            throw $error;
        }
    }

    public function createPending(int $orderId, array $method, int $amount, string $key): void
    {
        if ($amount > 0) {
            $this->sql->run("
                INSERT INTO payments (order_id, method_id, method_name, idempotency_key, status, amount)
                VALUES (?, ?, ?, UNHEX(?), 'pending', ?)
            ", [$orderId, $method['id'], $method['name'], hash('sha256', 'payment:' . $key), $amount]);
        }
    }
}

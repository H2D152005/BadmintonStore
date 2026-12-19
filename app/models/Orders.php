<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\HttpError;

final class Orders
{
    public function __construct(private readonly Sql $sql, private readonly Inventory $stock)
    {
    }

    public function recent(int $user, int $page): array
    {
        $offset = (min(max($page, 1), 100000) - 1) * 15;
        $rows = $this->sql->all(
            "SELECT order_number, status, grand_total, created_at FROM orders
             WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 16 OFFSET $offset", [$user]
        );
        return ['orders'=>array_slice($rows, 0, 15), 'moreOrders'=>count($rows) > 15];
    }

    public function detail(int $user, string $number): array
    {
        $order = $this->sql->one('SELECT * FROM orders WHERE user_id = ? AND order_number = ?', [$user, $number]);
        if (!$order) {
            throw new HttpError(404, 'Không tìm thấy đơn hàng.');
        }
        $id = $order['id'];
        $hasColorCols = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_images' AND COLUMN_NAME = 'color_name' LIMIT 1"
        ) !== null && $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND COLUMN_NAME = 'color_name' LIMIT 1"
        ) !== null;
        $imageExpr = $hasColorCols
            ? "(SELECT i.file_path FROM product_images i WHERE i.product_id = v.product_id
                   AND (i.variant_id = v.id
                        OR (i.variant_id IS NULL AND i.color_name IS NOT NULL AND i.color_name = v.color_name)
                        OR (i.variant_id IS NULL AND i.color_name IS NULL))
                   ORDER BY (i.variant_id = v.id) DESC,
                            (i.color_name IS NOT NULL AND i.color_name = v.color_name) DESC,
                            i.sort_order, i.id LIMIT 1) AS image"
            : "(SELECT i.file_path FROM product_images i WHERE i.product_id = v.product_id
                   AND (i.variant_id IS NULL OR i.variant_id = v.id)
                   ORDER BY i.variant_id IS NULL, i.sort_order, i.id LIMIT 1) AS image";
        return [
            'order'=>$order,
            'orderAddress'=>$this->sql->one('SELECT * FROM order_shipping_addresses WHERE order_id = ?', [$id]),
            'orderItems'=>$this->sql->all("
                SELECT oi.*, v.product_id, p.slug AS product_slug, $imageExpr,
                    r.rating AS reviewed_rating, r.title AS reviewed_title,
                    r.body AS reviewed_body, r.status AS reviewed_status
                FROM order_items oi
                LEFT JOIN product_variants v ON v.id = oi.variant_id
                LEFT JOIN products p ON p.id = v.product_id
                LEFT JOIN reviews r ON r.product_id = p.id AND r.user_id = ?
                WHERE oi.order_id = ?
                ORDER BY oi.id
            ", [$user, $id]),
            'orderHistory'=>$this->sql->all('SELECT to_status, created_at FROM order_status_history WHERE order_id = ? ORDER BY id', [$id]),
            'orderPayments'=>$this->sql->all('
                SELECT p.method_name, pm.code AS method_code, p.status, p.amount, p.provider_reference
                FROM payments p
                JOIN payment_methods pm ON pm.id = p.method_id
                WHERE p.order_id = ? ORDER BY p.id
            ', [$id]),
            'orderDiscounts'=>$this->sql->all('SELECT promotion_name, coupon_code, amount FROM order_discounts WHERE order_id = ?', [$id]),
            'orderShipments'=>$this->sql->all('SELECT carrier_code, tracking_number, status FROM shipments WHERE order_id = ? ORDER BY id', [$id]),
            'canCancel'=>$order['status'] === 'pending' && !$this->hasShipmentOrPayment((int) $id),
        ];
    }

    public function replay(int $user, string $key): ?string
    {
        return $this->sql->one('SELECT order_number FROM orders WHERE user_id = ? AND checkout_key = UNHEX(?)', [$user, $key])['order_number'] ?? null;
    }

    public function create(int $user, string $email, int $cart, string $key, array $quote, string $note): array
    {
        $partial = !empty($quote['partial']);
        $number = 'BS-' . strtoupper(bin2hex(random_bytes(8)));
        $this->sql->run('
            INSERT INTO orders (order_number, checkout_key, cart_id, user_id, contact_email,
                shipping_method_id, shipping_method_name, subtotal, shipping_fee, discount_total, grand_total, customer_note)
            VALUES (?, UNHEX(?), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [
            $number, $key, $partial ? null : $cart, $user, $email, $quote['shipping']['id'], $quote['shipping']['name'],
            $quote['subtotal'], $quote['fee'], $quote['discount']['amount'] ?? 0, $quote['total'], $note !== '' ? $note : null,
        ]);
        $id = $this->sql->id();
        $address = $quote['address'];
        $this->sql->run('
            INSERT INTO order_shipping_addresses (order_id, recipient_name, phone, address_line, ward, district, province, province_code, country_code)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [$id, $address['recipient_name'], $address['phone'], $address['address_line'], $address['ward'],
            $address['district'], $address['province'], $address['province_code'], $address['country_code']]);
        foreach ($quote['lines'] as $line) {
            $this->sql->run('
                INSERT INTO order_items (order_id, variant_id, sku_snapshot, product_name, variant_name, unit_price, quantity)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ', [$id, $line['variant_id'], $line['sku'], $line['name'], $line['display_name'], $line['price'], $line['quantity']]);
            $this->stock->reserve($line, $this->sql->id(), $user);
        }
        $discount = $quote['discount'];
        if ($discount !== null) {
            $this->sql->run('
                INSERT INTO order_discounts (order_id, promotion_id, coupon_id, promotion_name, coupon_code, discount_target, amount)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ', [$id, $discount['promotion_id'], $discount['coupon_id'], $discount['name'], $discount['code'], $discount['target'], $discount['amount']]);
        }
        $this->history($id, $user, null, 'pending');
        if ($partial) {
            $purchasedIds = array_values(array_unique(array_map(static fn (array $line): int => (int) $line['variant_id'], $quote['lines'])));
            if ($purchasedIds) {
                $placeholders = implode(',', array_fill(0, count($purchasedIds), '?'));
                $this->sql->run("DELETE FROM cart_items WHERE cart_id = ? AND variant_id IN ($placeholders)", [$cart, ...$purchasedIds]);
                $this->sql->run('UPDATE carts SET updated_at = CURRENT_TIMESTAMP(6) WHERE id = ?', [$cart]);
            }
        } else {
            $this->sql->run("UPDATE carts SET status = 'converted' WHERE id = ?", [$cart]);
        }
        return [$id, $number];
    }

    public function cancel(int $user, string $number): void
    {
        $this->sql->transaction(function () use ($user, $number): void {
            $order = $this->sql->one('SELECT id, status FROM orders WHERE user_id = ? AND order_number = ? FOR UPDATE', [$user, $number]);
            if (!$order) {
                throw new HttpError(404, 'Không tìm thấy đơn hàng.');
            }
            if ($order['status'] === 'cancelled') {
                return;
            }
            $id = (int) $order['id'];
            if ($order['status'] !== 'pending' || $this->hasShipmentOrPayment($id)) {
                throw new HttpError(409, 'Chỉ có thể hủy đơn đang chờ xác nhận, chưa tạo kiện và chưa thu tiền.');
            }
            $this->stock->release($id, $user);
            $this->sql->run("UPDATE payments SET status = 'cancelled' WHERE order_id = ? AND status = 'pending'", [$id]);
            $this->sql->run("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$id]);
            $this->history($id, $user, 'pending', 'cancelled');
        });
    }

    private function history(int $id, int $actor, ?string $from, string $to): void
    {
        $this->sql->run('INSERT INTO order_status_history (order_id, actor_user_id, from_status, to_status) VALUES (?, ?, ?, ?)',
            [$id, $actor, $from, $to]);
    }

    private function hasShipmentOrPayment(int $id): bool
    {
        return (bool) $this->sql->run("
            SELECT EXISTS(SELECT 1 FROM shipments WHERE order_id = ?)
                OR EXISTS(SELECT 1 FROM payments WHERE order_id = ? AND status = 'succeeded')
        ", [$id, $id])->fetchColumn();
    }
}

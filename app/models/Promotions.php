<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\HttpError;

final class Promotions
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function coupon(string $code, array $lines, int $subtotal, int $shipping, int $userId, bool $lock): ?array
    {
        if ($code === '') {
            return null;
        }
        $promotion = $this->sql->one("
            SELECT p.*, c.id AS coupon_id, c.code, c.max_uses AS coupon_limit
            FROM coupons c JOIN promotions p ON p.id = c.promotion_id
            WHERE c.code = ? AND c.is_active = 1 AND p.is_active = 1 AND p.activation = 'coupon'
                AND p.starts_at <= UTC_TIMESTAMP(6) AND (p.ends_at IS NULL OR p.ends_at > UTC_TIMESTAMP(6))
        " . ($lock ? ' FOR UPDATE' : ''), [$code]);
        if (!$promotion || $subtotal < (int) $promotion['min_order_subtotal']) {
            throw new HttpError(422, 'Mã giảm giá không hợp lệ hoặc chưa đạt giá trị tối thiểu.');
        }
        $usage = $this->sql->one("
            SELECT COUNT(*) AS used, COALESCE(SUM(o.user_id = ?), 0) AS by_user,
                COALESCE(SUM(d.coupon_id = ?), 0) AS by_coupon
            FROM order_discounts d JOIN orders o ON o.id = d.order_id AND o.status <> 'cancelled'
            WHERE d.promotion_id = ?
        ", [$userId, $promotion['coupon_id'], $promotion['id']]);
        foreach (['max_uses'=>'used','max_uses_per_user'=>'by_user','coupon_limit'=>'by_coupon'] as $limit => $field) {
            if ($promotion[$limit] !== null && (int) $usage[$field] >= (int) $promotion[$limit]) {
                throw new HttpError(422, 'Mã giảm giá đã hết lượt sử dụng.');
            }
        }

        $eligible = $this->eligibleAmount($promotion, $lines, $subtotal);
        $base = $eligible === null ? 0 : ($promotion['discount_target'] === 'shipping' ? $shipping : $eligible);
        if ($base <= 0) {
            throw new HttpError(422, 'Mã giảm giá không áp dụng cho đơn hàng này.');
        }
        if ($promotion['discount_type'] === 'fixed') {
            $amount = min($base, (int) $promotion['amount_off']);
        } else {
            $points = (int) str_replace('.', '', $promotion['percent_off']);
            $amount = intdiv($base, 10000) * $points + intdiv(($base % 10000) * $points + 5000, 10000);
        }
        if ($promotion['max_discount'] !== null) {
            $amount = min($amount, (int) $promotion['max_discount']);
        }
        if ($amount <= 0) {
            throw new HttpError(422, 'Mã giảm giá không tạo khoản giảm cho đơn này.');
        }
        return [
            'promotion_id'=>(int) $promotion['id'], 'coupon_id'=>(int) $promotion['coupon_id'],
            'code'=>$promotion['code'], 'name'=>$promotion['name'], 'target'=>$promotion['discount_target'], 'amount'=>$amount,
        ];
    }

    private function eligibleAmount(array $promotion, array $lines, int $subtotal): ?int
    {
        if ($promotion['applies_to'] === 'all') {
            return $subtotal;
        }
        $products = $this->sql->run('SELECT product_id FROM promotion_products WHERE promotion_id = ?', [$promotion['id']])->fetchAll(\PDO::FETCH_COLUMN);
        $categories = $this->sql->run('
            WITH RECURSIVE matched AS (
                SELECT category_id AS id FROM promotion_categories WHERE promotion_id = ?
                UNION DISTINCT SELECT c.id FROM categories c JOIN matched m ON c.parent_id = m.id
            ) SELECT id FROM matched
        ', [$promotion['id']])->fetchAll(\PDO::FETCH_COLUMN);

        $amount = null;
        foreach ($lines as $line) {
            if (in_array($line['product_id'], $products, true) || in_array($line['category_id'], $categories, true)) {
                $amount = Cart::add($amount ?? 0, Cart::amount($line));
            }
        }
        return $amount;
    }
}

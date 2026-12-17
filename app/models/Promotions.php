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
        return $this->calculate($promotion, $usage, $lines, $subtotal, $shipping);
    }

    public function suggestions(array $lines, int $subtotal, int $shipping, int $user): array
    {
        if (!$lines) return [];
        $rows = $this->sql->all("
            SELECT p.*, c.id AS coupon_id, c.code, c.max_uses AS coupon_limit,
                (SELECT COUNT(*) FROM order_discounts d JOIN orders o ON o.id=d.order_id
                    WHERE d.promotion_id=p.id AND o.status<>'cancelled') AS used,
                (SELECT COUNT(*) FROM order_discounts d JOIN orders o ON o.id=d.order_id
                    WHERE d.promotion_id=p.id AND o.user_id=? AND o.status<>'cancelled') AS by_user,
                (SELECT COUNT(*) FROM order_discounts d JOIN orders o ON o.id=d.order_id
                    WHERE d.coupon_id=c.id AND o.status<>'cancelled') AS by_coupon
            FROM coupons c JOIN promotions p ON p.id=c.promotion_id
            WHERE c.is_active=1 AND p.is_active=1
                AND p.activation='coupon' AND p.min_order_subtotal<=?
                AND p.starts_at<=UTC_TIMESTAMP(6) AND (p.ends_at IS NULL OR p.ends_at>UTC_TIMESTAMP(6))
        ", [$user, $subtotal]);
        $targets = $this->targets($rows);
        $offers = [];
        foreach ($rows as $row) {
            try {
                $offers[] = $this->calculate($row, $row, $lines, $subtotal, $shipping, $targets);
            } catch (HttpError $error) {
                if ($error->status !== 422) throw $error;
            }
        }
        usort($offers, static fn($a,$b) => $b['amount'] <=> $a['amount'] ?: strcmp($a['code'], $b['code']));
        return $offers;
    }

    private function calculate(array $promotion, array $usage, array $lines, int $subtotal, int $shipping, ?array $targets = null): array
    {
        foreach (['max_uses'=>'used','max_uses_per_user'=>'by_user','coupon_limit'=>'by_coupon'] as $limit => $field) {
            if ($promotion[$limit] !== null && (int) $usage[$field] >= (int) $promotion[$limit]) {
                throw new HttpError(422, 'Mã giảm giá đã hết lượt sử dụng.');
            }
        }

        $eligible = $this->eligibleAmount($promotion, $lines, $subtotal, $targets ?? $this->targets([$promotion]));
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

    // Fetch scopes once per cart, even when many coupons share a campaign.
    private function targets(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if ($row['applies_to'] !== 'all') $ids[$row['id']] = $row['id'];
        }
        if (!$ids) return [];
        $params = array_values($ids);
        $marks = implode(',', array_fill(0, count($params), '?'));
        $targets = [];
        foreach ($this->sql->all("SELECT promotion_id, product_id FROM promotion_products
            WHERE promotion_id IN ($marks)", $params) as $r) {
            $targets[$r['promotion_id']]['products'][$r['product_id']] = true;
        }
        foreach ($this->sql->all("WITH RECURSIVE matched AS (
            SELECT promotion_id, category_id FROM promotion_categories WHERE promotion_id IN ($marks)
            UNION DISTINCT SELECT m.promotion_id, c.id FROM categories c JOIN matched m ON c.parent_id=m.category_id
        ) SELECT promotion_id, category_id FROM matched", $params) as $r) {
            $targets[$r['promotion_id']]['categories'][$r['category_id']] = true;
        }
        return $targets;
    }

    private function eligibleAmount(array $promotion, array $lines, int $subtotal, array $targets): ?int
    {
        if ($promotion['applies_to'] === 'all') return $subtotal;
        $scope = $targets[$promotion['id']] ?? [];
        $amount = null;
        foreach ($lines as $line) {
            if (isset($scope['products'][$line['product_id']]) || isset($scope['categories'][$line['category_id']])) {
                $amount = Cart::add($amount ?? 0, Cart::amount($line));
            }
        }
        return $amount;
    }
}

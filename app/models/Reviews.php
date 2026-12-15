<?php

declare(strict_types=1);

namespace Store\Models;

use PDOException;
use Store\Helpers\HttpError;

final class Reviews
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function published(int $product): array
    {
        return $this->sql->all("
            SELECT r.rating, r.title, r.body, r.created_at, u.display_name,
                r.verified_order_item_id IS NOT NULL AS verified
            FROM reviews r JOIN users u ON u.id = r.user_id
            WHERE r.product_id = ? AND r.status = 'published' ORDER BY r.created_at DESC, r.id DESC LIMIT 30
        ", [$product]);
    }

    public function canReview(int $user, int $product): bool
    {
        return $this->purchase($user, $product) !== null &&
            !$this->sql->one('SELECT id FROM reviews WHERE product_id = ? AND user_id = ?', [$product, $user]);
    }

    public function create(int $user, int $product, int $rating, string $title, string $body): void
    {
        $item = $this->purchase($user, $product);
        if (!$item) {
            throw new HttpError(403, 'Bạn chỉ có thể đánh giá sản phẩm trong đơn đã hoàn thành.');
        }
        try {
            $this->sql->run("
                INSERT INTO reviews (product_id, user_id, verified_order_item_id, rating, title, body, status)
                VALUES (?, ?, ?, ?, ?, ?, 'published')
            ", [$product, $user, $item['id'], $rating, $title !== '' ? $title : null, $body]);
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new HttpError(409, 'Bạn đã đánh giá sản phẩm này.');
            }
            throw $error;
        }
    }

    private function purchase(int $user, int $product): ?array
    {
        return $this->sql->one("
            SELECT i.id FROM orders o JOIN order_items i ON i.order_id = o.id
            JOIN product_variants v ON v.id = i.variant_id
            WHERE o.user_id = ? AND o.status = 'completed' AND v.product_id = ?
            ORDER BY i.id DESC LIMIT 1
        ", [$user, $product]);
    }
}

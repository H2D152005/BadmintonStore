<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\HttpError;

final class Cart
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function active(?int $userId, ?string $guest, bool $lock = false): ?int
    {
        if ($userId === null && $guest === null) {
            return null;
        }
        $where = $userId === null ? 'active_guest_hash = UNHEX(?)' : 'active_user_id = ?';
        $row = $this->sql->one('SELECT id FROM carts WHERE ' . $where . ($lock ? ' FOR UPDATE' : ''), [$userId ?? $guest]);
        return $row === null ? null : (int) $row['id'];
    }

    public function lockUser(int $userId): void
    {
        if (!$this->sql->one("SELECT id FROM users WHERE id = ? AND status = 'active' FOR UPDATE", [$userId])) {
            throw new HttpError(403, 'Tài khoản không còn hoạt động.');
        }
    }

    public function mergeGuest(int $userId, string $guest): void
    {
        $this->sql->transaction(function () use ($userId, $guest): void {
            $this->lockUser($userId);
            $guestId = $this->active(null, $guest, true);
            if ($guestId === null) {
                return;
            }
            $lines = $this->sql->all('SELECT variant_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY variant_id', [$guestId]);
            if ($lines) {
                $cartId = $this->open($userId, null);
                foreach ($lines as $line) {
                    $this->sql->run('
                        INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE quantity = LEAST(9999, cart_items.quantity + ?)
                    ', [$cartId, $line['variant_id'], $line['quantity'], $line['quantity']]);
                }
            }
            $this->sql->run("UPDATE carts SET status = 'expired' WHERE id = ?", [$guestId]);
        });
    }

    public function count(?int $cartId): int
    {
        if ($cartId === null) {
            return 0;
        }
        return (int) $this->sql->run('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id = ?', [$cartId])->fetchColumn();
    }

    public function lines(?int $cartId, bool $lockPrices = false, ?int $variantId = null, ?array $variantIds = null): array
    {
        if ($cartId === null) {
            return [];
        }
        if ($variantIds !== null) {
            $variantIds = array_values(array_unique(array_filter(array_map('intval', $variantIds), static fn (int $id): bool => $id > 0)));
            if (!$variantIds) {
                return [];
            }
        }
        $parameters = [$cartId];
        $filter = '';
        if ($variantId !== null) {
            $filter .= ' AND ci.variant_id = ?';
            $parameters[] = $variantId;
        }
        if ($variantIds !== null) {
            $filter .= ' AND ci.variant_id IN (' . implode(',', array_fill(0, count($variantIds), '?')) . ')';
            array_push($parameters, ...$variantIds);
        }
        $hasColorCols = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_images' AND COLUMN_NAME = 'color_name' LIMIT 1"
        ) !== null && $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND COLUMN_NAME = 'color_name' LIMIT 1"
        ) !== null;
        $imageExpr = $hasColorCols
            ? "(SELECT i.file_path FROM product_images i WHERE i.product_id = p.id
                   AND (i.variant_id = v.id
                        OR (i.variant_id IS NULL AND i.color_name IS NOT NULL AND i.color_name = v.color_name)
                        OR (i.variant_id IS NULL AND i.color_name IS NULL))
                   ORDER BY (i.variant_id = v.id) DESC,
                            (i.color_name IS NOT NULL AND i.color_name = v.color_name) DESC,
                            i.sort_order, i.id LIMIT 1) AS image"
            : "(SELECT i.file_path FROM product_images i WHERE i.product_id = p.id
                   AND (i.variant_id IS NULL OR i.variant_id = v.id)
                   ORDER BY i.variant_id IS NULL, i.sort_order, i.id LIMIT 1) AS image";
        return $this->sql->all("
            WITH RECURSIVE visible AS (
                SELECT id FROM categories WHERE parent_id IS NULL AND is_active = 1
                UNION ALL SELECT c.id FROM categories c JOIN visible ON visible.id = c.parent_id WHERE c.is_active = 1
            )
            SELECT v.id AS variant_id, ci.quantity, v.sku, v.display_name, v.price, v.compare_at_price,
                   p.name, p.slug, p.id AS product_id, p.category_id,
                   (v.is_active = 1 AND p.status = 'active' AND b.is_active = 1 AND visible.id IS NOT NULL
                       AND (p.published_at IS NULL OR p.published_at <= UTC_TIMESTAMP(6))) AS sellable,
                   COALESCE((SELECT SUM(s.on_hand - s.reserved) FROM stock_levels s
                       JOIN warehouses w ON w.id = s.warehouse_id AND w.is_active = 1 WHERE s.variant_id = v.id), 0) AS stock,
                   $imageExpr
            FROM cart_items ci
            JOIN product_variants v ON v.id = ci.variant_id
            JOIN products p ON p.id = v.product_id
            JOIN brands b ON b.id = p.brand_id LEFT JOIN visible ON visible.id = p.category_id
            WHERE ci.cart_id = ? $filter ORDER BY v.id
        " . ($lockPrices ? ' FOR SHARE OF v, p, b' : ''), $parameters);
    }

    public function change(?int $userId, ?string $guest, int $variant, string $action, int $quantity): void
    {
        $this->sql->transaction(function () use ($userId, $guest, $variant, $action, $quantity): void {
            if ($userId !== null) {
                $this->lockUser($userId);
            }
            $cartId = $action === 'add' ? $this->open($userId, $guest) : $this->active($userId, $guest, true);
            if ($cartId === null) {
                throw new HttpError(404, 'Không tìm thấy giỏ hàng.');
            }
            $old = $this->sql->one('SELECT quantity FROM cart_items WHERE cart_id = ? AND variant_id = ?', [$cartId, $variant]);
            if ($action !== 'add' && !$old) {
                throw new HttpError(404, 'Sản phẩm không có trong giỏ.');
            }
            if ($action === 'remove') {
                $this->sql->run('DELETE FROM cart_items WHERE cart_id = ? AND variant_id = ?', [$cartId, $variant]);
            } else {
                $new = $action === 'add' ? $quantity + (int) ($old['quantity'] ?? 0) : $quantity;
                $this->sql->run('
                    INSERT INTO cart_items (cart_id, variant_id, quantity)
                    SELECT ?, id, ? FROM product_variants WHERE id = ?
                    ON DUPLICATE KEY UPDATE quantity = ?
                ', [$cartId, min($new, 9999), $variant, min($new, 9999)]);
                $line = $this->lines($cartId, variantId: $variant)[0] ?? null;
                if (!$line || !$line['sellable'] || $new > 9999 || $new > (int) $line['stock']) {
                    throw new HttpError(422, 'Sản phẩm hoặc số lượng đã chọn không còn đủ tồn kho.');
                }
            }
            $this->sql->run('UPDATE carts SET updated_at = CURRENT_TIMESTAMP(6) WHERE id = ?', [$cartId]);
        });
    }

    private function open(?int $userId, ?string $guest): int
    {
        $id = $this->active($userId, $guest, true);
        if ($id !== null) {
            return $id;
        }
        $this->sql->run('INSERT INTO carts (user_id, guest_token_hash) VALUES (?, UNHEX(?))', [$userId, $guest]);
        return $this->sql->id();
    }

    public static function subtotal(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total = self::add($total, self::amount($line));
        }
        return $total;
    }

    public static function amount(array $line): int
    {
        $quantity = (int) $line['quantity'];
        $price = filter_var($line['price'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if ($quantity <= 0 || $price === false || $price > intdiv(PHP_INT_MAX, $quantity)) {
            throw new HttpError(422, 'Giá trị dòng sản phẩm vượt giới hạn.');
        }
        return $quantity * $price;
    }

    public static function add(int $first, int $second): int
    {
        if ($first > PHP_INT_MAX - $second) {
            throw new HttpError(422, 'Tổng tiền vượt giới hạn.');
        }
        return $first + $second;
    }

    public static function ready(array $lines): bool
    {
        if (!$lines) {
            return false;
        }
        foreach ($lines as $line) {
            if (!$line['sellable'] || (int) $line['quantity'] > (int) $line['stock']) {
                return false;
            }
        }
        return true;
    }
}

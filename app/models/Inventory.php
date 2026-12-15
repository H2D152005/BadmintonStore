<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\HttpError;

final class Inventory
{
    public function __construct(private readonly Sql $sql)
    {
    }

    public function reserve(array $line, int $itemId, int $actor): void
    {
        $remaining = (int) $line['quantity'];
        $variant = (int) $line['variant_id'];
        $levels = $this->sql->all('
            SELECT s.warehouse_id, s.on_hand, s.reserved FROM stock_levels s
            JOIN warehouses w ON w.id = s.warehouse_id AND w.is_active = 1
            WHERE s.variant_id = ? ORDER BY s.warehouse_id FOR UPDATE OF s
        ', [$variant]);
        foreach ($levels as $level) {
            $quantity = min($remaining, (int) $level['on_hand'] - (int) $level['reserved']);
            if ($quantity === 0) {
                continue;
            }
            $warehouse = (int) $level['warehouse_id'];
            $this->sql->run('UPDATE stock_levels SET reserved = reserved + ? WHERE warehouse_id = ? AND variant_id = ?',
                [$quantity, $warehouse, $variant]);
            $this->sql->run('
                INSERT INTO stock_reservations (order_item_id, warehouse_id, variant_id, quantity) VALUES (?, ?, ?, ?)
            ', [$itemId, $warehouse, $variant, $quantity]);
            $this->movement($warehouse, $variant, $itemId, $actor, 'reserve', $quantity);
            $remaining -= $quantity;
            if ($remaining === 0) {
                return;
            }
        }
        throw new HttpError(409, 'Tồn kho vừa thay đổi. Hãy kiểm tra lại giỏ hàng.');
    }

    public function release(int $orderId, int $actor): void
    {
        $rows = $this->sql->all("
            SELECT r.* FROM stock_reservations r JOIN order_items i ON i.id = r.order_item_id
            WHERE i.order_id = ? AND r.status = 'active'
            ORDER BY r.variant_id, r.warehouse_id FOR UPDATE OF r
        ", [$orderId]);
        foreach ($rows as $row) {
            $quantity = (int) $row['quantity'];
            $warehouse = (int) $row['warehouse_id'];
            $variant = (int) $row['variant_id'];
            $updated = $this->sql->run('
                UPDATE stock_levels SET reserved = reserved - ?
                WHERE warehouse_id = ? AND variant_id = ? AND reserved >= ?
            ', [$quantity, $warehouse, $variant, $quantity]);
            if ($updated->rowCount() !== 1) {
                throw new HttpError(409, 'Chưa thể hủy vì số giữ kho cần được kiểm tra.');
            }
            $this->sql->run("UPDATE stock_reservations SET status = 'released' WHERE id = ?", [$row['id']]);
            $this->movement($warehouse, $variant, (int) $row['order_item_id'], $actor, 'release', -$quantity);
        }
    }

    private function movement(int $warehouse, int $variant, int $item, int $actor, string $event, int $quantity): void
    {
        $this->sql->run('
            INSERT INTO stock_movements
                (warehouse_id, variant_id, order_item_id, actor_user_id, idempotency_key, event_type, delta_reserved)
            VALUES (?, ?, ?, ?, UNHEX(?), ?, ?)
        ', [$warehouse, $variant, $item, $actor, hash('sha256', "$event:$warehouse:$item"), $event, $quantity]);
    }
}

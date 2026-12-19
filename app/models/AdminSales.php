<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\AdminInput;
use Store\Helpers\HttpError;

final class AdminSales
{
    public function __construct(private readonly Sql $sql,private readonly AdminAudit $audit,private readonly int $actor)
    {
    }

    public function listOrders(int $page,string $status): array
    {
        $offset=($page-1)*30;
        return $this->sql->all("SELECT o.id,o.order_number,o.status,o.grand_total,o.created_at,a.recipient_name
            FROM orders o LEFT JOIN order_shipping_addresses a ON a.order_id=o.id
            WHERE (?='' OR o.status=?) ORDER BY o.id DESC LIMIT 31 OFFSET $offset",[$status,$status]);
    }

    public function order(int $id): array
    {
        $header=$this->sql->one('SELECT * FROM orders WHERE id=?',[$id]) ?? throw new HttpError(404,'Không tìm thấy đơn.');
        $address=$this->sql->one('SELECT * FROM order_shipping_addresses WHERE order_id=?',[$id]);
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
        $items=$this->sql->all("SELECT oi.*, $imageExpr FROM order_items oi LEFT JOIN product_variants v ON v.id = oi.variant_id WHERE oi.order_id=? ORDER BY oi.id",[$id]);
        $history=$this->sql->all('SELECT * FROM order_status_history WHERE order_id=? ORDER BY id',[$id]);
        $payments=$this->sql->all('
            SELECT p.*, pm.code AS method_code
            FROM payments p
            JOIN payment_methods pm ON pm.id = p.method_id
            WHERE p.order_id = ? ORDER BY p.id
        ',[$id]);
        $shipments=$this->sql->all('SELECT * FROM shipments WHERE order_id=? ORDER BY id',[$id]);
        $discounts=$this->sql->all('SELECT * FROM order_discounts WHERE order_id=? ORDER BY promotion_id',[$id]);
        return compact('header','address','items','history','payments','shipments','discounts');
    }

    public function transition(int $id,string $action): void
    {
        $this->sql->transaction(function () use ($id,$action): void {
            $order=$this->lockedOrder($id);
            $current=$order['status'];
            $next=match ($action) {
                'confirm'=>$current==='pending'?'confirmed':null,
                'prepare'=>$current==='confirmed'?'processing':null,
                'ship'=>$current==='processing'?'shipped':null,
                'complete'=>$current==='shipped'?'completed':null,
                'cancel'=>in_array($current,['pending','confirmed','processing'],true)?'cancelled':null,
                default=>null,
            };
            if ($next===null) throw new HttpError(409,'Trạng thái hiện tại không cho phép thao tác này.');
            if ($action==='ship') $this->ship($id);
            if ($action==='complete') $this->complete($order);
            if ($action==='cancel') {
                if ($this->sql->one('SELECT id FROM shipments WHERE order_id=? LIMIT 1',[$id]) ||
                    $this->sql->one("SELECT id FROM payments WHERE order_id=? AND status='succeeded' LIMIT 1",[$id])) {
                    throw new HttpError(409,'Đơn đã có kiện giao hoặc đã thu tiền.');
                }
                (new Inventory($this->sql))->release($id,$this->actor);
                $this->sql->run("UPDATE payments SET status='cancelled' WHERE order_id=? AND status='pending'",[$id]);
            }
            $this->sql->run('UPDATE orders SET status=? WHERE id=?',[$next,$id]);
            $this->sql->run('INSERT INTO order_status_history(order_id,actor_user_id,from_status,to_status) VALUES(?,?,?,?)',
                [$id,$this->actor,$current,$next]);
            $this->audit->record($action,'orders',$id);
        });
    }

    private function ship(int $id): void
    {
        $items=$this->sql->run('SELECT id,quantity FROM order_items WHERE order_id=?',[$id])->fetchAll(\PDO::FETCH_KEY_PAIR);
        $reservations=$this->sql->all("SELECT r.* FROM stock_reservations r JOIN order_items i ON i.id=r.order_item_id
            WHERE i.order_id=? AND r.status='active' ORDER BY r.variant_id,r.warehouse_id FOR UPDATE OF r",[$id]);
        foreach ($reservations as $r) $items[$r['order_item_id']]-=$r['quantity'];
        if (!$items || array_filter($items)) throw new HttpError(409,'Phần tồn giữ không khớp số lượng đặt.');
        if ($this->sql->one('SELECT id FROM shipments WHERE order_id=? LIMIT 1',[$id])) {
            throw new HttpError(409,'Đơn đã có kiện giao.');
        }
        $shipments=[];
        foreach ($reservations as $r) {
            $warehouse=(int) $r['warehouse_id'];
            $quantity=(int) $r['quantity'];
            if (!isset($shipments[$warehouse])) {
                $this->sql->run("INSERT INTO shipments(order_id,warehouse_id,status,shipped_at) VALUES(?,?,'in_transit',UTC_TIMESTAMP(6))",
                    [$id,$warehouse]);
                $shipments[$warehouse]=$this->sql->id();
                $this->shipmentEvent($shipments[$warehouse],'in_transit');
            }
            $updated=$this->sql->run('UPDATE stock_levels SET on_hand=on_hand-?,reserved=reserved-? WHERE warehouse_id=?
                AND variant_id=? AND on_hand>=? AND reserved>=?',[$quantity,$quantity,$warehouse,$r['variant_id'],$quantity,$quantity]);
            if ($updated->rowCount()!==1) throw new HttpError(409,'Tồn kho cần được đối chiếu trước khi xuất.');
            $this->sql->run("UPDATE stock_reservations SET status='fulfilled' WHERE id=?",[$r['id']]);
            $this->sql->run('INSERT INTO shipment_items(order_id,shipment_id,order_item_id,quantity) VALUES(?,?,?,?)',
                [$id,$shipments[$warehouse],$r['order_item_id'],$quantity]);
            $this->movement($warehouse,(int)$r['variant_id'],'ship',-$quantity,-$quantity,
                hash('sha256','ship:'.$r['id']),(int)$r['order_item_id'],'Xuất giao đơn hàng');
        }
    }

    private function complete(array $order): void
    {
        $id=(int)$order['id'];
        $settled=(int)$this->sql->run("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id=? AND status='succeeded'",[$id])->fetchColumn();
        if ($settled < (int)$order['grand_total']) throw new HttpError(409,'Cần xác nhận đã thu đủ tiền trước khi hoàn thành đơn.');
        $shipments=$this->sql->all('SELECT id,status FROM shipments WHERE order_id=? ORDER BY id FOR UPDATE',[$id]);
        if (!$shipments || array_diff(array_column($shipments,'status'),['in_transit','delivered'])) {
            throw new HttpError(409,'Đơn chưa có kiện giao hợp lệ.');
        }
        foreach ($shipments as $shipment) {
            if ($shipment['status']==='delivered') continue;
            $this->sql->run("UPDATE shipments SET status='delivered',delivered_at=UTC_TIMESTAMP(6) WHERE id=?",[$shipment['id']]);
            $this->shipmentEvent((int)$shipment['id'],'delivered');
        }
    }

    public function collect(int $id, ?string $reference = null): void
    {
        if ($reference !== null && !preg_match('/\A[A-Za-z0-9_.:-]{1,128}\z/D', $reference)) {
            throw new HttpError(422, 'Mã tham chiếu giao dịch chỉ gồm chữ Latin, số và ký tự _ . : -.');
        }
        $this->sql->transaction(function () use ($id, $reference): void {
            $order=$this->lockedOrder($id);
            $p=$this->sql->all("SELECT p.id,p.amount,m.code AS method_code FROM payments p JOIN payment_methods m ON m.id=p.method_id
                WHERE p.order_id=? AND p.status='pending' FOR UPDATE OF p",[$id]);
            $collected=(int)$this->sql->run("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id=? AND status='succeeded'",[$id])->fetchColumn();
            if (count($p)!==1 || (int)$p[0]['amount']!==(int)$order['grand_total']-$collected) {
                throw new HttpError(409,'Khoản thanh toán chờ thu không khớp tổng đơn.');
            }
            $methodCode = $p[0]['method_code'];
            if ($methodCode==='cod' && $order['status']!=='shipped') {
                throw new HttpError(409,'Chỉ xác nhận thu COD cho đơn đang giao.');
            }
            if ($methodCode==='bank_transfer' && !in_array($order['status'],['pending','confirmed','processing','shipped'],true)) {
                throw new HttpError(409,'Trạng thái đơn hiện tại không cho phép xác nhận chuyển khoản.');
            }
            if (!in_array($methodCode,['cod','bank_transfer'],true)) {
                throw new HttpError(409,'Phương thức thanh toán này chưa hỗ trợ xác nhận thủ công.');
            }
            $this->sql->run("UPDATE payments SET status='succeeded',succeeded_at=UTC_TIMESTAMP(6),provider_reference=COALESCE(?,provider_reference) WHERE id=?",
                [$reference,$p[0]['id']]);
            $this->audit->record($methodCode==='bank_transfer'?'collect_bank_transfer':'collect_cod','payments',$p[0]['id']);
        });
    }

    public function tracking(int $id,AdminInput $input): void
    {
        $shipment=$input->number('shipment_id');
        $carrier=$input->code('carrier_code',40);
        $number=$input->code('tracking_number',100);
        $this->sql->transaction(function () use ($id,$shipment,$carrier,$number): void {
            $this->lockedOrder($id);
            $s=$this->sql->one('SELECT id FROM shipments WHERE id=? AND order_id=? FOR UPDATE',[$shipment,$id]);
            if (!$s) throw new HttpError(404,'Không tìm thấy kiện của đơn hàng.');
            $this->sql->run('UPDATE shipments SET carrier_code=?,tracking_number=? WHERE id=?',[$carrier,$number,$shipment]);
            $this->audit->record('tracking','shipments',$shipment);
        });
    }

    private function lockedOrder(int $id): array
    {
        return $this->sql->one('SELECT id,status,grand_total FROM orders WHERE id=? FOR UPDATE',[$id])
            ?? throw new HttpError(404,'Không tìm thấy đơn.');
    }

    private function shipmentEvent(int $shipment,string $status): void
    {
        $this->sql->run('INSERT INTO shipment_events (shipment_id,status,event_key,occurred_at) VALUES(?,?,UNHEX(?),UTC_TIMESTAMP(6))',
            [$shipment,$status,hash('sha256',"shipment:$shipment:$status")]);
    }

    public function stock(int $page): array
    {
        $offset=($page-1)*30;
        $levels=$this->sql->all("SELECT l.*,v.sku,p.name,w.name AS warehouse
            FROM stock_levels l JOIN product_variants v ON v.id=l.variant_id
            JOIN products p ON p.id=v.product_id JOIN warehouses w ON w.id=l.warehouse_id
            ORDER BY w.name,v.sku LIMIT 31 OFFSET $offset");
        $movements=$this->sql->all('SELECT m.*,v.sku,w.name AS warehouse,u.display_name FROM stock_movements m
            JOIN product_variants v ON v.id=m.variant_id JOIN warehouses w ON w.id=m.warehouse_id
            LEFT JOIN users u ON u.id=m.actor_user_id ORDER BY m.id DESC LIMIT 31 OFFSET ' . $offset);
        $warehouses=$this->sql->all('SELECT * FROM warehouses ORDER BY name,id');
        $skus=$this->sql->run("SELECT v.id,CONCAT(v.sku,' · ',p.name) FROM product_variants v
            JOIN products p ON p.id=v.product_id ORDER BY v.sku")->fetchAll(\PDO::FETCH_KEY_PAIR);
        return compact('levels','movements','warehouses','skus');
    }

    public function warehouse(int $id,AdminInput $input): void
    {
        $data=[$input->code('code',40),$input->text('name',120),$input->text('address_text',500,false) ?: null,$input->checked('is_active')];
        $this->sql->transaction(function () use ($id,$data): void {
            if ($id) {
                if (!$this->sql->one('SELECT id FROM warehouses WHERE id=? FOR UPDATE',[$id])) throw new HttpError(404,'Không tìm thấy kho.');
                $this->sql->run('UPDATE warehouses SET code=?,name=?,address_text=?,is_active=? WHERE id=?',[...$data,$id]);
            } else {
                $this->sql->run('INSERT INTO warehouses (code,name,address_text,is_active) VALUES(?,?,?,?)',$data);
                $id=$this->sql->id();
            }
            $this->audit->record('save','warehouses',$id);
        });
    }

    public function adjust(AdminInput $input): void
    {
        $warehouse=$input->number('warehouse_id');
        $variant=$input->number('variant_id');
        $units=$input->number('quantity',1,100000000);
        $reason=$input->text('note',500);
        $type=$input->pick('mode',['receipt','outbound']);
        $token=$input->text('movement_key',64);
        if (!preg_match('/\A[a-f0-9]{64}\z/D',$token)) throw new HttpError(422,'Mã thao tác kho không hợp lệ.');
        $key=hash('sha256','admin-stock:'.$this->actor.':'.$token);
        $this->sql->transaction(function () use ($warehouse,$variant,$units,$reason,$type,$key): void {
            if (!$this->sql->one('SELECT id FROM warehouses WHERE id=? AND is_active=1 FOR SHARE',[$warehouse]) ||
                !$this->sql->one('SELECT id FROM product_variants WHERE id=? FOR SHARE',[$variant])) {
                throw new HttpError(404,'Không tìm thấy kho đang hoạt động hoặc SKU.');
            }
            if ($type==='receipt') {
                $this->sql->run('INSERT INTO stock_levels (warehouse_id,variant_id) VALUES(?,?) ON DUPLICATE KEY UPDATE warehouse_id=warehouse_id',
                    [$warehouse,$variant]);
            }
            $level=$this->sql->one('SELECT on_hand,reserved FROM stock_levels WHERE warehouse_id=? AND variant_id=? FOR UPDATE',[$warehouse,$variant]);
            if ($this->sql->one('SELECT id FROM stock_movements WHERE idempotency_key=UNHEX(?)',[$key])) return;
            if (!$level || ($type==='outbound' && (int)$level['on_hand']-(int)$level['reserved']<$units)) {
                throw new HttpError(409,'Lượng xuất vượt tồn khả dụng. Tồn đã giữ cho đơn được bảo vệ.');
            }
            $delta=$type==='receipt'?$units:-$units;
            if ((int)$level['on_hand']+$delta>4294967295) throw new HttpError(422,'Tồn kho vượt giới hạn.');
            $this->sql->run('UPDATE stock_levels SET on_hand=CAST(on_hand AS SIGNED)+? WHERE warehouse_id=? AND variant_id=?',
                [$delta,$warehouse,$variant]);
            $this->movement($warehouse,$variant,$type==='receipt'?'receipt':'adjustment',$delta,0,$key,null,$reason);
            $this->audit->record($type,'stock_levels',"$warehouse:$variant");
        });
    }

    private function movement(int $warehouse,int $variant,string $event,int $onHand,int $reserved,string $key,?int $item,string $note): void
    {
        $this->sql->run('INSERT INTO stock_movements(warehouse_id,variant_id,order_item_id,actor_user_id,idempotency_key,event_type,
            delta_on_hand,delta_reserved,note) VALUES(?,?,?,?,UNHEX(?),?,?,?,?)',
            [$warehouse,$variant,$item,$this->actor,$key,$event,$onHand,$reserved,$note]);
    }
}

<?php
$orderStates=[''=>'Tất cả','pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','processing'=>'Đang chuẩn bị','shipped'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy'];
$listQuery = array_filter(['p'=>$page>1?$page:null,'status'=>$status!==''?$status:null], static fn($v)=>$v!==null);
?>
<section class="admin-panel"><h2>Danh sách đơn hàng</h2>
    <form method="get" class="d-flex gap-2 flex-wrap align-items-end mb-3">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="orders">
        <?php adminField('Trạng thái','status',$status,'select',$orderStates,false); ?><button class="btn btn-primary">Lọc</button>
    </form>
    <?php adminTable(['Mã đơn','Người nhận','Trạng thái','Tổng','Ngày đặt'],array_map(static fn($r)=>[
        static function () use ($r,$listQuery): void { ?><a href="<?= adminUrl('orders',['id'=>$r['id']] + $listQuery) ?>"><?= e($r['order_number']) ?></a><?php },
        ($access->allows('orders.manage') || $access->allows('shipments.manage'))?($r['recipient_name']??'—'):'—',
        orderStatus($r['status']),money((int)$r['grand_total']),storeDate($r['created_at']),
    ],array_slice($records,0,30))); adminPager('orders',$page,count($records)>30,['status'=>$status]); ?>
</section>
<?php if ($detail):
    $header=$detail['header']; $state=$header['status']; $address=$detail['address'];
    adminModalStart($header['order_number'] . ' · ' . orderStatus($state), true, 'modal-xl', adminUrl('orders', $listQuery), $adminError ?? ''); ?>
    <section class="admin-panel">
        <?php if ($address && ($access->allows('orders.manage') || $access->allows('shipments.manage'))): ?>
            <p><?= e($address['recipient_name'] . ' · ' . $address['phone']) ?><br><?= e(implode(', ',array_filter([$address['address_line'],$address['ward'],$address['district'],$address['province'],$address['country_code']]))) ?></p>
        <?php endif; ?>
        <p><?= e($header['shipping_method_name']) ?> · <?= e(storeDate($header['created_at'])) ?></p>
        <?php adminTable(['Ảnh','Mặt hàng','Phiên bản','SKU','Số lượng','Thành tiền'],array_map(static fn($r)=>[
            static function () use ($r): void { ?><img class="admin-thumb" style="max-width:42px;max-height:42px" src="<?= e(catalogPhoto($r['image'] ?? null, 100)) ?>" alt=""><?php },
            $r['product_name'],$r['variant_name'],$r['sku_snapshot'],$r['quantity'],money((int)$r['line_subtotal'])
        ],$detail['items'])); ?>
        <p class="mt-3 mb-2"><strong>Tổng đơn <?= money((int)$header['grand_total']) ?></strong> · Tạm tính <?= money((int)$header['subtotal']) ?> · Giao <?= money((int)$header['shipping_fee']) ?> · Giảm <?= money((int)$header['discount_total']) ?></p>
        <?php if ($header['customer_note'] && $access->allows('orders.manage')): ?><p>Ghi chú của khách · <?= e($header['customer_note']) ?></p><?php endif; ?>
        <?php if ($detail['discounts']): ?><p>Mã giảm giá · <?= e(implode(', ',array_filter(array_column($detail['discounts'],'coupon_code')))) ?></p><?php endif; ?>
        <div class="d-flex gap-2 flex-wrap mt-3">
            <?php
            $action=match ($state) {
                'pending'=>['confirm','Xác nhận đơn'],
                'confirmed'=>['prepare','Bắt đầu chuẩn bị'],
                'processing'=>$access->allows('shipments.manage')?['ship','Xuất kho & giao']:null,
                'shipped'=>$access->allows('shipments.manage')?['complete','Hoàn thành đơn']:null,
                default=>null,
            };
            if ($action && $access->allows('orders.manage')): adminStart($action[0],$id,false,$action[0]==='ship'?'Xác nhận xuất tồn đã giữ và chuyển đơn sang đang giao?':null); ?>
                <button class="btn btn-primary"><?= e($action[1]) ?></button></form>
            <?php endif; ?>
            <?php if ($access->allows('orders.manage') && in_array($state,['pending','confirmed','processing'],true)):
                adminStart('cancel',$id,false,'Hủy đơn và nhả phần tồn kho đã giữ?'); ?>
                <button class="btn btn-outline-danger">Hủy đơn</button></form>
            <?php endif; ?>
        </div>
    </section>
    <div class="admin-grid">
        <section class="admin-panel"><h2>Thanh toán</h2>
            <?php adminTable(['Phương thức','Trạng thái','Số tiền','Mã tham chiếu'],array_map(static fn($r)=>[
                $r['method_name'],paymentStatus($r['status']),money((int)$r['amount']),$r['provider_reference'] ?? '—',
            ],$detail['payments'])); ?>
            <?php
            $pendingPayments = array_values(array_filter($detail['payments'], static fn($r) => $r['status'] === 'pending'));
            $pendingPayment = $pendingPayments[0] ?? null;
            $canCollectCod = $pendingPayment && $pendingPayment['method_code'] === 'cod' && $state === 'shipped';
            $canCollectQr = $pendingPayment && $pendingPayment['method_code'] === 'bank_transfer' && in_array($state, ['pending','confirmed','processing','shipped'], true);
            if (($canCollectCod || $canCollectQr) && $access->allows('payments.manage')):
                $confirmPrompt = $canCollectQr
                    ? 'Chỉ xác nhận sau khi đã đối chiếu sao kê nhận đủ tiền chuyển khoản QR. Bạn đã nhận đủ tiền?'
                    : 'Chỉ xác nhận sau khi thực tế đã nhận tiền COD. Bạn đã nhận đủ tiền?';
                adminStart('collect',$id,false,$confirmPrompt); ?>
                <?php if ($canCollectQr): ?>
                    <div class="admin-fields mt-3"><?php adminField('Mã giao dịch ngân hàng (tùy chọn)','provider_reference','','text',[],false); ?></div>
                <?php endif; ?>
                <button class="btn btn-primary mt-3"><?= $canCollectQr ? 'Xác nhận đã nhận chuyển khoản QR' : 'Xác nhận đã thu COD' ?></button></form>
            <?php endif; ?>
        </section>
        <section class="admin-panel"><h2>Lịch sử đơn</h2>
            <?php adminTable(['Trạng thái','Thời điểm'],array_map(static fn($r)=>[orderStatus($r['to_status']),storeDate($r['created_at'])],$detail['history'])); ?>
        </section>
    </div>
    <?php if ($detail['shipments']): ?>
        <section class="admin-panel"><h2>Kiện hàng</h2>
            <?php foreach ($detail['shipments'] as $shipment): ?>
                <div class="border-bottom py-3">
                    <p>Kiện #<?= e($shipment['id']) ?> · <?= e(shipmentStatus($shipment['status'])) ?> · <?= e($shipment['tracking_number']??'Chưa có mã vận đơn') ?></p>
                    <?php if ($access->allows('shipments.manage')): adminStart('tracking',$id); ?>
                    <input type="hidden" name="shipment_id" value="<?= e($shipment['id']) ?>">
                    <div class="admin-fields"><?php adminField('Mã hãng vận chuyển','carrier_code',$shipment['carrier_code']??''); adminField('Mã vận đơn','tracking_number',$shipment['tracking_number']??''); ?></div>
                    <button class="btn btn-outline-primary">Lưu vận đơn</button></form><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <?php adminModalEnd(); ?>
<?php endif; ?>

<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Đơn hàng <?= e($order['order_number']) ?></h1>
    <p class="page-intro"><?= e(orderStatus($order['status'])) ?> · <?= e(storeDate($order['created_at'])) ?></p>
    <div class="checkout-layout">
        <section class="surface">
            <h2>Sản phẩm</h2>
            <ul class="checkout-lines">
                <?php foreach ($orderItems as $item): ?><li><span><?= e($item['product_name'] . ' · ' . $item['variant_name'] . ' × ' . $item['quantity']) ?></span><strong><?= money((int) $item['line_subtotal']) ?></strong></li><?php endforeach; ?>
            </ul>
            <?php if ($orderAddress): ?>
                <h2>Giao hàng</h2>
                <p><?= e($orderAddress['recipient_name'] . ' · ' . $orderAddress['phone']) ?><br>
                    <?= e(implode(', ', array_filter([$orderAddress['address_line'],$orderAddress['ward'],$orderAddress['district'],$orderAddress['province'],$orderAddress['country_code']]))) ?><br>
                    <?= e($order['shipping_method_name']) ?></p>
            <?php endif; ?>
            <h2>Trạng thái đơn</h2>
            <ul>
                <?php foreach ($orderHistory as $event): ?><li><?= e(orderStatus($event['to_status']) . ' · ' . storeDate($event['created_at'])) ?></li><?php endforeach; ?>
            </ul>
            <?php if ($orderShipments): ?>
                <h2>Kiện giao hàng</h2>
                <ul><?php foreach ($orderShipments as $shipment): ?><li><?= e(shipmentStatus($shipment['status'])) ?><?= $shipment['tracking_number'] ? ' · ' . e($shipment['carrier_code'] . ' ' . $shipment['tracking_number']) : '' ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </section>
        <aside class="surface totals-card">
            <h2>Thanh toán</h2>
            <?php if ((int) $order['grand_total'] === 0): ?><p>Không cần thu tiền.</p><?php endif; ?>
            <?php foreach ($orderPayments as $payment): ?>
                <p><?= e($payment['method_name']) ?> · <?= e(paymentStatus($payment['status'])) ?><?= !empty($payment['provider_reference']) ? ' · Mã GD: ' . e($payment['provider_reference']) : '' ?></p>
            <?php endforeach; ?>
            <?php if (!empty($orderQr)): ?>
                <div class="qr-payment-box">
                    <h3>Quét mã VietQR để thanh toán</h3>
                    <img class="qr-image" referrerpolicy="no-referrer" src="<?= e($orderQr['image_url']) ?>" alt="<?= e('Mã QR thanh toán đơn ' . $order['order_number']) ?>" width="260" height="260">
                    <dl class="qr-info">
                        <dt>Ngân hàng</dt><dd><?= e($orderQr['bank_id']) ?></dd>
                        <dt>Số tài khoản</dt><dd><span><?= e($orderQr['account_no']) ?></span> <button type="button" class="text-button p-0" data-copy="<?= e($orderQr['account_no']) ?>">Sao chép</button></dd>
                        <?php if ($orderQr['account_name'] !== ''): ?><dt>Chủ tài khoản</dt><dd><?= e($orderQr['account_name']) ?></dd><?php endif; ?>
                        <dt>Số tiền</dt><dd><strong><?= money((int) $orderQr['amount']) ?></strong></dd>
                        <dt>Nội dung CK</dt><dd><code><?= e($orderQr['description']) ?></code> <button type="button" class="text-button p-0" data-copy="<?= e($orderQr['description']) ?>">Sao chép</button></dd>
                    </dl>
                    <p class="small text-secondary mb-0">Nếu mã QR không tải, bạn có thể nhập thông tin chuyển khoản ở trên.</p>
                </div>
            <?php endif; ?>
            <?php if ($waitingForTransfer): ?>
                <?php if (empty($orderQr)): ?><p>Thông tin nhận chuyển khoản đang tạm thời không khả dụng. Vui lòng liên hệ cửa hàng.</p><?php endif; ?>
                <p class="small text-secondary">Nếu đã chuyển khoản, đợi đối soát rồi kiểm tra lại trạng thái trên trang này.</p>
                <a class="btn btn-outline-primary w-100 mb-2" href="<?= e(route('order', ['number' => $order['order_number']])) ?>">Kiểm tra trạng thái</a>
            <?php endif; ?>
            <div class="total-line"><span>Tạm tính</span><strong><?= money((int) $order['subtotal']) ?></strong></div>
            <div class="total-line"><span>Phí giao</span><strong><?= money((int) $order['shipping_fee']) ?></strong></div>
            <?php foreach ($orderDiscounts as $discount): ?><div class="total-line"><span><?= e($discount['coupon_code'] ?? $discount['promotion_name']) ?></span><strong>−<?= money((int) $discount['amount']) ?></strong></div><?php endforeach; ?>
            <div class="total-line grand-total"><span>Tổng đơn</span><strong><?= money((int) $order['grand_total']) ?></strong></div>
            <?php if ($canCancel): ?>
                <form method="post" action="<?= e(route('order',['number'=>$order['order_number']])) ?>">
                    <?= csrfField() ?><button type="submit" name="action" value="cancel" class="btn btn-outline-danger w-100">Hủy đơn</button>
                </form>
            <?php endif; ?>
            <a class="continue-shopping" href="<?= e(route('account',['tab'=>'orders'])) ?>">Về danh sách đơn hàng</a>
        </aside>
    </div>
</div>

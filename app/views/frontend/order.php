<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Đơn hàng <?= e($order['order_number']) ?></h1>
    <p class="page-intro"><?= e(orderStatus($order['status'])) ?> · <?= e(storeDate($order['created_at'])) ?></p>
    <div class="checkout-layout">
        <section class="surface">
            <h2>Sản phẩm</h2>
            <ul class="checkout-lines">
                <?php foreach ($orderItems as $item): ?>
                    <li>
                        <span class="d-inline-flex align-items-center gap-2">
                            <img class="line-thumb" src="<?= e(catalogPhoto($item['image'] ?? null, 100)) ?>" alt="" width="36" height="36" loading="lazy">
                            <span><?= e($item['product_name'] . ' · ' . $item['variant_name'] . ' × ' . $item['quantity']) ?></span>
                        </span>
                        <strong><?= money((int) $item['line_subtotal']) ?></strong>
                    </li>
                <?php endforeach; ?>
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
            <?php
            $reviewProducts = [];
            foreach ($orderItems as $item) {
                $pid = (int) ($item['product_id'] ?? 0);
                if ($pid > 0 && !isset($reviewProducts[$pid])) {
                    $reviewProducts[$pid] = $item;
                }
            }
            ?>
            <?php if ($reviewProducts): ?>
                <div class="order-reviews" id="order-reviews">
                    <h2>Đánh giá sản phẩm</h2>
                    <?php if ($order['status'] !== 'completed'): ?>
                        <p class="text-secondary small mb-0">
                            <?= $order['status'] === 'cancelled'
                                ? 'Đơn hàng đã hủy nên không thể đánh giá.'
                                : 'Bạn có thể đánh giá các sản phẩm trong đơn sau khi đơn hàng chuyển sang trạng thái Đã hoàn thành.' ?>
                        </p>
                    <?php else: ?>
                        <?php foreach ($reviewProducts as $pid => $item): ?>
                            <article class="order-review-item">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <strong>
                                        <?php if (!empty($item['product_slug'])): ?>
                                            <a href="<?= e(route('product', ['id' => $item['product_slug']])) ?>"><?= e($item['product_name']) ?></a>
                                        <?php else: ?>
                                            <?= e($item['product_name']) ?>
                                        <?php endif; ?>
                                    </strong>
                                    <?php if ($item['reviewed_rating'] !== null): ?>
                                        <span class="stock-tag">Đã đánh giá · <?= (int) $item['reviewed_rating'] ?>/5 ★</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['reviewed_rating'] !== null): ?>
                                    <?php if (!empty($item['reviewed_title'])): ?><p class="fw-semibold mb-1"><?= e($item['reviewed_title']) ?></p><?php endif; ?>
                                    <p class="mb-0 text-secondary"><?= nl2br(e($item['reviewed_body'] ?? '')) ?></p>
                                <?php elseif ($canReviewOrder): ?>
                                    <form class="stack-form" method="post" action="<?= e(route('order', ['number' => $order['order_number']])) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="review">
                                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                                        <div>
                                            <span class="form-label d-block mb-1">Chọn số sao</span>
                                            <div class="star-rating" role="radiogroup" aria-label="Chọn số sao cho <?= e($item['product_name']) ?>">
                                                <?php for ($star = 5; $star >= 1; $star--): ?>
                                                    <input type="radio" id="star-<?= $pid ?>-<?= $star ?>" name="rating" value="<?= $star ?>" <?= $star === 5 ? 'checked' : '' ?> required>
                                                    <label for="star-<?= $pid ?>-<?= $star ?>" title="<?= $star ?> sao">★</label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="review-title-<?= $pid ?>">Tiêu đề (tùy chọn)</label>
                                            <input class="form-control" id="review-title-<?= $pid ?>" name="title" maxlength="140" placeholder="Ví dụ: Vợt nhẹ, đánh rất thoát cầu">
                                        </div>
                                        <div>
                                            <label class="form-label" for="review-body-<?= $pid ?>">Nhận xét của bạn</label>
                                            <textarea class="form-control" id="review-body-<?= $pid ?>" name="body" maxlength="2000" rows="2" required placeholder="Chia sẻ cảm nhận sau khi sử dụng..."></textarea>
                                        </div>
                                        <div>
                                            <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <p class="small text-secondary mb-0">Tài khoản hiện không có quyền gửi đánh giá.</p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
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

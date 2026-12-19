<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Thanh toán</h1>
    <?php if ($checkoutError !== ''): ?><p class="alert alert-danger" role="alert"><?= e($checkoutError) ?></p><?php endif; ?>
    <?php if (!$cartLines): ?>
        <div class="empty-state"><?= icon('bag',38) ?><h2>Chưa có sản phẩm để thanh toán</h2><a class="btn btn-primary" href="<?= route('catalog') ?>">Chọn sản phẩm</a></div>
    <?php else: ?>
        <form class="checkout-layout" method="post" action="<?= route('checkout') ?>" data-checkout>
            <button type="submit" name="action" value="quote" hidden>Tính tổng tiền</button>
            <?= csrfField() ?>
            <?php if ($quote): ?><input type="hidden" name="checkout_key" value="<?= e($checkoutKey) ?>"><?php endif; ?>
            <div class="surface checkout-form">
                <h2>Thông tin nhận hàng</h2>
                <label for="checkout-address" class="form-label">Địa chỉ nhận hàng</label>
                <select id="checkout-address" name="address_id" class="form-select mb-3" data-checkout-address>
                    <?php foreach ($checkoutAddresses as $address): ?>
                        <option value="<?= e($address['id']) ?>" <?= $checkoutAddressId === (string) $address['id'] ? 'selected' : '' ?>>
                            <?= e($address['recipient_name'] . ' · ' . $address['address_line'] . ', ' . $address['province']) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="manual" <?= $checkoutAddressId === 'manual' ? 'selected' : '' ?>>Nhập địa chỉ mới</option>
                </select>
                <div class="row g-3 mb-3" data-checkout-manual <?= $checkoutAddressId === 'manual' ? '' : 'hidden' ?>>
                    <?php foreach ([
                        ['recipient_name','Họ và tên',120,'name'], ['phone','Số điện thoại',25,'tel'],
                        ['address_line','Địa chỉ',255,'address-line1'], ['ward','Phường/xã',120,'address-level3'],
                        ['district','Quận/huyện',120,'address-level2'], ['province','Tỉnh/thành phố',120,'address-level1'],
                        ['country_code','Mã nước (ví dụ VN)',2,'country'],
                    ] as [$key, $label, $max, $autocomplete]): ?>
                        <div class="<?= $key === 'address_line' ? 'col-12' : 'col-sm-6' ?>">
                            <label class="form-label" for="checkout-<?= e($key) ?>"><?= e($label) ?></label>
                            <input class="form-control" id="checkout-<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($checkoutEntry[$key]) ?>"
                                maxlength="<?= $max ?>" autocomplete="shipping <?= e($autocomplete) ?>" <?= $key === 'phone' ? 'type="tel"' : '' ?>>
                        </div>
                    <?php endforeach; ?>
                </div>
                <label for="checkout-shipping" class="form-label">Phương thức vận chuyển</label>
                <select id="checkout-shipping" name="shipping_id" class="form-select mb-3">
                    <option value="">Chọn khi tính tổng tiền</option>
                    <?php foreach ($shippingOptions as $option): ?>
                        <option value="<?= e($option['id']) ?>" <?= (int) $option['id'] === $shippingId ? 'selected' : '' ?>>
                            <?= e($option['name']) ?> · <?= money((int) $option['fee']) ?> · <?= e($option['estimated_min_days']) ?>–<?= e($option['estimated_max_days']) ?> ngày
                        </option>
                    <?php endforeach; ?>
                </select>
                <section class="voucher-box mb-3" aria-label="Mã giảm giá">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Mã giảm giá</strong>
                        <?php if ($offers): ?><small><?= count($offers) ?> mã phù hợp</small><?php endif; ?>
                    </div>
                    <?php
                    $activeCode = $quote['discount']['code'] ?? '';
                    $bestCode = $offers[0]['code'] ?? '';
                    $ordered = $offers;
                    foreach ($ordered as $idx => $item) {
                        if ($item['code'] === $activeCode) {
                            unset($ordered[$idx]);
                            array_unshift($ordered, $item);
                            break;
                        }
                    }
                    $compact = count($ordered) > 2;
                    foreach ($ordered as $idx => $offer):
                        $chosen = $offer['code'] === $activeCode;
                        if ($compact && $idx === 1): ?>
                        <details class="voucher-more">
                            <summary><span>Xem <?= count($ordered)-1 ?> mã khác</span><span>Thu gọn danh sách</span></summary>
                            <div class="voucher-scroll" tabindex="0" aria-label="Các mã khác">
                        <?php endif; ?>
                        <button class="voucher-pick" type="submit" name="action"
                                value="pick:<?= e($chosen ? '' : $offer['code']) ?>" aria-pressed="<?= $chosen?'true':'false' ?>">
                            <span>
                                <b><?= e($offer['code']) ?></b>
                                <?php if ($chosen): ?><small>Đã áp dụng</small>
                                <?php elseif (count($offers)>1 && $offer['code']===$bestCode): ?><small>Giảm nhiều nhất</small><?php endif; ?>
                                <span class="d-block"><?= $offer['target']==='shipping'?'Giảm phí giao':'Giảm tiền hàng' ?> · <?= money($offer['amount']) ?></span>
                            </span>
                            <strong><?= $chosen?'Bỏ mã':'Áp dụng' ?></strong>
                        </button>
                    <?php endforeach; ?>
                    <?php if ($compact): ?></div></details><?php endif; ?>
                    <details class="voucher-manual" <?= !$offers || ($coupon !== '' && !$activeCode) ? 'open' : '' ?>>
                        <summary>Nhập mã giảm giá</summary>
                        <div class="d-flex gap-2">
                            <input aria-label="Mã giảm giá" placeholder="Nhập mã" class="form-control" id="checkout-coupon" name="coupon" maxlength="48" value="<?= e($coupon) ?>">
                            <button class="btn btn-outline-primary text-nowrap" type="submit" name="action" value="quote">Áp dụng</button>
                        </div>
                    </details>
                </section>
                <label class="form-label" for="checkout-note">Ghi chú (tùy chọn)</label>
                <input class="form-control" id="checkout-note" name="note" maxlength="500" value="<?= e($note) ?>">
                <fieldset class="payment-options">
                    <legend>Phương thức thanh toán</legend>
                    <?php foreach ($paymentOptions as $code => $pm): ?>
                        <label>
                            <input class="form-check-input" type="radio" name="payment_method" value="<?= e($code) ?>" <?= $paymentCode === $code ? 'checked' : '' ?>>
                            <span><?= e($pm['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?php if (isset($paymentOptions['bank_transfer'])): ?>
                        <p class="small text-secondary mb-0">Khi chọn chuyển khoản QR (VietQR), mã QR kèm số tiền và nội dung đơn hàng sẽ hiển thị ngay sau khi đặt.</p>
                    <?php endif; ?>
                </fieldset>
            </div>
            <aside class="surface totals-card">
                <h2>Đơn hàng của bạn</h2>
                <ul class="checkout-lines">
                    <?php foreach ($cartLines as $line): ?>
                        <li>
                            <span class="d-inline-flex align-items-center gap-2">
                                <img class="line-thumb" src="<?= e(catalogPhoto($line['image'] ?? null, 100)) ?>" alt="" width="36" height="36" loading="lazy">
                                <span><?= e($line['name'] . ' · ' . $line['display_name'] . ' × ' . $line['quantity']) ?></span>
                            </span>
                            <strong><?= money(Store\Models\Cart::amount($line)) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="total-line"><span>Tạm tính</span><strong><?= money($subtotal) ?></strong></div>
                <div class="total-line"><span>Phí giao</span><span><?= $quote ? money($quote['fee']) : 'Tính sau khi chọn địa chỉ' ?></span></div>
                <?php if ($quote && $quote['discount']): ?>
                    <div class="total-line"><span><?= e($quote['discount']['code']) ?></span><strong>−<?= money($quote['discount']['amount']) ?></strong></div>
                <?php endif; ?>
                <?php if ($quote): ?>
                    <div class="total-line grand-total"><span>Tổng phải trả</span><strong><?= money($quote['total']) ?></strong></div>
                    <p class="small mb-3">Giao đến <?= e($quote['address']['address_line'] . ', ' . $quote['address']['province']) ?> · <?= e($quote['payment']['name']) ?>.</p>
                    <?php if ($paymentCode === 'demo_qr'): ?>
                        <section class="text-center border rounded-4 p-3 mb-3 bg-white" id="qr-trial" data-amount="<?= (int) $quote['total'] ?>">
                            <strong class="text-success">MÔ PHỎNG · <?= money($quote['total']) ?></strong>
                            <p class="small">Xác nhận sẽ tạo đơn và giữ hàng trong kho. Không chuyển tiền thật.</p>
                            <button type="submit" name="action" value="quote" hidden>Tính lại</button>
                            <div data-trial-actions>
                                <div data-matrix></div>
                                <button type="button" class="btn btn-primary w-100 mb-2" data-ok>Xác nhận giả lập và đặt hàng</button>
                                <button type="button" class="btn btn-outline-primary w-100" data-fail>Giả lập thất bại</button>
                            </div>
                            <p role="status" class="mt-2 mb-1">Đang chờ mô phỏng</p>
                            <button type="button" class="btn btn-link" data-retry hidden>Thử lại</button>
                            <noscript>Bật JavaScript để chạy thử.</noscript>
                        </section>
                        <script defer src="<?= asset('js/qr-local.js') ?>"></script>
                        <script defer src="<?= asset('js/qr-order.js') ?>"></script>
                    <?php else: ?>
                    <button class="btn btn-primary w-100 mb-2" type="submit" name="action" value="place" data-place-order><?= $quote['payment']['code'] === 'bank_transfer' ? 'Đặt hàng & lấy mã QR' : 'Đặt hàng COD' ?> <?= icon('right',18) ?></button>
                    <?php endif; ?>
                <?php endif; ?>
                <button class="btn <?= $quote ? 'btn-outline-primary' : 'btn-primary' ?> w-100" type="submit" name="action" value="quote">Tính tổng tiền</button>
                <a class="continue-shopping" href="<?= route('cart') ?>">Quay lại giỏ hàng</a>
            </aside>
        </form>
    <?php endif; ?>
</div>

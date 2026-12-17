<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Giỏ hàng</h1>
    <?php if (!$cartLines): ?>
        <div class="empty-state"><?= icon('bag',38) ?><h2>Giỏ hàng đang trống</h2><p>Khám phá thiết bị cho buổi chơi tiếp theo.</p><a class="btn btn-primary" href="<?= route('catalog') ?>">Tiếp tục mua sắm <?= icon('right',18) ?></a></div>
    <?php else: ?>
        <div class="cart-layout" data-cart-page>
            <section class="surface cart-items" aria-label="Sản phẩm trong giỏ">
                <div class="cart-select-bar">
                    <label class="cart-select-all">
                        <input class="form-check-input" type="checkbox" data-cart-select-all <?= $readyCount > 0 && $selectedCount === $readyCount ? 'checked' : '' ?> <?= $readyCount === 0 ? 'disabled' : '' ?>>
                        <span>Chọn tất cả (<?= count($cartLines) ?> sản phẩm)</span>
                    </label>
                    <span class="cart-select-meta" data-cart-selected-summary>Đã chọn <?= $selectedCount ?>/<?= $readyCount ?></span>
                </div>
                <?php foreach ($cartLines as $line): ?>
                    <?php
                    $lineReady = Store\Models\Cart::ready([$line]);
                    $isSelected = $lineReady && in_array((int) $line['variant_id'], $selectedIds, true);
                    $lineAmount = Store\Models\Cart::amount($line);
                    ?>
                    <article class="cart-line<?= !$lineReady || $isSelected ? '' : ' is-unselected' ?>" data-cart-line data-amount="<?= $lineAmount ?>" data-unit-price="<?= (int) $line['price'] ?>">
                        <label class="cart-line-check" aria-label="Chọn <?= e($line['name']) ?>">
                            <input class="form-check-input" type="checkbox" form="cart-checkout-form" name="selected[]" value="<?= e($line['variant_id']) ?>" data-cart-select <?= $isSelected ? 'checked' : '' ?> <?= $lineReady ? '' : 'disabled' ?>>
                        </label>
                        <a class="cart-line-image" href="<?= e(route('product',['id'=>$line['slug']])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(catalogPhoto($line['image'])) ?>" alt="" width="92" height="92"></a>
                        <div class="cart-line-info">
                            <h2><a href="<?= e(route('product',['id'=>$line['slug']])) ?>"><?= e($line['name']) ?></a></h2>
                            <p><?= e($line['display_name']) ?></p>
                            <span><?= money((int) $line['price']) ?></span>
                            <?php if (!$line['sellable'] || !$line['stock']): ?><p class="text-danger">Hiện không khả dụng</p>
                            <?php elseif ($line['stock'] < $line['quantity']): ?><p class="text-danger">Còn <?= (int) $line['stock'] ?> sản phẩm</p><?php endif; ?>
                        </div>
                        <div class="cart-line-actions">
                            <?php if ($line['sellable'] && $line['stock']): ?>
                                <form class="d-flex flex-wrap gap-2 justify-content-end" method="post" action="<?= route('cart') ?>" data-cart-update-form>
                                    <?= csrfField() ?><input type="hidden" name="variant" value="<?= e($line['variant_id']) ?>">
                                    <div class="stepper" data-stepper>
                                        <button type="button" data-step="-1" aria-label="Giảm số lượng">−</button>
                                        <input type="number" name="quantity" min="1" max="<?= min(9999, (int) $line['stock']) ?>" value="<?= e($line['quantity']) ?>" data-confirmed-qty="<?= e($line['quantity']) ?>" aria-label="Số lượng" required>
                                        <button type="button" data-step="1" aria-label="Tăng số lượng">+</button>
                                    </div>
                                    <noscript><button type="submit" class="btn btn-outline-primary" name="action" value="update">Cập nhật</button></noscript>
                                </form>
                            <?php endif; ?>
                            <strong data-cart-line-amount><?= money($lineAmount) ?></strong>
                            <form method="post" action="<?= route('cart') ?>">
                                <?= csrfField() ?><input type="hidden" name="variant" value="<?= e($line['variant_id']) ?>">
                                <button type="submit" class="text-button" name="action" value="remove">Xóa</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
            <aside class="surface totals-card">
                <h2>Tóm tắt giỏ hàng</h2>
                <div class="total-line"><span>Sản phẩm đã chọn</span><strong data-cart-selected-count><?= $selectedCount ?> sản phẩm</strong></div>
                <div class="total-line grand-total"><span>Tạm tính</span><strong data-cart-subtotal><?= money($selectedSubtotal) ?></strong></div>
                <form id="cart-checkout-form" method="post" action="<?= route('cart') ?>">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-primary w-100" name="action" value="checkout" data-cart-checkout <?= $cartReady ? '' : 'disabled' ?>><?= $currentUser ? 'Thanh toán' : 'Đăng nhập để thanh toán' ?> <?= icon('right',18) ?></button>
                </form>
                <p class="text-danger small mt-2 mb-0" data-cart-empty-selection <?= $cartReady ? 'hidden' : '' ?>><?= $readyCount > 0 ? 'Chọn ít nhất một sản phẩm để thanh toán.' : 'Cập nhật số lượng hoặc xóa sản phẩm không khả dụng để tiếp tục.' ?></p>
                <a class="continue-shopping" href="<?= route('catalog') ?>">Tiếp tục mua sắm</a>
            </aside>
        </div>
    <?php endif; ?>
</div>

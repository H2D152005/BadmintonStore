<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Giỏ hàng</h1>
    <?php if (!$cartLines): ?>
        <div class="empty-state"><?= icon('bag',38) ?><h2>Giỏ hàng đang trống</h2><p>Khám phá thiết bị cho buổi chơi tiếp theo.</p><a class="btn btn-primary" href="<?= route('catalog') ?>">Tiếp tục mua sắm <?= icon('right',18) ?></a></div>
    <?php else: ?>
        <div class="cart-layout">
            <section class="surface cart-items" aria-label="Sản phẩm trong giỏ">
                <?php foreach ($cartLines as $line): ?>
                    <article class="cart-line">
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
                                <form class="d-flex flex-wrap gap-2 justify-content-end" method="post" action="<?= route('cart') ?>">
                                    <?= csrfField() ?><input type="hidden" name="variant" value="<?= e($line['variant_id']) ?>">
                                    <div class="stepper" data-stepper>
                                        <button type="button" data-step="-1" aria-label="Giảm số lượng">−</button>
                                        <input type="number" name="quantity" min="1" max="<?= min(9999, (int) $line['stock']) ?>" value="<?= e($line['quantity']) ?>" aria-label="Số lượng" required>
                                        <button type="button" data-step="1" aria-label="Tăng số lượng">+</button>
                                    </div>
                                    <button type="submit" class="btn btn-outline-primary" name="action" value="update">Cập nhật</button>
                                </form>
                            <?php endif; ?>
                            <strong><?= money(Store\Models\Cart::amount($line)) ?></strong>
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
                <div class="total-line grand-total"><span>Tạm tính</span><strong><?= money($subtotal) ?></strong></div>
                <?php if ($cartReady): ?>
                    <a class="btn btn-primary w-100" href="<?= route('checkout') ?>"><?= $currentUser ? 'Thanh toán' : 'Đăng nhập để thanh toán' ?> <?= icon('right',18) ?></a>
                <?php else: ?>
                    <p class="text-danger">Cập nhật số lượng hoặc xóa sản phẩm không khả dụng để tiếp tục.</p>
                <?php endif; ?>
                <a class="continue-shopping" href="<?= route('catalog') ?>">Tiếp tục mua sắm</a>
            </aside>
        </div>
    <?php endif; ?>
</div>

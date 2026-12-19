<?php
$primaryImage = $product['images'][0] ?? null;
$heroPhoto = catalogPhoto($primaryImage['file_path'] ?? null, 1000);
$heroZoomPhoto = catalogPhoto($primaryImage['file_path'] ?? null, 1400);
$heroAlt = $primaryImage['alt_text'] ?? $product['name'];
$inStock = array_filter($product['variants'], static fn (array $variant) => (int) $variant['stock'] > 0);
$minPrice = (int) min(array_column($product['variants'], 'price'));
$maxPrice = (int) max(array_column($product['variants'], 'price'));
?>
<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <div class="detail-grid">
        <div class="detail-gallery" data-detail-gallery>
            <button type="button" class="detail-image" data-bs-toggle="modal" data-bs-target="#product-image" aria-label="Mở ảnh sản phẩm">
                <img src="<?= e($heroPhoto) ?>" alt="<?= e($heroAlt) ?>" width="420" height="420" data-gallery-main>
                <span><?= icon('search',20) ?></span>
            </button>
            <?php if (count($product['images']) > 1): ?>
                <div class="gallery-thumbs-wrap">
                    <button type="button" class="gallery-nav" data-gallery-scroll="-1" aria-label="Ảnh trước">‹</button>
                    <div class="gallery-thumbs" role="group" aria-label="Ảnh thu nhỏ sản phẩm" data-gallery-thumbs>
                        <?php foreach ($product['images'] as $index => $image): ?>
                            <button type="button" class="gallery-thumb"
                                data-gallery-image="<?= e(catalogPhoto($image['file_path'], 1000)) ?>"
                                data-gallery-modal="<?= e(catalogPhoto($image['file_path'], 1400)) ?>"
                                data-gallery-alt="<?= e($image['alt_text'] ?? $product['name']) ?>"
                                data-variant-id="<?= (int) ($image['variant_id'] ?? 0) ?>"
                                data-color-name="<?= e($image['color_name'] ?? '') ?>"
                                aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                                <img src="<?= e(catalogPhoto($image['file_path'], 180)) ?>" alt="<?= e($image['alt_text'] ?? $product['name']) ?>" width="68" height="68" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="gallery-nav" data-gallery-scroll="1" aria-label="Ảnh tiếp theo">›</button>
                </div>
            <?php endif; ?>
            <div class="gallery-options flex-wrap" role="group" aria-label="Góc xem sản phẩm">
                <?php if (count($product['images']) > 1): ?>
                    <button type="button" data-gallery-overview class="filter-pill">Xem ảnh tổng hợp</button>
                <?php endif; ?>
                <button type="button" data-gallery-view="whole" class="filter-pill" aria-pressed="true">Toàn cảnh</button>
                <button type="button" data-gallery-view="close" class="filter-pill" aria-pressed="false">Phóng to</button>
            </div>
        </div>
        <section class="purchase-panel">
            <p class="product-meta"><?= e($product['brand']) ?> · <?= e($product['category_name']) ?></p>
            <h1><?= e($title) ?></h1>
            <div class="d-flex flex-wrap align-items-center gap-3 detail-meta">
                <span data-current-sku><?= count($product['variants']) === 1 ? e($product['variants'][0]['sku']) : 'Chọn phiên bản để xem SKU' ?></span>
                <span class="stock-tag<?= $inStock ? '' : ' out' ?>" data-stock-tag><?= $inStock ? 'Còn hàng' : 'Hết hàng' ?></span>
            </div>
            <div class="detail-price">
                <strong data-current-price><?= money($minPrice) ?><?= $maxPrice !== $minPrice ? ' – ' . money($maxPrice) : '' ?></strong>
                <?php $oldPrice = count($product['variants']) === 1 ? $product['variants'][0]['compare_at_price'] : null; ?>
                <del data-current-old <?= $oldPrice !== null ? '' : 'hidden' ?>><?= $oldPrice !== null ? money((int) $oldPrice) : '' ?></del>
            </div>
            <?php
            $colors = [];
            $sizes = [];
            foreach ($product['variants'] as $v) {
                $cName = trim((string) ($v['color_name'] ?? ''));
                $sName = trim((string) ($v['size_label'] ?? ''));
                if ($cName !== '' && !isset($colors[$cName])) {
                    $colors[$cName] = $v['color_hex'] ?: '#CBD5E1';
                }
                if ($sName !== '' && !isset($sizes[$sName])) {
                    $sizes[$sName] = $sName;
                }
            }
            $hasDynamicMatrix = ($colors !== [] || $sizes !== []);
            $sizeHeading = 'Kích thước / Quy cách';
            if ($sizes) {
                $joinedSizes = mb_strtolower(implode(' ', $sizes));
                if (str_contains($joinedSizes, 'lẻ') || str_contains($joinedSizes, 'combo') || str_contains($joinedSizes, 'túi') || str_contains($joinedSizes, 'hộp')) {
                    $sizeHeading = 'Quy cách';
                } elseif (preg_match('/\b(?:3u|4u|5u)\b/i', $joinedSizes)) {
                    $sizeHeading = 'Trọng lượng';
                } else {
                    $sizeHeading = 'Kích thước';
                }
            }
            $defaultVariant = null;
            foreach ($product['variants'] as $v) {
                if ((int) $v['stock'] > 0) {
                    $defaultVariant = $v;
                    break;
                }
            }
            $defaultVariant ??= $product['variants'][0];
            $variantsPayload = array_map(static fn (array $v): array => [
                'id' => (int) $v['id'],
                'sku' => $v['sku'],
                'display_name' => $v['display_name'],
                'color_name' => (string) ($v['color_name'] ?? ''),
                'color_hex' => (string) ($v['color_hex'] ?? ''),
                'size_label' => (string) ($v['size_label'] ?? ''),
                'price' => (int) $v['price'],
                'price_text' => money((int) $v['price']),
                'old_text' => $v['compare_at_price'] !== null ? money((int) $v['compare_at_price']) : '',
                'stock' => (int) $v['stock'],
            ], $product['variants']);
            $variantsJson = json_encode($variantsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
            <form method="post" action="<?= route('cart') ?>" data-purchase <?= $hasDynamicMatrix ? 'data-variant-matrix="' . e($variantsJson ?: '[]') . '"' : '' ?>>
                <?= csrfField() ?>
                <fieldset <?= $inStock ? '' : 'disabled' ?>>
                    <?php if ($hasDynamicMatrix): ?>
                        <input type="hidden" name="variant" value="<?= (int) $defaultVariant['id'] ?>" data-matrix-variant-id>
                        <?php if ($colors): ?>
                            <div class="variant-group">
                                <div class="variant-group-label">Màu sắc · <strong data-selected-color-label><?= e($defaultVariant['color_name'] ?? array_key_first($colors)) ?></strong></div>
                                <div class="color-swatch-list" role="radiogroup" aria-label="Chọn màu sắc">
                                    <?php foreach ($colors as $cName => $cHex): ?>
                                        <button type="button"
                                            class="color-swatch<?= ($defaultVariant['color_name'] ?? '') === $cName ? ' is-active' : '' ?>"
                                            data-color-option="<?= e($cName) ?>"
                                            aria-label="Màu <?= e($cName) ?>"
                                            aria-pressed="<?= ($defaultVariant['color_name'] ?? '') === $cName ? 'true' : 'false' ?>"
                                            title="<?= e($cName) ?>"
                                            style="--swatch-color: <?= e($cHex) ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($sizes): ?>
                            <div class="variant-group">
                                <div class="variant-group-label"><?= e($sizeHeading) ?></div>
                                <div class="variant-list" role="radiogroup" aria-label="<?= e($sizeHeading) ?>">
                                    <?php foreach ($sizes as $sLabel): ?>
                                        <button type="button"
                                            class="size-pill<?= ($defaultVariant['size_label'] ?? '') === $sLabel ? ' is-active' : '' ?>"
                                            data-size-option="<?= e($sLabel) ?>"
                                            aria-pressed="<?= ($defaultVariant['size_label'] ?? '') === $sLabel ? 'true' : 'false' ?>"><?= e($sLabel) ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <legend>Phiên bản</legend>
                        <div class="variant-list">
                            <?php foreach ($product['variants'] as $variant): ?>
                                <label class="variant-option">
                                    <input type="radio" class="btn-check" name="variant" value="<?= e((string) $variant['id']) ?>"
                                        data-stock="<?= (int) $variant['stock'] ?>" data-sku="<?= e($variant['sku']) ?>"
                                        data-price="<?= e(money((int) $variant['price'])) ?>" data-old="<?= $variant['compare_at_price'] !== null ? e(money((int) $variant['compare_at_price'])) : '' ?>"
                                        required <?= !(int) $variant['stock'] ? 'disabled' : '' ?>
                                        <?= count($product['variants']) === 1 && $inStock ? 'checked' : '' ?>>
                                    <span><?= e($variant['display_name']) ?><?= !(int) $variant['stock'] ? ' · Hết hàng' : '' ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <label class="quantity-label" for="product-quantity">Số lượng</label>
                    <div class="stepper" data-stepper>
                        <button type="button" data-step="-1" aria-label="Giảm số lượng">−</button>
                        <input id="product-quantity" name="quantity" type="number" min="1" max="1" value="1" required>
                        <button type="button" data-step="1" aria-label="Tăng số lượng">+</button>
                    </div>
                    <div class="purchase-actions">
                        <button type="submit" class="btn btn-outline-primary" name="action" value="add"><?= icon('bag',19) ?> Thêm vào giỏ</button>
                        <button type="submit" class="btn btn-primary" name="action" value="buy">Thêm &amp; thanh toán <?= icon('right',19) ?></button>
                    </div>
                </fieldset>
                <?php if (!$inStock): ?><p class="mt-3">Mẫu này đang hết hàng. <a href="<?= e(route('catalog',['cat'=>$product['category']])) ?>">Xem sản phẩm cùng danh mục</a></p><?php endif; ?>
            </form>
            <div class="detail-service"><?= icon('truck',21) ?> Phí giao hàng được tính theo địa chỉ nhận hàng.</div>
        </section>
    </div>
    <section class="detail-information">
        <div class="nav nav-tabs" role="tablist" aria-label="Thông tin sản phẩm">
            <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" role="tab" type="button" aria-controls="desc" aria-selected="true">Mô tả</button>
            <button class="nav-link" id="spec-tab" data-bs-toggle="tab" data-bs-target="#spec" role="tab" type="button" aria-controls="spec" aria-selected="false">Thông số</button>
            <button class="nav-link" id="delivery-tab" data-bs-toggle="tab" data-bs-target="#delivery" role="tab" type="button" aria-controls="delivery" aria-selected="false">Giao hàng</button>
        </div>
        <div class="tab-content">
            <div class="tab-pane show active" id="desc" role="tabpanel" aria-labelledby="desc-tab" tabindex="0">
                <h2><?= e($product['name']) ?></h2>
                <p><?= nl2br(e($product['description'] ?? $product['summary'] ?? 'Chưa có mô tả sản phẩm.')) ?></p>
            </div>
            <div class="tab-pane" id="spec" role="tabpanel" aria-labelledby="spec-tab" tabindex="0">
                <dl class="spec-list">
                    <dt>Thương hiệu</dt><dd><?= e($product['brand']) ?></dd>
                    <?php foreach ($product['specs'] as $name => $values): ?><dt><?= e($name) ?></dt><dd><?= e(implode(', ', $values)) ?></dd><?php endforeach; ?>
                </dl>
                <?php foreach ($product['variants'] as $variant): ?>
                    <?php if (!$variant['specs']) continue; ?>
                    <details class="mt-3">
                        <summary><?= e($variant['display_name']) ?> · <?= e($variant['sku']) ?></summary>
                        <dl class="spec-list mt-2">
                            <?php foreach ($variant['specs'] as $name => $values): ?><dt><?= e($name) ?></dt><dd><?= e(implode(', ', $values)) ?></dd><?php endforeach; ?>
                        </dl>
                    </details>
                <?php endforeach; ?>
            </div>
            <div class="tab-pane" id="delivery" role="tabpanel" aria-labelledby="delivery-tab" tabindex="0"><h2>Giao hàng và hỗ trợ</h2><p>Chọn địa chỉ và phương thức giao để xem phí. Xem <a href="<?= route('contact') ?>">trang liên hệ</a> để tìm thông tin hỗ trợ.</p></div>
        </div>
    </section>
    <?php require __DIR__ . '/partials/reviews.php'; ?>
    <?php if ($related): ?>
        <section class="related-products"><div class="section-head"><h2>Sản phẩm liên quan</h2></div><div class="product-grid"><?php foreach ($related as $item) { require __DIR__ . '/partials/card.php'; } ?></div></section>
    <?php endif; ?>
</div>
<div class="modal fade" id="product-image" tabindex="-1" aria-labelledby="product-image-title">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h6" id="product-image-title"><?= e($title) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div><img src="<?= e($heroZoomPhoto) ?>" alt="<?= e($heroAlt) ?>" width="420" height="420" class="w-100 h-auto" data-gallery-main></div></div>
</div>

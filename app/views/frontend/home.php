<div class="container home-top">
    <div class="home-campaign">
        <section class="hero home-hero" data-home-hero>
            <div class="hero-photo" aria-hidden="true"></div>
            <div class="hero-light" aria-hidden="true"></div>
            <div class="hero-content">
                <p class="hero-kicker"><span></span> BADMINTON STORE</p>
                <h1><span>Làm chủ</span><span><em>từng cú đánh.</em></span></h1>
                <p>Khám phá vợt, giày và phụ kiện phù hợp với lối chơi của bạn.</p>
                <div class="hero-actions">
                    <a class="btn btn-accent" href="<?= e(route('catalog',['cat'=>'vot'])) ?>">Khám phá vợt <?= icon('right',18) ?></a>
                    <a class="hero-secondary" href="#danh-muc">Xem danh mục <?= icon('right',17) ?></a>
                </div>
            </div>
        </section>
        <aside class="campaign-aside" aria-label="Giày và túi cầu lông">
            <a class="promo promo-shoe" href="<?= e(route('catalog',['cat'=>'giay'])) ?>"><img src="<?= photo('shoe') ?>" alt="" width="360" height="360"><span><strong>Giày<br>cầu lông</strong><span class="promo-arrow"><?= icon('right',18) ?></span></span></a>
            <a class="promo promo-kit" href="<?= e(route('catalog',['cat'=>'tui'])) ?>"><img src="<?= photo('bag') ?>" alt="" width="360" height="360"><span><strong>Túi &amp;<br>balo</strong><span class="promo-arrow"><?= icon('right',18) ?></span></span></a>
        </aside>
    </div>
    <div class="benefit-bar">
        <?php foreach ([
            ['truck','Giao hàng','Xem phí tại thanh toán'],
            ['shield','Thông số rõ ràng','Dễ chọn đúng thiết bị'],
            ['bag','Mua sắm thuận tiện','Đặt hàng theo nhu cầu'],
            ['headset','Hỗ trợ chọn vợt','Tìm theo lối chơi'],
        ] as [$symbol,$heading,$caption]): ?>
            <div><?= icon($symbol,25) ?><span><strong><?= e($heading) ?></strong><small><?= e($caption) ?></small></span></div>
        <?php endforeach; ?>
    </div>
</div>
<section class="container home-section" id="danh-muc">
    <div class="section-head"><h2>Danh mục nổi bật</h2><a href="<?= route('catalog') ?>">Xem danh mục <?= icon('right',17) ?></a></div>
    <div class="category-grid" data-reveal-group>
        <?php foreach ($categories as $key => [$name,$imagePath,$image]): ?>
            <a href="<?= e(route('catalog',['cat'=>$key])) ?>"><img src="<?= e($imagePath !== null || $image === null ? catalogPhoto($imagePath) : photo($image)) ?>" alt="" width="360" height="360" loading="lazy"><strong><?= e($name) ?></strong><?= icon('right',16) ?></a>
        <?php endforeach; ?>
    </div>
</section>
<section class="product-section">
    <div class="container">
        <div class="section-head"><h2>Sản phẩm nổi bật</h2><a href="<?= route('catalog') ?>">Xem tất cả <?= icon('right',17) ?></a></div>
        <?php if (!$products): ?><p class="surface">Chưa có sản phẩm đang bán.</p><?php else: ?>
        <div class="catalog-tabs" role="group" aria-label="Lọc sản phẩm nổi bật">
            <button type="button" class="filter-pill" data-home-filter="" aria-pressed="true">Tất cả</button>
            <?php foreach ($categories as $key => [$name]): ?><button type="button" class="filter-pill" data-home-filter="<?= e($key) ?>" aria-pressed="false"><?= e($name) ?></button><?php endforeach; ?>
        </div>
        <div class="product-grid" data-home-grid data-reveal-group>
            <?php foreach ($products as $item): ?>
                <div data-home-item="<?= e($item['category']) ?>"><?php require __DIR__ . '/partials/card.php'; ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<section class="container home-section">
    <div class="guide-banner"><div><h2>Chọn vợt theo lối chơi</h2><p>Tìm vợt theo trọng lượng, thương hiệu và phong cách chơi.</p></div><a class="btn btn-outline-primary" href="<?= e(route('catalog',['cat'=>'vot'])) ?>">So sánh các mẫu vợt <?= icon('right',17) ?></a></div>
</section>

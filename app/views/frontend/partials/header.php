<header class="store-header">
    <div class="store-utility">
        <div class="container d-flex justify-content-between align-items-center">
            <span>Chuyên trang thiết bị cầu lông</span>
            <div class="d-flex gap-4"><a href="<?= route('about') ?>">Về cửa hàng</a><a href="<?= route('contact') ?>">Hỗ trợ</a></div>
        </div>
    </div>
    <div class="container header-main">
        <button type="button" class="icon-button mobile-menu" data-bs-toggle="offcanvas" data-bs-target="#mobile-nav" aria-controls="mobile-nav" aria-label="Mở menu"><?= icon('menu') ?></button>
        <?php require __DIR__ . '/brand.php'; ?>
        <form class="search-form" action="./" method="get" role="search">
            <input type="hidden" name="page" value="search">
            <input class="form-control" type="search" name="q" list="product-suggestions" placeholder="Tìm vợt, giày, phụ kiện…" aria-label="Tìm sản phẩm" value="<?= e($page === 'search' ? param('q') : '') ?>" maxlength="80" required>
            <datalist id="product-suggestions">
                <?php foreach ($products as $suggestion): ?><option value="<?= e($suggestion['name']) ?>"></option><?php endforeach; ?>
            </datalist>
            <button type="button" class="search-image-btn" data-bs-toggle="modal" data-bs-target="#image-search-modal" aria-label="Tìm kiếm bằng hình ảnh" title="Tìm kiếm bằng hình ảnh"><?= icon('camera', 20) ?></button>
            <button type="submit" aria-label="Tìm kiếm"><?= icon('search', 20) ?></button>
        </form>
        <div class="header-actions">
            <a href="<?= route($canAdmin ? 'admin' : ($currentUser ? 'account' : 'login')) ?>" class="header-link account-link" aria-label="Tài khoản"><?= icon('user') ?><span>Tài khoản</span></a>
            <a href="<?= route('cart') ?>" class="header-link cart-link" aria-label="Giỏ hàng, <?= $cartCount ?> sản phẩm"><?= icon('bag') ?><span>Giỏ hàng</span><b><?= $cartCount ?></b></a>
        </div>
    </div>
    <nav class="desktop-nav" aria-label="Điều hướng cửa hàng">
        <div class="container nav-inner">
            <button type="button" class="catalog-toggle" aria-expanded="false" aria-controls="mega-menu" data-mega-toggle><?= icon('menu', 18) ?> Danh mục sản phẩm <?= icon('down', 14) ?></button>
            <?php foreach (array_slice($categories, 0, 5, true) as $key => [$name]): ?>
                <a class="<?= param('cat') === $key ? 'nav-active' : '' ?>" href="<?= e(route('catalog', ['cat'=>$key])) ?>"><?= e($name) ?></a>
            <?php endforeach; ?>
            <a class="<?= $page === 'news' ? 'nav-active' : '' ?>" href="<?= route('news') ?>">Tin tức</a>
            <a class="<?= $page === 'about' ? 'nav-active' : '' ?>" href="<?= route('about') ?>">Giới thiệu</a>
            <a class="deals-link" href="<?= e(route('catalog', ['sale'=>1])) ?>">Ưu đãi <?= icon('right', 16) ?></a>
            <div id="mega-menu" class="mega-menu" hidden>
                <?php foreach ($categories as $menuSlug => [$menuLabel]): ?>
                    <section>
                        <h2><a href="<?= e(route('catalog',['cat'=>$menuSlug])) ?>"><?= e($menuLabel) ?></a></h2>
                        <?php foreach (array_slice($menuBrands[$menuSlug] ?? [], 0, 10, true) as $maker => $makerName): ?>
                            <a href="<?= e(route('catalog',['cat'=>$menuSlug,'brand'=>[$maker]])) ?>"><?= e($menuLabel.' '.$makerName) ?></a>
                        <?php endforeach; ?>
                        <a class="more" href="<?= e(route('catalog',['cat'=>$menuSlug])) ?>">Xem thêm<span class="visually-hidden"> <?= e($menuLabel) ?></span></a>
                    </section>
                <?php endforeach; ?>
                <div class="catalog-shortcuts">
                    <a href="<?= route('catalog') ?>">Tất cả sản phẩm</a>
                    <?php if (isset($categories['vot'])): ?>
                        <span>Chọn vợt theo lối chơi</span>
                        <?php foreach (['attack'=>'Tấn công','all_round'=>'Toàn diện','defense'=>'Phòng thủ'] as $code => $label): ?>
                            <a href="<?= e(route('catalog',['cat'=>'vot','attr_playing_style'=>[$code]])) ?>"><?= e($label) ?></a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobile-nav" aria-labelledby="mobile-nav-title">
    <div class="offcanvas-header"><h2 class="offcanvas-title h5" id="mobile-nav-title">Danh mục sản phẩm</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button></div>
    <nav class="offcanvas-body mobile-links" aria-label="Điều hướng mobile">
        <a href="<?= route('catalog') ?>">Tất cả sản phẩm</a>
        <?php foreach ($categories as $key => [$name]): ?>
            <a href="<?= e(route('catalog',['cat'=>$key])) ?>"><?= e($name) ?> <?= icon('right',16) ?></a>
        <?php endforeach; ?>
        <a href="<?= route('news') ?>">Tin tức</a>
        <a href="<?= route('about') ?>">Giới thiệu</a>
        <a href="<?= route('account') ?>">Tài khoản</a><a href="<?= route('contact') ?>">Liên hệ</a>
    </nav>
</div>
<div class="modal fade" id="image-search-modal" tabindex="-1" aria-labelledby="image-search-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="image-search-title">Tìm kiếm bằng hình ảnh</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form method="post" action="<?= route('image-search') ?>" enctype="multipart/form-data" class="p-3" data-image-search-form>
                <?= csrfField() ?>
                <p class="small text-secondary mb-2">Tải ảnh vợt, giày, áo hoặc phụ kiện (JPEG, PNG, WebP, tối đa 5 MB). AI sẽ nhận diện và tìm sản phẩm tương ứng.</p>
                <div class="mb-3">
                    <label class="form-label" for="image-search-file">Chọn hình ảnh</label>
                    <input class="form-control" id="image-search-file" type="file" name="image" accept="image/jpeg,image/png,image/webp" required data-image-search-input>
                </div>
                <div class="image-search-preview mb-3" data-image-search-preview hidden>
                    <img src="" alt="Xem trước ảnh tìm kiếm">
                </div>
                <button type="submit" class="btn btn-primary w-100" data-image-search-submit>Nhận diện &amp; tìm sản phẩm</button>
            </form>
        </div>
    </div>
</div>

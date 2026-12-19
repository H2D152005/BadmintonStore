<footer class="site-footer">
    <div class="container footer-grid">
        <div><?php require __DIR__ . '/brand.php'; ?><p>Vợt, giày và phụ kiện cho hành trình cầu lông của bạn.</p></div>
        <div><h2>Khám phá</h2><a href="<?= e(route('catalog',['cat'=>'vot'])) ?>">Vợt cầu lông</a><a href="<?= e(route('catalog',['cat'=>'giay'])) ?>">Giày cầu lông</a><a href="<?= route('catalog') ?>">Tất cả sản phẩm</a></div>
        <div><h2>Hỗ trợ</h2><a href="<?= route('contact') ?>">Liên hệ</a><a href="<?= e(route('account',['tab'=>'orders'])) ?>">Theo dõi đơn hàng</a><a href="<?= route('cart') ?>">Giỏ hàng</a></div>
        <div><h2>Cửa hàng</h2><a href="<?= route('about') ?>">Giới thiệu</a><a href="<?= route('news') ?>">Tin tức</a><a href="<?= route('login') ?>">Đăng nhập</a><a href="<?= route('register') ?>">Đăng ký</a></div>
    </div>
    <div class="container footer-bottom"><small>© <?= date('Y') ?> Badminton Store</small><small>Giao diện thử nghiệm</small></div>
</footer>

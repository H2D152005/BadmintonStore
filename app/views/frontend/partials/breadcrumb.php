<nav class="crumb" aria-label="Bạn đang ở">
    <a href="<?= route() ?>">Trang chủ</a><span aria-hidden="true">/</span>
    <?php if ($product): ?>
        <a href="<?= e(route('catalog',['cat'=>$product['category']])) ?>"><?= e($categories[$product['category']][0]) ?></a><span aria-hidden="true">/</span>
    <?php endif; ?>
    <span aria-current="page"><?= e($title) ?></span>
</nav>

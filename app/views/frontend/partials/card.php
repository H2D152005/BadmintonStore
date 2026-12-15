<?php $productUrl = e(route('product', ['id'=>$item['id']])); ?>
<article class="product-card">
    <a href="<?= $productUrl ?>" class="card-photo" tabindex="-1" aria-hidden="true">
        <img src="<?= e(catalogPhoto($item['image'])) ?>" alt="" width="360" height="360" loading="lazy">
        <?php if ($item['old'] > $item['price']): ?><span class="sale-tag">−<?= (int)round((1 - $item['price']/$item['old'])*100) ?>%</span><?php endif; ?>
        <?php if ($item['label'] !== ''): ?><span class="product-tag"><?= e($item['label']) ?></span><?php endif; ?>
    </a>
    <div class="product-body">
        <div class="product-meta"><?= e($item['brand']) ?><?php if ($item['weight']): ?> <span>· <?= e($item['weight']) ?></span><?php endif; ?></div>
        <h3><a href="<?= $productUrl ?>"><?= e($item['name']) ?></a></h3>
        <div class="price-row"><strong class="<?= $item['old'] ? 'sale-price' : '' ?>"><?= money((int) $item['price']) ?><?php if ($item['price_max'] > $item['price']): ?> – <?= money((int) $item['price_max']) ?><?php endif; ?></strong><?php if ($item['old']): ?><del><?= money((int) $item['old']) ?></del><?php endif; ?></div>
        <a class="card-action" href="<?= $productUrl ?>" tabindex="-1" aria-label="<?= e('Xem '.$item['name']) ?>"><?= icon('right', 18) ?></a>
    </div>
</article>

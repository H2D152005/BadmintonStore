<aside class="offcanvas-lg offcanvas-start filters" tabindex="-1" id="catalog-filters" aria-labelledby="filter-heading">
    <div class="filter-heading"><h2 id="filter-heading"><?= icon('filter',20) ?> Bộ lọc</h2><button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#catalog-filters" aria-label="Đóng bộ lọc"></button></div>
    <form class="filter-form" method="get" action="./" data-filter-form>
        <input type="hidden" name="page" value="<?= e($page) ?>">
        <?php foreach ($baseQuery as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
        <div class="filter-group category-filter">
            <h3>Danh mục</h3>
            <a class="<?= $category === '' ? 'current-category' : '' ?>" href="<?= route('catalog') ?>">Tất cả</a>
            <?php foreach ($categories as $key => [$name]): ?>
                <a class="<?= $category === $key ? 'current-category' : '' ?>" href="<?= e(route($page === 'image-search' ? 'catalog' : $page, $page === 'image-search' ? ['cat'=>$key] : array_replace($baseQuery,['cat'=>$key]))) ?>"><?= e($name) ?></a>
            <?php endforeach; ?>
        </div>
        <?php foreach ($filterGroups as $key => [$heading,$options]): ?>
            <details class="filter-group" <?= in_array($key,['brand','price','weight'],true) || $selected[$key] ? 'open' : '' ?>>
                <summary><?= e($heading) ?> <?= icon('down',15) ?></summary>
                <?php foreach ($options as $value => $option): ?>
                    <label class="filter-check"><input class="form-check-input" type="checkbox" name="<?= e($key) ?>[]" value="<?= e($value) ?>" <?= in_array((string) $value,$selected[$key],true) ? 'checked' : '' ?>> <?= e($option) ?></label>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
            <?php foreach ($rangeGroups as $key => [$heading, $unit, $min, $max]): ?>
            <details class="filter-group" <?= $min !== null || $max !== null ? 'open' : '' ?>>
                <summary><?= e($heading . ($unit ? ' (' . $unit . ')' : '')) ?> <?= icon('down',15) ?></summary>
                <label class="form-label" for="<?= e($key) ?>-min">Từ</label>
                <input class="form-control mb-2" type="number" step="0.001" id="<?= e($key) ?>-min" name="<?= e($key) ?>_min" value="<?= e($min ?? '') ?>">
                <label class="form-label" for="<?= e($key) ?>-max">Đến</label>
                <input class="form-control" type="number" step="0.001" id="<?= e($key) ?>-max" name="<?= e($key) ?>_max" value="<?= e($max ?? '') ?>">
            </details>
        <?php endforeach; ?>
        <div class="filter-submit"><button class="btn btn-primary w-100" type="submit">Áp dụng bộ lọc</button></div>
    </form>
</aside>

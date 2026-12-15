<div class="container page-space catalog-page">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1><?= e($title) ?></h1>
    <?php if ($category === 'vot' && empty($imageSearch)): ?><p class="page-intro">Tìm cây vợt phù hợp theo trọng lượng, tầm giá và lối chơi.</p><?php endif; ?>
    <?php if ($page === 'image-search'): ?>
        <div class="surface mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <?php if (!empty($imageSearch)): ?>
                    <strong>Nhận diện từ ảnh:</strong> <?= e($imageSearch['summary']) ?>
                    <?php if (!empty($imageSearch['related']) && $resultCount > 0): ?>
                        <div class="small text-secondary mt-1">Đang hiển thị các sản phẩm cùng nhóm nhận diện được từ ảnh.</div>
                    <?php endif; ?>
                    <?php if (!empty($imageSearch['keywords'])): ?>
                        <div class="small text-secondary mt-1">Từ khóa: <?= e(implode(', ', $imageSearch['keywords'])) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <span>Tải lên hình ảnh sản phẩm cầu lông để tìm mẫu tương tự trong cửa hàng.</span>
                <?php endif; ?>
            </div>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#image-search-modal"><?= icon('camera', 18) ?> Chọn ảnh khác</button>
        </div>
    <?php endif; ?>
    <div class="catalog-layout">
        <?php require __DIR__ . '/partials/filters.php'; ?>
        <section class="catalog-results" aria-label="Kết quả sản phẩm">
            <div class="result-toolbar">
                <span><strong><?= $resultCount ?></strong> sản phẩm</span>
                <button type="button" class="btn btn-outline-primary filter-open" data-bs-toggle="offcanvas" data-bs-target="#catalog-filters" aria-controls="catalog-filters"><?= icon('filter',18) ?> Bộ lọc<?= (array_filter($selected) || $rangeQuery) ? ' ('.(array_sum(array_map('count',$selected)) + count($rangeQuery)).')' : '' ?></button>
                <form action="./" method="get" class="sort-form" data-auto-sort>
                    <?php foreach ($filteredQuery as $key => $value): ?>
                        <?php if ($key === 'sort') continue; ?>
                        <?php foreach ((array)$value as $entry): ?><input type="hidden" name="<?= e($key . (is_array($value) ? '[]' : '')) ?>" value="<?= e($entry) ?>"><?php endforeach; ?>
                    <?php endforeach; ?>
                    <input type="hidden" name="page" value="<?= e($page) ?>">
                    <label for="sort" class="sort-label">Sắp xếp</label>
                    <select class="form-select" id="sort" name="sort">
                        <?php foreach ([''=>'Mặc định','new'=>'Mới nhất','asc'=>'Giá thấp đến cao','desc'=>'Giá cao đến thấp'] as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn-outline-primary">Sắp xếp</button></noscript>
                </form>
            </div>
            <?php if (array_filter($selected) || $rangeQuery): ?>
                <div class="active-filters">
                    <?php foreach ($selected as $key => $choices): foreach ($choices as $choice):
                        $reduced = $filteredQuery;
                        $reduced[$key] = array_values(array_diff($choices, [$choice]));
                    ?>
                        <a class="filter-pill" href="<?= e(route($page,$reduced)) ?>" aria-label="<?= e('Bỏ lọc '.$filterGroups[$key][1][$choice]) ?>"><?= e($filterGroups[$key][1][$choice]) ?> <?= icon('close',14) ?></a>
                    <?php endforeach; endforeach; ?>
                    <?php foreach ($rangeGroups as $key => [$label, $unit, $min, $max]): ?>
                        <?php if ($min === null && $max === null) continue; ?>
                        <?php $withoutRange = array_diff_key($filteredQuery, [$key.'_min'=>true, $key.'_max'=>true]); ?>
                        <a class="filter-pill" href="<?= e(route($page, $withoutRange)) ?>">
                            <?= e($label . ' ' . ($min ?? '…') . ' – ' . ($max ?? '…') . ' ' . ($unit ?? '')) ?> <?= icon('close',14) ?>
                        </a>
                    <?php endforeach; ?>
                    <a class="plain-link"  href="<?= e(route($page,$baseQuery)) ?>">Xóa bộ lọc</a>
                </div>
            <?php endif; ?>
            <?php if (!$visible): ?>
                <div class="empty-state"><?= icon('search',35) ?><h2>Không tìm thấy sản phẩm</h2><p>Thử đổi từ khóa hoặc bỏ bớt bộ lọc.</p><a class="btn btn-primary" href="<?= route('catalog') ?>">Xem tất cả sản phẩm</a></div>
            <?php else: ?>
                <div class="product-grid catalog-grid">
                    <?php foreach ($visible as $item) { require __DIR__ . '/partials/card.php'; } ?>
                </div>
                <?php if ($lastPage > 1): ?>
                    <nav class="catalog-pagination" aria-label="Trang kết quả">
                        <?php $pageNumbers = array_unique([1, ...range(max(1, $currentPage - 2), min($lastPage, $currentPage + 2)), $lastPage]); ?>
                        <?php $previous = 0; foreach ($pageNumbers as $number): ?>
                            <?php if ($number > $previous + 1): ?><span class="align-self-center">…</span><?php endif; $previous = $number; ?>
                            <a class="btn <?= $number === $currentPage ? 'btn-primary' : 'btn-outline-primary' ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?> href="<?= e(route($page,$filteredQuery + ['p'=>$number])) ?>"><?= $number ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

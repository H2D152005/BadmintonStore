<link rel="stylesheet" href="<?= e(asset('css/datahub.css')) ?>">
<div id="hub" data-sheets="<?= e(json_encode($hubSheets,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>" data-quick-stock="<?= $hubCanQuickStock ? '1' : '0' ?>">
<?= csrfField() ?>
<?php if (!$hubHasImportsTable): ?>
    <p class="alert alert-warning" role="alert">Cơ sở dữ liệu chưa có bảng <code>data_imports</code>. Hãy chạy file migration <code>database/migrations/007_data_imports.sql</code> trước khi xác nhận nhập dữ liệu.</p>
<?php endif; ?>
<div class="hub-grid">
<section class="admin-panel">
    <div class="hub-top">
        <h2>Nhập dữ liệu Excel</h2>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($hubCanQuickStock): ?>
                <button type="button" data-op="quick-template">↓ Tải mẫu nhập kho nhanh</button>
            <?php endif; ?>
            <button type="button" data-op="template">↓ Tải mẫu nhiều sheet</button>
        </div>
    </div>
    <p>Hỗ trợ <strong>nhập kho nhanh 2 cột (SKU, Số lượng)</strong> trên 1 sheet bất kỳ, hoặc file nhiều sheet theo mẫu đầy đủ.</p>
    <div class="hub-drop">
        <strong id="hub-file">Kéo thả tệp Excel vào đây</strong>
        <small>.xlsx · Tối đa 3 MB và 1.000 dòng mỗi phiếu</small>
        <input hidden type="file" accept=".xlsx" id="hub-input">
        <button type="button" data-op="choose">Chọn tệp</button>
    </div>
    <?php if ($hubCanQuickStock): ?>
        <div class="mb-3">
            <label for="hub-warehouse">Kho nhập hàng (cho nhập kho nhanh 2 cột)</label>
            <?php if (count($hubWarehouses) === 1): ?>
                <input type="hidden" id="hub-warehouse" value="<?= (int) $hubWarehouses[0]['id'] ?>">
                <div class="hub-warehouse-auto">Tự động chọn kho: <strong><?= e($hubWarehouses[0]['name'] . ' (' . $hubWarehouses[0]['code'] . ')') ?></strong></div>
            <?php elseif (count($hubWarehouses) > 1): ?>
                <select id="hub-warehouse" class="form-select">
                    <?php foreach ($hubWarehouses as $wh): ?>
                        <option value="<?= (int) $wh['id'] ?>"><?= e($wh['name'] . ' (' . $wh['code'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <p class="text-danger small mb-0">Chưa có kho đang hoạt động trong hệ thống.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <label for="hub-ref">Mã phiếu duy nhất (tự động tạo nếu để trống khi nhập kho nhanh)</label>
    <div class="hub-top"><input id="hub-ref" placeholder="VD: NK-2026-001 (hoặc để trống)" maxlength="48" autocomplete="off"><button type="button" class="solid" data-op="preview">Xem trước</button></div>
    <p class="mt-3 mb-0">Nhập kho nhanh mặc định cộng thêm số lượng vào tồn kho hiện tại và giữ nguyên lượng đang giữ.</p>
</section>
<section class="admin-panel">
    <div class="hub-top"><h2>Xuất dữ liệu</h2><button type="button" data-op="all">Chọn tất cả</button></div>
    <p>Mỗi mục được chọn sẽ nằm trên một sheet riêng.</p>
    <div class="hub-options">
    <?php foreach($hubSheets as $key=>$sheet): ?>
    <label><input type="checkbox" value="<?= e($key) ?>" <?= $key==='SanPham'?'checked':'' ?>> <?= e($key==='TonKho'?'Mẫu nhập theo kho':$sheet['title']) ?></label>
    <?php endforeach; ?>
    </div>
    <button type="button" class="solid w-100 mt-3" data-op="export">↓ Xuất Excel</button>
</section>
</div>
<p role="status" id="hub-note"></p>
<section class="admin-panel" id="hub-review" hidden>
    <div class="hub-top"><h2 id="hub-result"></h2><button type="button" data-op="errors">Tải lỗi Excel</button></div>
    <div class="hub-scroll"><table><thead></thead><tbody></tbody></table></div>
    <div class="hub-top mt-3"><button type="button" data-op="reset">Hủy</button><button type="button" class="solid" data-op="commit">Xác nhận ghi dữ liệu</button></div>
</section>
<section class="admin-panel"><h2>Phiếu gần đây của bạn</h2>
<?php if(!$hubHistory): ?><p>Chưa có phiếu nào được ghi.</p><?php else: ?>
<div class="hub-scroll"><table><thead><tr><th>Mã phiếu</th><th>Thời gian</th><th>Sheet / Loại</th><th>Số dòng</th></tr></thead>
<tbody><?php foreach($hubHistory as $r): ?><tr><td><?= e($r['ref']) ?></td><td><?= e(storeDate($r['created_at'])) ?></td><td><?= e($r['sheets']) ?></td><td><?= (int)$r['row_count'] ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
</div>
<script defer src="<?= e(asset('vendor/exceljs.min.js')) ?>"></script>
<script defer src="<?= e(asset('js/datahub.js')) ?>"></script>

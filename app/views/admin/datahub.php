<link rel="stylesheet" href="<?= e(asset('css/datahub.css')) ?>">
<div id="hub" data-sheets="<?= e(json_encode($hubSheets,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>">
<?= csrfField() ?>
<div class="hub-grid">
<section class="admin-panel">
    <div class="hub-top"><h2>Nhập nhiều sheet</h2><button data-op="template">↓ Tải mẫu Excel</button></div>
    <p>Điền các sheet cần dùng trong file mẫu. Giữ nguyên tên sheet và tiêu đề cột.</p>
    <div class="hub-drop">
        <strong id="hub-file">Kéo thả tệp Excel vào đây</strong>
        <small>.xlsx · Tối đa 3 MB và 1.000 dòng mỗi phiếu</small>
        <input hidden type="file" accept=".xlsx" id="hub-input">
        <button data-op="choose">Chọn tệp</button>
    </div>
    <label for="hub-ref">Mã phiếu duy nhất</label>
    <div class="hub-top"><input id="hub-ref" placeholder="VD: NHAP-2026-001" maxlength="48" autocomplete="off"><button class="solid" data-op="preview">Xem trước</button></div>
    <p class="mt-3 mb-0">Chỉ nhập các dòng mới. Giá, tồn kho và vận đơn có thể thay đổi dữ liệu đang có.</p>
</section>
<section class="admin-panel">
    <div class="hub-top"><h2>Xuất dữ liệu</h2><button data-op="all">Chọn tất cả</button></div>
    <p>Mỗi mục được chọn sẽ nằm trên một sheet riêng.</p>
    <div class="hub-options">
    <?php foreach($hubSheets as $key=>$sheet): ?>
    <label><input type="checkbox" value="<?= e($key) ?>" <?= $key==='SanPham'?'checked':'' ?>> <?= e($key==='TonKho'?'Mẫu nhập theo kho':$sheet['title']) ?></label>
    <?php endforeach; ?>
    </div>
    <button class="solid w-100 mt-3" data-op="export">↓ Xuất Excel</button>
</section>
</div>
<p role="status" id="hub-note"></p>
<section class="admin-panel" id="hub-review" hidden>
    <div class="hub-top"><h2 id="hub-result"></h2><button data-op="errors">Tải lỗi Excel</button></div>
    <div class="hub-scroll"><table><thead><tr><th>Sheet</th><th>Dòng</th><th>Mã / Đối tượng</th><th>Kết quả dự kiến</th></tr></thead><tbody></tbody></table></div>
    <div class="hub-top mt-3"><button data-op="reset">Hủy</button><button class="solid" data-op="commit">Xác nhận ghi dữ liệu</button></div>
</section>
<section class="admin-panel"><h2>Phiếu gần đây của bạn</h2>
<?php if(!$hubHistory): ?><p>Chưa có phiếu nào được ghi.</p><?php else: ?>
<div class="hub-scroll"><table><thead><tr><th>Mã phiếu</th><th>Thời gian</th><th>Sheet</th><th>Số dòng</th></tr></thead>
<tbody><?php foreach($hubHistory as $r): ?><tr><td><?= e($r['ref']) ?></td><td><?= e(storeDate($r['created_at'])) ?></td><td><?= e($r['sheets']) ?></td><td><?= (int)$r['row_count'] ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
</div>
<script defer src="<?= e(asset('vendor/exceljs.min.js')) ?>"></script>
<script defer src="<?= e(asset('js/datahub.js')) ?>"></script>

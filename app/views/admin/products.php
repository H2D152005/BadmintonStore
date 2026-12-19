<?php
$statusLabels=['draft'=>'Bản nháp','active'=>'Đang bán','archived'=>'Đã lưu trữ'];
$listQuery = array_filter(['p'=>$page>1?$page:null,'q'=>$query!==''?$query:null], static fn($v)=>$v!==null);
$autoOpen = $id > 0 || param('create') === '1' || isset($adminError);
$modalTitle = $id ? ('Chỉnh sửa: ' . ($record['name'] ?? 'Sản phẩm')) : 'Thêm sản phẩm';
?>
<section class="admin-panel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="m-0">Danh sách sản phẩm</h2>
        <?php adminAddButton('products', $id, '+ Thêm sản phẩm'); ?>
    </div>
    <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="products">
        <?php adminField('Tìm tên hoặc SKU','q',$query,'search',[],false); ?><button class="btn btn-primary">Tìm</button>
    </form>
    <?php adminTable(['Sản phẩm','Danh mục','Thương hiệu','Giá từ','Trạng thái','Thao tác'],array_map(static fn($r)=>[
        $r['name'],$r['category'],$r['brand'],$r['price']===null?'—':money((int)$r['price']),$statusLabels[$r['status']],
        static function () use ($r,$listQuery): void { ?>
            <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= adminUrl('products',['id'=>$r['id']] + $listQuery) ?>">Sửa</a>
                <?php if ($r['status']!=='archived'): adminStart('archive',(int)$r['id'],false,'Xóa sản phẩm khỏi danh mục đang bán? Lịch sử đơn hàng được giữ lại.'); ?>
                    <button class="btn btn-outline-danger">Xóa</button></form><?php endif; ?></div>
        <?php },
    ],array_slice($records,0,30))); adminPager('products',$page,count($records)>30,['q'=>$query]); ?>
</section>
<?php adminModalStart($modalTitle, $autoOpen, 'modal-xl', adminUrl('products', $listQuery), $adminError ?? ''); ?>
<section class="admin-panel">
    <h2><?= $id?'Thông tin sản phẩm':'Thông tin sản phẩm mới' ?></h2>
    <?php adminStart('save',$id); ?>
    <div class="admin-fields">
        <?php adminField('Tên sản phẩm','name',$record['name']??''); adminField('Slug','slug',$record['slug']??'');
        adminField('Danh mục','category_id',$record['category_id']??'','select',$categories);
        adminField('Thương hiệu','brand_id',$record['brand_id']??'','select',$brands);
        adminField('Trạng thái','status',$record['status']??'draft','select',$statusLabels);
        adminField('Nổi bật','featured',isset($record['featured_at']),'checkbox');
        adminField('Tóm tắt','summary',$record['summary']??'','textarea',[],false);
        adminField('Mô tả','description',$record['description']??'','textarea',[],false); ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary">Lưu sản phẩm</button>
        <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('products', ['create'=>1] + $listQuery) ?>">+ Thêm sản phẩm mới</a><?php endif; ?>
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Đóng</button>
    </div>
    </form>
</section>
<?php if ($id): ?>
    <?php $attrs=$productAttrs; $skuId=0; require __DIR__.'/product-attrs.php'; ?>
    <section class="admin-panel">
        <h2>Phiên bản và giá</h2>
        <?php adminTable(['SKU','Màu sắc','Kích thước / Quy cách','Giá bán','Giá gốc','Tồn kho','Trạng thái',''],array_map(static fn($r)=>[
            $r['sku'],
            static function () use ($r): void {
                if (!empty($r['color_name'])): ?>
                    <span class="d-inline-flex align-items-center gap-2">
                        <?php if (!empty($r['color_hex'])): ?><span class="admin-color-dot" style="background:<?= e($r['color_hex']) ?>"></span><?php endif; ?>
                        <span><?= e($r['color_name']) ?></span>
                    </span>
                <?php else: ?>—<?php endif;
            },
            $r['size_label'] ?? $r['display_name'],
            money((int)$r['price']),
            $r['compare_at_price']===null?'—':money((int)$r['compare_at_price']),
            (int)($r['stock'] ?? 0) . ' (thực ' . (int)($r['on_hand'] ?? 0) . ')',
            $r['is_active']?'Đang bán':'Ẩn',
            static function () use ($r,$id,$listQuery): void { ?><a href="<?= adminUrl('products',['id'=>$id,'sub'=>$r['id']] + $listQuery) ?>#sku">Sửa SKU</a><?php },
        ],$variants)); ?>
        <h3 class="h6 mt-3" id="sku"><?= $sub?'Sửa SKU':'Thêm SKU' ?></h3>
        <?php adminStart('sku',$id); ?><input type="hidden" name="sku_id" value="<?= $sub ?>">
        <div class="admin-fields">
            <?php adminField('SKU','sku',$variant['sku']??''); ?>
            <?php adminField('Tên màu sắc (tùy chọn)','color_name',$variant['color_name']??'','text',[],false); ?>
            <label class="admin-field">
                <span>Mã màu HEX (tùy chọn)</span>
                <div class="d-flex align-items-center gap-2">
                    <input class="form-control form-control-color" type="color" value="<?= e($variant['color_hex'] ?? '#1C624E') ?>" data-color-picker aria-label="Chọn màu">
                    <input class="form-control" type="text" name="color_hex" value="<?= e($variant['color_hex'] ?? '') ?>" maxlength="7" placeholder="#F7A8C4" data-color-hex>
                </div>
            </label>
            <?php adminField('Kích thước / Quy cách (tùy chọn)','size_label',$variant['size_label']??'','text',[],false); ?>
            <?php adminField('Tên phiên bản (tự tạo nếu để trống)','display_name',$variant['display_name']??'','text',[],false); ?>
            <?php adminField('Mã phiên bản (tự tạo nếu để trống)','option_key',$variant['option_key']??'','text',[],false); ?>
            <?php adminField('Giá bán hiện tại (₫)','price',$variant['price']??'','number'); ?>
            <?php adminField('Giá gốc nếu giảm (₫)','compare_at_price',$variant['compare_at_price']??'','number',[],false); ?>
            <?php adminField('Tồn kho thực (tùy chọn)','stock_on_hand',isset($variant['on_hand'])?(string)(int)$variant['on_hand']:'','number',[],false); ?>
            <?php adminField('Khối lượng giao (g)','shipping_weight_g',$variant['shipping_weight_g']??'','number',[],false); ?>
            <?php adminField('Thứ tự','sort_order',$variant['sort_order']??0,'number'); ?>
            <?php adminField('Đang bán','is_active',$variant['is_active']??1,'checkbox'); ?>
        </div>
        <button class="btn btn-primary">Lưu SKU</button> <?php if ($sub): ?><a class="btn btn-outline-primary" href="<?= adminUrl('products',['id'=>$id] + $listQuery) ?>#sku">Thêm SKU</a><?php endif; ?>
        </form>
    </section>
    <?php if ($sub && $variantAttrs['rows']): $attrs=$variantAttrs; $skuId=$sub; require __DIR__.'/product-attrs.php'; endif; ?>
    <?php $variantLabels = array_column($variants, 'sku', 'id'); ?>
    <section class="admin-panel" data-admin-images-panel data-product-id="<?= (int) $id ?>" data-csrf="<?= e(Store\Helpers\Session::csrf()) ?>">
        <h2>Ảnh sản phẩm</h2>
        <div class="table-responsive">
            <table class="table admin-table" data-admin-images-table>
                <thead><tr><th scope="col">Ảnh</th><th scope="col">Phiên bản</th><th scope="col">Thứ tự</th><th scope="col">Thao tác</th></tr></thead>
                <tbody>
                <?php if (!$images): ?>
                    <tr data-admin-images-empty><td colspan="4" class="text-secondary py-4">Chưa có ảnh nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($images as $image): ?>
                        <tr data-image-row="<?= (int) $image['id'] ?>">
                            <td><img class="admin-thumb" src="<?= e(catalogPhoto($image['file_path'], 180)) ?>" alt="<?= e($image['alt_text'] ?? 'Ảnh sản phẩm') ?>"></td>
                            <td><?php
                                if ($image['variant_id'] !== null) {
                                    echo e($variantLabels[(int) $image['variant_id']] ?? ('#' . $image['variant_id']));
                                } elseif (!empty($image['color_name'])) {
                                    echo e('Màu: ' . $image['color_name']);
                                } else {
                                    echo 'Tất cả';
                                }
                            ?></td>
                            <td>
                                <form method="post" class="d-flex align-items-center gap-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="image-order">
                                    <input type="hidden" name="id" value="<?= (int) $id ?>">
                                    <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
                                    <input class="form-control admin-sort-input" type="number" name="sort_order" min="0" max="65535" value="<?= (int) $image['sort_order'] ?>" aria-label="Thứ tự">
                                    <button class="btn btn-outline-primary btn-sm" type="submit">Lưu</button>
                                </form>
                            </td>
                            <td>
                                <?php adminStart('remove-image',$id,false,'Xóa ảnh này khỏi sản phẩm?'); ?>
                                    <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm">Xóa ảnh</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            <form method="post" enctype="multipart/form-data" data-admin-upload-form>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <div class="admin-fields">
                    <label class="admin-field">
                        <span>Chọn ảnh từ máy (JPEG, PNG, WebP · tối đa 4 MB/ảnh · chọn nhiều ảnh)</span>
                        <input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp" multiple data-admin-upload-files>
                    </label>
                    <?php adminField('Hoặc URL ảnh (https://... hoặc assets/images/...)','image_url','','text',[],false);
                    adminField('Văn bản thay thế','alt_text','','text',[],false);
                    if (!empty($productColors)) {
                        adminField('Gắn theo màu sắc (dùng chung mọi size)','color_name','','select',[''=>'Không gắn riêng màu']+$productColors,false);
                    }
                    adminField('Hoặc gắn riêng cho SKU','variant_id','','select',[''=>'Tất cả']+$variantLabels,false);
                    adminField('Thứ tự bắt đầu','sort_order',count($images),'number'); ?>
                </div>
                <div class="admin-upload-previews mb-3" data-admin-upload-previews hidden></div>
                <div class="alert mb-3" data-admin-upload-status hidden role="status"></div>
                <button class="btn btn-primary" type="submit" data-admin-upload-submit>Thêm ảnh</button>
            </form>
        </div>
        <details class="mt-4 border-top pt-3" data-bulk-color-images data-endpoint="<?= adminUrl('datahub') ?>" data-csrf="<?= e(Store\Helpers\Session::csrf()) ?>" data-only-slug="<?= e($record['slug'] ?? '') ?>" data-product-id="<?= (int) $id ?>">
            <summary class="fw-semibold" style="cursor:pointer">+ Nhập ảnh hàng loạt theo màu sắc (Excel / ZIP)</summary>
            <div class="mt-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="small text-secondary">Chỉ nhận ảnh thuộc sản phẩm <strong><?= e($record['slug'] ?? '') ?></strong>.</span>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bi-template>↓ Tải Excel mẫu theo màu</button>
                </div>
                <div class="border rounded-3 p-3 text-center bg-light mb-3" data-bi-drop>
                    <strong class="d-block mb-1" data-bi-files-label>Kéo thả file AnhTheoMau.xlsx và/hoặc file .zip vào đây</strong>
                    <small class="text-secondary d-block mb-2">PNG, JPG, WebP · Tối đa 4 MB/ảnh</small>
                    <input hidden type="file" accept=".xlsx" data-bi-excel-input>
                    <input hidden type="file" accept=".zip" data-bi-zip-input>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bi-choose-excel>Chọn file Excel</button>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bi-choose-zip>Chọn file ZIP</button>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                    <label class="admin-field m-0"><span>Khi màu đã có ảnh</span>
                        <select class="form-select" data-bi-dup-mode>
                            <option value="skip">Bỏ qua ảnh đã tồn tại</option>
                            <option value="replace">Cập nhật (ghi đè) ảnh cũ</option>
                        </select>
                    </label>
                    <button type="button" class="btn btn-outline-primary" data-bi-preview>Xem trước</button>
                </div>
                <div class="alert mb-3" data-bi-status hidden role="status"></div>
                <p class="small fw-semibold mb-2" data-bi-stats hidden></p>
                <div data-bi-progress hidden class="mb-3">
                    <div class="progress" style="height:10px"><div class="progress-bar bg-success" data-bi-progress-bar style="width:0%"></div></div>
                    <small data-bi-progress-text></small>
                </div>
                <div data-bi-review hidden>
                    <div class="d-flex justify-content-between align-items-center mb-2"><strong>Danh sách xem trước</strong><button type="button" class="btn btn-outline-danger btn-sm" data-bi-errors hidden>Tải danh sách lỗi</button></div>
                    <div class="table-responsive"><table class="table admin-table"><thead><tr><th>Ảnh</th><th>Sản phẩm</th><th>Slug</th><th>Màu sắc</th><th>Tên file</th><th>SKU áp dụng</th><th>Trạng thái</th></tr></thead><tbody></tbody></table></div>
                    <div class="d-flex justify-content-end mt-2"><button type="button" class="btn btn-primary" data-bi-commit disabled>Xác nhận nhập ảnh</button></div>
                </div>
            </div>
        </details>
        <script defer src="<?= e(asset('vendor/exceljs.min.js')) ?>"></script>
        <script defer src="<?= e(asset('vendor/jszip.min.js')) ?>"></script>
        <script defer src="<?= e(asset('js/bulk-images.js')) ?>"></script>
    </section>
<?php endif; ?>
<?php adminModalEnd(); ?>

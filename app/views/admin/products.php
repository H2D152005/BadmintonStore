<?php $statusLabels=['draft'=>'Bản nháp','active'=>'Đang bán','archived'=>'Đã lưu trữ']; ?>
<section class="admin-panel">
    <h2><?= $id?'Thông tin sản phẩm':'Thêm sản phẩm' ?></h2>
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
    <button class="btn btn-primary">Lưu sản phẩm</button> <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('products') ?>">Thêm sản phẩm</a><?php endif; ?>
    </form>
</section>
<?php if ($id): ?>
    <?php if ($productAttrs['rows']): $attrs=$productAttrs; $skuId=0; require __DIR__.'/product-attrs.php'; endif; ?>
    <section class="admin-panel">
        <h2>Phiên bản và giá</h2>
        <?php adminTable(['SKU','Phiên bản','Giá bán','Giá gốc','Trạng thái',''],array_map(static fn($r)=>[
            $r['sku'],$r['display_name'],money((int)$r['price']),$r['compare_at_price']===null?'—':money((int)$r['compare_at_price']),$r['is_active']?'Đang bán':'Ẩn',
            static function () use ($r,$id): void { ?><a href="<?= adminUrl('products',['id'=>$id,'sub'=>$r['id']]) ?>#sku">Sửa SKU</a><?php },
        ],$variants)); ?>
        <h3 class="h6 mt-3" id="sku"><?= $sub?'Sửa SKU':'Thêm SKU' ?></h3>
        <?php adminStart('sku',$id); ?><input type="hidden" name="sku_id" value="<?= $sub ?>">
        <div class="admin-fields">
            <?php adminField('SKU','sku',$variant['sku']??''); adminField('Mã phiên bản','option_key',$variant['option_key']??'');
            adminField('Tên phiên bản','display_name',$variant['display_name']??'');
            adminField('Giá bán hiện tại (₫)','price',$variant['price']??'','number');
            adminField('Giá gốc nếu giảm (₫)','compare_at_price',$variant['compare_at_price']??'','number',[],false);
            adminField('Khối lượng giao (g)','shipping_weight_g',$variant['shipping_weight_g']??'','number',[],false);
            adminField('Thứ tự','sort_order',$variant['sort_order']??0,'number');
            adminField('Đang bán','is_active',$variant['is_active']??1,'checkbox'); ?>
        </div>
        <button class="btn btn-primary">Lưu SKU</button> <?php if ($sub): ?><a class="btn btn-outline-primary" href="<?= adminUrl('products',['id'=>$id]) ?>#sku">Thêm SKU</a><?php endif; ?>
        </form>
    </section>
    <?php if ($sub && $variantAttrs['rows']): $attrs=$variantAttrs; $skuId=$sub; require __DIR__.'/product-attrs.php'; endif; ?>
    <section class="admin-panel"><h2>Ảnh sản phẩm</h2>
        <?php adminTable(['Ảnh','Phiên bản','Thứ tự',''],array_map(static fn($image)=>[
            static function () use ($image): void { ?><img class="admin-thumb" src="<?= e(catalogPhoto($image['file_path'])) ?>" alt="<?= e($image['alt_text']??'Ảnh sản phẩm') ?>"><?php },
            $image['variant_id']??'Tất cả',$image['sort_order'],
            static function () use ($id,$image): void { adminStart('remove-image',$id,false,'Xóa ảnh này khỏi sản phẩm?'); ?>
                <input type="hidden" name="image_id" value="<?= e($image['id']) ?>"><button class="btn btn-outline-danger">Xóa ảnh</button></form><?php },
        ],$images)); ?>
        <div class="mt-3"><?php adminStart('upload',$id,true); ?>
            <div class="admin-fields"><?php adminField('Ảnh (JPEG, PNG, WebP, tối đa 5 MB)','image','','file');
            adminField('Văn bản thay thế','alt_text','','text',[],false);
            adminField('Phiên bản','variant_id','','select',[''=>'Tất cả']+array_column($variants,'sku','id'),false);
            adminField('Thứ tự','sort_order',0,'number'); ?></div>
            <button class="btn btn-primary">Tải ảnh lên</button></form>
        </div>
    </section>
<?php endif; ?>
<section class="admin-panel"><h2>Danh sách sản phẩm</h2>
    <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="products">
        <?php adminField('Tìm tên hoặc SKU','q',$query,'search',[],false); ?><button class="btn btn-primary">Tìm</button>
    </form>
    <?php adminTable(['Sản phẩm','Danh mục','Thương hiệu','Giá từ','Trạng thái','Thao tác'],array_map(static fn($r)=>[
        $r['name'],$r['category'],$r['brand'],$r['price']===null?'—':money((int)$r['price']),$statusLabels[$r['status']],
        static function () use ($r): void { ?>
            <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= adminUrl('products',['id'=>$r['id']]) ?>">Sửa</a>
                <?php if ($r['status']!=='archived'): adminStart('archive',(int)$r['id'],false,'Xóa sản phẩm khỏi danh mục đang bán? Lịch sử đơn hàng được giữ lại.'); ?>
                    <button class="btn btn-outline-danger">Xóa</button></form><?php endif; ?></div>
        <?php },
    ],array_slice($records,0,30))); adminPager('products',$page,count($records)>30,['q'=>$query]); ?>
</section>

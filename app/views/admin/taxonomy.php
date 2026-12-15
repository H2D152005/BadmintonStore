<?php $category=$section==='categories'; ?>
<section class="admin-panel">
    <h2><?= $id?'Chỉnh sửa':'Thêm' ?> <?= $category?'danh mục':'thương hiệu' ?></h2>
    <?php adminStart('save',$id); ?>
    <div class="admin-fields">
        <?php adminField('Tên','name',$record['name']??''); adminField('Slug','slug',$record['slug']??'');
        adminField('Hiển thị','is_active',$record['is_active']??1,'checkbox');
        if ($category) {
            unset($parents[$id]);
            adminField('Danh mục cha','parent_id',$record['parent_id']??'','select',[''=>'Danh mục gốc']+$parents,false);
            adminField('Thứ tự','sort_order',$record['sort_order']??0,'number');
            adminField('Mô tả','description',$record['description']??'','textarea',[],false);
            adminField('Thuộc tính áp dụng','attributes',$assigned,'multi',$attributeChoices,false);
        } ?>
    </div>
    <button class="btn btn-primary" type="submit">Lưu</button> <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl($section) ?>">Thêm mục mới</a><?php endif; ?>
    </form>
</section>
<section class="admin-panel"><h2>Danh sách</h2>
    <?php adminTable(['Tên','Slug','Hiển thị','Thao tác'],array_map(static fn($r)=>[$r['name'],$r['slug'],$r['is_active']?'Đang hiện':'Đã ẩn',
        static function () use ($r,$section): void { ?>
            <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= adminUrl($section,['id'=>$r['id']]) ?>">Sửa</a>
            <?php if ($r['is_active']): adminStart('archive',(int)$r['id'],false,'Ẩn mục này khỏi cửa hàng?'); ?><button class="btn btn-outline-danger">Ẩn</button></form><?php endif; ?></div>
        <?php }],$records)); ?>
</section>

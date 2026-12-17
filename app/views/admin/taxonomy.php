<?php
$category = $section==='categories';
$autoOpen = $id > 0 || param('create') === '1' || isset($adminError);
$modalTitle = ($id ? 'Chỉnh sửa ' : 'Thêm ') . ($category ? 'danh mục' : 'thương hiệu');
?>
<section class="admin-panel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="m-0">Danh sách <?= $category?'danh mục':'thương hiệu' ?></h2>
        <?php adminAddButton($section, $id, '+ Thêm ' . ($category?'danh mục':'thương hiệu')); ?>
    </div>
    <?php adminTable(['Tên','Slug','Hiển thị','Thao tác'],array_map(static fn($r)=>[$r['name'],$r['slug'],$r['is_active']?'Đang hiện':'Đã ẩn',
        static function () use ($r,$section): void { ?>
            <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= adminUrl($section,['id'=>$r['id']]) ?>">Sửa</a>
            <?php if ($r['is_active']): adminStart('archive',(int)$r['id'],false,'Ẩn mục này khỏi cửa hàng?'); ?><button class="btn btn-outline-danger">Ẩn</button></form><?php endif; ?></div>
        <?php }],$records)); ?>
</section>
<?php adminModalStart($modalTitle, $autoOpen, 'modal-lg', adminUrl($section), $adminError ?? ''); ?>
<section class="admin-panel">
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
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit">Lưu</button>
        <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl($section, ['create'=>1]) ?>">+ Thêm mục mới</a><?php endif; ?>
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Đóng</button>
    </div>
    </form>
</section>
<?php adminModalEnd(); ?>

<?php
$autoOpen = $id > 0 || param('create') === '1' || isset($adminError);
$modalTitle = $id ? ('Sửa thuộc tính: ' . ($record['name'] ?? '')) : 'Thêm thuộc tính';
?>
<section class="admin-panel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="m-0">Thuộc tính đã cấu hình</h2>
        <?php adminAddButton('attributes', $id, '+ Thêm thuộc tính'); ?>
    </div>
    <?php adminTable(['Tên','Mã','Cấp','Kiểu',''],array_map(static fn($r)=>[$r['name'],$r['code'],$r['scope']==='product'?'Sản phẩm':'SKU',$r['value_type'],
        static function () use ($r): void { ?><a class="btn btn-outline-primary" href="<?= adminUrl('attributes',['id'=>$r['id']]) ?>">Sửa</a><?php }],$records)); ?>
    <p class="text-secondary small mt-3 mb-0">Gán thuộc tính trong danh mục, rồi nhập giá trị trên sản phẩm hoặc SKU.</p>
</section>
<?php adminModalStart($modalTitle, $autoOpen, 'modal-lg', adminUrl('attributes'), $adminError ?? ''); ?>
<section class="admin-panel"><h2><?= $id?'Định nghĩa thuộc tính':'Thêm định nghĩa' ?></h2>
    <?php adminStart('save',$id); ?>
    <div class="admin-fields">
        <?php adminField('Tên','name',$record['name']??'');
        if (!$id) {
            adminField('Mã thuộc tính','code');
            adminField('Kiểu','value_type','choice','select',['choice'=>'Một lựa chọn','multi_choice'=>'Nhiều lựa chọn','number'=>'Số','text'=>'Văn bản']);
            adminField('Cấp','scope','product','select',['product'=>'Sản phẩm','variant'=>'SKU']);
        } else { ?><input type="hidden" name="code" value="<?= e($record['code']) ?>"><?php }
        adminField('Đơn vị (cho kiểu số)','unit',$record['unit']??'','text',[],false); ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary">Lưu</button>
        <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('attributes', ['create'=>1]) ?>">+ Thêm thuộc tính mới</a><?php endif; ?>
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Đóng</button>
    </div>
    </form>
</section>
<?php if ($id && in_array($record['value_type'],['choice','multi_choice'],true)): ?>
    <section class="admin-panel"><h2>Lựa chọn</h2>
        <?php adminTable(['Mã','Nhãn','Thứ tự',''],array_map(static fn($r)=>[$r['code'],$r['label'],$r['sort_order'],
            static function () use ($r,$id): void { ?><a href="<?= adminUrl('attributes',['id'=>$id,'sub'=>$r['id']]) ?>">Sửa</a><?php }],$options)); ?>
        <div class="mt-3"><?php adminStart('option',$id); ?><input type="hidden" name="option_id" value="<?= $sub ?>">
            <div class="admin-fields"><?php adminField('Mã lựa chọn','code',$option['code']??''); adminField('Nhãn','label',$option['label']??''); adminField('Thứ tự','sort_order',$option['sort_order']??0,'number'); ?></div>
            <button class="btn btn-primary"><?= $sub?'Lưu lựa chọn':'Thêm lựa chọn' ?></button></form>
        </div>
    </section>
<?php endif; ?>
<?php adminModalEnd(); ?>

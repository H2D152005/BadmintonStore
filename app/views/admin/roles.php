<?php
$autoOpen = $id > 0 || param('create') === '1' || isset($adminError);
$modalTitle = $id ? ('Chi tiết vai trò: ' . ($record['name'] ?? '')) : 'Thêm vai trò';
?>
<section class="admin-panel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="m-0">Vai trò hiện có</h2>
        <?php adminAddButton('roles', $id, '+ Thêm vai trò'); ?>
    </div>
    <?php adminTable(['Vai trò',''],array_map(static fn($key,$name)=>[$name,
        static function () use ($key): void { ?><a class="btn btn-outline-primary" href="<?= adminUrl('roles',['id'=>$key]) ?>">Chi tiết</a><?php }],array_keys($records),array_values($records))); ?>
</section>
<?php adminModalStart($modalTitle, $autoOpen, 'modal-lg', adminUrl('roles'), $adminError ?? ''); ?>
<section class="admin-panel">
    <?php if ($id && in_array($record['code'],['administrator','customer'],true)): ?>
        <p><?= e($record['name']) ?> · Vai trò hệ thống</p>
        <ul><?php foreach ($assigned as $permission): ?><li><?= e($permissions[$permission]) ?></li><?php endforeach; ?></ul>
    <?php else: ?>
        <?php adminStart('save',$id); ?>
        <div class="admin-fields"><?php adminField('Tên','name',$record['name']??''); if (!$id) adminField('Mã vai trò','code');
        adminField('Quyền','permissions',$assigned,'multi',$permissions,false); ?></div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary">Lưu vai trò</button>
            <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('roles', ['create'=>1]) ?>">+ Thêm vai trò</a><?php endif; ?>
            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Đóng</button>
        </div>
        </form>
    <?php endif; ?>
</section>
<?php adminModalEnd(); ?>

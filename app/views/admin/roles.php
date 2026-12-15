<section class="admin-panel"><h2><?= $id?'Chi tiết vai trò':'Thêm vai trò' ?></h2>
    <?php if ($id && in_array($record['code'],['administrator','customer'],true)): ?>
        <p><?= e($record['name']) ?> · Vai trò hệ thống</p>
        <ul><?php foreach ($assigned as $permission): ?><li><?= e($permissions[$permission]) ?></li><?php endforeach; ?></ul>
    <?php else: ?>
        <?php adminStart('save',$id); ?>
        <div class="admin-fields"><?php adminField('Tên','name',$record['name']??''); if (!$id) adminField('Mã vai trò','code');
        adminField('Quyền','permissions',$assigned,'multi',$permissions,false); ?></div>
        <button class="btn btn-primary">Lưu vai trò</button></form>
    <?php endif; ?>
    <?php if ($id): ?><a class="btn btn-outline-primary mt-2" href="<?= adminUrl('roles') ?>">Thêm vai trò</a><?php endif; ?>
</section>
<section class="admin-panel"><h2>Vai trò hiện có</h2>
    <?php adminTable(['Vai trò',''],array_map(static fn($key,$name)=>[$name,
        static function () use ($key): void { ?><a href="<?= adminUrl('roles',['id'=>$key]) ?>">Chi tiết</a><?php }],array_keys($records),array_values($records))); ?>
</section>

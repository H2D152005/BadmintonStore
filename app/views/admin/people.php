<?php $customer=$section==='customers'; $user=$detail['user']??[]; ?>
<?php if ($user || !$customer): ?>
    <section class="admin-panel">
        <h2><?= $user ? e($user['display_name']) : 'Thêm người dùng' ?></h2>
        <?php if ($user): ?>
            <p><?= e($user['email']) ?> · <?= e($user['phone']??'Chưa có số điện thoại') ?> · <?= $user['status']==='active'?'Đang hoạt động':'Đã khóa' ?></p>
            <?php if ($customer): adminTable(['Người nhận','Điện thoại','Địa chỉ'],array_map(static fn($a)=>[$a['recipient_name'],$a['phone'],
                implode(', ',array_filter([$a['address_line'],$a['ward'],$a['district'],$a['province']]))],$detail['addresses'])); endif; ?>
            <?php if ($access->allows('users.roles.manage') && (int)$user['id']!==(int)$currentUser['id']):
                adminStart('status',(int)$user['id'],false,$user['status']==='active'?'Khóa tài khoản này?':'Mở khóa tài khoản này?'); ?>
                <input type="hidden" name="status" value="<?= $user['status']==='active'?'disabled':'active' ?>">
                <button class="btn btn-outline-danger mt-2"><?= $user['status']==='active'?'Khóa tài khoản':'Mở khóa tài khoản' ?></button></form>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$customer && (!$user || (int)$user['id']!==(int)$currentUser['id'])): ?>
            <div class="mt-3">
                <?php adminStart('save',$id); ?><div class="admin-fields">
                    <?php if (!$id) { adminField('Tên hiển thị','display_name'); adminField('Email','email','','email'); adminField('Mật khẩu','password','','password'); }
                    adminField('Vai trò','roles',$detail['assigned']??[],'multi',$roles); ?>
                </div><button class="btn btn-primary"><?= $id?'Lưu vai trò':'Tạo người dùng' ?></button>
                <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('users') ?>">Thêm người dùng</a><?php endif; ?></form>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="admin-panel"><h2><?= $customer?'Danh sách khách hàng':'Danh sách người dùng' ?></h2>
    <form method="get" class="d-flex gap-2 align-items-end flex-wrap mb-3">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="<?= e($section) ?>">
        <?php adminField('Tìm tên hoặc email','q',$query,'search',[],false); ?><button class="btn btn-primary">Tìm</button>
    </form>
    <?php adminTable(['Tên','Email','Vai trò','Trạng thái','Ngày tham gia',''],array_map(static fn($r)=>[
        $r['display_name'],$r['email'],$r['roles']??'—',$r['status']==='active'?'Hoạt động':'Đã khóa',storeDate($r['created_at']),
        static function () use ($r,$section): void { ?><a href="<?= adminUrl($section,['id'=>$r['id']]) ?>">Chi tiết</a><?php },
    ],array_slice($records,0,30))); adminPager($section,$page,count($records)>30,['q'=>$query]); ?>
</section>

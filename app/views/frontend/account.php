<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <h1>Tài khoản khách hàng</h1>
    <?php if ($formError !== ''): ?><p class="alert alert-danger" role="alert"><?= e($formError) ?></p><?php endif; ?>
    <div class="account-layout" data-account>
        <div class="surface account-nav nav nav-pills" role="tablist" aria-label="Tài khoản">
            <?php foreach (['profile'=>'Hồ sơ', 'addresses'=>'Địa chỉ', 'orders'=>'Đơn hàng', 'account-password'=>'Đổi mật khẩu'] as $key => $label): ?>
                <button type="button" class="nav-link<?= $tab === $key ? ' active' : '' ?>" data-bs-toggle="pill" data-bs-target="#<?= e($key) ?>" id="<?= e($key) ?>-tab" role="tab" aria-controls="<?= e($key) ?>" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"><?= e($label) ?></button>
            <?php endforeach; ?>
            <?php if ($canAdmin): ?><a class="account-signin" href="<?= route('admin') ?>">Quản trị</a><?php endif; ?>
            <form action="<?= route('logout') ?>" method="post"><?= csrfField() ?><button class="btn btn-outline-primary" type="submit">Đăng xuất</button></form>
        </div>
        <div class="surface tab-content account-panel">
            <section class="tab-pane<?= $tab === 'profile' ? ' show active' : '' ?>" id="profile" role="tabpanel" aria-labelledby="profile-tab" tabindex="0">
                <h2>Hồ sơ</h2>
                <form method="post" action="<?= route('account') ?>" class="stack-form">
                    <?= csrfField() ?><input type="hidden" name="action" value="profile-save">
                    <div><label class="form-label" for="profile-name">Tên hiển thị</label><input class="form-control" id="profile-name" name="display_name" value="<?= e($profile['display_name']) ?>" maxlength="120" autocomplete="name" required></div>
                    <div><label class="form-label" for="profile-email">Email</label><input type="email" class="form-control" id="profile-email" name="email" value="<?= e($profile['email']) ?>" maxlength="254" autocomplete="email" required></div>
                    <div><label class="form-label" for="profile-phone">Điện thoại</label><input type="tel" class="form-control" id="profile-phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" maxlength="25" autocomplete="tel"></div>
                    <div><label class="form-label" for="profile-current">Mật khẩu hiện tại <span class="fw-normal">(khi đổi email)</span></label><input type="password" class="form-control" id="profile-current" name="current" autocomplete="current-password"></div>
                    <button class="btn btn-primary" type="submit">Lưu hồ sơ</button>
                </form>
            </section>
            <section class="tab-pane<?= $tab === 'addresses' ? ' show active' : '' ?>" id="addresses" role="tabpanel" aria-labelledby="addresses-tab" tabindex="0">
                <?php require __DIR__ . '/partials/addresses.php'; ?>
            </section>
            <section class="tab-pane<?= $tab === 'orders' ? ' show active' : '' ?>" id="orders" role="tabpanel" aria-labelledby="orders-tab" tabindex="0">
                <?php require __DIR__ . '/partials/order-list.php'; ?>
            </section>
            <section class="tab-pane<?= $tab === 'account-password' ? ' show active' : '' ?>" id="account-password" role="tabpanel" aria-labelledby="account-password-tab" tabindex="0">
                <h2>Đổi mật khẩu</h2>
                <form method="post" action="<?= route('account') ?>" class="stack-form">
                    <?= csrfField() ?><input type="hidden" name="action" value="password-change">
                    <div><label class="form-label" for="current-password">Mật khẩu hiện tại</label><input class="form-control" id="current-password" name="current" type="password" autocomplete="current-password" required></div>
                    <div><label class="form-label" for="new-password">Mật khẩu mới</label><input class="form-control" id="new-password" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
                    <div><label class="form-label" for="confirm-password">Nhập lại mật khẩu mới</label><input class="form-control" id="confirm-password" name="confirm" type="password" autocomplete="new-password" required minlength="8"></div>
                    <button class="btn btn-primary" type="submit">Đổi mật khẩu</button>
                </form>
            </section>
        </div>
    </div>
</div>

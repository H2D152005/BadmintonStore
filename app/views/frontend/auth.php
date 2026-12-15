<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <section class="surface auth-card">
        <h1><?= e($title) ?></h1>
        <?php if ($page === 'forgot'): ?>
            <p>Chức năng gửi email đặt lại mật khẩu sẽ được triển khai ở giai đoạn sau.</p>
        <?php else: ?>
            <?php if ($formError !== ''): ?><p class="alert alert-danger" role="alert"><?= e($formError) ?></p><?php endif; ?>
            <form method="post" action="<?= e(route($page, $next !== 'account' ? ['next'=>$next] : [])) ?>">
                <?= csrfField() ?>
                <?php if ($page === 'register'): ?>
                    <div class="mb-3"><label class="form-label" for="auth-name">Họ và tên</label><input class="form-control" id="auth-name" name="name" value="<?= e($inputName) ?>" autocomplete="name" required maxlength="120"></div>
                <?php endif; ?>
                <div class="mb-3"><label class="form-label" for="auth-email">Email</label><input class="form-control" id="auth-email" name="email" type="email" value="<?= e($inputEmail) ?>" autocomplete="email" required maxlength="254"></div>
                <div class="mb-3"><label class="form-label" for="auth-password">Mật khẩu</label><div class="password-entry"><input class="form-control" id="auth-password" name="password" type="password" autocomplete="<?= $page === 'register' ? 'new-password' : 'current-password' ?>" required <?= $page === 'register' ? 'minlength="8"' : '' ?>><button type="button" class="text-button" data-password-toggle="auth-password" aria-pressed="false">Hiện</button></div></div>
                <?php if ($page === 'register'): ?>
                    <div class="mb-3"><label class="form-label" for="auth-confirm">Nhập lại mật khẩu</label><input class="form-control" id="auth-confirm" name="confirm" type="password" autocomplete="new-password" minlength="8" required></div>
                <?php endif; ?>
                <button class="btn btn-primary w-100" type="submit"><?= e($title) ?></button>
            </form>
        <?php endif; ?>
        <div class="auth-links">
            <?php if ($page === 'login'): ?>Chưa có tài khoản? <a href="<?= e(route('register', in_array($next, ['checkout','orders'], true) ? ['next'=>$next] : [])) ?>">Đăng ký</a>
            <?php else: ?><a href="<?= e(route('login', in_array($next ?? '', ['checkout','orders'], true) ? ['next'=>$next] : [])) ?>">Về trang đăng nhập</a><?php endif; ?>
        </div>
    </section>
</div>

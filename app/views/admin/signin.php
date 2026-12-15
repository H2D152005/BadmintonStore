<div class="login-card">
  <div class="login-content">
    <header class="login-heading">
      <div><a href="<?= route() ?>" class="store-mark"><?= icon('shuttle',22) ?> BADMINTON STORE</a>
      <h1>Đăng nhập</h1><p>Trang quản trị cửa hàng</p></div>
      <button class="theme-toggle login-theme-toggle" type="button" aria-label="Đổi giao diện">
        <span class="theme-icon-frame" aria-hidden="true">
          <img class="theme-icon theme-icon-sun" src="<?= asset('soft/images/icons/sun.svg') ?>" alt="">
          <img class="theme-icon theme-icon-moon" src="<?= asset('soft/images/icons/moon.svg') ?>" alt="">
        </span>
      </button>
    </header>
    <?php if ($previewCard): ?>
      <div class="login-form">
        <div class="form-field"><label>Email</label><div class="form-control"></div></div>
        <div class="form-field"><label>Mật khẩu</label><div class="form-control">••••••••</div></div>
        <div class="btn btn-primary">Đăng nhập</div>
      </div>
    <?php else: ?>
      <form class="login-form" method="post" action="<?= e(route('login',['next'=>'admin'])) ?>">
        <?= csrfField() ?>
        <?php if ($formError!==''): ?><p class="alert alert-danger" role="alert"><?= e($formError) ?></p><?php endif; ?>
        <div class="form-field"><label for="auth-email">Email</label>
          <input class="form-control" id="auth-email" name="email" type="email" value="<?= e($inputEmail) ?>" autocomplete="email" required maxlength="254"></div>
        <div class="form-field"><label for="auth-password">Mật khẩu</label>
          <div class="login-password-field"><input class="form-control" id="auth-password" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="login-password-toggle" data-password-toggle="auth-password" aria-pressed="false">Hiện</button></div>
        </div>
        <button class="btn btn-primary" type="submit">Đăng nhập</button>
      </form>
    <?php endif; ?>
    <a class="back-store" href="<?= route() ?>">Về cửa hàng <?= icon('right',15) ?></a>
  </div>
</div>

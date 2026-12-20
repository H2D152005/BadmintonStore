<?php unset($_SESSION['soft_enter']); require __DIR__ . '/helpers.php'; ?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminTitle) ?> · Badminton Store Admin</title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/store-icons.css') ?>">
    <script defer src="<?= asset('js/store-icons.js') ?>"></script>
    <script src="<?= asset('vendor/bootstrap.min.js') ?>" defer></script>
    <script src="<?= asset('js/admin.js') ?>" defer></script>
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-main">Đến nội dung</a>
<div class="admin-shell">
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" id="admin-navigation" tabindex="-1" aria-labelledby="admin-nav-title">
        <div class="admin-brand"><strong id="admin-nav-title">Badminton Store</strong><button class="btn-close btn-close-white d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-navigation" aria-label="Đóng menu"></button></div>
        <nav aria-label="Điều hướng quản trị">
            <?php foreach ($adminNav as $key => $label): ?>
                <a href="<?= adminUrl($key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="admin-store-link" href="<?= route() ?>">Về cửa hàng <?= icon('right',16) ?></a>
    </aside>
    <div class="admin-main">
        <header class="admin-top">
            <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-navigation" aria-controls="admin-navigation" aria-label="Mở menu quản trị"><?= icon('menu',20) ?></button>
            <span class="admin-crumb">Quản trị <span class="text-secondary">/ <?= e($adminTitle) ?></span></span>
            <div class="d-flex gap-2 align-items-center ms-auto"><span class="admin-user"><?= e($currentUser['display_name']) ?></span>
                <form method="post" action="<?= route('logout') ?>"><?= csrfField() ?><button type="submit" class="btn btn-outline-primary">Đăng xuất</button></form>
            </div>
        </header>
        <main class="admin-content" id="admin-main">
            <h1><?= e($adminTitle) ?></h1>
            <?php if ($notice !== ''): ?><p class="alert alert-success" role="status"><?= e($notice) ?></p><?php endif; ?>
            <?php if (isset($adminError)): ?><p class="alert alert-danger" role="alert"><?= e($adminError) ?></p><?php endif; ?>
            <?php require __DIR__ . '/' . $adminView . '.php'; ?>
        </main>
    </div>
</div>
<dialog class="admin-dialog" aria-labelledby="confirm-title" data-confirm-dialog>
    <h2 id="confirm-title">Xác nhận thao tác</h2><p data-confirm-text></p>
    <div class="d-flex justify-content-end gap-2"><button class="btn btn-outline-primary" type="button" data-confirm-no>Quay lại</button><button class="btn btn-danger" type="button" data-confirm-yes>Xác nhận</button></div>
</dialog>
</body>
</html>

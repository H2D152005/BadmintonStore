<?php
if ($view === 'auth' && $page === 'login' && $next === 'admin') {
    require __DIR__.'/../admin/login.php';
    return;
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c231e">
    <title><?= e($title) ?> | Badminton Store</title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('soft/css/motion.css') ?>">
    <link rel="stylesheet" href="<?= asset('soft/css/store.css') ?>">
    <script src="<?= asset('soft/js/motion.js') ?>" defer></script>
    <script src="<?= asset('vendor/bootstrap.min.js') ?>" defer></script>
    <script src="<?= asset('js/main.js') ?>" defer></script>
    <link rel="stylesheet" href="<?= asset('soft/css/shop.css') ?>">
    <script src="<?= asset('soft/js/shop.js') ?>" defer></script>
</head>
<body<?= $view === 'home' ? ' class="store-home"' : '' ?>>
    <a class="skip-link" href="#main">Đến nội dung</a>
    <?php require __DIR__ . '/partials/header.php'; ?>
    <div id="page-content"><main id="main" tabindex="-1">
        <?php if ($notice !== ''): ?><div class="container mt-3"><p class="alert alert-success" role="status"><?= e($notice) ?></p></div><?php endif; ?>
        <?php require __DIR__ . '/' . $view . '.php'; ?>
    </main></div>
    <?php require __DIR__ . '/partials/footer.php'; ?>
    <?php require __DIR__ . '/partials/chatbot.php'; ?>
    <div class="store-toast" role="status" aria-live="polite" data-toast hidden></div>
</body>
</html>

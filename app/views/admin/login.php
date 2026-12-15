<!doctype html>
<html lang="vi" data-session="signed-out">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e5ebe1">
    <title>Đăng nhập quản trị · Badminton Store</title>
    <script src="<?= asset('soft/js/theme.js') ?>"></script>
    <?php foreach (['vendor/bootstrap.min','css/main','soft/css/icons','soft/css/styles','soft/css/app','soft/css/motion','soft/css/theme','soft/css/login','soft/css/store'] as $sheet): ?>
    <link rel="stylesheet" href="<?= asset($sheet.'.css') ?>">
    <?php endforeach; ?>
    <script src="<?= asset('soft/js/motion.js') ?>" defer></script>
    <script src="<?= asset('soft/js/password.js') ?>" defer></script>
</head>
<body>
<div id="page-content"><main class="login-screen">
    <?php $previewCard=false; require __DIR__.'/signin.php'; ?>
</main></div>
</body>
</html>

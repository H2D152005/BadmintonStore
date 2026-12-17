<?php
if ($adminView === 'dashboard') {
    unset($_SESSION['soft_enter']);
    require __DIR__ . '/campaign-layout.php';
    return;
}

require __DIR__ . '/helpers.php';
$groups = [];
$mapping = [
    'dashboard'=>['home','chart'], 'orders'=>['sales','cart'], 'promotions'=>['sales','tag'],
    'products'=>['catalog','box'], 'categories'=>['catalog','layers'], 'brands'=>['catalog','star'],
    'attributes'=>['catalog','list'], 'inventory'=>['catalog','archive'],
    'customers'=>['customers','users'], 'reviews'=>['customers','heart'],
    'users'=>['admin','user'], 'roles'=>['admin','shield'],
];
foreach ($adminNav as $key=>$label) {
    [$group,$symbol]=$mapping[$key];
    $groups[$group][]=[$key==='dashboard'?'Tổng quan':$label,$symbol,route('admin',['section'=>$key]),$key];
}
$entering = !empty($_SESSION['soft_enter']);
unset($_SESSION['soft_enter']);
?>
<!doctype html>
<html lang="vi" data-session="signed-in">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e5ebe1">
    <title><?= e($adminTitle) ?> · Badminton Store</title>
    <script src="<?= asset('soft/js/theme.js') ?>"></script>
    <?php foreach (['vendor/bootstrap.min','css/main','css/admin','soft/css/icons','soft/css/styles','soft/css/app','soft/css/selects','soft/css/motion','soft/css/theme','soft/css/login','soft/css/store'] as $sheet): ?>
    <link rel="stylesheet" href="<?= asset($sheet.'.css') ?>">
    <?php endforeach; ?>
    <?php foreach (['vendor/bootstrap.min','js/admin','soft/js/motion','soft/js/selects','soft/js/navigation','soft/js/store','soft/js/session'] as $script): ?>
    <script src="<?= asset($script.'.js') ?>" defer></script>
    <?php endforeach; ?>
</head>
<body class="admin-body" data-section="<?= e($section) ?>" data-groups="<?= e(json_encode($groups,JSON_THROW_ON_ERROR)) ?>" data-enter="<?= (int)$entering ?>">
<a class="skip-link" href="#page-content">Đến nội dung</a>
<form hidden id="exit-form" method="post" action="<?= e(route('logout',['next'=>'admin'])) ?>"><?= csrfField() ?></form>
<div class="login-screen" aria-hidden="true" inert>
  <?php $previewCard=true; require __DIR__.'/signin.php'; ?>
</div>
  <div class="login-shape" aria-hidden="true" hidden></div>
  <div class="dashboard-shell">
    <div class="dock-position">
      <nav class="dock" aria-label="Điều hướng quản trị">
        <svg class="dock-outline" viewBox="0 0 134 720" fill="none" aria-hidden="true">
          <defs>
            <linearGradient id="dock-edge" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0"/><stop offset="1"/>
            </linearGradient>
            <linearGradient id="dock-face" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0"/><stop offset="1"/>
            </linearGradient>
            <path id="dock-contour" d="M48.5 5A45.5 45.5 0 0 1 94 50.5V504.12509780913655A32 32 0 0 1 71.9047619047619 534.5536319770846A52 52 0 0 0 71.9047619047619 633.4463680229154A32 32 0 0 1 94 663.8749021908634V669.5A45.5 45.5 0 0 1 3 669.5V50.5A45.5 45.5 0 0 1 48.5 5Z"/>
          </defs>
          <use id="dock-fill" href="#dock-contour"/>
          <use href="#dock-contour" stroke="url(#dock-edge)" stroke-width="2.8"/>
        </svg>
        <span class="active-indicator" aria-hidden="true"></span>
        <div class="dock-tabs" role="tablist" aria-label="Workspace" aria-orientation="vertical">
          <div class="nav-stack">
            <button class="nav-button" id="nav-home" type="button" role="tab" aria-label="Tổng quan" aria-selected="true" aria-controls="workspace" tabindex="0" data-view="home" data-page-title="Quản trị">
              <img class="ui-icon" src="assets/soft/images/icons/nav-home.svg" alt="">
            </button>
            <button class="nav-button" id="nav-sales" type="button" role="tab" aria-label="Kinh doanh" aria-selected="false" aria-controls="workspace" tabindex="-1" data-view="sales" data-page-title="Quản trị">
              <img class="ui-icon" src="assets/soft/images/icons/nav-cart.svg" alt="">
            </button>
            <button class="nav-button" id="nav-catalog" type="button" role="tab" aria-label="Kho và sản phẩm" aria-selected="false" aria-controls="workspace" tabindex="-1" data-view="catalog" data-page-title="Quản trị">
              <img class="ui-icon" src="assets/soft/images/icons/nav-box.svg" alt="">
            </button>
            <button class="nav-button" id="nav-customers" type="button" role="tab" aria-label="Khách hàng" aria-selected="false" aria-controls="workspace" tabindex="-1" data-view="customers" data-page-title="Quản trị">
              <img class="ui-icon" src="assets/soft/images/icons/nav-users.svg" alt="">
            </button>
          </div>
          <button class="nav-button profile-button" id="nav-admin" type="button" role="tab" aria-label="Phân quyền" aria-selected="false" aria-controls="workspace" tabindex="-1" data-view="admin" data-page-title="Quản trị">
            <img class="ui-icon" src="assets/soft/images/icons/nav-settings.svg" alt="">
          </button>
        </div>
        <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Đổi giao diện" aria-pressed="false" title="Switch to dark theme">
          <span class="theme-icon-frame" aria-hidden="true">
            <img class="theme-icon theme-icon-sun" src="assets/soft/images/icons/sun.svg" alt="">
            <img class="theme-icon theme-icon-moon" src="assets/soft/images/icons/moon.svg" alt="">
          </span>
        </button>
      </nav>
    </div>
    <main class="glass-panel" id="workspace" role="tabpanel" aria-labelledby="page-title" data-view="home">
      <div class="panel-surface" aria-hidden="true"></div>
      <svg class="panel-outline" aria-hidden="true" fill="none">
        <defs>
          <linearGradient id="panel-edge" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0"/><stop offset=".52"/><stop offset="1"/>
          </linearGradient>
          <path id="panel-base-contour"/>
          <path id="panel-contour"/>
          <path id="panel-search-fill-contour"/>
          <clipPath id="panel-clip" clipPathUnits="userSpaceOnUse"><use href="#panel-base-contour" transform="translate(24 0)"/></clipPath>
          <clipPath id="panel-search-clip" clipPathUnits="userSpaceOnUse"><use href="#panel-search-fill-contour" transform="translate(24 0)"/></clipPath>
        </defs>
        <use class="panel-lobe-fill" href="#panel-liquid-edge"/>
        <g stroke="url(#panel-edge)" stroke-width="1.5" stroke-linecap="round">
          <use href="#panel-contour"/>
          <path id="panel-liquid-edge"/>
          <path id="panel-search-recess-contour"/>
        </g>
      </svg>
      <div class="panel-search-section" id="panel-search-section" aria-hidden="true" hidden>
        <div class="panel-surface panel-search-fill"></div>
      </div>
      <h1 class="page-title" id="page-title" tabindex="-1"><img class="ui-icon" id="page-title-icon" src="assets/soft/images/icons/grid.svg" alt=""><span id="page-title-text">Dashboard</span></h1>
      <div class="global-search" id="global-search">
        <label class="global-search-field" for="global-search-input"><img class="ui-icon" src="assets/soft/images/icons/search.svg" alt=""><input id="global-search-input" type="search" placeholder="Tìm mục" aria-label="Tìm mục quản trị" autocomplete="off" aria-controls="global-search-results" aria-expanded="false" role="combobox" aria-autocomplete="list"><kbd aria-hidden="true">Ctrl K</kbd></label>
        <div class="global-search-results glass-popover" id="global-search-results" role="listbox" aria-label="Kết quả" hidden></div>
      </div>
      <div class="account-menu" id="account-menu">
        <button class="account-toggle" id="account-toggle" type="button" aria-label="Tài khoản" aria-haspopup="menu" aria-expanded="false" aria-controls="account-dropdown">
          <span class="account-avatar" id="account-avatar" data-avatar-key="portrait-account" aria-hidden="true"><img src="assets/soft/images/icons/user.svg" alt="" width="40" height="40" decoding="async"></span>
          <span class="account-copy"><span class="account-greeting">Xin chào</span><span class="account-name" id="account-name"><?= e($currentUser['display_name']) ?></span></span>
          <span class="account-chevron" aria-hidden="true"><img class="ui-icon" src="assets/soft/images/icons/chevron-down.svg" alt=""></span>
        </button>
        <div class="account-dropdown glass-popover" id="account-dropdown" role="menu" aria-label="Tài khoản" hidden>
          <button class="account-action" id="edit-profile" type="button" role="menuitem"><img class="ui-icon" src="assets/soft/images/icons/edit.svg" alt=""><span>Về cửa hàng</span></button>
          <button class="account-action account-logout" id="log-out" type="button" role="menuitem"><img class="ui-icon" src="assets/soft/images/icons/logout.svg" alt=""><span>Đăng xuất</span></button>
        </div>
      </div>
      <button class="icon-btn mobile-submenu-toggle" id="mobile-submenu-toggle" type="button" aria-label="Mở danh mục" aria-expanded="false" aria-controls="sub-menu">
        <img class="ui-icon submenu-open-icon" src="assets/soft/images/icons/menu.svg" alt="">
        <img class="ui-icon submenu-close-icon" src="assets/soft/images/icons/close.svg" alt="">
      </button>
      <nav class="sub-menu" id="sub-menu" aria-label="Danh mục quản trị">
        <svg class="sub-menu-outline" aria-hidden="true" fill="none">
          <defs>
            <linearGradient id="sub-menu-edge" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0"/><stop offset=".56"/><stop offset="1"/>
            </linearGradient>
            <filter id="sub-menu-inset" x="-5%" y="-3%" width="110%" height="106%" color-interpolation-filters="sRGB">
              <feGaussianBlur in="SourceAlpha" stdDeviation="3.4" result="soft-edge"/>
              <feOffset in="soft-edge" dx="4" dy="5" result="shade-offset"/>
              <feComposite in="SourceAlpha" in2="shade-offset" operator="out" result="shade-mask"/>
              <feFlood class="sub-menu-inset-shade" result="shade"/>
              <feComposite in="shade" in2="shade-mask" operator="in" result="inner-shade"/>
              <feOffset in="soft-edge" dx="-3" dy="-4" result="light-offset"/>
              <feComposite in="SourceAlpha" in2="light-offset" operator="out" result="light-mask"/>
              <feFlood class="sub-menu-inset-light" result="light"/>
              <feComposite in="light" in2="light-mask" operator="in" result="inner-light"/>
              <feMerge>
                <feMergeNode in="SourceGraphic"/>
                <feMergeNode in="inner-shade"/>
                <feMergeNode in="inner-light"/>
              </feMerge>
            </filter>
            <path id="sub-menu-static-edge"/>
          </defs>
          <g class="sub-menu-well" filter="url(#sub-menu-inset)">
            <use href="#sub-menu-static-edge"/>
            <use class="sub-menu-lobe-fill" href="#sub-menu-liquid-edge"/>
          </g>
          <g stroke="url(#sub-menu-edge)" stroke-width="1.35" stroke-linecap="round">
            <use href="#sub-menu-static-edge"/>
            <path id="sub-menu-liquid-edge"/>
          </g>
        </svg>
        <div class="sub-menu-content">
          <div class="sub-menu-items" id="sub-menu-items"></div>
        </div>
      </nav>
      <section class="page-content" id="page-content" tabindex="-1" aria-label="Nội dung">
        <div class="page-head"><div><a href="<?= route() ?>" class="store-mark"><?= icon('shuttle',21) ?> BADMINTON STORE</a><h2><?= e($adminTitle) ?></h2></div></div>
        <?php if ($notice !== ''): ?><p class="alert alert-success" role="status"><?= e($notice) ?></p><?php endif; ?>
            <?php if (isset($adminError)): ?><p class="alert alert-danger" role="alert"><?= e($adminError) ?></p><?php endif; ?>
            <?php require __DIR__ . '/' . $adminView . '.php'; ?>
</section>
    </main>
    <p class="visually-hidden" id="navigation-status" role="status" aria-live="polite"></p>
  </div>
<dialog class="admin-dialog glass-dialog" aria-labelledby="confirm-title" data-confirm-dialog>
    <h2 id="confirm-title">Xác nhận thao tác</h2><p data-confirm-text></p>
    <div class="d-flex justify-content-end gap-2"><button class="btn btn-outline-primary" type="button" data-confirm-no>Quay lại</button><button class="btn btn-danger" type="button" data-confirm-yes>Xác nhận</button></div>
</dialog>
</body>
</html>

<section class="container page-space">
    <h1>Quản trị</h1>
    <p>Xin chào <?= e($currentUser['display_name']) ?>.</p>
    <p>Khu vực này yêu cầu quyền truy cập quản trị.</p>
    <form method="post" action="<?= route('logout') ?>"><?= csrfField() ?><button class="btn btn-outline-primary" type="submit">Đăng xuất</button></form>
</section>

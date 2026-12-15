<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <?php if ($page === 'about'): ?>
        <section class="about-hero">
            <div><h1>Về Badminton Store</h1><p>Thiết bị cầu lông theo cách bạn chơi.</p><a class="btn btn-accent" href="<?= route('catalog') ?>">Khám phá sản phẩm <?= icon('right',18) ?></a></div>
        </section>
        <div class="surface reading-panel"><h2>Chọn thiết bị dễ hơn</h2><p>Badminton Store tập trung vào vợt, giày, trang phục và phụ kiện cầu lông. Danh mục tổ chức theo nhu cầu sử dụng để người chơi có thể so sánh và chọn thiết bị, từ buổi tập đầu tiên đến các trận đấu thường xuyên.</p><p>Khám phá lối chơi và thông số vợt trong <a href="<?= e(route('catalog',['cat'=>'vot'])) ?>">danh mục vợt cầu lông</a>.</p></div>
    <?php else: ?>
        <h1>Liên hệ</h1>
        <div class="contact-layout">
            <section class="surface"><h2>Bạn cần hỗ trợ gì?</h2><p>Tìm hiểu sản phẩm, cách chọn vợt hoặc kiểm tra thông tin đặt hàng.</p><a class="btn btn-outline-primary" href="<?= route('account') ?>#orders">Xem đơn hàng thử <?= icon('right',17) ?></a></section>
            <section class="surface"><h2>Biểu mẫu liên hệ</h2><p class="demo-note">Biểu mẫu thử nghiệm, chưa gửi tin nhắn.</p><form method="post" class="stack-form" data-demo-form="contact">
                <div><label class="form-label" for="contact-name">Họ và tên</label><input class="form-control" id="contact-name" name="name" maxlength="100" required></div>
                <div><label class="form-label" for="contact-email">Email</label><input class="form-control" id="contact-email" name="email" type="email" maxlength="150" required></div>
                <div><label class="form-label" for="contact-message">Nội dung</label><textarea class="form-control" id="contact-message" name="message" rows="4" maxlength="1000" required></textarea></div>
                <button type="submit" disabled class="btn btn-primary">Thử gửi yêu cầu</button><p class="form-feedback" role="status" hidden></p>
            </form></section>
        </div>
    <?php endif; ?>
</div>

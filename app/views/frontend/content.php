<div class="container page-space">
    <?php require __DIR__ . '/partials/breadcrumb.php'; ?>
    <?php if ($page === 'about'): ?>
        <section class="about-hero">
            <div><h1>Về Badminton Store</h1><p>Thiết bị cầu lông chính hãng, tư vấn đúng thông số theo lối chơi của bạn.</p><a class="btn btn-accent" href="<?= route('catalog') ?>">Khám phá sản phẩm <?= icon('right',18) ?></a></div>
        </section>
        <div class="about-grid">
            <section class="surface reading-panel m-0">
                <h2>Chọn thiết bị dễ hơn, đánh cầu tự tin hơn</h2>
                <p>Badminton Store tập trung chuyên sâu vào vợt cầu lông, giày thi đấu, trang phục, túi balo và phụ kiện chính hãng từ các thương hiệu uy tín như Yonex, Lining, Victor, Mizuno, VNB, Felet, FlyPower...</p>
                <p>Thay vì chỉ liệt kê tên sản phẩm, hệ thống danh mục và bộ lọc của cửa hàng được tổ chức theo thông số thực tế như trọng lượng (3U, 4U, 5U), điểm cân bằng, độ cứng thân vợt, mức căng tối đa và phong cách chơi (tấn công, toàn diện, phòng thủ).</p>
                <p class="mb-0">Khám phá ngay <a href="<?= e(route('catalog',['cat'=>'vot'])) ?>">danh mục vợt cầu lông</a> hoặc xem thêm <a href="<?= route('news') ?>">cẩm nang &amp; tin tức cầu lông</a>.</p>
            </section>
            <aside class="surface about-highlights">
                <h2>Cam kết tại Badminton Store</h2>
                <ul class="about-list">
                    <li><strong>100% chính hãng:</strong> Nguồn gốc rõ ràng, tem bảo hành đầy đủ theo tiêu chuẩn nhà phân phối.</li>
                    <li><strong>Đo &amp; tư vấn đúng thông số:</strong> Gợi ý vợt theo trình độ, lực cổ tay và lối đánh công/thủ.</li>
                    <li><strong>Kiểm tra tồn kho theo từng phiên bản:</strong> Hiển thị giá và số lượng khả dụng theo đúng mã SKU.</li>
                    <li><strong>Hỗ trợ thanh toán linh hoạt:</strong> Hỗ trợ COD và chuyển khoản mã QR VietQR tiện lợi.</li>
                </ul>
            </aside>
        </div>
        <section class="about-pillars" aria-label="Giá trị cốt lõi">
            <article class="surface">
                <span class="about-badge">01</span>
                <h3>Danh mục chuyên biệt</h3>
                <p>Đầy đủ vợt, giày, áo đấu, túi vợt và phụ kiện quấn cán, cước đan phục vụ từ người mới tập đến vận động viên phong trào.</p>
            </article>
            <article class="surface">
                <span class="about-badge">02</span>
                <h3>Tìm kiếm thông minh &amp; AI</h3>
                <p>Hỗ trợ tìm kiếm theo thông số kỹ thuật, tìm sản phẩm bằng hình ảnh và trợ lý AI tư vấn trực tiếp theo ngân sách.</p>
            </article>
            <article class="surface">
                <span class="about-badge">03</span>
                <h3>Theo dõi đơn minh bạch</h3>
                <p>Cập nhật trạng thái đơn hàng, mã vận đơn và đánh giá thực tế từ khách hàng đã mua hàng.</p>
            </article>
        </section>
    <?php elseif ($page === 'news'): ?>
        <?php
        $newsTopic = param('topic');
        $articles = [
            [
                'topic' => 'guide',
                'tag' => 'Cẩm nang chọn vợt',
                'date' => '18/12/2026',
                'title' => 'Cách chọn trọng lượng vợt 3U, 4U, 5U phù hợp lực cổ tay',
                'summary' => 'Hiểu rõ sự khác biệt giữa các mức trọng lượng giúp bạn đánh lâu không mỏi tay và phát huy tối đa lực đập cầu.',
                'body' => [
                    'Trọng lượng vợt cầu lông thường được ký hiệu bằng chữ U (số càng lớn thì vợt càng nhẹ). Trong đó, 3U (85–89g) phù hợp người có lực cổ tay khỏe, thích lối đánh thiên công và đập cầu uy lực.',
                    '4U (80–84g) là mức trọng lượng phổ biến nhất, cân bằng tốt giữa tốc độ xoay trở trên lưới và lực phông cầu cuối sân, phù hợp cho đa số người chơi phong trào.',
                    '5U (75–79g) siêu nhẹ, hỗ trợ phản tạt nhanh, đánh đôi linh hoạt trên lưới và rất thân thiện với người mới chơi hoặc nữ giới.',
                ],
                'ctaLabel' => 'Xem vợt cầu lông',
                'ctaUrl' => route('catalog', ['cat' => 'vot']),
            ],
            [
                'topic' => 'guide',
                'tag' => 'Kiến thức phụ kiện',
                'date' => '15/12/2026',
                'title' => 'Khi nào nên thay dây cước và quấn cán vợt cầu lông?',
                'summary' => 'Dây cước chùng làm giảm độ nảy và dễ lệch hướng cầu, trong khi quấn cán mòn gây trơn trượt khi ra mồ hôi.',
                'body' => [
                    'Với người chơi 2–3 buổi/tuần, dây cước thường bắt đầu mất độ căng ổn định sau khoảng 4–6 tuần sử dụng dù chưa đứt. Nếu bạn cảm thấy tiếng nổ cầu bị đục và cầu đi thiếu lực, đó là lúc nên đan lại cước.',
                    'Quấn cán PU hoặc quấn vải nên được thay sau 3–5 buổi đánh khi bề mặt đã chai cứng hoặc thấm mồ hôi quá nhiều để giữ độ bám chắc tay và tránh phồng rộp.',
                ],
                'ctaLabel' => 'Xem phụ kiện cầu lông',
                'ctaUrl' => route('catalog', ['cat' => 'phu-kien']),
            ],
            [
                'topic' => 'gear',
                'tag' => 'Giày thi đấu',
                'date' => '10/12/2026',
                'title' => '4 tiêu chí quan trọng khi chọn giày cầu lông giảm chấn',
                'summary' => 'Cầu lông có nhiều pha bật nhảy và đổi hướng đột ngột, đòi hỏi đế giày bám sân và đệm gót hấp thụ xung lực tốt.',
                'body' => [
                    'Ưu tiên đế cao su non (gum rubber) có rãnh chống trượt đa hướng để bám chắc trên thảm PVC hoặc sàn gỗ, hạn chế lật cổ chân khi cứu cầu.',
                    'Chọn kích thước mũi giày dư khoảng 0.5 cm so với ngón chân dài nhất để khi phanh gấp không bị dồn đầu ngón chân.',
                    'Người chơi nặng cân hoặc di chuyển nhiều nên chọn các dòng giày có lớp đệm EVA/Power Cushion dày ở phần gót và lòng bàn chân.',
                ],
                'ctaLabel' => 'Xem giày cầu lông',
                'ctaUrl' => route('catalog', ['cat' => 'giay']),
            ],
            [
                'topic' => 'care',
                'tag' => 'Bảo quản thiết bị',
                'date' => '05/12/2026',
                'title' => 'Mẹo bảo quản khung vợt carbon tránh cong vênh và nứt ngầm',
                'summary' => 'Nhiệt độ cao và cách cắt cước sai thứ tự là nguyên nhân hàng đầu làm giảm tuổi thọ khung vợt.',
                'body' => [
                    'Không để vợt trong cốp xe máy hoặc ô tô dưới trời nắng nóng vì nhiệt độ cao làm biến dạng cấu trúc nhựa và giảm độ bền sợi carbon.',
                    'Khi cước bị đứt trên sân, hãy dùng kéo cắt ngay dây dọc và dây ngang đối xứng từ tâm ra viền để giải phóng lực kéo đều, tránh làm méo khung vợt.',
                ],
                'ctaLabel' => 'Xem túi & balo đựng vợt',
                'ctaUrl' => route('catalog', ['cat' => 'tui']),
            ],
        ];
        $topicLabels = ['' => 'Tất cả', 'guide' => 'Chọn vợt & phụ kiện', 'gear' => 'Giày & trang bị', 'care' => 'Bảo quản'];
        $visibleArticles = array_values(array_filter($articles, static fn (array $a): bool => $newsTopic === '' || $a['topic'] === $newsTopic));
        ?>
        <section class="news-head">
            <div>
                <h1>Tin tức &amp; Cẩm nang cầu lông</h1>
                <p class="page-intro mb-0">Kinh nghiệm chọn vợt, giày, phụ kiện và mẹo bảo quản dụng cụ từ Badminton Store.</p>
            </div>
            <div class="news-topics" role="navigation" aria-label="Chủ đề tin tức">
                <?php foreach ($topicLabels as $code => $label): ?>
                    <a class="filter-pill" href="<?= e(route('news', $code !== '' ? ['topic' => $code] : [])) ?>" aria-pressed="<?= $newsTopic === $code ? 'true' : 'false' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
        <div class="news-grid">
            <?php foreach ($visibleArticles as $article): ?>
                <article class="surface news-card">
                    <div class="news-card-meta">
                        <span class="stock-tag"><?= e($article['tag']) ?></span>
                        <time><?= e($article['date']) ?></time>
                    </div>
                    <h2><?= e($article['title']) ?></h2>
                    <p class="news-summary"><?= e($article['summary']) ?></p>
                    <details class="news-detail">
                        <summary>Đọc chi tiết</summary>
                        <div class="news-body">
                            <?php foreach ($article['body'] as $para): ?>
                                <p><?= e($para) ?></p>
                            <?php endforeach; ?>
                            <a class="btn btn-outline-primary btn-sm" href="<?= e($article['ctaUrl']) ?>"><?= e($article['ctaLabel']) ?> <?= icon('right', 15) ?></a>
                        </div>
                    </details>
                </article>
            <?php endforeach; ?>
        </div>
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

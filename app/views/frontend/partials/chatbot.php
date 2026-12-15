<div class="chatbot-root" data-chatbot>
    <button type="button" class="chatbot-launcher" data-chat-toggle aria-expanded="false" aria-controls="store-chatbot" aria-label="Mở trợ lý AI tư vấn">
        <?= icon('chat', 22) ?>
        <span>Trợ lý AI</span>
    </button>
    <section id="store-chatbot" class="chatbot-panel" role="dialog" aria-labelledby="chatbot-title" hidden>
        <header class="chatbot-head">
            <div>
                <h2 id="chatbot-title">Trợ lý Badminton Store</h2>
                <small>Tư vấn vợt, giày &amp; phụ kiện</small>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="chatbot-head-btn" data-chat-reset title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">Mới</button>
                <button type="button" class="chatbot-head-btn" data-chat-close aria-label="Đóng trợ lý AI"><?= icon('close', 16) ?></button>
            </div>
        </header>
        <div class="chatbot-messages" data-chat-messages aria-live="polite">
            <div class="chatbot-msg is-bot">
                <p>Xin chào! Tôi có thể giúp bạn chọn vợt theo lối chơi, tìm giày, hoặc gợi ý sản phẩm theo tầm giá.</p>
            </div>
        </div>
        <div class="chatbot-prompts" data-chat-prompts>
            <button type="button" class="filter-pill" data-chat-prompt="Tư vấn vợt cầu lông cho người mới chơi dưới 2 triệu">Vợt mới chơi &lt; 2tr</button>
            <button type="button" class="filter-pill" data-chat-prompt="Có những mẫu giày cầu lông nào đang còn hàng?">Giày còn hàng</button>
            <button type="button" class="filter-pill" data-chat-prompt="Gợi ý vợt thiên công đánh đôi">Vợt thiên công</button>
        </div>
        <form class="chatbot-form" action="<?= route('chat') ?>" method="post" data-chat-form>
            <?= csrfField() ?>
            <input type="text" class="form-control" name="message" placeholder="Hỏi về vợt, giày, mức giá…" maxlength="1000" autocomplete="off" required data-chat-input>
            <button type="submit" class="btn btn-primary" data-chat-submit>Gửi</button>
        </form>
    </section>
</div>


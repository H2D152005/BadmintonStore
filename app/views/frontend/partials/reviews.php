<section class="surface related-products" id="reviews" aria-label="Đánh giá sản phẩm">
    <h2>Đánh giá sản phẩm</h2>
    <?php if (!$productReviews): ?><p>Chưa có đánh giá.</p><?php endif; ?>
    <?php foreach ($productReviews as $review): ?>
        <article class="border-bottom pb-3 mb-3">
            <strong><?= e($review['display_name']) ?> · <?= e($review['rating']) ?>/5</strong>
            <?php if ($review['verified']): ?><span class="stock-tag ms-2">Đã mua hàng</span><?php endif; ?>
            <?php if ($review['title']): ?><h3 class="mt-2"><?= e($review['title']) ?></h3><?php endif; ?>
            <p class="mb-0"><?= nl2br(e($review['body'] ?? '')) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if ($canReview): ?>
        <form class="stack-form mt-3" method="post" action="<?= e(route('product',['id'=>$product['id']])) ?>">
            <?= csrfField() ?>
            <div><label class="form-label" for="review-rating">Điểm đánh giá</label><select class="form-select" id="review-rating" name="rating" required>
                <option value="">Chọn số sao</option><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"><?= $rating ?> sao</option><?php endfor; ?>
            </select></div>
            <div><label class="form-label" for="review-title">Tiêu đề (tùy chọn)</label><input class="form-control" id="review-title" name="title" maxlength="140"></div>
            <div><label class="form-label" for="review-body">Nhận xét</label><textarea class="form-control" id="review-body" name="body" maxlength="2000" required></textarea></div>
            <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
        </form>
    <?php else: ?>
        <p class="small text-secondary mb-0">Mỗi khách có thể đánh giá một lần cho sản phẩm trong đơn đã hoàn thành.</p>
    <?php endif; ?>
</section>

<h2>Đơn hàng của tôi</h2>
<?php if (!$orders): ?><p>Bạn chưa có đơn hàng ở trang này.</p><?php endif; ?>
<?php foreach ($orders as $entry): ?>
    <div class="order-row">
        <a href="<?= e(route('order',['number'=>$entry['order_number']])) ?>"><strong><?= e($entry['order_number']) ?></strong></a>
        <span><?= e(orderStatus($entry['status'])) ?></span>
        <span><?= e(storeDate($entry['created_at'])) ?></span>
        <strong><?= money((int) $entry['grand_total']) ?></strong>
    </div>
<?php endforeach; ?>
<?php if ($moreOrders || $orderPage > 1): ?>
    <nav class="d-flex gap-2 mt-3" aria-label="Trang đơn hàng">
        <?php if ($orderPage > 1): ?><a class="btn btn-outline-primary" href="<?= e(route('account',['tab'=>'orders','order_page'=>$orderPage-1])) ?>">Trang trước</a><?php endif; ?>
        <?php if ($moreOrders): ?><a class="btn btn-outline-primary" href="<?= e(route('account',['tab'=>'orders','order_page'=>$orderPage+1])) ?>">Trang sau</a><?php endif; ?>
    </nav>
<?php endif; ?>

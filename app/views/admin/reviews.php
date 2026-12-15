<?php $labels=['pending'=>'Chờ duyệt','published'=>'Đang hiện','rejected'=>'Đã ẩn']; ?>
<section class="admin-panel"><h2>Đánh giá sản phẩm</h2>
    <form method="get" class="d-flex gap-2 align-items-end flex-wrap mb-3">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="reviews">
        <?php adminField('Trạng thái','status',$status,'select',[''=>'Tất cả']+$labels,false); ?><button class="btn btn-primary">Lọc</button>
    </form>
    <?php adminTable(['Sản phẩm','Người viết','Nội dung','Thời điểm','Kiểm duyệt'],array_map(static fn($r)=>[
        $r['product'],$r['display_name'],static function () use ($r): void { ?>
            <strong><?= e($r['rating']) ?>/5 · <?= e($r['title']??'') ?></strong><br><?= nl2br(e($r['body']??'')) ?>
        <?php },storeDate($r['created_at']),
        static function () use ($r,$labels): void { adminStart('moderate',(int)$r['id']); adminField('Trạng thái','status',$r['status'],'select',$labels); ?>
            <button class="btn btn-outline-primary mt-2">Lưu</button></form><?php },
    ],array_slice($records,0,30))); adminPager('reviews',$page,count($records)>30,['status'=>$status]); ?>
</section>

<div class="admin-kpis">
    <?php foreach ($metrics as $label=>$value): ?><div class="admin-panel admin-kpi"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div><?php endforeach; ?>
</div>
<?php if ($chart || $new): ?>
    <form method="get" class="d-flex flex-wrap gap-2 mb-3 align-items-end">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="dashboard">
        <?php adminField('Kỳ thống kê','period',$period,'select',['day'=>'30 ngày','month'=>'12 tháng','year'=>'5 năm']); ?>
        <button type="submit" class="btn btn-primary">Xem thống kê</button>
    </form>
<?php endif; ?>
<?php if ($chart): ?>
    <section class="admin-panel" aria-label="Biểu đồ doanh thu">
        <h2>Doanh thu thuần</h2>
        <p class="text-secondary small">Tiền đã thu trừ khoản đã hoàn, theo ngày ghi nhận. Múi giờ Việt Nam.</p>
        <?php $ceiling=max(1,max(array_map('abs',$chart))); $signed=min($chart)<0; ?>
        <div class="admin-chart<?= $signed ? ' admin-chart-signed' : '' ?>" aria-hidden="true">
            <?php foreach ($chart as $label=>$amount): ?>
                <div class="admin-chart-point" title="<?= e((string)$label . ' · ' . money($amount)) ?>">
                    <div class="admin-chart-track"><div class="admin-chart-fill<?= $amount<0?' is-negative':'' ?>" style="height:<?= round(abs($amount)/$ceiling*($signed ? 50 : 100),2) ?>%"></div></div>
                    <span><?= e((string)($period==='day'?substr((string)$label,8):$label)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <details><summary>Bảng doanh thu chi tiết</summary><?php adminTable(['Kỳ','Doanh thu'],array_map(static fn($key,$amount)=>[$key,money($amount)],array_keys($chart),array_values($chart))); ?></details>
    </section>
<?php endif; ?>
<?php if ($access->allows('orders.manage')): ?>
    <section class="admin-panel"><h2>Đơn hàng mới</h2>
        <?php adminTable(['Đơn hàng','Trạng thái','Giá trị','Ngày đặt'],array_map(static fn($r)=>[
            static function () use ($r): void { ?><a href="<?= adminUrl('orders',['id'=>$r['id']]) ?>"><?= e($r['order_number']) ?></a><?php },
            orderStatus($r['status']),money((int)$r['grand_total']),storeDate($r['created_at']),
        ],$recent)); ?>
    </section>
    <div class="admin-grid">
        <section class="admin-panel"><h2>Đơn hàng theo trạng thái</h2><?php adminTable(['Trạng thái','Số đơn'],array_map(static fn($r)=>[orderStatus($r['status']),$r['total']],$statuses)); ?></section>
        <section class="admin-panel"><h2>Sản phẩm bán chạy</h2><p class="small text-secondary">Số lượng trong các đơn đã hoàn thành.</p><?php adminTable(['Sản phẩm','Đã bán'],array_map(static fn($r)=>[$r['name'],$r['total']],$top)); ?></section>
    </div>
<?php endif; ?>
<?php if ($new): ?>
    <section class="admin-panel"><h2>Khách hàng mới</h2>
        <p><strong><?= number_format(array_sum($new),0,',','.') ?></strong> tài khoản trong kỳ.</p>
        <details><summary>Bảng khách hàng mới theo kỳ</summary>
            <?php adminTable(['Kỳ','Tài khoản khách hàng mới'],array_map(static fn($key,$amount)=>[$key,$amount],array_keys($new),array_values($new))); ?>
        </details>
    </section>
<?php endif; ?>
<?php if (!$metrics): ?><p class="admin-panel">Chọn một mục trong menu để bắt đầu.</p><?php endif; ?>

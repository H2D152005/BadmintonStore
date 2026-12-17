<?php
$listQuery = array_filter(['p'=>$page>1?$page:null], static fn($v)=>$v!==null);
$autoOpen = $id > 0 || param('create') === '1' || isset($adminError);
$modalTitle = $id ? ('Chỉnh sửa mã: ' . ($record['code'] ?? '')) : 'Thêm mã giảm giá';
?>
<section class="admin-panel">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="m-0">Mã hiện có</h2>
        <?php adminAddButton('promotions', $id, '+ Thêm mã giảm giá'); ?>
    </div>
    <?php adminTable(['Mã','Chương trình','Giá trị','Đã dùng','Trạng thái','Thao tác'],array_map(static fn($r)=>[
        $r['code'],$r['name'],$r['discount_type']==='percent'?$r['percent_off'].'%':money((int)$r['amount_off']),
        $r['uses'],$r['is_active']&&$r['campaign_active']?'Đã bật':'Đã tắt',
        static function () use ($r,$listQuery): void { ?><div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= adminUrl('promotions',['id'=>$r['id']] + $listQuery) ?>">Sửa</a>
            <?php if ($r['is_active']): adminStart('disable',(int)$r['id'],false,'Tắt mã giảm giá này?'); ?><button class="btn btn-outline-danger">Tắt mã</button></form><?php endif; ?>
        </div><?php },
    ],array_slice($records,0,30))); adminPager('promotions',$page,count($records)>30); ?>
</section>
<?php adminModalStart($modalTitle, $autoOpen, 'modal-xl', adminUrl('promotions', $listQuery), $adminError ?? ''); ?>
<section class="admin-panel">
    <?php if ($id): ?><p class="text-secondary small">Các điều kiện chương trình áp dụng cho mọi mã liên kết với chương trình này.</p><?php endif; ?>
    <?php adminStart('save',$id); ?>
    <div class="admin-fields">
        <?php adminField('Tên chương trình','name',$record['name']??''); adminField('Mã giảm giá','code',$record['code']??'');
        adminField('Phạm vi','applies_to',$record['applies_to']??'all','select',['all'=>'Toàn catalog','targeted'=>'Sản phẩm / danh mục đã chọn']);
        adminField('Danh mục áp dụng','categories',$record['categories']??[],'multi',$categories,false);
        adminField('Sản phẩm áp dụng','products',$record['products']??[],'multi',$products,false);
        adminField('Giảm trên','discount_target',$record['discount_target']??'items','select',['items'=>'Tiền hàng','shipping'=>'Phí giao']);
        adminField('Kiểu giảm','discount_type',$record['discount_type']??'percent','select',['percent'=>'Theo phần trăm','fixed'=>'Số tiền cố định']);
        adminField('Phần trăm (%)','percent_off',$record['percent_off']??'','number',[],false);
        adminField('Số tiền giảm (₫)','amount_off',$record['amount_off']??'','number',[],false);
        adminField('Trần giảm (₫)','max_discount',$record['max_discount']??'','number',[],false);
        adminField('Tạm tính tối thiểu (₫)','min_order_subtotal',$record['min_order_subtotal']??0,'number');
        adminField('Giới hạn lượt mã','coupon_limit',$record['coupon_limit']??'','number',[],false);
        adminField('Giới hạn lượt chương trình','max_uses',$record['max_uses']??'','number',[],false);
        adminField('Giới hạn lượt theo khách','max_uses_per_user',$record['max_uses_per_user']??'','number',[],false);
        adminField('Bắt đầu (giờ Việt Nam)','starts_at',adminDate($record['starts_at']??gmdate('Y-m-d H:i:s')),'datetime-local');
        adminField('Kết thúc (giờ Việt Nam)','ends_at',adminDate($record['ends_at']??null),'datetime-local',[],false);
        adminField('Bật chương trình','campaign_active',$record['is_active']??1,'checkbox');
        adminField('Bật mã','coupon_active',$record['coupon_active']??1,'checkbox'); ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary">Lưu mã giảm giá</button>
        <?php if ($id): ?><a class="btn btn-outline-primary" href="<?= adminUrl('promotions', ['create'=>1] + $listQuery) ?>">+ Thêm mã mới</a><?php endif; ?>
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Đóng</button>
    </div>
    </form>
</section>
<?php adminModalEnd(); ?>

<?php $warehouseOptions=array_column(array_filter($warehouses,static fn($row)=>$row['is_active']),'name','id');
$editWarehouse=array_column($warehouses,null,'id')[$id]??[]; ?>
<div class="admin-grid">
    <section class="admin-panel"><h2>Nhập / xuất kho</h2>
        <?php adminStart('adjust'); ?><input type="hidden" name="movement_key" value="<?= bin2hex(random_bytes(32)) ?>">
        <div class="admin-fields">
            <?php adminField('Thao tác','mode','receipt','select',['receipt'=>'Nhập kho','outbound'=>'Xuất kho ngoài đơn']);
            adminField('Kho','warehouse_id','','select',$warehouseOptions); adminField('SKU','variant_id','','select',$skus);
            adminField('Số lượng','quantity',1,'number'); adminField('Lý do','note'); ?>
        </div><button class="btn btn-primary">Ghi biến động</button></form>
    </section>
    <section class="admin-panel"><h2><?= $editWarehouse?'Sửa kho':'Thêm kho' ?></h2>
        <?php adminStart('warehouse',(int)($editWarehouse['id']??0)); ?>
        <div class="admin-fields">
            <?php adminField('Mã kho','code',$editWarehouse['code']??''); adminField('Tên kho','name',$editWarehouse['name']??'');
            adminField('Địa chỉ','address_text',$editWarehouse['address_text']??'','text',[],false);
            adminField('Đang hoạt động','is_active',$editWarehouse['is_active']??1,'checkbox'); ?>
        </div><button class="btn btn-primary">Lưu kho</button></form>
        <div class="d-flex flex-wrap gap-2 mt-3"><?php foreach ($warehouses as $warehouse): ?><a href="<?= adminUrl('inventory',['id'=>$warehouse['id']]) ?>"><?= e($warehouse['name']) ?></a><?php endforeach; ?></div>
    </section>
</div>
<section class="admin-panel"><h2>Tồn kho theo SKU</h2>
    <?php adminTable(['Kho','SKU','Sản phẩm','Tồn thực','Đang giữ','Khả dụng'],
        array_map(static fn($r)=>[$r['warehouse'],$r['sku'],$r['name'],$r['on_hand'],$r['reserved'],$r['on_hand']-$r['reserved']],array_slice($levels,0,30))); ?>
</section>
<section class="admin-panel"><h2>Lịch sử biến động kho</h2>
    <?php adminTable(['Thời điểm','Kho','SKU','Loại','Tồn thực ±','Tồn giữ ±','Người thực hiện','Ghi chú'],array_map(static fn($r)=>[
        storeDate($r['created_at']),$r['warehouse'],$r['sku'],
        ['receipt'=>'Nhập kho','adjustment'=>'Điều chỉnh / xuất','reserve'=>'Giữ hàng','release'=>'Nhả giữ','ship'=>'Xuất giao','return'=>'Hoàn hàng',
         'transfer_in'=>'Chuyển đến','transfer_out'=>'Chuyển đi'][$r['event_type']]??$r['event_type'],
        $r['delta_on_hand'],$r['delta_reserved'],$r['display_name']??'—',$r['note']??'',
    ],array_slice($movements,0,30))); adminPager('inventory',$page,count($movements)>30||count($levels)>30); ?>
</section>

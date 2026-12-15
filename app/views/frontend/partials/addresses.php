<h2>Địa chỉ nhận hàng</h2>
<?php if (!$addresses): ?><p>Chưa có địa chỉ lưu.</p><?php endif; ?>
<?php foreach ($addresses as $address): ?>
    <article class="border rounded p-3 mb-3">
        <h3 class="mb-2"><?= e($address['label'] ?? $address['recipient_name']) ?>
            <?php if ($address['is_default']): ?><span class="stock-tag ms-2">Mặc định</span><?php endif; ?>
        </h3>
        <p class="mb-1"><?= e($address['recipient_name']) ?> · <?= e($address['phone']) ?></p>
        <p class="mb-2"><?= e(implode(', ', array_filter([
            $address['address_line'], $address['ward'], $address['district'], $address['province'], $address['country_code'],
        ]))) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= e(route('account', ['tab'=>'addresses','edit'=>$address['id']])) ?>#address-form">Sửa</a>
            <?php if (!$address['is_default']): ?>
                <form method="post" action="<?= route('account') ?>">
                    <?= csrfField() ?><input type="hidden" name="action" value="address-default"><input type="hidden" name="address_id" value="<?= e($address['id']) ?>">
                    <button class="btn btn-outline-primary" type="submit">Đặt mặc định</button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= route('account') ?>">
                <?= csrfField() ?><input type="hidden" name="action" value="address-delete"><input type="hidden" name="address_id" value="<?= e($address['id']) ?>">
                <button type="submit" class="btn btn-outline-danger">Xóa</button>
            </form>
        </div>
    </article>
<?php endforeach; ?>
<h3 id="address-form"><?= $editId ? 'Sửa địa chỉ' : 'Thêm địa chỉ' ?></h3>
<form method="post" action="<?= route('account') ?>" class="stack-form">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="address-save">
    <?php if ($editId): ?><input type="hidden" name="address_id" value="<?= e($editId) ?>"><?php endif; ?>
    <div class="row g-3">
        <?php foreach ([
            ['recipient_name','Người nhận','text',120,true,'name'], ['phone','Điện thoại','tel',25,true,'tel'],
            ['address_line','Địa chỉ','text',255,true,'address-line1'], ['ward','Phường/xã','text',120,false,'address-level3'],
            ['district','Quận/huyện','text',120,false,'address-level2'], ['province','Tỉnh/thành phố','text',120,true,'address-level1'],
            ['country_code','Mã nước (ví dụ VN)','text',2,true,'country'],
            ['label','Nhãn (ví dụ Nhà riêng)','text',64,false,'off'],
        ] as [$key, $label, $type, $length, $required, $autocomplete]): ?>
            <div class="<?= $key === 'address_line' ? 'col-12' : 'col-sm-6' ?>">
                <label class="form-label" for="address-<?= e($key) ?>"><?= e($label) ?></label>
                <input class="form-control" id="address-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" 
                    maxlength="<?= e($length) ?>" value="<?= e($addressForm[$key] ?? '') ?>" autocomplete="shipping <?= e($autocomplete) ?>" <?= $required ? 'required' : '' ?>>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (!($addressForm['is_default'] ?? false)): ?>
        <label class="form-check"><input type="checkbox" class="form-check-input" name="is_default" value="1"> Đặt làm địa chỉ mặc định</label>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit"><?= $editId ? 'Lưu thay đổi' : 'Thêm địa chỉ' ?></button>
        <?php if ($editId): ?><a class="btn btn-outline-primary" href="<?= e(route('account', ['tab'=>'addresses'])) ?>">Hủy</a><?php endif; ?>
    </div>
</form>

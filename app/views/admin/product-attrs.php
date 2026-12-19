<section class="admin-panel" data-product-attrs-panel>
    <h2><?= $skuId ? 'Thuộc tính SKU' : 'Thuộc tính sản phẩm' ?></h2>
    <?php if ($skuId): ?>
        <?php adminStart('attributes', $id); ?><input type="hidden" name="sku_id" value="<?= $skuId ?>">
        <div class="admin-fields">
            <?php foreach ($attrs['rows'] as $attribute):
                $key = (int) $attribute['id'];
                $field = 'attr_' . $key;
                $name = $attribute['name'] . ($attribute['unit'] ? ' (' . $attribute['unit'] . ')' : '');
                if ($attribute['value_type'] === 'choice') adminField($name, $field, $attrs['selected'][$key][0] ?? '', 'select', ['' => 'Chưa đặt'] + ($attrs['options'][$key] ?? []), false);
                elseif ($attribute['value_type'] === 'multi_choice') adminField($name, $field, $attrs['selected'][$key] ?? [], 'multi', $attrs['options'][$key] ?? [], false);
                else adminField($name, $field, $attrs['values'][$key] ?? '', $attribute['value_type'] === 'number' ? 'number' : 'text', [], false);
            endforeach; ?>
        </div>
        <button class="btn btn-primary">Lưu thuộc tính</button></form>
    <?php else: ?>
        <?php
        $availableAttrs = $attrs['availableAttributes'] ?? [];
        $availableJson = json_encode($availableAttrs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $defaultNames = array_map(static fn (array $r): string => mb_strtolower(trim($r['name'])), $attrs['rows']);
        $defaultNamesJson = json_encode(array_values($defaultNames), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
        <form method="post" data-custom-attrs-form data-available-attrs="<?= e($availableJson ?: '[]') ?>" data-default-names="<?= e($defaultNamesJson ?: '[]') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="attributes">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="sku_id" value="0">

            <?php if ($attrs['rows']): ?>
                <div class="admin-fields">
                    <?php foreach ($attrs['rows'] as $attribute):
                        $key = (int) $attribute['id'];
                        $field = 'attr_' . $key;
                        $name = $attribute['name'] . ($attribute['unit'] ? ' (' . $attribute['unit'] . ')' : '');
                        if ($attribute['value_type'] === 'choice') adminField($name, $field, $attrs['selected'][$key][0] ?? '', 'select', ['' => 'Chưa đặt'] + ($attrs['options'][$key] ?? []), false);
                        elseif ($attribute['value_type'] === 'multi_choice') adminField($name, $field, $attrs['selected'][$key] ?? [], 'multi', $attrs['options'][$key] ?? [], false);
                        else adminField($name, $field, $attrs['values'][$key] ?? '', $attribute['value_type'] === 'number' ? 'number' : 'text', [], false);
                    endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary small mb-3">Danh mục này chưa có thuộc tính mặc định.</p>
            <?php endif; ?>

            <div class="custom-attrs-block">
                <h3>Thuộc tính riêng</h3>
                <p class="text-secondary small mb-3">Chỉ áp dụng cho sản phẩm này. Các sản phẩm khác trong danh mục vẫn giữ nguyên.</p>

                <div class="custom-attrs-rows" data-custom-attrs-rows>
                    <?php $rowIndex = 0; ?>
                    <?php foreach ($attrs['customExisting'] ?? [] as $attr): ?>
                        <?php
                        $rowKey = 'ex_' . (++$rowIndex);
                        $attrId = (int) $attr['id'];
                        $type = $attr['value_type'];
                        $opts = $attrs['options'][$attrId] ?? [];
                        $sel = array_map('strval', $attrs['selected'][$attrId] ?? []);
                        $val = $attrs['values'][$attrId] ?? '';
                        ?>
                        <div class="custom-attr-row" data-custom-row="existing" data-row-key="<?= e($rowKey) ?>">
                            <input type="hidden" name="custom_attr_row[]" value="<?= e($rowKey) ?>">
                            <label class="admin-field">
                                <span>Thuộc tính có sẵn</span>
                                <select class="form-select" name="custom_attr_id[]" data-existing-attr-select required>
                                    <option value="">Chọn thuộc tính</option>
                                    <?php foreach ($availableAttrs as $av): ?>
                                        <option value="<?= (int) $av['id'] ?>" <?= (int) $av['id'] === $attrId ? 'selected' : '' ?>><?= e($av['name'] . ($av['unit'] ? ' (' . $av['unit'] . ')' : '')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="admin-field" data-existing-value-wrap>
                                <span>Giá trị</span>
                                <?php if ($type === 'choice'): ?>
                                    <select class="form-select" name="custom_attr_val[<?= e($rowKey) ?>]" required>
                                        <option value="">Chọn giá trị</option>
                                        <?php foreach ($opts as $optId => $optLabel): ?>
                                            <option value="<?= (int) $optId ?>" <?= in_array((string) $optId, $sel, true) ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($type === 'multi_choice'): ?>
                                    <select class="form-select" name="custom_attr_val[<?= e($rowKey) ?>][]" multiple size="4" required>
                                        <?php foreach ($opts as $optId => $optLabel): ?>
                                            <option value="<?= (int) $optId ?>" <?= in_array((string) $optId, $sel, true) ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input class="form-control" type="<?= $type === 'number' ? 'number' : 'text' ?>" <?= $type === 'number' ? 'step="any"' : '' ?> name="custom_attr_val[<?= e($rowKey) ?>]" value="<?= e((string) $val) ?>" maxlength="<?= $type === 'number' ? 13 : 500 ?>" required>
                                <?php endif; ?>
                            </label>
                            <div class="custom-attr-remove-wrap">
                                <button type="button" class="btn btn-outline-danger" data-remove-custom-row>Xóa</button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($attrs['customNew'] ?? [] as $custom): ?>
                        <div class="custom-attr-row" data-custom-row="new">
                            <label class="admin-field">
                                <span>Tên thuộc tính mới</span>
                                <input class="form-control" type="text" name="new_attr_name[]" value="<?= e($custom['name']) ?>" maxlength="120" placeholder="Ví dụ: Kích thước" required>
                            </label>
                            <label class="admin-field">
                                <span>Giá trị</span>
                                <input class="form-control" type="text" name="new_attr_value[]" value="<?= e($custom['value_text']) ?>" maxlength="500" placeholder="Ví dụ: 2,7 cm × 110 cm" required>
                            </label>
                            <div class="custom-attr-remove-wrap">
                                <button type="button" class="btn btn-outline-danger" data-remove-custom-row>Xóa</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-outline-primary" data-add-existing-attr <?= !$availableAttrs ? 'disabled title="Không còn thuộc tính có sẵn nào ngoài danh mục"' : '' ?>>+ Chọn thuộc tính có sẵn</button>
                    <button type="button" class="btn btn-outline-primary" data-add-new-attr>+ Tự nhập thuộc tính mới</button>
                </div>
            </div>

            <div class="custom-attrs-footer">
                <span class="small text-secondary" data-attrs-dirty hidden>Chưa lưu thay đổi</span>
                <p class="alert alert-danger py-2 px-3 mb-0 flex-grow-1" data-attrs-error hidden role="alert"></p>
                <button class="btn btn-primary ms-auto" type="submit">Lưu thuộc tính</button>
            </div>
        </form>
    <?php endif; ?>
</section>

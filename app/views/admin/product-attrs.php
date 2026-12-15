<section class="admin-panel"><h2><?= $skuId?'Thuộc tính SKU':'Thuộc tính sản phẩm' ?></h2>
    <?php adminStart('attributes',$id); ?><input type="hidden" name="sku_id" value="<?= $skuId ?>">
    <div class="admin-fields">
        <?php foreach ($attrs['rows'] as $attribute):
            $key=(int)$attribute['id'];
            $field='attr_'.$key;
            $name=$attribute['name'].($attribute['unit']?' (' . $attribute['unit'] . ')':'');
            if ($attribute['value_type']==='choice') adminField($name,$field,$attrs['selected'][$key][0]??'','select',[''=>'Chưa đặt']+($attrs['options'][$key]??[]),false);
            elseif ($attribute['value_type']==='multi_choice') adminField($name,$field,$attrs['selected'][$key]??[],'multi',$attrs['options'][$key]??[],false);
            else adminField($name,$field,$attrs['values'][$key]??'',$attribute['value_type']==='number'?'number':'text',[],false);
        endforeach; ?>
    </div>
    <button class="btn btn-primary">Lưu thuộc tính</button></form>
</section>

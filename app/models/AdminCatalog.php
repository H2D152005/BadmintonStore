<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\AdminInput;
use Store\Helpers\HttpError;
use Store\Helpers\ProductUpload;
use Store\Services\CloudinaryService;

final class AdminCatalog
{
    private ?bool $cloudinaryColumns = null;
    private ?bool $customAttrTable = null;
    private ?bool $variantColorCols = null;
    private ?bool $imageColorCol = null;

    public function __construct(private readonly Sql $sql, private readonly AdminAudit $audit)
    {
    }

    public function products(int $page, string $query): array
    {
        $term = '%' . strtr($query, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        // SKU uses ascii_bin. Only bind ASCII search terms to this column.
        $skuFilter = '';
        $params = [$term];
        if ($query !== '' && preg_match('/\\A[\\x00-\\x7F]+\\z/', $query)) {
            $skuFilter = " OR EXISTS (
                SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.sku LIKE ? ESCAPE '!'
            )";
            $params[] = $term;
        }
        $offset = ($page-1)*30;
        return $this->sql->all("
            SELECT p.id,p.slug,p.name,p.status,c.name AS category,b.name AS brand,
                (SELECT MIN(v.price) FROM product_variants v WHERE v.product_id=p.id AND v.is_active=1) AS price
            FROM products p JOIN categories c ON c.id=p.category_id JOIN brands b ON b.id=p.brand_id
            WHERE p.name LIKE ? ESCAPE '!'$skuFilter
            ORDER BY p.id DESC LIMIT 31 OFFSET $offset
        ", $params);
    }

    public function product(int $id): array
    {
        return $this->sql->one('SELECT * FROM products WHERE id=?',[$id]) ?? throw new HttpError(404,'Không tìm thấy sản phẩm.');
    }

    public function choices(string $table): array
    {
        [$table, $value] = match ($table) {
            'categories'=>['categories','name'], 'brands'=>['brands','name'], 'attributes'=>['attributes','name'],
            'products'=>['products','name'], 'variants'=>['product_variants','sku'],
        };
        return $this->sql->run("SELECT id,$value FROM $table ORDER BY $value,id")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function sku(int $product, int $id): array
    {
        return $this->sql->one("
            SELECT pv.*,
                COALESCE((SELECT SUM(s.on_hand) FROM stock_levels s JOIN warehouses w ON w.id=s.warehouse_id AND w.is_active=1 WHERE s.variant_id=pv.id), 0) AS on_hand,
                COALESCE((SELECT SUM(s.reserved) FROM stock_levels s JOIN warehouses w ON w.id=s.warehouse_id AND w.is_active=1 WHERE s.variant_id=pv.id), 0) AS reserved
            FROM product_variants pv WHERE pv.product_id=? AND pv.id=?
        ",[$product,$id])
            ?? throw new HttpError(404,'Không tìm thấy SKU của sản phẩm.');
    }

    public function variants(int $product): array
    {
        return $this->sql->all("
            SELECT pv.*,
                COALESCE((SELECT SUM(s.on_hand) FROM stock_levels s JOIN warehouses w ON w.id=s.warehouse_id AND w.is_active=1 WHERE s.variant_id=pv.id), 0) AS on_hand,
                COALESCE((SELECT SUM(s.reserved) FROM stock_levels s JOIN warehouses w ON w.id=s.warehouse_id AND w.is_active=1 WHERE s.variant_id=pv.id), 0) AS reserved,
                COALESCE((SELECT SUM(s.on_hand - s.reserved) FROM stock_levels s JOIN warehouses w ON w.id=s.warehouse_id AND w.is_active=1 WHERE s.variant_id=pv.id), 0) AS stock
            FROM product_variants pv WHERE pv.product_id=? ORDER BY pv.sort_order,pv.id
        ",[$product]);
    }

    public function productColors(int $product): array
    {
        if (!$this->hasVariantColorCols()) {
            return [];
        }
        $rows = $this->sql->all(
            "SELECT DISTINCT color_name, color_hex FROM product_variants WHERE product_id=? AND color_name IS NOT NULL AND color_name <> '' ORDER BY color_name",
            [$product]
        );
        $colors = [];
        foreach ($rows as $row) {
            $colors[$row['color_name']] = $row['color_name'];
        }
        return $colors;
    }

    public function images(int $product): array
    {
        return $this->sql->all('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order,id',[$product]);
    }

    public function saveProduct(int $id, AdminInput $input): int
    {
        $category = $input->number('category_id');
        $brand = $input->number('brand_id');
        $status = $input->pick('status',['draft','active','archived']);
        $featured = $input->checked('featured');
        $args = [$category,$brand,$input->code('slug',180),$input->text('name',220),
            $input->text('summary',500,false) ?: null,$input->text('description',10000,false,true) ?: null,$status];
        return $this->sql->transaction(function () use ($id,$category,$status,$featured,$args): int {
            if ($id) {
                $old = $this->sql->one('SELECT category_id FROM products WHERE id=? FOR UPDATE',[$id])
                    ?? throw new HttpError(404,'Không tìm thấy sản phẩm.');
                $this->sql->run("
                    UPDATE products SET category_id=?,brand_id=?,slug=?,name=?,summary=?,description=?,status=?,
                    published_at=IF(?='active',COALESCE(published_at,UTC_TIMESTAMP(6)),published_at),
                    featured_at=IF(?,COALESCE(featured_at,UTC_TIMESTAMP(6)),NULL) WHERE id=?
                ", [...$args,$status,$featured,$id]);
                if ((int) $old['category_id'] !== $category) {
                    $this->pruneProductAttributes($id, $category);
                }
            } else {
                $this->sql->run("
                    INSERT INTO products(category_id,brand_id,slug,name,summary,description,status,published_at,featured_at)
                    VALUES(?,?,?,?,?,?,?,IF(?='active',UTC_TIMESTAMP(6),NULL),IF(?,UTC_TIMESTAMP(6),NULL))
                ", [...$args,$status,$featured]);
                $id=$this->sql->id();
            }
            $this->audit->record('save','products',$id);
            return $id;
        });
    }

    public function saveSku(int $product, int $sku, AdminInput $input): void
    {
        $price = $input->number('price',0,999999999999);
        $old = $input->number('compare_at_price',1,999999999999,true);
        if ($old !== null && $old <= $price) {
            throw new HttpError(422,'Giá gốc phải cao hơn giá bán hiện tại.');
        }

        $colorName = $input->text('color_name', 60, false);
        $colorHex = strtoupper($input->text('color_hex', 7, false));
        $sizeLabel = $input->text('size_label', 80, false);
        if ($colorName === '') {
            $colorHex = '';
        } elseif ($colorHex !== '' && !preg_match('/\A#[0-9A-F]{6}\z/D', $colorHex)) {
            throw new HttpError(422, 'Mã màu HEX phải có dạng #RRGGBB (ví dụ #F7A8C4).');
        }

        $displayName = $input->text('display_name', 160, false);
        if ($displayName === '') {
            $parts = array_filter([$colorName, $sizeLabel], static fn (string $v): bool => $v !== '');
            $displayName = $parts ? implode(' · ', $parts) : 'Tiêu chuẩn';
        }

        $optionKey = $input->text('option_key', 160, false);
        if ($optionKey === '') {
            $keyParts = [];
            if ($colorName !== '') $keyParts[] = 'color=' . self::asciiSlug($colorName);
            if ($sizeLabel !== '') $keyParts[] = 'size=' . self::asciiSlug($sizeLabel);
            $optionKey = $keyParts ? implode('|', $keyParts) : 'std';
        }
        if (!preg_match('/\A[A-Za-z0-9_=-]+(?:\|[A-Za-z0-9_=-]+)*\z/D', $optionKey)) {
            throw new HttpError(422,'Mã phiên bản có thể dùng dạng thuộc_tính=giá_trị, nối bằng dấu |.');
        }

        $stockOnHand = $input->number('stock_on_hand', 0, 1000000, true);
        $skuCode = $input->code('sku',64);
        $weight = $input->number('shipping_weight_g',1,1000000,true);
        $isActive = $input->checked('is_active');
        $sortOrder = $input->number('sort_order',0,65535);
        $hasColorCols = $this->hasVariantColorCols();

        $this->sql->transaction(function () use (
            $sku,$product,$skuCode,$optionKey,$displayName,$colorName,$colorHex,$sizeLabel,$price,$old,$weight,$isActive,$sortOrder,$stockOnHand,$hasColorCols
        ): void {
            $this->product($product);

            if ($hasColorCols && ($colorName !== '' || $sizeLabel !== '')) {
                $dup = $this->sql->one(
                    "SELECT id FROM product_variants
                     WHERE product_id=? AND id<>?
                       AND COALESCE(LOWER(color_name), '') = LOWER(?)
                       AND COALESCE(LOWER(size_label), '') = LOWER(?)
                     LIMIT 1",
                    [$product, $sku, $colorName, $sizeLabel]
                );
                if ($dup !== null) {
                    throw new HttpError(422, 'Tổ hợp màu sắc và kích thước/quy cách này đã tồn tại trên sản phẩm.');
                }
            }

            if ($sku) {
                $this->sku($product,$sku);
                if ($hasColorCols) {
                    $this->sql->run(
                        'UPDATE product_variants SET sku=?,option_key=?,display_name=?,color_name=?,color_hex=?,size_label=?,price=?,compare_at_price=?,
                            shipping_weight_g=?,is_active=?,sort_order=? WHERE product_id=? AND id=?',
                        [$skuCode,$optionKey,$displayName,$colorName!==''?$colorName:null,$colorHex!==''?$colorHex:null,$sizeLabel!==''?$sizeLabel:null,$price,$old,$weight,$isActive,$sortOrder,$product,$sku]
                    );
                } else {
                    $this->sql->run(
                        'UPDATE product_variants SET sku=?,option_key=?,display_name=?,price=?,compare_at_price=?,
                            shipping_weight_g=?,is_active=?,sort_order=? WHERE product_id=? AND id=?',
                        [$skuCode,$optionKey,$displayName,$price,$old,$weight,$isActive,$sortOrder,$product,$sku]
                    );
                }
            } else {
                if ($hasColorCols) {
                    $this->sql->run(
                        'INSERT INTO product_variants (sku,option_key,display_name,color_name,color_hex,size_label,price,compare_at_price,
                            shipping_weight_g,is_active,sort_order,product_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
                        [$skuCode,$optionKey,$displayName,$colorName!==''?$colorName:null,$colorHex!==''?$colorHex:null,$sizeLabel!==''?$sizeLabel:null,$price,$old,$weight,$isActive,$sortOrder,$product]
                    );
                } else {
                    $this->sql->run(
                        'INSERT INTO product_variants (sku,option_key,display_name,price,compare_at_price,
                            shipping_weight_g,is_active,sort_order,product_id) VALUES(?,?,?,?,?,?,?,?,?)',
                        [$skuCode,$optionKey,$displayName,$price,$old,$weight,$isActive,$sortOrder,$product]
                    );
                }
                $sku=$this->sql->id();
            }

            if ($stockOnHand !== null) {
                $warehouse = $this->sql->one('SELECT id FROM warehouses WHERE is_active=1 ORDER BY id LIMIT 1');
                if ($warehouse !== null) {
                    $wid = (int) $warehouse['id'];
                    $level = $this->sql->one('SELECT on_hand, reserved FROM stock_levels WHERE warehouse_id=? AND variant_id=? FOR UPDATE', [$wid, $sku]);
                    $reserved = (int) ($level['reserved'] ?? 0);
                    if ($stockOnHand < $reserved) {
                        throw new HttpError(422, 'Tồn kho thực không thể nhỏ hơn số lượng đang giữ cho đơn hàng (' . $reserved . ').');
                    }
                    $oldHand = (int) ($level['on_hand'] ?? 0);
                    if ($level === null) {
                        $this->sql->run(
                            'INSERT INTO stock_levels (warehouse_id, variant_id, on_hand, reserved, low_stock_threshold) VALUES (?, ?, ?, 0, 2)',
                            [$wid, $sku, $stockOnHand]
                        );
                    } else {
                        $this->sql->run('UPDATE stock_levels SET on_hand=? WHERE warehouse_id=? AND variant_id=?', [$stockOnHand, $wid, $sku]);
                    }
                    $delta = $stockOnHand - $oldHand;
                    if ($delta !== 0) {
                        $this->sql->run(
                            "INSERT INTO stock_movements (warehouse_id, variant_id, movement_type, quantity_delta, reserved_delta, reference_type, reference_id, actor_user_id, note)
                             VALUES (?, ?, 'adjustment', ?, 0, 'sku_admin', ?, ?, 'Cập nhật tồn kho từ trang sửa SKU')",
                            [$wid, $sku, $delta, $sku, $this->audit->actorId()]
                        );
                    }
                }
            }

            $this->audit->record('save','product_variants',$sku);
        });
    }

    public function addImage(int $product, AdminInput $input, array $upload, ?CloudinaryService $cloudinary = null): array
    {
        $this->product($product);
        $variant = $input->number('variant_id',1,PHP_INT_MAX,true);
        if ($variant !== null) $this->sku($product,$variant);
        $colorName = $input->text('color_name', 60, false);
        if ($variant !== null) {
            $colorName = '';
        }
        $alt = $input->text('alt_text',255,false);
        $sort = $input->number('sort_order',0,65535);
        $imageUrl = $input->text('image_url',500,false);
        $hasUpload = ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasUpload) {
            $stored = ProductUpload::store($upload, $cloudinary);
        } elseif ($imageUrl !== '') {
            $validatedUrl = ProductUpload::validateUrl($imageUrl);
            $stored = [
                'file_path' => $validatedUrl,
                'cloudinary_public_id' => null,
                'storage_provider' => str_starts_with(strtolower($validatedUrl), 'https://') ? 'external' : 'local',
            ];
        } else {
            throw new HttpError(422, 'Chọn tệp ảnh để tải lên hoặc nhập URL ảnh (https://...).');
        }

        $hasCols = $this->hasCloudinaryColumns();
        $hasColorCol = $this->hasImageColorCol();
        try {
            $imageId = $this->sql->transaction(function () use ($product,$variant,$colorName,$alt,$sort,$stored,$hasCols,$hasColorCol): int {
                $cols = ['product_id', 'variant_id'];
                $vals = [$product, $variant];
                if ($hasColorCol) {
                    $cols[] = 'color_name';
                    $vals[] = $colorName !== '' ? $colorName : null;
                }
                $cols[] = 'file_path';
                $vals[] = $stored['file_path'];
                if ($hasCols) {
                    $cols[] = 'cloudinary_public_id';
                    $vals[] = $stored['cloudinary_public_id'];
                    $cols[] = 'storage_provider';
                    $vals[] = $stored['storage_provider'];
                }
                $cols[] = 'alt_text';
                $vals[] = $alt ?: null;
                $cols[] = 'sort_order';
                $vals[] = $sort;

                $placeholders = implode(',', array_fill(0, count($cols), '?'));
                $this->sql->run('INSERT INTO product_images (' . implode(',', $cols) . ') VALUES(' . $placeholders . ')', $vals);
                $newId = $this->sql->id();
                $this->audit->record('upload','product_images',$newId);
                return $newId;
            });
        } catch (\Throwable $error) {
            if ($stored['storage_provider'] === 'cloudinary' && !empty($stored['cloudinary_public_id'])) {
                $cloudinary?->destroy($stored['cloudinary_public_id']);
            } elseif ($hasUpload && $stored['storage_provider'] === 'local') {
                ProductUpload::remove($stored['file_path']);
            }
            throw $error;
        }

        return $this->sql->one('SELECT * FROM product_images WHERE id=?', [$imageId]) ?? [
            'id' => $imageId,
            'product_id' => $product,
            'variant_id' => $variant,
            'color_name' => $colorName !== '' ? $colorName : null,
            'file_path' => $stored['file_path'],
            'alt_text' => $alt ?: null,
            'sort_order' => $sort,
        ];
    }

    public function updateImageOrder(int $product, int $imageId, int $sortOrder): void
    {
        $this->sql->transaction(function () use ($product,$imageId,$sortOrder): void {
            $this->sql->one('SELECT id FROM product_images WHERE product_id=? AND id=? FOR UPDATE', [$product,$imageId])
                ?? throw new HttpError(404,'Không tìm thấy ảnh.');
            $this->sql->run('UPDATE product_images SET sort_order=? WHERE product_id=? AND id=?', [$sortOrder,$product,$imageId]);
            $this->audit->record('update-order','product_images',$imageId);
        });
    }

    public function removeImage(int $product, int $id, ?CloudinaryService $cloudinary = null): void
    {
        $hasCols = $this->hasCloudinaryColumns();
        $select = $hasCols ? 'file_path, cloudinary_public_id, storage_provider' : 'file_path';
        $image = $this->sql->transaction(function () use ($product,$id,$select): array {
            $row = $this->sql->one("SELECT $select FROM product_images WHERE product_id=? AND id=? FOR UPDATE",[$product,$id])
                ?? throw new HttpError(404,'Không tìm thấy ảnh.');
            $this->sql->run('DELETE FROM product_images WHERE product_id=? AND id=?',[$product,$id]);
            $this->audit->record('delete','product_images',$id);
            return $row;
        });

        $path = (string) ($image['file_path'] ?? '');
        $publicId = (string) ($image['cloudinary_public_id'] ?? '');
        $provider = (string) ($image['storage_provider'] ?? '');

        if ($publicId !== '') {
            if (!$this->sql->one('SELECT id FROM product_images WHERE cloudinary_public_id=? LIMIT 1', [$publicId])) {
                $cloudinary?->destroy($publicId);
            }
            return;
        }

        if ($provider === 'external' || str_starts_with(strtolower($path), 'https://')) {
            return;
        }

        if (!$this->sql->one('SELECT id FROM product_images WHERE file_path=? LIMIT 1', [$path])) {
            ProductUpload::remove($path);
        }
    }

    private function hasCloudinaryColumns(): bool
    {
        if ($this->cloudinaryColumns !== null) {
            return $this->cloudinaryColumns;
        }
        $row = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_images' AND COLUMN_NAME = 'cloudinary_public_id' LIMIT 1"
        );
        return $this->cloudinaryColumns = ($row !== null);
    }

    public function taxonomy(string $section, int $id): array
    {
        $table=$section==='categories'?'categories':'brands';
        if ($id) {
            return $this->sql->one("SELECT * FROM $table WHERE id=?",[$id]) ?? throw new HttpError(404,'Không tìm thấy mục.');
        }
        return $this->sql->all("SELECT * FROM $table ORDER BY name,id");
    }

    public function saveTaxonomy(string $section, int $id, AdminInput $input): int
    {
        $name=$input->text('name',120);
        $slug=$input->code('slug',120);
        $active=$input->checked('is_active');
        return $this->sql->transaction(function () use ($section,$id,$name,$slug,$active,$input): int {
            if ($section==='brands') {
                if ($id) {
                    $this->taxonomy($section,$id);
                    $this->sql->run('UPDATE brands SET name=?,slug=?,is_active=? WHERE id=?',[$name,$slug,$active,$id]);
                } else {
                    $this->sql->run('INSERT INTO brands(name,slug,is_active) VALUES(?,?,?)',[$name,$slug,$active]);
                    $id=$this->sql->id();
                }
            } else {
                $parent=$input->number('parent_id',1,PHP_INT_MAX,true);
                $tree=array_column($this->sql->all('SELECT id,parent_id FROM categories ORDER BY id FOR UPDATE'), 'parent_id','id');
                if (($id && !array_key_exists($id,$tree)) || ($parent !== null && !array_key_exists($parent,$tree))) {
                    throw new HttpError(404,'Không tìm thấy danh mục.');
                }
                $seen = [];
                for ($node=$parent; $node !== null; $node=$tree[$node] ?? null) {
                    if ($node===$id || isset($seen[$node])) throw new HttpError(422,'Danh mục cha tạo vòng lặp.');
                    $seen[$node] = true;
                }
                $data=[$name,$slug,$active,$parent,$input->text('description',2000,false,true) ?: null,$input->number('sort_order',0,65535)];
                if ($id) {
                    $this->sql->run('UPDATE categories SET name=?,slug=?,is_active=?,parent_id=?,description=?,sort_order=? WHERE id=?',[...$data,$id]);
                } else {
                    $this->sql->run('INSERT INTO categories (name,slug,is_active,parent_id,description,sort_order) VALUES (?,?,?,?,?,?)',$data);
                    $id=$this->sql->id();
                }
                $this->categoryAttributes($id,$input->list('attributes'));
            }
            $this->audit->record('save',$section,$id);
            return $id;
        });
    }

    public function archive(string $section, int $id): void
    {
        $sql=match($section) {
            'products'=>"UPDATE products SET status='archived' WHERE id=?",
            'categories'=>'UPDATE categories SET is_active=0 WHERE id=?',
            'brands'=>'UPDATE brands SET is_active=0 WHERE id=?',
        };
        $this->sql->transaction(function () use ($section,$id,$sql): void {
            $section==='products' ? $this->product($id) : $this->taxonomy($section,$id);
            $this->sql->run($sql,[$id]);
            $this->audit->record('archive',$section,$id);
        });
    }

    public function assignments(int $category): array
    {
        return $this->sql->run('SELECT attribute_id FROM category_attributes WHERE category_id=?',[$category])->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function categoryAttributes(int $id, array $attributes): void
    {
        $previous=array_map('intval',$this->assignments($id));
        foreach (array_diff($attributes,$previous) as $attribute) {
            $this->sql->run('INSERT INTO category_attributes(category_id,attribute_id) VALUES(?,?)',[$id,$attribute]);
        }
        foreach (array_diff($previous,$attributes) as $attribute) {
            $this->sql->run('DELETE FROM category_attributes WHERE category_id=? AND attribute_id=?',[$id,$attribute]);
        }
    }

    public function attributes(int $category, string $scope, int $id): array
    {
        [$table,$key]=$scope==='variant'?['variant','variant_id']:['product','product_id'];
        $rows=$this->sql->all('SELECT a.* FROM category_attributes ca JOIN attributes a ON a.id=ca.attribute_id
            WHERE ca.category_id=? AND a.scope=? ORDER BY ca.sort_order,a.name',[$category,$scope]);
        $categoryAttrIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);

        $options=[]; $selected=[]; $values=[];
        foreach ($this->sql->all("SELECT attribute_id,option_id FROM {$table}_attribute_options WHERE $key=?",[$id]) as $row) {
            $selected[$row['attribute_id']][]=$row['option_id'];
        }
        foreach ($this->sql->all("SELECT attribute_id,number_value,text_value FROM {$table}_attribute_values WHERE $key=?",[$id]) as $row) {
            $values[$row['attribute_id']]=$row['number_value'] ?? $row['text_value'];
        }

        if ($scope === 'variant') {
            foreach ($this->sql->all('SELECT o.* FROM attribute_options o JOIN category_attributes ca ON ca.attribute_id=o.attribute_id
                WHERE ca.category_id=? ORDER BY o.sort_order,o.id',[$category]) as $option) {
                $options[$option['attribute_id']][$option['id']]=$option['label'];
            }
            return compact('rows','options','selected','values');
        }

        $allProductAttrs = $this->sql->all("SELECT * FROM attributes WHERE scope='product' ORDER BY name, id");
        $allAttrIds = array_map(static fn (array $r): int => (int) $r['id'], $allProductAttrs);
        if ($allAttrIds) {
            $placeholders = implode(',', array_fill(0, count($allAttrIds), '?'));
            foreach ($this->sql->all("SELECT o.* FROM attribute_options o WHERE o.attribute_id IN ($placeholders) ORDER BY o.sort_order,o.id", $allAttrIds) as $option) {
                $options[$option['attribute_id']][$option['id']]=$option['label'];
            }
        }

        $availableAttributes = [];
        $customExisting = [];
        foreach ($allProductAttrs as $attr) {
            $attrId = (int) $attr['id'];
            if (in_array($attrId, $categoryAttrIds, true)) {
                continue;
            }
            $availableAttributes[] = [
                'id' => $attrId,
                'name' => $attr['name'],
                'value_type' => $attr['value_type'],
                'unit' => $attr['unit'],
                'options' => $options[$attrId] ?? [],
            ];
            if (isset($selected[$attrId]) || array_key_exists($attrId, $values)) {
                $customExisting[] = $attr;
            }
        }

        $customNew = $this->hasCustomAttrTable()
            ? $this->sql->all('SELECT id, name, value_text FROM product_custom_attributes WHERE product_id=? ORDER BY sort_order, id', [$id])
            : [];

        return compact('rows','options','selected','values','availableAttributes','customExisting','customNew');
    }

    public function saveAttributes(int $product,int $sku,AdminInput $input): void
    {
        $scope=$sku?'variant':'product';
        $id=$sku ?: $product;
        $key=$scope.'_id';
        $this->sql->transaction(function () use ($product,$sku,$scope,$key,$id,$input): void {
            $record=$this->sql->one('SELECT category_id FROM products WHERE id=? FOR UPDATE',[$product])
                ?? throw new HttpError(404,'Không tìm thấy sản phẩm.');
            if ($sku) $this->sku($product,$sku);
            $set=$this->attributes((int) $record['category_id'],$scope,$id);
            $usedNames = [];

            foreach ($set['rows'] as $attribute) {
                $attributeId=(int) $attribute['id'];
                $usedNames[mb_strtolower(trim($attribute['name']))] = true;
                $type=$attribute['value_type'];
                $field='attr_'.$attributeId;
                if ($type==='choice' || $type==='multi_choice') {
                    $ids=$type==='choice' ? array_filter([$input->number($field,1,PHP_INT_MAX,true)]) : $input->list($field);
                    if (array_diff($ids,array_keys($set['options'][$attributeId] ?? []))) {
                        throw new HttpError(422,'Phương án thuộc tính không hợp lệ.');
                    }
                    $this->sql->run("DELETE FROM {$scope}_attribute_options WHERE $key=? AND attribute_id=?",[$id,$attributeId]);
                    foreach ($ids as $option) {
                        $this->sql->run("INSERT INTO {$scope}_attribute_options ($key,attribute_id,option_id,value_type,scope)
                            VALUES(?,?,?,?,?)",[$id,$attributeId,$option,$type,$scope]);
                    }
                } else {
                    $value=$input->text($field,$type==='number'?13:500,false);
                    if ($type==='number' && $value!=='' && !preg_match('/\A-?[0-9]{1,9}(?:\.[0-9]{1,3})?\z/D',$value)) {
                        throw new HttpError(422,'Thuộc tính số nhận tối đa 3 chữ số thập phân.');
                    }
                    $this->sql->run("DELETE FROM {$scope}_attribute_values WHERE $key=? AND attribute_id=?",[$id,$attributeId]);
                    if ($value!=='') {
                        $this->sql->run("INSERT INTO {$scope}_attribute_values ($key,attribute_id,value_type,scope,number_value,text_value)
                            VALUES(?,?,?,?,?,?)",[$id,$attributeId,$type,$scope,$type==='number'?$value:null,$type==='text'?$value:null]);
                    }
                }
            }

            if ($scope === 'product') {
                $availableById = array_column($set['availableAttributes'] ?? [], null, 'id');
                $categoryAttrIds = array_map(static fn (array $r): int => (int) $r['id'], $set['rows']);
                if ($categoryAttrIds) {
                    $ph = implode(',', array_fill(0, count($categoryAttrIds), '?'));
                    $this->sql->run("DELETE FROM product_attribute_options WHERE product_id=? AND attribute_id NOT IN ($ph)", [$id, ...$categoryAttrIds]);
                    $this->sql->run("DELETE FROM product_attribute_values WHERE product_id=? AND attribute_id NOT IN ($ph)", [$id, ...$categoryAttrIds]);
                } else {
                    $this->sql->run('DELETE FROM product_attribute_options WHERE product_id=?', [$id]);
                    $this->sql->run('DELETE FROM product_attribute_values WHERE product_id=?', [$id]);
                }

                $postedCustomIds = $_POST['custom_attr_id'] ?? [];
                $postedRowKeys = $_POST['custom_attr_row'] ?? [];
                $postedCustomVals = $_POST['custom_attr_val'] ?? [];
                if (is_array($postedCustomIds) && is_array($postedRowKeys)) {
                    foreach ($postedCustomIds as $idx => $rawAttrId) {
                        $attrId = filter_var($rawAttrId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        if ($attrId === false) {
                            continue;
                        }
                        if (!isset($availableById[$attrId])) {
                            throw new HttpError(422, 'Thuộc tính có sẵn đã chọn không hợp lệ hoặc đã thuộc danh mục.');
                        }
                        $attr = $availableById[$attrId];
                        $normName = mb_strtolower(trim($attr['name']));
                        if (isset($usedNames[$normName])) {
                            throw new HttpError(422, 'Không được chọn trùng tên thuộc tính “' . $attr['name'] . '”.');
                        }
                        $usedNames[$normName] = true;

                        $rowKey = (string) ($postedRowKeys[$idx] ?? '');
                        $rawVal = $postedCustomVals[$rowKey] ?? '';
                        $type = $attr['value_type'];

                        if ($type === 'choice' || $type === 'multi_choice') {
                            $optIds = is_array($rawVal) ? $rawVal : [$rawVal];
                            $optIds = array_values(array_unique(array_filter(
                                array_map(static fn ($v) => filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $optIds),
                                static fn ($v): bool => $v !== false
                            )));
                            if (!$optIds) {
                                throw new HttpError(422, 'Hãy chọn giá trị cho thuộc tính “' . $attr['name'] . '”.');
                            }
                            if (array_diff($optIds, array_keys($attr['options']))) {
                                throw new HttpError(422, 'Giá trị lựa chọn của “' . $attr['name'] . '” không hợp lệ.');
                            }
                            foreach ($optIds as $optId) {
                                $this->sql->run(
                                    'INSERT INTO product_attribute_options (product_id, attribute_id, option_id, value_type, scope) VALUES (?, ?, ?, ?, ?)',
                                    [$id, $attrId, $optId, $type, 'product']
                                );
                            }
                        } else {
                            $val = is_string($rawVal) ? trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $rawVal)) : '';
                            if ($val === '') {
                                throw new HttpError(422, 'Hãy nhập giá trị cho thuộc tính “' . $attr['name'] . '”.');
                            }
                            if ($type === 'number' && !preg_match('/\A-?[0-9]{1,9}(?:\.[0-9]{1,3})?\z/D', $val)) {
                                throw new HttpError(422, 'Giá trị của “' . $attr['name'] . '” phải là số (tối đa 3 chữ số thập phân).');
                            }
                            if (mb_strlen($val) > 500) {
                                throw new HttpError(422, 'Giá trị của “' . $attr['name'] . '” tối đa 500 ký tự.');
                            }
                            $this->sql->run(
                                'INSERT INTO product_attribute_values (product_id, attribute_id, value_type, scope, number_value, text_value) VALUES (?, ?, ?, ?, ?, ?)',
                                [$id, $attrId, $type, 'product', $type === 'number' ? $val : null, $type === 'text' ? $val : null]
                            );
                        }
                    }
                }

                $newNames = $_POST['new_attr_name'] ?? [];
                $newValues = $_POST['new_attr_value'] ?? [];
                $customRowsToSave = [];
                if (is_array($newNames) && is_array($newValues)) {
                    foreach ($newNames as $idx => $rawName) {
                        $name = is_string($rawName) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $rawName)) : '';
                        $val = is_string($newValues[$idx] ?? null) ? trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $newValues[$idx])) : '';
                        if ($name === '' && $val === '') {
                            continue;
                        }
                        if ($name === '' || $val === '') {
                            throw new HttpError(422, 'Thuộc tính tự nhập cần điền đầy đủ cả tên thuộc tính và giá trị.');
                        }
                        if (mb_strlen($name) > 120 || mb_strlen($val) > 500) {
                            throw new HttpError(422, 'Tên thuộc tính tối đa 120 ký tự và giá trị tối đa 500 ký tự.');
                        }
                        $norm = mb_strtolower($name);
                        if (isset($usedNames[$norm])) {
                            throw new HttpError(422, 'Không được trùng tên thuộc tính “' . $name . '”.');
                        }
                        $usedNames[$norm] = true;
                        $customRowsToSave[] = [$name, $val];
                    }
                }

                if ($this->hasCustomAttrTable()) {
                    $this->sql->run('DELETE FROM product_custom_attributes WHERE product_id=?', [$id]);
                    foreach ($customRowsToSave as $sort => [$name, $val]) {
                        $this->sql->run(
                            'INSERT INTO product_custom_attributes (product_id, name, value_text, sort_order) VALUES (?, ?, ?, ?)',
                            [$id, $name, $val, $sort]
                        );
                    }
                } elseif ($customRowsToSave) {
                    throw new HttpError(422, 'Cơ sở dữ liệu chưa có bảng product_custom_attributes. Hãy chạy file migration 003_product_custom_attributes.sql trước.');
                }
            }

            $this->audit->record('save','attributes_'.$scope,$id);
        });
    }

    private function hasCustomAttrTable(): bool
    {
        if ($this->customAttrTable !== null) {
            return $this->customAttrTable;
        }
        $row = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_custom_attributes' LIMIT 1"
        );
        return $this->customAttrTable = ($row !== null);
    }

    private function hasVariantColorCols(): bool
    {
        if ($this->variantColorCols !== null) {
            return $this->variantColorCols;
        }
        $row = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND COLUMN_NAME = 'color_name' LIMIT 1"
        );
        return $this->variantColorCols = ($row !== null);
    }

    private function hasImageColorCol(): bool
    {
        if ($this->imageColorCol !== null) {
            return $this->imageColorCol;
        }
        $row = $this->sql->one(
            "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_images' AND COLUMN_NAME = 'color_name' LIMIT 1"
        );
        return $this->imageColorCol = ($row !== null);
    }

    private static function asciiSlug(string $value): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        ];
        $lower = strtr(mb_strtolower(trim($value)), $map);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $lower), '-');
        return $slug !== '' ? $slug : 'opt';
    }

    private function pruneProductAttributes(int $id,int $category): void
    {
        foreach (['options','values'] as $part) {
            $this->sql->run("DELETE a FROM product_attribute_{$part} a LEFT JOIN category_attributes ca
                ON ca.attribute_id=a.attribute_id AND ca.category_id=? WHERE a.product_id=? AND ca.attribute_id IS NULL",[$category,$id]);
            $this->sql->run("DELETE a FROM variant_attribute_{$part} a JOIN product_variants v ON v.id=a.variant_id
                LEFT JOIN category_attributes ca ON ca.attribute_id=a.attribute_id AND ca.category_id=?
                WHERE v.product_id=? AND ca.attribute_id IS NULL",[$category,$id]);
        }
    }

    public function definition(int $id): array
    {
        return $this->sql->one('SELECT * FROM attributes WHERE id=?',[$id]) ?? throw new HttpError(404,'Không tìm thấy thuộc tính.');
    }

    public function definitions(): array
    {
        return $this->sql->all('SELECT * FROM attributes ORDER BY scope,name');
    }

    public function attributeOptions(int $id): array
    {
        return $this->sql->all('SELECT * FROM attribute_options WHERE attribute_id=? ORDER BY sort_order,id',[$id]);
    }

    public function saveDefinition(int $id,AdminInput $input): int
    {
        $name=$input->text('name',120);
        $code=$input->code('code',64);
        $unit=$input->text('unit',24,false) ?: null;
        return $this->sql->transaction(function () use ($id,$name,$code,$unit,$input): int {
            $old=$id ? $this->definition($id) : null;
            $type=$old['value_type'] ?? $input->pick('value_type',['choice','multi_choice','number','text']);
            $scope=$old['scope'] ?? $input->pick('scope',['product','variant']);
            if ($type!=='number' && $unit!==null) throw new HttpError(422,'Chỉ thuộc tính số có đơn vị.');
            if ($id) {
                $this->sql->run('UPDATE attributes SET name=?,unit=? WHERE id=?',[$name,$unit,$id]);
            } else {
                $this->sql->run('INSERT INTO attributes (code,name,value_type,scope,unit) VALUES(?,?,?,?,?)',[$code,$name,$type,$scope,$unit]);
                $id=$this->sql->id();
            }
            $this->audit->record('save','attributes',$id);
            return $id;
        });
    }

    public function saveOption(int $id,int $option,AdminInput $input): void
    {
        $type=$this->definition($id)['value_type'];
        if (!in_array($type,['choice','multi_choice'],true)) throw new HttpError(422,'Thuộc tính này không dùng lựa chọn.');
        $data=[$input->code('code',64),$input->text('label',130),$input->number('sort_order',0,65535)];
        $this->sql->transaction(function () use ($id,$option,$type,$data): void {
            if ($option) {
                if (!$this->sql->one('SELECT id FROM attribute_options WHERE id=? AND attribute_id=?',[$option,$id])) {
                    throw new HttpError(404,'Không tìm thấy lựa chọn của thuộc tính.');
                }
                $this->sql->run('UPDATE attribute_options SET code=?,label=?,sort_order=? WHERE id=? AND attribute_id=?',[...$data,$option,$id]);
            } else {
                $this->sql->run('INSERT INTO attribute_options (code,label,sort_order,attribute_id,value_type) VALUES(?,?,?,?,?)',[...$data,$id,$type]);
                $option=$this->sql->id();
            }
            $this->audit->record('save','attribute_options',$option);
        });
    }
}

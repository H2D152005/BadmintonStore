<?php
declare(strict_types=1);
namespace Store\Models;

use Store\Helpers\{HttpError,Response,AdminInput,ProductUpload};
use Store\Services\CloudinaryService;
use PDOException;

final class DataHub
{
    public const RIGHTS=['catalog.manage','inventory.manage','promotions.manage','customers.read','users.roles.manage','shipments.manage','payments.manage','orders.manage'];
    private const SHEETS=[
        'DanhMuc'=>[0,'Danh mục','Slug|Tên|Slug cha','Tạo mới. Đặt danh mục cha trước con.'],
        'ThuongHieu'=>[0,'Thương hiệu','Slug|Tên','Tạo mới. Slug viết thường, dùng gạch ngang.'],
        'SanPham'=>[0,'Sản phẩm','Slug|Tên|Danh mục|Thương hiệu|Trạng thái|Tóm tắt|Mô tả|Nổi bật','Tạo mới. Tham chiếu bằng slug. draft hoặc active. Nổi bật 1 hoặc 0.'],
        'BienThe'=>[0,'Biến thể SKU','SKU|Slug|Tên phiên bản|Mã phiên bản|Màu|HEX|Kích thước|Giá bán|Giá gốc','Tạo SKU mới. Ví dụ color=red|size=m, #FF0000. Giá nguyên VND.'],
        'GiaBan'=>[0,'Cập nhật giá','SKU|Giá bán|Giá gốc','Đổi giá SKU hiện có. Để trống giá gốc để xóa giá gốc.'],
        'ThuocTinh'=>[0,'Thuộc tính','Slug|SKU|Mã thuộc tính|Giá trị','Mã đã gán danh mục. Chọn theo mã lựa chọn, nối bằng |. Bỏ trống SKU cho cấp sản phẩm.'],
        'Rieng'=>[0,'Thông số riêng','Slug|Tên|Giá trị','Thêm thông số văn bản riêng cho sản phẩm.'],
        'HinhAnh'=>[0,'Ảnh sản phẩm','Slug|SKU|URL|Thứ tự|Mô tả','URL HTTPS. Bỏ trống SKU cho ảnh chung.'],
        'TonKho'=>[1,'Nhập và kiểm kê','Mã kho|SKU|Thao tác|Số lượng','NHAP cộng thêm, XUAT trừ, KIEMKE đặt tồn thực kể cả 0. Để trống số lượng để bỏ qua.'],
        'KhuyenMai'=>[2,'Mã giảm giá','Mã|Tên|Loại|Mức giảm|Đơn tối thiểu|Bắt đầu|Kết thúc|Lượt dùng','Tạo mã giảm tiền hàng toàn cửa hàng. percent hoặc fixed. Giờ VN dạng 2026-12-31T23:59, kết thúc và lượt dùng tùy chọn.'],
        'KhachHang'=>[3,'Khách hàng','Email|Họ tên|Điện thoại','Admin tạo hồ sơ khách hàng mới ở trạng thái khóa, không nhập mật khẩu.'],
        'VanDon'=>[5,'Vận đơn','Mã đơn|ID kiện|Đơn vị|Mã vận đơn','Chỉ kiện đang chuẩn bị hoặc đang giao thuộc đơn đã xuất kho.'],
        'BaoCaoKho'=>[1,'Tồn kho','Mã kho|SKU|Tồn thực|Đang giữ|Khả dụng',''],
        'LichSuKho'=>[1,'Biến động kho','Ngày giờ VN|Kho|SKU|Loại|Thay đổi|Giữ|Người thực hiện|Ghi chú',''],
        'DoanhThu'=>[6,'Doanh thu ngày','Ngày VN|Đã thu|Đã hoàn|Thuần',''],
        'BanChay'=>[7,'Bán chạy','Slug|Sản phẩm|Đơn vị đã bán|Tiền hàng trước giảm',''],
        'TuDien'=>[0,'Mã thuộc tính','Danh mục|Cấp|Mã|Tên|Kiểu|Mã lựa chọn|Nhãn',''],
    ];
    private array $columns=[];
    private string $color, $hex;
    private array $seen=[];
    private array $meta=[];
    private bool $canQuickStock=false;
    private bool $canCatalog=false;

    public function __construct(private Sql $sql,private int $actor, callable $allows, private ?CloudinaryService $cloudinary=null)
    {
        $this->canQuickStock=(bool)$allows('inventory.manage');
        $this->canCatalog=(bool)$allows('catalog.manage');
        foreach(self::SHEETS as $name=>[$right,$label,$fields,$help]){
            $admin=$name==='KhachHang' && $allows('users.roles.manage') && $sql->one("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.code='administrator'",[$actor]);
            if(!$allows(self::RIGHTS[$right]) && !$admin) continue;
            if($name==='KhachHang' && !$admin) $help='';
            $this->meta[$name]=['title'=>$label,'fields'=>explode('|',$fields),'hint'=>$help];
        }
        foreach($sql->all("SELECT TABLE_NAME AS t,COLUMN_NAME AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name IN ('products','product_variants','product_custom_attributes','product_images')") as $r)
            $this->columns[$r['t']][$r['c']]=true;
        $this->color=isset($this->columns['product_variants']['color_name'])?'color_name':'swatch_name';
        $this->hex=$this->color==='color_name'?'color_hex':'swatch_hex';
    }

    private function hasImportsTable():bool
    {
        return (bool)$this->sql->one("SELECT 1 AS ok FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='data_imports' LIMIT 1");
    }

    public function page():array
    {
        $warehouses=$this->canQuickStock
            ? $this->sql->all('SELECT id,code,name FROM warehouses WHERE is_active=1 ORDER BY id')
            : [];
        $history=$this->hasImportsTable()
            ? $this->sql->all('SELECT ref,sheets,row_count,created_at FROM data_imports WHERE actor=? ORDER BY id DESC LIMIT 20',[$this->actor])
            : [];
        return [
            'hubSheets'=>$this->meta,
            'hubHistory'=>$history,
            'hubWarehouses'=>$warehouses,
            'hubCanQuickStock'=>$this->canQuickStock,
            'hubCanCatalog'=>$this->canCatalog,
            'hubHasImportsTable'=>$this->hasImportsTable(),
        ];
    }

    private function fail(string $message):never {throw new HttpError(422,$message);}
    private function unique(string ...$key):void
    {
        $k=json_encode($key);
        if(isset($this->seen[$k]))$this->fail('Trùng khóa trong tệp.');
        $this->seen[$k]=true;
    }

    public function handle(array $post):never
    {
        try{
            $task=$post['task']??'';
            if($task==='quick-template'){
                if(!$this->canQuickStock)$this->fail('Bạn không có quyền nhập kho.');
                Response::json(['rows'=>$this->quickTemplate((int)($post['warehouse_id']??0))]);
            }
            if($task==='color-image-template'){
                if(!$this->canCatalog)$this->fail('Bạn không có quyền quản lý ảnh sản phẩm.');
                Response::json(['rows'=>$this->colorImageTemplate((int)($post['product_id']??0))]);
            }
            if($task==='color-image-commit'){
                if(!$this->canCatalog)$this->fail('Bạn không có quyền quản lý ảnh sản phẩm.');
                Response::json($this->commitColorImage($post,$_FILES['image']??[]));
            }
            $data=json_decode((string)($post['payload']??''),true,10,JSON_THROW_ON_ERROR);
            if(!is_array($data)||!$data)$this->fail('Chưa có dữ liệu.');
            if($task==='color-image-preview'){
                if(!$this->canCatalog)$this->fail('Bạn không có quyền quản lý ảnh sản phẩm.');
                $onlySlug=trim((string)($post['only_slug']??''));
                Response::json($this->previewColorImages($data,$onlySlug));
            }
            if($task==='export'){
                $result=[];
                foreach(array_unique($data) as $name){
                    if(!isset($this->meta[$name]))$this->fail('Không có quyền xuất sheet này.');
                    $result[$name]=$this->export($name);
                }
                Response::json(['sheets'=>$result]);
            }
            if(in_array($task,['quick-preview','quick-commit'],true)){
                if(!$this->canQuickStock)$this->fail('Bạn không có quyền nhập kho.');
                $warehouseId=(int)($post['warehouse_id']??0);
                $ref=strtoupper(trim((string)($post['ref']??'')));
                $fileHash=strtolower(trim((string)($post['file_hash']??'')));
                $out=$this->applyQuickStock($data,$warehouseId,$ref,$fileHash,$task==='quick-commit');
                Response::json($out);
            }
            if(!in_array($task,['preview','commit'],true))$this->fail('Thao tác không hợp lệ.');
            $ref=strtoupper(trim((string)($post['ref']??'')));
            if(!preg_match('/^[A-Z0-9][A-Z0-9_.-]{0,47}$/D',$ref))$this->fail('Mã phiếu cần 1–48 ký tự không dấu.');
            $out=$this->apply($data,$ref,$task==='commit');
            Response::json($out);
        }catch(HttpError $e){Response::json(['error'=>$e->getMessage()],422);}
        catch(\Throwable $e){
            error_log('DataHub '.get_class($e).' '.$e->getCode().' line '.$e->getLine());
            Response::json(['error'=>'Lỗi xử lý. Kiểm tra cấu trúc bảng, dữ liệu và lịch sử phiếu.'],409);
        }
    }

    public function quickTemplate(int $warehouseId=0):array
    {
        $warehouses=$this->sql->all('SELECT id FROM warehouses WHERE is_active=1 ORDER BY id');
        if(!$warehouses)$this->fail('Chưa có kho nào đang hoạt động.');
        $wid=$warehouseId ?: (int)$warehouses[0]['id'];
        $colorCol=isset($this->columns['product_variants'][$this->color]) ? "COALESCE(v.{$this->color},'')" : "''";
        $sizeCol=isset($this->columns['product_variants']['size_label']) ? "COALESCE(v.size_label,v.display_name)" : "v.display_name";
        return $this->sql->run("
            SELECT v.sku, NULL AS qty, p.name, $colorCol, $sizeCol, COALESCE(s.on_hand,0)
            FROM product_variants v
            JOIN products p ON p.id=v.product_id
            LEFT JOIN stock_levels s ON s.variant_id=v.id AND s.warehouse_id=?
            ORDER BY p.name, v.sort_order, v.sku
            LIMIT 20000
        ",[$wid])->fetchAll(\PDO::FETCH_NUM);
    }

    public function colorImageTemplate(int $productId=0):array
    {
        $hasColor=isset($this->columns['product_variants'][$this->color]);
        if(!$hasColor)$this->fail('Cơ sở dữ liệu chưa có cột màu sắc. Hãy chạy migration 004_variant_color_size.sql trước.');
        $where=$productId>0 ? 'WHERE p.id=? AND ' : 'WHERE ';
        $params=$productId>0 ? [$productId] : [];
        $rows=$this->sql->all("
            SELECT p.slug, p.name, v.{$this->color} AS color_name
            FROM product_variants v
            JOIN products p ON p.id=v.product_id
            {$where}v.{$this->color} IS NOT NULL AND v.{$this->color}<>''
            GROUP BY p.id, p.slug, p.name, v.{$this->color}
            ORDER BY p.slug, v.{$this->color}
            LIMIT 5000
        ",$params);
        $out=[];
        $orders=[];
        foreach($rows as $r){
            $slug=$r['slug'];
            $orders[$slug]=($orders[$slug]??0)+1;
            $colorSlug=self::normalizeColorKey($r['color_name']);
            $out[]=[$slug,$r['color_name'],$slug.'_'.$colorSlug.'.png',$orders[$slug],$r['name'].' '.$r['color_name']];
        }
        return $out;
    }

    public function previewColorImages(array $rows,string $onlySlug=''):array
    {
        $hasColor=isset($this->columns['product_variants'][$this->color]) && isset($this->columns['product_images']['color_name']);
        if(!$hasColor)$this->fail('Cơ sở dữ liệu chưa có cột màu sắc. Hãy chạy migration 004_variant_color_size.sql trước.');
        if(!$rows || count($rows)>500)$this->fail('Mỗi lần nhập tối đa 500 ảnh.');

        $plan=[];
        $counts=['valid'=>0,'duplicate'=>0,'missing'=>0,'error'=>0];
        $seen=[];
        $productCache=[];

        foreach($rows as $idx=>$row){
            if(!is_array($row))continue;
            $slug=trim((string)($row['slug']??''));
            $colorInput=trim((string)($row['color_name']??''));
            $filename=trim((string)($row['filename']??''));
            $sort=max(0,min(65535,(int)($row['sort_order']??0)));
            $alt=trim((string)($row['alt_text']??''));
            $hasFile=!empty($row['has_file']);
            $isUrl=!empty($row['is_url']);

            $error='';
            $isDuplicate=false;
            $isMissing=false;
            $productId=0;
            $productName='—';
            $matchedColor=$colorInput;
            $skuCount=0;

            if($slug===''){
                $error='Thiếu slug sản phẩm.';
            }elseif($onlySlug!=='' && $slug!==$onlySlug){
                $error="Chỉ được nhập ảnh cho sản phẩm $onlySlug.";
            }else{
                if(!array_key_exists($slug,$productCache)){
                    $p=$this->sql->one('SELECT id,name FROM products WHERE slug=?',[$slug]);
                    if($p){
                        $variants=$this->sql->all("SELECT {$this->color} AS color_name, COUNT(*) AS cnt FROM product_variants WHERE product_id=? AND {$this->color} IS NOT NULL AND {$this->color}<>'' GROUP BY {$this->color}",[(int)$p['id']]);
                        $colorMap=[];
                        foreach($variants as $v){
                            $k=self::normalizeColorKey($v['color_name']);
                            $colorMap[$k][]=['name'=>$v['color_name'],'count'=>(int)$v['cnt']];
                        }
                        $existingImgs=$this->sql->all("SELECT color_name FROM product_images WHERE product_id=? AND color_name IS NOT NULL AND color_name<>''",[(int)$p['id']]);
                        $existingMap=[];
                        foreach($existingImgs as $ei){
                            $existingMap[self::normalizeColorKey($ei['color_name'])]=true;
                        }
                        $productCache[$slug]=['id'=>(int)$p['id'],'name'=>$p['name'],'colors'=>$colorMap,'existing'=>$existingMap];
                    }else{
                        $productCache[$slug]=null;
                    }
                }
                $cached=$productCache[$slug];
                if(!$cached){
                    $error="Không tìm thấy sản phẩm có slug $slug.";
                }else{
                    $productId=$cached['id'];
                    $productName=$cached['name'];
                    $cKey=self::normalizeColorKey($colorInput);
                    if($cKey===''){
                        $error='Thiếu tên màu sắc.';
                    }elseif(!isset($cached['colors'][$cKey])){
                        $error="Sản phẩm không có màu “{$colorInput}”.";
                    }elseif(count($cached['colors'][$cKey])>1){
                        $error="Có nhiều màu khớp “{$colorInput}”, hãy ghi rõ hơn.";
                    }else{
                        $matched=$cached['colors'][$cKey][0];
                        $matchedColor=$matched['name'];
                        $skuCount=$matched['count'];
                        $dupKey=$slug.'|'.$cKey;
                        if(isset($seen[$dupKey])){
                            $error="Trùng màu {$matchedColor} của sản phẩm $slug trong danh sách.";
                        }else{
                            $seen[$dupKey]=true;
                            if(isset($cached['existing'][$cKey])){
                                $isDuplicate=true;
                            }
                        }
                    }
                }
            }

            if($error==='' && !$hasFile && !$isUrl){
                $isMissing=true;
                $error=$filename!=='' ? "Không tìm thấy tệp ảnh “{$filename}” trong ZIP." : 'Thiếu tệp ảnh hoặc URL HTTPS.';
            }

            if($error!==''){
                if($isMissing)$counts['missing']++;
                else $counts['error']++;
            }elseif($isDuplicate){
                $counts['duplicate']++;
            }else{
                $counts['valid']++;
            }

            $plan[]=[
                'index'=>(int)$idx,
                'product_id'=>$productId,
                'product_name'=>$productName,
                'slug'=>$slug,
                'color_name'=>$matchedColor,
                'filename'=>$filename,
                'sort_order'=>$sort,
                'alt_text'=>$alt,
                'sku_count'=>$skuCount,
                'is_duplicate'=>$isDuplicate,
                'is_missing'=>$isMissing,
                'error'=>$error,
                'status'=>$error!=='' ? $error : ($isDuplicate ? 'Đã có ảnh (sẽ bỏ qua hoặc cập nhật)' : 'Hợp lệ'),
            ];
        }

        return ['plan'=>$plan,'counts'=>$counts];
    }

    public function commitColorImage(array $post,array $upload):array
    {
        if(!isset($this->columns['product_images']['color_name']))$this->fail('Thiếu cột product_images.color_name.');
        $productId=(int)($post['product_id']??0);
        $colorName=trim((string)($post['color_name']??''));
        $sort=max(0,min(65535,(int)($post['sort_order']??0)));
        $alt=mb_substr(trim((string)($post['alt_text']??'')),0,255);
        $dupMode=($post['duplicate_mode']??'skip')==='replace' ? 'replace' : 'skip';
        $imageUrl=trim((string)($post['image_url']??''));

        if($productId<1 || $colorName==='')$this->fail('Thiếu thông tin sản phẩm hoặc màu sắc.');
        $p=$this->sql->one('SELECT id,slug FROM products WHERE id=?',[$productId]);
        if(!$p)$this->fail('Không tìm thấy sản phẩm.');

        $existing=$this->sql->all('SELECT id,file_path,cloudinary_public_id,storage_provider FROM product_images WHERE product_id=? AND color_name=?',[$productId,$colorName]);
        if($existing && $dupMode==='skip'){
            return ['ok'=>true,'status'=>'skipped'];
        }

        $hasUpload=($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
        if($hasUpload){
            $stored=ProductUpload::store($upload,$this->cloudinary);
        }elseif($imageUrl!==''){
            $validatedUrl=ProductUpload::validateUrl($imageUrl);
            $stored=[
                'file_path'=>$validatedUrl,
                'cloudinary_public_id'=>null,
                'storage_provider'=>str_starts_with(strtolower($validatedUrl),'https://')?'external':'local',
            ];
        }else{
            $this->fail('Thiếu tệp ảnh hoặc URL HTTPS.');
        }

        $hasCloudCols=isset($this->columns['product_images']['cloudinary_public_id']);
        try{
            $this->sql->transaction(function() use ($productId,$colorName,$sort,$alt,$stored,$existing,$dupMode,$hasCloudCols):void{
                if($existing && $dupMode==='replace'){
                    foreach($existing as $old){
                        $this->sql->run('DELETE FROM product_images WHERE id=?',[(int)$old['id']]);
                    }
                }
                if($hasCloudCols){
                    $this->sql->run(
                        'INSERT INTO product_images(product_id,variant_id,color_name,file_path,cloudinary_public_id,storage_provider,alt_text,sort_order) VALUES(?,NULL,?,?,?,?,?,?)',
                        [$productId,$colorName,$stored['file_path'],$stored['cloudinary_public_id'],$stored['storage_provider'],$alt!==''?$alt:null,$sort]
                    );
                }else{
                    $this->sql->run(
                        'INSERT INTO product_images(product_id,variant_id,color_name,file_path,alt_text,sort_order) VALUES(?,NULL,?,?,?,?)',
                        [$productId,$colorName,$stored['file_path'],$alt!==''?$alt:null,$sort]
                    );
                }
                (new AdminAudit($this->sql,$this->actor))->record('bulk-color-image','product_images',$this->sql->id());
            });
        }catch(\Throwable $e){
            if($stored['storage_provider']==='cloudinary' && !empty($stored['cloudinary_public_id'])){
                $this->cloudinary?->destroy($stored['cloudinary_public_id']);
            }elseif($hasUpload && $stored['storage_provider']==='local'){
                ProductUpload::remove($stored['file_path']);
            }
            throw $e;
        }

        if($existing && $dupMode==='replace'){
            foreach($existing as $old){
                $pub=(string)($old['cloudinary_public_id']??'');
                $path=(string)($old['file_path']??'');
                if($pub!=='' && !$this->sql->one('SELECT id FROM product_images WHERE cloudinary_public_id=? LIMIT 1',[$pub])){
                    $this->cloudinary?->destroy($pub);
                }elseif(($old['storage_provider']??'')==='local' && $path!=='' && !$this->sql->one('SELECT id FROM product_images WHERE file_path=? LIMIT 1',[$path])){
                    ProductUpload::remove($path);
                }
            }
        }

        return ['ok'=>true,'status'=>$existing?'replaced':'created','file_path'=>$stored['file_path']];
    }

    private static function normalizeColorKey(string $value):string
    {
        $map=[
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        ];
        $lower=strtr(mb_strtolower(trim($value)),$map);
        return trim((string)preg_replace('/[^a-z0-9]+/','-',$lower),'-');
    }

    public function applyQuickStock(array $rows,int $warehouseId,string $ref,string $fileHash,bool $commit):array
    {
        if(!$this->canQuickStock)$this->fail('Bạn không có quyền nhập kho.');
        if(!$this->hasImportsTable())$this->fail('Chưa có bảng data_imports. Hãy chạy file migration 007_data_imports.sql trước.');

        $activeWarehouses=$this->sql->all('SELECT id,code,name FROM warehouses WHERE is_active=1 ORDER BY id');
        if(!$activeWarehouses)$this->fail('Chưa có kho nào đang hoạt động.');
        $warehouse=null;
        if($warehouseId>0){
            foreach($activeWarehouses as $w){
                if((int)$w['id']===$warehouseId){$warehouse=$w;break;}
            }
            if(!$warehouse)$this->fail('Kho đã chọn không hoạt động hoặc không tồn tại.');
        }elseif(count($activeWarehouses)===1){
            $warehouse=$activeWarehouses[0];
            $warehouseId=(int)$warehouse['id'];
        }else{
            $this->fail('Vui lòng chọn kho nhập hàng.');
        }

        if($ref===''){
            $ref='NK-'.gmdate('Ymd-His',time()+7*3600).'-'.strtoupper(bin2hex(random_bytes(2)));
        }
        if(!preg_match('/^[A-Z0-9][A-Z0-9_.-]{0,47}$/D',$ref))$this->fail('Mã phiếu cần 1–48 ký tự không dấu.');

        if($fileHash!=='' && preg_match('/^[a-f0-9]{64}$/D',$fileHash)){
            $usedHashes=(array)($_SESSION['hub_imported_hashes']??[]);
            if(in_array($fileHash,$usedHashes,true)){
                $this->fail('Tệp Excel này vừa được nhập kho thành công. Nếu muốn nhập lại, hãy đổi nội dung hoặc tải lại trang.');
            }
        }

        if(!$rows || count($rows)>1000)$this->fail('Mỗi phiếu nhập kho nhanh cần từ 1 đến 1.000 dòng có số lượng.');

        $colorCol=isset($this->columns['product_variants'][$this->color]) ? "COALESCE(v.{$this->color},'')" : "''";
        $sizeCol=isset($this->columns['product_variants']['size_label']) ? "COALESCE(v.size_label,v.display_name)" : "v.display_name";

        $db=$this->sql->db;
        $db->beginTransaction();
        try{
            if($this->sql->one('SELECT id FROM data_imports WHERE ref=? FOR UPDATE',[$ref])){
                $this->fail("Mã phiếu $ref đã tồn tại. Hãy đổi mã phiếu khác.");
            }

            $seenSkus=[];
            $plan=[];
            $bad=0;
            $validItems=[];

            foreach($rows as $line=>$cells){
                if(!is_array($cells)||count($cells)<2)$this->fail('Dữ liệu dòng không đúng cấu trúc 2 cột (SKU, Số lượng).');
                $sku=trim((string)($cells[0]??''));
                $qtyRaw=trim((string)($cells[1]??''));
                if($sku==='' && $qtyRaw==='')continue;
                if($qtyRaw==='')continue;

                $error='';
                $productName='—';
                $color='—';
                $size='—';
                $before=0;
                $after=0;
                $qtyDisplay=$qtyRaw;

                if($sku===''){
                    $error='Thiếu mã SKU.';
                }elseif(isset($seenSkus[$sku])){
                    $error="SKU $sku bị trùng trong tệp.";
                }
                if($sku!=='')$seenSkus[$sku]=true;

                $variant=$sku!==''?$this->sql->one("
                    SELECT v.id, v.sku, p.name AS product_name, $colorCol AS color_name, $sizeCol AS size_label
                    FROM product_variants v
                    JOIN products p ON p.id=v.product_id
                    WHERE v.sku=? FOR UPDATE
                ",[$sku]):null;

                if($error==='' && !$variant){
                    $error="Không tìm thấy SKU $sku trong hệ thống.";
                }

                if($variant){
                    $productName=$variant['product_name'];
                    $color=$variant['color_name']!==''?$variant['color_name']:'—';
                    $size=$variant['size_label']!==''?$variant['size_label']:'—';
                    $level=$this->sql->one('SELECT on_hand,reserved FROM stock_levels WHERE warehouse_id=? AND variant_id=? FOR UPDATE',[$warehouseId,(int)$variant['id']]);
                    $before=(int)($level['on_hand']??0);
                }

                if($error===''){
                    if(!preg_match('/^-?\d+$/D',$qtyRaw)){
                        $error='Số lượng phải là số nguyên.';
                    }else{
                        $qty=(int)$qtyRaw;
                        if($qty<=0){
                            $error='Số lượng nhập phải lớn hơn 0.';
                        }elseif($qty>1000000){
                            $error='Số lượng nhập tối đa 1.000.000 mỗi dòng.';
                        }elseif($before+$qty>4294967295){
                            $error='Tồn kho sau khi nhập vượt giới hạn hệ thống.';
                        }else{
                            $after=$before+$qty;
                            $qtyDisplay=(string)$qty;
                            $validItems[]=[
                                'variant_id'=>(int)$variant['id'],
                                'sku'=>$variant['sku'],
                                'qty'=>$qty,
                                'before'=>$before,
                                'after'=>$after,
                                'has_level'=>$level!==null,
                            ];
                        }
                    }
                }

                if($error!=='')$bad++;
                $plan[]=[
                    'line'=>(int)$line,
                    'sku'=>$sku,
                    'product_name'=>$productName,
                    'color'=>$color,
                    'size'=>$size,
                    'warehouse'=>$warehouse['name'].' ('.$warehouse['code'].')',
                    'before'=>$before,
                    'qty'=>$qtyDisplay,
                    'after'=>$error===''?$after:$before,
                    'error'=>$error,
                ];
            }

            if(!$plan)$this->fail('Không có dòng nào có số lượng nhập để xử lý.');

            $signature=hash('sha256',serialize([$this->actor,$warehouseId,$ref,$rows,$plan]));
            if(!$commit){
                $db->rollBack();
                $_SESSION['hub_quick_preview']=$bad?null:[$signature,time()+900];
                return [
                    'mode'=>'quick',
                    'ref'=>$ref,
                    'warehouse'=>$warehouse['name'].' ('.$warehouse['code'].')',
                    'plan'=>$plan,
                    'bad'=>$bad,
                ];
            }

            [$prev,$ttl]=$_SESSION['hub_quick_preview']??['',0];
            if($bad||$ttl<time()||!hash_equals($prev,$signature))$this->fail('Dữ liệu xem trước đã thay đổi hoặc hết hạn. Vui lòng bấm Xem trước lại.');

            $this->sql->run(
                'INSERT INTO data_imports(ref,actor,sheets,row_count) VALUES(?,?,?,?)',
                [$ref,$this->actor,'NhapKhoNhanh ('.$warehouse['code'].')',count($validItems)]
            );
            $importId=$this->sql->id();

            foreach($validItems as $item){
                if(!$item['has_level']){
                    $this->sql->run('INSERT INTO stock_levels(warehouse_id,variant_id,on_hand,reserved) VALUES(?,?,?,0)',[$warehouseId,$item['variant_id'],$item['after']]);
                }else{
                    $this->sql->run('UPDATE stock_levels SET on_hand=? WHERE warehouse_id=? AND variant_id=?',[$item['after'],$warehouseId,$item['variant_id']]);
                }
                $this->sql->run(
                    'INSERT INTO stock_movements(warehouse_id,variant_id,actor_user_id,idempotency_key,event_type,delta_on_hand,delta_reserved,note) VALUES(?,?,?,UNHEX(?),?,?,0,?)',
                    [$warehouseId,$item['variant_id'],$this->actor,hash('sha256',"hub/$ref/$warehouseId/{$item['variant_id']}"),'receipt',$item['qty'],"Nhập kho nhanh Excel · $ref"]
                );
            }

            (new AdminAudit($this->sql,$this->actor))->record('quick-import','data_imports',$importId);
            $db->commit();
            unset($_SESSION['hub_quick_preview']);
            if($fileHash!=='' && preg_match('/^[a-f0-9]{64}$/D',$fileHash)){
                $hashes=(array)($_SESSION['hub_imported_hashes']??[]);
                $hashes[]=$fileHash;
                $_SESSION['hub_imported_hashes']=array_slice(array_values(array_unique($hashes)),-20);
            }
            return ['saved'=>count($validItems),'ref'=>$ref];
        }finally{
            if($db->inTransaction())$db->rollBack();
        }
    }

    private function export(string $name):array
    {
        $q=match($name){
            'DanhMuc'=>'SELECT c.slug,c.name,p.slug FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.id',
            'ThuongHieu'=>'SELECT slug,name FROM brands ORDER BY name',
            'SanPham'=>'SELECT p.slug,p.name,c.slug,b.slug,p.status,p.summary,p.description,p.featured_at IS NOT NULL FROM products p JOIN categories c ON c.id=p.category_id JOIN brands b ON b.id=p.brand_id',
            'BienThe'=>"SELECT v.sku,p.slug,v.display_name,v.option_key,v.$this->color,v.$this->hex,v.size_label,v.price,v.compare_at_price FROM product_variants v JOIN products p ON p.id=v.product_id",
            'GiaBan'=>'SELECT sku,price,compare_at_price FROM product_variants ORDER BY sku',
            'ThuocTinh'=>$this->attributeQuery('product').' UNION ALL '.$this->attributeQuery('variant'),
            'Rieng'=>$this->customQuery(),
            'TuDien'=>'SELECT c.slug,a.scope,a.code,a.name,a.value_type,o.code,o.label FROM attributes a JOIN category_attributes ca ON ca.attribute_id=a.id JOIN categories c ON c.id=ca.category_id LEFT JOIN attribute_options o ON o.attribute_id=a.id',
            'HinhAnh'=>'SELECT p.slug,v.sku,i.file_path,i.sort_order,i.alt_text FROM product_images i JOIN products p ON p.id=i.product_id LEFT JOIN product_variants v ON v.id=i.variant_id',
            'TonKho'=>"SELECT w.code,v.sku,'NHAP',NULL FROM warehouses w CROSS JOIN product_variants v WHERE w.is_active=1 ORDER BY w.code,v.sku",
            'BaoCaoKho'=>'SELECT w.code,v.sku,COALESCE(s.on_hand,0),COALESCE(s.reserved,0),COALESCE(s.on_hand-s.reserved,0) FROM warehouses w CROSS JOIN product_variants v LEFT JOIN stock_levels s ON s.variant_id=v.id AND s.warehouse_id=w.id',
            'LichSuKho'=>'SELECT m.created_at+INTERVAL 7 HOUR,w.code,v.sku,m.event_type,m.delta_on_hand,m.delta_reserved,u.display_name,m.note FROM stock_movements m JOIN warehouses w ON w.id=m.warehouse_id JOIN product_variants v ON v.id=m.variant_id LEFT JOIN users u ON u.id=m.actor_user_id ORDER BY m.id DESC',
            'KhachHang'=>"SELECT u.email,u.display_name,u.phone FROM users u JOIN user_roles ur ON u.id=ur.user_id JOIN roles r ON r.id=ur.role_id WHERE r.code='customer'",
            'VanDon'=>'SELECT o.order_number,s.id,s.carrier_code,s.tracking_number FROM shipments s JOIN orders o ON o.id=s.order_id',
            'KhuyenMai'=>"SELECT c.code,p.name,p.discount_type,COALESCE(p.percent_off,p.amount_off),p.min_order_subtotal,DATE_FORMAT(p.starts_at+INTERVAL 7 HOUR,'%Y-%m-%dT%H:%i'),DATE_FORMAT(p.ends_at+INTERVAL 7 HOUR,'%Y-%m-%dT%H:%i'),c.max_uses FROM coupons c JOIN promotions p ON p.id=c.promotion_id",
            'BanChay'=>"SELECT p.slug,p.name,SUM(i.quantity) qty,SUM(i.line_subtotal) FROM order_items i JOIN orders o ON o.id=i.order_id JOIN product_variants v ON v.id=i.variant_id JOIN products p ON p.id=v.product_id WHERE o.status='completed' GROUP BY p.id,p.slug,p.name ORDER BY qty DESC",
            'DoanhThu'=>"SELECT DATE(t+INTERVAL 7 HOUR) d,SUM(income),SUM(refund),SUM(income)-SUM(refund) FROM (
                SELECT p.succeeded_at t,p.amount income,0 refund FROM payments p JOIN payment_methods m ON m.id=p.method_id WHERE p.status='succeeded' AND m.code<>'demo_qr'
                UNION ALL SELECT f.processed_at,0,f.amount FROM payment_refunds f JOIN payments p ON p.id=f.payment_id JOIN payment_methods m ON m.id=p.method_id WHERE f.status='succeeded' AND m.code<>'demo_qr') x GROUP BY d ORDER BY d DESC"
        };
        $rows=$this->sql->run($q.' LIMIT 20001')->fetchAll(\PDO::FETCH_NUM);
        if(count($rows)>20000)$this->fail("Sheet $name vượt 20.000 dòng, không xuất thiếu dữ liệu.");
        return $rows;
    }
    private function attributeQuery(string $scope):string
    {
        $target=$scope==='product'?"NULL,p.id":"v.sku,v.id";
        $sku=$scope==='product'?'NULL':'v.sku';
        $join=$scope==='product'?'JOIN products p ON p.id=f.product_id':'JOIN product_variants v ON v.id=f.variant_id JOIN products p ON p.id=v.product_id';
        return "SELECT p.slug,$sku,a.code,COALESCE(CAST(f.number_value AS CHAR),f.text_value) FROM {$scope}_attribute_values f $join JOIN attributes a ON a.id=f.attribute_id
            UNION ALL SELECT p.slug,$sku,a.code,GROUP_CONCAT(o.code ORDER BY o.id SEPARATOR '|') FROM {$scope}_attribute_options f $join JOIN attributes a ON a.id=f.attribute_id JOIN attribute_options o ON o.id=f.option_id GROUP BY p.slug,$target,a.code";
    }
    private function customColumns():array
    {
        $cols=$this->columns['product_custom_attributes']??[];
        foreach([['attribute_name','attribute_value'],['name','value'],['attr_name','attr_value'],['label','value']] as [$n,$v])
            if(isset($cols[$n],$cols[$v],$cols['product_id']))return [$n,$v];
        $this->fail('Cần đối chiếu cấu trúc product_custom_attributes.');
    }
    private function customQuery():string
    {
        if(isset($this->columns['product_custom_attributes'])){
            [$n,$v]=$this->customColumns();
            return "SELECT p.slug,t.$n,t.$v FROM product_custom_attributes t JOIN products p ON p.id=t.product_id";
        }
        return "SELECT p.slug,t.n,t.v FROM products p JOIN JSON_TABLE(COALESCE(p.extra_specs,JSON_ARRAY()), '$[*]' COLUMNS(n VARCHAR(100) PATH '$.name',v VARCHAR(500) PATH '$.value')) t ON TRUE";
    }

    public function apply(array $data,string $ref,bool $commit):array
    {
        if(!$this->hasImportsTable())$this->fail('Chưa có bảng data_imports. Hãy chạy file migration 007_data_imports.sql trước.');
        if(!preg_match('/^[A-Z0-9][A-Z0-9_.-]{0,47}$/D',$ref))$this->fail('Sai mã phiếu.');
        $count=0;
        foreach($data as $key=>$rows){
            if(empty($this->meta[$key]['hint']) || !is_array($rows))$this->fail("Sheet không được nhập: $key");
            $count+=count($rows);
        }
        if(!$count||$count>1000)$this->fail('Mỗi phiếu cần 1–1.000 dòng.');
        $db=$this->sql->db;
        $this->seen=[];
        $db->beginTransaction();
        try{
            try{
                $this->sql->run('INSERT INTO data_imports(ref,actor,sheets,row_count) VALUES(?,?,?,?)',[$ref,$this->actor,implode(', ',array_keys($data)),$count]);
            }catch(PDOException $e){
                if(($e->errorInfo[1]??0)==1062)$this->fail('Mã phiếu đã được ghi. Xem lịch sử trước khi thử lại.');
                throw $e;
            }
            $id=$this->sql->id();
            $plan=[];$bad=0;
            foreach($this->meta as $key=>$meta){
                foreach($data[$key]??[] as $line=>$cells){
                    if(!is_array($cells)||!array_is_list($cells)||count($cells)!==count($meta['fields'])||
                        count(array_filter($cells,'is_string'))!==count($cells))$this->fail("Sai cấu trúc $key.");
                    $db->exec('SAVEPOINT hub_row');
                    $error='';
                    try{$note=$this->write($key,array_map('trim',$cells),$ref);}
                    catch(HttpError|PDOException $e){
                        if($e instanceof PDOException && !in_array($e->errorInfo[1]??0,[1062,1264,1406,1452,3819,4025]))throw $e;
                        $db->exec('ROLLBACK TO SAVEPOINT hub_row');
                        $error=$e instanceof HttpError?$e->getMessage():'Dữ liệu trùng hoặc vi phạm ràng buộc.';
                        $note='';$bad++;
                    }
                    $plan[]=[$key,(int)$line,$cells[0],$note,$error];
                }
            }
            $signature=hash('sha256',serialize([$this->actor,$ref,$data,$plan]));
            if(!$commit){
                $db->rollBack();
                $_SESSION['hub_preview']=$bad?null:[$signature,time()+900];
                return compact('plan','bad');
            }
            [$prev,$ttl]=$_SESSION['hub_preview']??['',0];
            if($bad||$ttl<time()||!hash_equals($prev,$signature))$this->fail('Dữ liệu thay đổi hoặc hết hạn. Xem trước lại.');
            (new AdminAudit($this->sql,$this->actor))->record('import','data_imports',$id);
            $db->commit();
            unset($_SESSION['hub_preview']);
            return ['saved'=>$count];
        }finally{if($db->inTransaction())$db->rollBack();}
    }

    private function write(string $key,array $v,string $ref):string
    {
        $sql=$this->sql;
        $input=new AdminInput($v);
        $text=fn(int $i,int $n,bool $req=true)=>$input->text((string)$i,$n,$req);
        $num=fn(int $i,int $max=999999999999,bool $opt=false)=>$input->number((string)$i,0,$max,$opt);
        $slug=function(string $s){
            if(!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D',$s))$this->fail('Slug không hợp lệ.');
            return $s;
        };
        $product=fn($s)=>$sql->one('SELECT * FROM products WHERE slug=? FOR UPDATE',[$s])??$this->fail('Không tìm thấy sản phẩm.');
        $variant=fn($s)=>$sql->one('SELECT * FROM product_variants WHERE sku=? FOR UPDATE',[$s])??$this->fail('Không tìm thấy SKU.');
        $find=fn($t,$s)=>($sql->one("SELECT id FROM $t WHERE slug=? FOR UPDATE",[$s])['id']??$this->fail("Không tìm thấy mã $s."));
        if(!in_array($key,['ThuocTinh','Rieng','HinhAnh','TonKho','VanDon'],true))$this->unique($key,$v[0]);
        switch($key){
            case 'DanhMuc':
                $sql->run('INSERT INTO categories(slug,name,parent_id) VALUES(?,?,?)',[$slug($text(0,120)),$text(1,120),$v[2]!==''?$find('categories',$v[2]):null]);
                return 'Tạo '.$v[1];
            case 'ThuongHieu':
                $sql->run('INSERT INTO brands(slug,name) VALUES(?,?)',[$slug($text(0,120)),$text(1,120)]);
                return 'Tạo '.$v[1];
            case 'SanPham':
                $state=$v[4]===''?'draft':$input->pick('4',['draft','active','archived']);
                $sql->run('INSERT INTO products(slug,name,category_id,brand_id,status,summary,description,featured_at,published_at) VALUES(?,?,?,?,?,?,?,IF(?,UTC_TIMESTAMP(),NULL),IF(?,UTC_TIMESTAMP(),NULL))',
                    [$slug($text(0,180)),$text(1,220),$find('categories',$v[2]),$find('brands',$v[3]),$state,
                    $input->text('5',500,false,true),$input->text('6',15000,false,true),$num(7,1,true)??0,(int)($state==='active')]);
                return "Tạo $v[1] · $state";
            case 'BienThe':
                $p=$product($v[1]);$color=$text(4,60,false);$hex=$text(5,7,false);$size=$text(6,60,false);
                if($hex!==''&&(!$color||!preg_match('/^#[0-9a-f]{6}$/iD',$hex)))$this->fail('Cần tên màu và HEX #RRGGBB.');
                if(!preg_match('/^[A-Za-z0-9_=-]+(\|[A-Za-z0-9_=-]+)*$/D',$text(3,160)))$this->fail('Mã phiên bản không hợp lệ.');
                if(($color!==''||$size!=='')&&$sql->one("SELECT id FROM product_variants WHERE product_id=? AND COALESCE($this->color,'')=? AND COALESCE(size_label,'')=? FOR UPDATE",[$p['id'],$color,$size]))$this->fail('Trùng màu và kích thước.');
                $price=$num(7);$old=$num(8,999999999999,true);
                if($old!==null&&$old<=$price)$this->fail('Giá gốc phải lớn hơn giá bán.');
                $sql->run("INSERT INTO product_variants(sku,product_id,display_name,option_key,$this->color,$this->hex,size_label,price,compare_at_price) VALUES(?,?,?,?,?,?,?,?,?)",
                    [$input->code('0',64),$p['id'],$text(2,160),$v[3],$color?:null,$hex?:null,$size===''?null:$size,$price,$old]);
                return "Tạo $v[1] · $v[2] · $price ₫";
            case 'GiaBan':
                $r=$variant($v[0]);$price=$num(1);$old=$num(2,999999999999,true);
                if($old!==null&&$old<=$price)$this->fail('Giá gốc phải lớn hơn giá bán.');
                $sql->run('UPDATE product_variants SET price=?,compare_at_price=? WHERE id=?',[$price,$old,$r['id']]);
                return $r['price']." → $price ₫ · Giá gốc ".($r['compare_at_price']??'—').' → '.($old??'—');
            case 'HinhAnh':
                $p=$product($v[0]);$r=$v[1]!==''?$variant($v[1]):null;
                if($r&&$r['product_id']!=$p['id'])$this->fail('SKU khác sản phẩm.');
                $url=$text(2,500);
                if(!str_starts_with($url,'https://')||!filter_var($url,FILTER_VALIDATE_URL))$this->fail('Cần URL HTTPS hợp lệ.');
                if($sql->one('SELECT id FROM product_images WHERE product_id=? AND variant_id <=> ? AND file_path=?',[$p['id'],$r['id']??null,$url]))$this->fail('Ảnh đã tồn tại.');
                $provider=isset($this->columns['product_images']['storage_provider'])?",storage_provider='external'":'';
                $sql->run("INSERT INTO product_images SET product_id=?,variant_id=?,file_path=?,sort_order=?,alt_text=?$provider",[$p['id'],$r['id']??null,$url,$num(3,65535,true)??0,$text(4,255,false)]);
                return "Gắn ảnh $v[1] · $url";
            case 'Rieng':
                $p=$product($v[0]);$n=$text(1,100);$val=$text(2,500);
                if($sql->one('SELECT a.id FROM attributes a JOIN category_attributes ca ON ca.attribute_id=a.id WHERE ca.category_id=? AND a.name=?',[$p['category_id'],$n]))$this->fail('Đã có thuộc tính danh mục.');
                if(isset($this->columns['product_custom_attributes'])){
                    [$name,$value]=$this->customColumns();
                    if($sql->one("SELECT 1 FROM product_custom_attributes WHERE product_id=? AND $name=?",[$p['id'],$n]))$this->fail('Trùng thông số.');
                    $sql->run("INSERT INTO product_custom_attributes(product_id,$name,$value) VALUES(?,?,?)",[$p['id'],$n,$val]);
                }else{
                    $extra=json_decode($p['extra_specs']??'[]',true,8,JSON_THROW_ON_ERROR);
                    foreach($extra as $item)if(preg_match('/^'.preg_quote($item['name'],'/').'$/iuD',$n))$this->fail('Trùng thông số.');
                    if(count($extra)>=30)$this->fail('Tối đa 30 dòng.');
                    $extra[]=['name'=>$n,'value'=>$val];
                    $sql->run('UPDATE products SET extra_specs=? WHERE id=?',[json_encode($extra,JSON_THROW_ON_ERROR),$p['id']]);
                }
                return "Thêm $n · $val";
            case 'ThuocTinh':
                $p=$product($v[0]);$r=$v[1]!==''?$variant($v[1]):null;
                if($r&&$r['product_id']!=$p['id'])$this->fail('SKU khác sản phẩm.');
                $scope=$r?'variant':'product';$id=$r['id']??$p['id'];
                $attr=$sql->one('SELECT a.* FROM attributes a JOIN category_attributes c ON c.attribute_id=a.id WHERE c.category_id=? AND a.scope=? AND a.code=?',[$p['category_id'],$scope,$v[2]])??$this->fail('Kiểm tra mã thuộc tính, cấp và danh mục.');
                $this->unique($key,$v[0],$v[1],$v[2]);
                $type=$attr['value_type'];$val=$text(3,500);$aid=$attr['id'];
                $options=in_array($type,['choice','multi_choice'],true);
                $table=$scope.'_attribute_'.($options?'options':'values');
                if($sql->one("SELECT 1 FROM $table WHERE {$scope}_id=? AND attribute_id=?",[$id,$aid]))$this->fail('Đã có giá trị, sửa trực tiếp trong Admin.');
                if($options){
                    $codes=explode('|',$val);
                    if($type==='choice'&&count($codes)!==1)$this->fail('Chỉ được chọn một giá trị.');
                    foreach($codes as $code){
                        $o=$sql->one('SELECT id FROM attribute_options WHERE attribute_id=? AND code=?',[$aid,trim($code)])??$this->fail("Không có lựa chọn $code.");
                        $sql->run("INSERT INTO $table({$scope}_id,attribute_id,option_id,value_type,scope) VALUES(?,?,?,?,?)",[$id,$aid,$o['id'],$type,$scope]);
                    }
                }else{
                    if($type==='number'&&!preg_match('/^-?[0-9]{1,9}(\.[0-9]{1,3})?$/D',$val))$this->fail('Cần số, tối đa 3 số thập phân.');
                    $sql->run("INSERT INTO $table({$scope}_id,attribute_id,value_type,scope,number_value,text_value) VALUES(?,?,?,?,?,?)",[$id,$aid,$type,$scope,$type==='number'?$val:null,$type==='text'?$val:null]);
                }
                return "Thêm $v[1] $v[2] · $val";
            case 'TonKho':
                if($v[3]==='')return 'Bỏ qua ô trống';
                $this->unique($key,$v[0],$v[1]);
                $w=$sql->one('SELECT id FROM warehouses WHERE code=? AND is_active=1 FOR UPDATE',[$v[0]])['id']??$this->fail('Kho không hoạt động hoặc sai mã.');
                $r=$variant($v[1]);$id=$r['id'];$qty=$num(3,1000000);
                $mode=$input->pick('2',['NHAP','XUAT','KIEMKE']);
                $s=$sql->one('SELECT on_hand,reserved FROM stock_levels WHERE warehouse_id=? AND variant_id=? FOR UPDATE',[$w,$id]);
                $before=(int)($s['on_hand']??0);$held=(int)($s['reserved']??0);
                $after=match($mode){'NHAP'=>$before+$qty,'XUAT'=>$before-$qty,'KIEMKE'=>$qty};
                if($after<$held||$after>4294967295)$this->fail('Tồn mới vượt giới hạn hoặc dưới lượng đang giữ.');
                if($after===$before)return "Không đổi · $before";
                if(!$s)$sql->run('INSERT INTO stock_levels(warehouse_id,variant_id) VALUES(?,?)',[$w,$id]);
                $sql->run('UPDATE stock_levels SET on_hand=? WHERE warehouse_id=? AND variant_id=?',[$after,$w,$id]);
                $sql->run('INSERT INTO stock_movements(warehouse_id,variant_id,actor_user_id,idempotency_key,event_type,delta_on_hand,delta_reserved,note) VALUES(?,?,?,UNHEX(?),?,?,0,?)',
                    [$w,$id,$this->actor,hash('sha256',"hub/$ref/$w/$id"),$mode==='NHAP'?'receipt':'adjustment',$after-$before,"Excel $mode · $ref"]);
                return "$v[1] · $before → $after · Đang giữ $held";
            case 'KhachHang':
                $email=$text(0,254);
                if(!filter_var($email,FILTER_VALIDATE_EMAIL))$this->fail('Sai email.');
                $role=$sql->one("SELECT id FROM roles WHERE code='customer'")??$this->fail('Thiếu vai trò customer.');
                $sql->run("INSERT INTO users(email,display_name,phone,password_hash,status) VALUES(?,?,?,?,'disabled')",[$email,$text(1,120),$text(2,25,false)?:null,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
                $sql->run('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)',[$sql->id(),$role['id']]);
                return 'Tạo hồ sơ khóa · '.$v[1];
            case 'KhuyenMai':
                $type=$input->pick('2',['percent','fixed']);$value=$text(3,12);
                if($type==='percent'&&(!preg_match('/^\d{1,3}(\.\d{1,2})?$/D',$value)||(float)$value<=0||(float)$value>100))$this->fail('Tỷ lệ phải trên 0 đến 100%.');
                $start=$input->time('5');$end=$input->time('6',true);
                if($end&&$end<=$start)$this->fail('Sai thời gian kết thúc.');
                $sql->run("INSERT INTO promotions(name,activation,discount_type,percent_off,amount_off,min_order_subtotal,starts_at,ends_at,is_active) VALUES(?,'coupon',?,?,?,?,?,?,1)",
                    [$text(1,160),$type,$type==='percent'?$value:null,$type==='fixed'?$input->number('3',1,999999999999):null,$num(4),$start,$end]);
                $sql->run('INSERT INTO coupons(promotion_id,code,max_uses) VALUES(?,?,?)',[$sql->id(),strtoupper($input->code('0',48)),$input->number('7',1,4294967295,true)]);
                return "Tạo mã toàn cửa hàng · $type $value · $v[5] – $v[6]";
            case 'VanDon':
                $id=$input->number('1');$carrier=$input->code('2',40);$tracking=$input->code('3',100);
                $this->unique($key,(string)$id);
                $row=$sql->one("SELECT s.* FROM shipments s JOIN orders o ON o.id=s.order_id WHERE s.id=? AND o.order_number=? AND o.status='shipped' AND s.status IN ('preparing','in_transit') FOR UPDATE",[$id,$v[0]])??$this->fail('Sai đơn, kiện hoặc trạng thái giao.');
                $sql->run('UPDATE shipments SET carrier_code=?,tracking_number=? WHERE id=?',[$carrier,$tracking,$id]);
                return "Kiện $id · ".$row['carrier_code'].' '.$row['tracking_number']." → $carrier $tracking";
        }
        $this->fail('Sheet chỉ dùng để xuất.');
    }
}

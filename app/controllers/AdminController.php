<?php

declare(strict_types=1);

namespace Store\Controllers;

use PDOException;
use Store\Config\Environment;
use Store\Helpers\AdminInput;
use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Middleware\Access;
use Store\Models\AdminAudit;
use Store\Models\AdminCatalog;
use Store\Models\AdminPeople;
use Store\Models\AdminPromotions;
use Store\Models\AdminReports;
use Store\Models\AdminSales;
use Store\Models\Sql;
use Store\Services\CloudinaryService;

final class AdminController
{
    private const SECTIONS=[
        'dashboard'=>['Tổng quan & thống kê',[]],
        'products'=>['Sản phẩm',['catalog.manage']],
        'categories'=>['Danh mục',['catalog.manage']],
        'brands'=>['Thương hiệu',['catalog.manage']],
        'attributes'=>['Thuộc tính',['catalog.manage']],
        'orders'=>['Đơn hàng',['orders.manage','shipments.manage','payments.manage']],
        'customers'=>['Khách hàng',['customers.read','users.roles.manage']],
        'inventory'=>['Kho hàng',['inventory.manage']],
        'datahub'=>['Nhập / Xuất dữ liệu',\Store\Models\DataHub::RIGHTS],
        'promotions'=>['Mã giảm giá',['promotions.manage']],
        'reviews'=>['Đánh giá',['reviews.moderate']],
        'users'=>['Người dùng',['users.roles.manage']],
        'roles'=>['Vai trò & quyền',['users.roles.manage']],
    ];

    private readonly AdminCatalog $catalog;
    private readonly AdminSales $sales;
    private readonly AdminPeople $people;
    private readonly AdminPromotions $promotions;
    private readonly CloudinaryService $cloudinary;

    public function __construct(private readonly Sql $sql,private readonly Access $access,?Environment $environment=null)
    {
        $actor=(int)$this->access->user['id'];
        $audit=new AdminAudit($sql,$actor);
        $this->catalog=new AdminCatalog($sql,$audit);
        $this->sales=new AdminSales($sql,$audit,$actor);
        $this->people=new AdminPeople($sql,$audit,$actor);
        $this->promotions=new AdminPromotions($sql,$audit);
        $this->cloudinary=new CloudinaryService($environment ?? new Environment());
    }

    public function handle(string $method): array
    {
        $section=\param('section','dashboard');
        if (!isset(self::SECTIONS[$section])) throw new HttpError(404,'Không tìm thấy mục quản trị.');
        $nav=[];
        foreach (self::SECTIONS as $key=>[$label,$permissions]) {
            if (!$permissions || array_filter($permissions,$this->access->allows(...))) $nav[$key]=$label;
        }
        if (!isset($nav[$section])) throw new HttpError(403,'Tài khoản không có quyền mở mục này.');
        $data=['section'=>$section,'adminNav'=>$nav,'adminTitle'=>$nav[$section],'adminView'=>$section];
        if ($section==='datahub') {
            $hub=new \Store\Models\DataHub($this->sql,(int)$this->access->user['id'],$this->access->allows(...),$this->cloudinary);
            if ($method==='POST') {
                Session::verifyCsrf();
                $hub->handle($_POST);
            }
            return $data+$hub->page();
        }
        if ($method==='POST') {
            if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                http_response_code(413);
                $data['adminError']='Tệp tải lên vượt giới hạn dung lượng của máy chủ.';
            } else {
                Session::verifyCsrf();
                try {
                    $this->mutate($section,new AdminInput($_POST));
                } catch (HttpError $error) {
                    if (!in_array($error->status,[409,413,422],true)) throw $error;
                    http_response_code($error->status);
                    $data['adminError']=$error->getMessage();
                } catch (PDOException $error) {
                    $code=(int)($error->errorInfo[1] ?? 0);
                    if (!in_array($code,[1062,1452,3819],true)) throw $error;
                    http_response_code(422);
                    $data['adminError']=$code===1062?'Mã, tên hoặc thông tin duy nhất đã tồn tại.':'Dữ liệu tham chiếu hoặc giá trị không hợp lệ.';
                }
            }
        }
        return array_replace($data,$this->page($section));
    }

    private function page(string $section): array
    {
        $page=min(100000,Input::integer($_GET,'p',1));
        $id=Input::integer($_GET,'id');
        $sub=Input::integer($_GET,'sub');
        $query=Input::field($_GET,'q',80);
        $status=\param('status');
        $base=compact('page','id','sub','query','status');
        switch ($section) {
            case 'dashboard':
                $period=\param('period','day');
                return $base+(new AdminReports($this->sql))->data($this->access,$period);
            case 'products':
                $details=$id?$this->catalog->product($id):[];
                return $base+[
                    'records'=>$this->catalog->products($page,$query),'record'=>$details,
                    'categories'=>$this->catalog->choices('categories'),'brands'=>$this->catalog->choices('brands'),
                    'variants'=>$id?$this->catalog->variants($id):[],'images'=>$id?$this->catalog->images($id):[],
                    'productColors'=>$id?$this->catalog->productColors($id):[],
                    'variant'=>$id&&$sub?$this->catalog->sku($id,$sub):[],
                    'productAttrs'=>$id?$this->catalog->attributes((int)$details['category_id'],'product',$id):[],
                    'variantAttrs'=>$id&&$sub?$this->catalog->attributes((int)$details['category_id'],'variant',$sub):[],
                ];
            case 'categories':
            case 'brands':
                return $base+['adminView'=>'taxonomy','records'=>$this->catalog->taxonomy($section,0),
                    'record'=>$id?$this->catalog->taxonomy($section,$id):[],
                    'parents'=>$section==='categories'?$this->catalog->choices('categories'):[],
                    'attributeChoices'=>$section==='categories'?$this->catalog->choices('attributes'):[],
                    'assigned'=>$section==='categories'&&$id?$this->catalog->assignments($id):[]];
            case 'attributes':
                $options=$id?$this->catalog->attributeOptions($id):[];
                $option=$sub?(array_column($options,null,'id')[$sub] ?? throw new HttpError(404,'Không tìm thấy lựa chọn.')):[];
                return $base+['records'=>$this->catalog->definitions(),'record'=>$id?$this->catalog->definition($id):[],
                    'options'=>$options,'option'=>$option];
            case 'orders':
                return $base+['records'=>$this->sales->listOrders($page,$status),'detail'=>$id?$this->sales->order($id):[]];
            case 'inventory':
                return $base+$this->sales->stock($page);
            case 'customers':
            case 'users':
                return $base+['adminView'=>'people','records'=>$this->people->users($section,$page,$query),
                    'roles'=>$section==='users'?$this->people->roles():[],
                    'detail'=>$id?$this->people->user($id,$section==='customers'):[]];
            case 'roles':
                return $base+['records'=>$this->people->roles(),'record'=>$id?$this->people->role($id):[],
                    'permissions'=>$this->people->permissions(),'assigned'=>$id?$this->people->rolePermissions($id):[]];
            case 'reviews':
                return $base+['records'=>$this->people->reviews($page,$status)];
            case 'promotions':
                return $base+['records'=>$this->promotions->all($page),'record'=>$id?$this->promotions->coupon($id):[],
                    'categories'=>$this->catalog->choices('categories'),'products'=>$this->catalog->choices('products')];
        }
        throw new HttpError(404,'Không tìm thấy mục quản trị.');
    }

    private function mutate(string $section,AdminInput $input): never
    {
        $id=$input->number('id',0);
        $action=$input->text('action',64);
        $target=[];
        switch ($section) {
            case 'products':
                $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
                if ($action==='save') $id=$this->catalog->saveProduct($id,$input);
                elseif ($action==='archive') $this->catalog->archive($section,$id);
                elseif ($action==='sku') $this->catalog->saveSku($id,$input->number('sku_id',0),$input);
                elseif ($action==='attributes') $this->catalog->saveAttributes($id,$input->number('sku_id',0),$input);
                elseif ($action==='upload') {
                    $image = $this->catalog->addImage($id,$input,$_FILES['image'] ?? [],$this->cloudinary);
                    if ($isAjax) {
                        $variantSku = 'Tất cả';
                        if (!empty($image['variant_id'])) {
                            $variantRow = $this->catalog->sku($id, (int) $image['variant_id']);
                            $variantSku = $variantRow['sku'] ?? (string) $image['variant_id'];
                        } elseif (!empty($image['color_name'])) {
                            $variantSku = 'Màu: ' . $image['color_name'];
                        }
                        Response::json([
                            'ok' => true,
                            'image' => [
                                'id' => (int) $image['id'],
                                'file_path' => $image['file_path'],
                                'thumb_url' => \catalogPhoto($image['file_path'], 180),
                                'alt_text' => $image['alt_text'] ?? 'Ảnh sản phẩm',
                                'variant_id' => $image['variant_id'] !== null ? (int) $image['variant_id'] : null,
                                'variant_label' => $variantSku,
                                'sort_order' => (int) $image['sort_order'],
                            ],
                        ]);
                    }
                }
                elseif ($action==='image-order') $this->catalog->updateImageOrder($id,$input->number('image_id'),$input->number('sort_order',0,65535));
                elseif ($action==='remove-image') {
                    $this->catalog->removeImage($id,$input->number('image_id'),$this->cloudinary);
                    if ($isAjax) {
                        Response::json(['ok' => true]);
                    }
                }
                else $this->invalidAction();
                if ($action!=='archive') $target=['id'=>$id];
                if ($action==='attributes'&&$input->number('sku_id',0)) $target['sub']=$input->number('sku_id',0);
                break;
            case 'categories':
            case 'brands':
                if ($action==='save') $target=['id'=>$this->catalog->saveTaxonomy($section,$id,$input)];
                elseif ($action==='archive') $this->catalog->archive($section,$id);
                else $this->invalidAction();
                break;
            case 'attributes':
                if ($action==='save') $id=$this->catalog->saveDefinition($id,$input);
                elseif ($action==='option') $this->catalog->saveOption($id,$input->number('option_id',0),$input);
                else $this->invalidAction();
                $target=['id'=>$id];
                break;
            case 'orders':
                if ($action==='collect') {
                    $this->access->requirePermission('payments.manage','admin');
                    $this->sales->collect($id,$input->text('provider_reference',128,false) ?: null);
                } elseif ($action==='tracking') {
                    $this->access->requirePermission('shipments.manage','admin');
                    $this->sales->tracking($id,$input);
                } elseif (in_array($action,['ship','complete','confirm','prepare','cancel'],true)) {
                    $this->access->requirePermission('orders.manage','admin');
                    if (in_array($action,['ship','complete'],true)) $this->access->requirePermission('shipments.manage','admin');
                    $this->sales->transition($id,$action);
                } else $this->invalidAction();
                $target=['id'=>$id];
                break;
            case 'inventory':
                if ($action==='warehouse') $this->sales->warehouse($id,$input);
                elseif ($action==='adjust') $this->sales->adjust($input);
                else $this->invalidAction();
                break;
            case 'customers':
            case 'users':
                $this->access->requirePermission('users.roles.manage','admin');
                if ($action==='status') {
                    $this->people->status($id,$section==='customers',$input->pick('status',['active','disabled']));
                    $target=['id'=>$id];
                }
                elseif ($section==='users'&&$action==='save') $target=['id'=>$this->people->saveUser($id,$input)];
                else $this->invalidAction();
                break;
            case 'roles':
                if ($action!=='save') $this->invalidAction();
                $target=['id'=>$this->people->saveRole($id,$input)];
                break;
            case 'promotions':
                if ($action==='save') $target=['id'=>$this->promotions->save($id,$input)];
                elseif ($action==='disable') $this->promotions->disable($id);
                else $this->invalidAction();
                break;
            case 'reviews':
                if ($action!=='moderate') $this->invalidAction();
                $this->people->moderate($id,$input->pick('status',['pending','published','rejected']));
                break;
            default: $this->invalidAction();
        }
        Session::flash('Đã lưu thay đổi.');
        Response::redirect('admin',['section'=>$section]+$target);
    }

    private function invalidAction(): never
    {
        throw new HttpError(400,'Thao tác không hợp lệ.');
    }
}

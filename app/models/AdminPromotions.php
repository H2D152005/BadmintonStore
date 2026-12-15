<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\AdminInput;
use Store\Helpers\HttpError;

final class AdminPromotions
{
    public function __construct(private readonly Sql $sql,private readonly AdminAudit $audit)
    {
    }

    public function all(int $page): array
    {
        $offset=($page-1)*30;
        return $this->sql->all("SELECT c.id,c.code,c.is_active,p.name,p.discount_type,p.percent_off,p.amount_off,p.starts_at,p.ends_at,p.is_active AS campaign_active,
            (SELECT COUNT(*) FROM order_discounts d JOIN orders o ON o.id=d.order_id AND o.status<>'cancelled' WHERE d.coupon_id=c.id) AS uses
            FROM coupons c JOIN promotions p ON p.id=c.promotion_id ORDER BY c.id DESC LIMIT 31 OFFSET $offset");
    }

    public function coupon(int $id): array
    {
        $row=$this->sql->one('SELECT p.*,c.id AS coupon_id,c.code,c.is_active AS coupon_active,c.max_uses AS coupon_limit
            FROM coupons c JOIN promotions p ON p.id=c.promotion_id WHERE c.id=?',[$id])
            ?? throw new HttpError(404,'Không tìm thấy mã giảm giá.');
        $row['categories']=$this->sql->run('SELECT category_id FROM promotion_categories WHERE promotion_id=?',[$row['id']])->fetchAll(\PDO::FETCH_COLUMN);
        $row['products']=$this->sql->run('SELECT product_id FROM promotion_products WHERE promotion_id=?',[$row['id']])->fetchAll(\PDO::FETCH_COLUMN);
        return $row;
    }

    public function save(int $id,AdminInput $input): int
    {
        $start=$input->time('starts_at');
        $end=$input->time('ends_at',true);
        if ($end!==null && $end<=$start) throw new HttpError(422,'Ngày kết thúc phải sau ngày bắt đầu.');
        $type=$input->pick('discount_type',['percent','fixed']);
        $percent=$type==='percent'?$input->text('percent_off',6):null;
        if ($percent!==null && (!preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/D',$percent) || (float)$percent<=0 || (float)$percent>100)) {
            throw new HttpError(422,'Tỷ lệ giảm phải lớn hơn 0 và không vượt 100%.');
        }
        $scope=$input->pick('applies_to',['all','targeted']);
        $categories=$scope==='targeted'?$input->list('categories'):[];
        $products=$scope==='targeted'?$input->list('products'):[];
        if ($scope==='targeted' && !$categories && !$products) throw new HttpError(422,'Chọn danh mục hoặc sản phẩm áp dụng.');
        $data=[$input->text('name',160),$scope,$input->pick('discount_target',['items','shipping']),$type,$percent,
            $type==='fixed'?$input->number('amount_off',1,999999999999):null,$input->number('max_discount',1,999999999999,true),
            $input->number('min_order_subtotal',0,999999999999),
            $input->number('max_uses',1,4294967295,true),$input->number('max_uses_per_user',1,4294967295,true),
            $input->checked('campaign_active'),$start,$end];
        $coupon=[strtoupper($input->code('code',48)),$input->checked('coupon_active'),$input->number('coupon_limit',1,4294967295,true)];
        return $this->sql->transaction(function () use ($id,$data,$coupon,$categories,$products): int {
            if ($id) {
                $row=$this->sql->one("SELECT p.id FROM coupons c JOIN promotions p ON p.id=c.promotion_id
                    WHERE c.id=? AND p.activation='coupon' FOR UPDATE",[$id])
                    ?? throw new HttpError(404,'Không tìm thấy mã giảm giá.');
                $promotion=(int)$row['id'];
                $this->sql->run('UPDATE promotions SET name=?,applies_to=?,discount_target=?,discount_type=?,percent_off=?,amount_off=?,
                    max_discount=?,min_order_subtotal=?,max_uses=?,max_uses_per_user=?,is_active=?,starts_at=?,ends_at=? WHERE id=?',[...$data,$promotion]);
                $this->sql->run('UPDATE coupons SET code=?,is_active=?,max_uses=? WHERE id=?',[...$coupon,$id]);
            } else {
                $this->sql->run("INSERT INTO promotions (activation,name,applies_to,discount_target,discount_type,percent_off,amount_off,
                    max_discount,min_order_subtotal,max_uses,max_uses_per_user,is_active,starts_at,ends_at)
                    VALUES('coupon',?,?,?,?,?,?,?,?,?,?,?,?,?)",$data);
                $promotion=$this->sql->id();
                $this->sql->run('INSERT INTO coupons(code,is_active,max_uses,promotion_id) VALUES(?,?,?,?)',[...$coupon,$promotion]);
                $id=$this->sql->id();
            }
            foreach (['categories'=>[$categories,'category_id'],'products'=>[$products,'product_id']] as $name=>[$targets,$column]) {
                $this->sql->run("DELETE FROM promotion_$name WHERE promotion_id=?",[$promotion]);
                foreach ($targets as $target) {
                    $this->sql->run("INSERT INTO promotion_$name(promotion_id,$column) VALUES(?,?)",[$promotion,$target]);
                }
            }
            $this->audit->record('save','coupons',$id);
            return $id;
        });
    }

    public function disable(int $id): void
    {
        $this->sql->transaction(function () use ($id): void {
            if (!$this->sql->one('SELECT id FROM coupons WHERE id=? FOR UPDATE',[$id])) throw new HttpError(404,'Không tìm thấy mã.');
            $this->sql->run('UPDATE coupons SET is_active=0 WHERE id=?',[$id]);
            $this->audit->record('disable','coupons',$id);
        });
    }
}

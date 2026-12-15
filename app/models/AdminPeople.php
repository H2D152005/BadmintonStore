<?php

declare(strict_types=1);

namespace Store\Models;

use Store\Helpers\AdminInput;
use Store\Helpers\HttpError;

final class AdminPeople
{
    public function __construct(private readonly Sql $sql,private readonly AdminAudit $audit,private readonly int $actor)
    {
    }

    public function users(string $section,int $page,string $query): array
    {
        $filter=$section==='customers'?" AND EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id AND r.code='customer' WHERE ur.user_id=u.id)":'';
        $term='%' . strtr($query,['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $offset=($page-1)*30;
        return $this->sql->all("SELECT u.id,u.display_name,u.email,u.status,u.created_at,
            (SELECT GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id) AS roles
            FROM users u WHERE (u.email LIKE ? ESCAPE '!' OR u.display_name LIKE ? ESCAPE '!') $filter
            ORDER BY u.id DESC LIMIT 31 OFFSET $offset",[$term,$term]);
    }

    public function user(int $id,bool $customerOnly): array
    {
        $filter=$customerOnly?" AND EXISTS (SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id AND r.code='customer' WHERE ur.user_id=u.id)":'';
        $user=$this->sql->one("SELECT u.id,u.display_name,u.email,u.phone,u.status,u.created_at FROM users u WHERE u.id=? $filter",[$id])
            ?? throw new HttpError(404,'Không tìm thấy tài khoản.');
        $assigned=$this->sql->run('SELECT role_id FROM user_roles WHERE user_id=?',[$id])->fetchAll(\PDO::FETCH_COLUMN);
        $addresses=$customerOnly?(new Address($this->sql->db))->all($id):[];
        return compact('user','assigned','addresses');
    }

    public function roles(): array
    {
        return $this->sql->run('SELECT id,name FROM roles ORDER BY name')->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function role(int $id): array
    {
        return $this->sql->one('SELECT * FROM roles WHERE id=?',[$id]) ?? throw new HttpError(404,'Không tìm thấy vai trò.');
    }

    public function permissions(): array
    {
        return $this->sql->run("SELECT id,CONCAT(name,' · ',code) FROM permissions ORDER BY code")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function rolePermissions(int $id): array
    {
        return $this->sql->run('SELECT permission_id FROM role_permissions WHERE role_id=?',[$id])->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function lockAuthority(): void
    {
        $admin=$this->sql->one("SELECT id FROM roles WHERE code='administrator' FOR UPDATE");
        if (!$admin || !$this->sql->one("SELECT u.id FROM user_roles ur JOIN users u ON u.id=ur.user_id
            WHERE ur.role_id=? AND ur.user_id=? AND u.status='active'",[$admin['id'],$this->actor])) {
            throw new HttpError(403,'Thao tác phân quyền yêu cầu vai trò Quản trị viên.');
        }
    }

    public function status(int $id,bool $customerOnly,string $status): void
    {
        if ($id===$this->actor) throw new HttpError(422,'Bạn không thể khóa hoặc mở khóa tài khoản đang dùng.');
        $this->sql->transaction(function () use ($id,$customerOnly,$status): void {
            $this->lockAuthority();
            $this->user($id,$customerOnly);
            $this->sql->run('UPDATE users SET status=? WHERE id=?',[$status,$id]);
            $this->audit->record($status,'users',$id);
        });
    }

    public function saveUser(int $id,AdminInput $input): int
    {
        if ($id===$this->actor) throw new HttpError(422,'Bạn không thể tự đổi vai trò.');
        $roleIds=$input->list('roles');
        if (!$roleIds || array_diff($roleIds,array_keys($this->roles()))) throw new HttpError(422,'Chọn ít nhất một vai trò hợp lệ.');
        return $this->sql->transaction(function () use ($id,$input,$roleIds): int {
            $this->lockAuthority();
            if ($id) {
                $this->user($id,false);
                $this->sql->run('DELETE FROM user_roles WHERE user_id=?',[$id]);
            } else {
                $email=strtolower($input->text('email',254));
                $password=$input->password('password');
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8 || strlen($password)>72) {
                    throw new HttpError(422,'Email hoặc mật khẩu không hợp lệ. Mật khẩu cần 8–72 byte.');
                }
                $this->sql->run('INSERT INTO users(email,password_hash,display_name) VALUES(?,?,?)',
                    [$email,password_hash($password,PASSWORD_DEFAULT),$input->text('display_name',120)]);
                $id=$this->sql->id();
            }
            foreach ($roleIds as $role) $this->sql->run('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)',[$id,$role]);
            $this->audit->record('roles','users',$id);
            return $id;
        });
    }

    public function saveRole(int $id,AdminInput $input): int
    {
        $name=$input->text('name',100);
        $permissions=$input->list('permissions');
        if (array_diff($permissions,array_keys($this->permissions()))) throw new HttpError(422,'Quyền không hợp lệ.');
        return $this->sql->transaction(function () use ($id,$name,$permissions,$input): int {
            $this->lockAuthority();
            if ($id) {
                $role=$this->role($id);
                if (in_array($role['code'],['administrator','customer'],true)) {
                    throw new HttpError(422,'Vai trò Quản trị viên và Khách hàng là hai vai trò hệ thống.');
                }
                $this->sql->run('UPDATE roles SET name=? WHERE id=?',[$name,$id]);
                $this->sql->run('DELETE FROM role_permissions WHERE role_id=?',[$id]);
            } else {
                $this->sql->run('INSERT INTO roles (code,name) VALUES(?,?)',[$input->code('code',48),$name]);
                $id=$this->sql->id();
            }
            foreach ($permissions as $permission) {
                $this->sql->run('INSERT INTO role_permissions(role_id,permission_id) VALUES(?,?)',[$id,$permission]);
            }
            $this->audit->record('save','roles',$id);
            return $id;
        });
    }

    public function reviews(int $page,string $status): array
    {
        $offset=($page-1)*30;
        return $this->sql->all("SELECT r.*,p.name AS product,u.display_name FROM reviews r
            JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id
            WHERE (?='' OR r.status=?) ORDER BY r.id DESC LIMIT 31 OFFSET $offset",[$status,$status]);
    }

    public function moderate(int $id,string $status): void
    {
        $this->sql->transaction(function () use ($id,$status): void {
            if (!$this->sql->one('SELECT id FROM reviews WHERE id=? FOR UPDATE',[$id])) throw new HttpError(404,'Không tìm thấy đánh giá.');
            $this->sql->run('UPDATE reviews SET status=?,moderated_at=UTC_TIMESTAMP(6),moderated_by=? WHERE id=?',[$status,$this->actor,$id]);
            $this->audit->record($status,'reviews',$id);
        });
    }
}

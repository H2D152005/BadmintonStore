<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Config\Database;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Middleware\Access;
use Store\Models\User;

final class AuthController
{
    // Bảo đảm đường kiểm tra mật khẩu vẫn chạy khi email không tồn tại.
    private const DUMMY_HASH = '$2y$10$1Q/0OGJ.FyAw1u6AMvqq5.ZmAykzJKIDVwpVeoxwXU9CgRkPyhM4W';

    public function __construct(private readonly Database $database, private readonly Access $access)
    {
    }

    public function form(string $page, string $method): array
    {
        $next = match (\param('next')) { 'admin'=>'admin', 'checkout'=>'checkout', 'orders'=>'orders', default=>'account' };
        if ($this->access->user !== null) {
            if ($next === 'account' && !$this->access->allows('account.self') && $this->access->allows('admin.access')) {
                $next = 'admin';
            }
            $this->redirectAfterAuth($next);
        }
        $data = ['formError'=>'', 'inputEmail'=>'', 'inputName'=>'', 'next'=>$next];
        if ($method !== 'POST') {
            return $data;
        }

        Session::verifyCsrf();
        $email = Input::email($_POST, 'email');
        $password = Input::password($_POST, 'password');
        $name = Input::field($_POST, 'name', 120);
        $data['inputEmail'] = Input::field($_POST, 'email', 254);
        $data['inputName'] = $name;

        $message = $page === 'register'
            ? $this->register($name, $email, $password, $next)
            : $this->login($email, $password, $next);
        http_response_code(422);
        $data['formError'] = $message;
        return $data;
    }

    private function register(string $name, string $email, string $password, string $next): string
    {
        if ($name === '' || $email === '' || strlen($password) < 8) {
            return 'Nhập họ tên, email hợp lệ và mật khẩu từ 8 đến 72 byte.';
        }
        if ($password !== Input::password($_POST, 'confirm')) {
            return 'Mật khẩu nhập lại chưa khớp.';
        }

        $users = new User($this->database->connection());
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = $users->register($email, $hash, $name);
        if ($id === null) {
            return 'Email đã được sử dụng.';
        }
        Session::signIn($id, $hash);
        Session::flash('Tài khoản đã được tạo.');
        $this->redirectAfterAuth($next === 'admin' ? 'account' : $next);
    }

    private function login(string $email, string $password, string $next): string
    {
        $users = new User($this->database->connection());
        $user = $email !== '' ? $users->credentials($email) : null;
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || $user === null || $user['status'] !== 'active') {
            return 'Email hoặc mật khẩu không đúng.';
        }
        $id = (int) $user['id'];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            if (!$users->replacePassword($id, $hash, $newHash)) {
                return 'Thông tin đăng nhập vừa thay đổi. Hãy thử lại.';
            }
            $hash = $newHash;
        }
        if ($next === 'account') {
            $permissions = $users->permissions($id);
            if (!in_array('account.self', $permissions, true) && in_array('admin.access', $permissions, true)) {
                $next = 'admin';
            }
        }
        Session::signIn($id, $hash);
        if ($next === 'admin') $_SESSION['soft_enter'] = true;
        $this->redirectAfterAuth($next);
    }

    private function redirectAfterAuth(string $next): never
    {
        if ($next === 'orders') {
            Response::redirect('account', ['tab'=>'orders']);
        }
        Response::redirect($next);
    }

    public function logout(): never
    {
        Session::verifyCsrf();
        Session::signOut();
        Response::redirect('login', \param('next') === 'admin' ? ['next'=>'admin'] : []);
    }
}

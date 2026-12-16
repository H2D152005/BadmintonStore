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
    // Bảo đảm kiểm tra mật khẩu vẫn chạy khi email không tồn tại.
    private const DUMMY_HASH = '$2y$10$1Q/0OGJ.FyAw1u6AMvqq5.ZmAykzJKIDVwpVeoxwXU9CgRkPyhM4W';

    public function __construct(
        private readonly Database $database,
        private readonly Access $access
    ) {
    }

    /**
     * Hiển thị và xử lý biểu mẫu đăng nhập, đăng ký.
     */
    public function form(string $page, string $method): array
    {
        $next = match (\param('next')) {
            'admin' => 'admin',
            'checkout' => 'checkout',
            'orders' => 'orders',
            default => 'account',
        };

        // Xử lý khi người dùng đã đăng nhập.
        if ($this->access->user !== null) {

            // Admin luôn được chuyển đến Dashboard quản trị.
            if ($this->access->allows('admin.access')) {
                $next = 'admin';
            } elseif ($next === 'admin') {
                $next = 'account';
            }

            $this->redirectAfterAuth($next);
        }

        $data = [
            'formError' => '',
            'inputEmail' => '',
            'inputName' => '',
            'next' => $next,
        ];

        // Hiển thị biểu mẫu nếu chưa gửi dữ liệu.
        if ($method !== 'POST') {
            return $data;
        }

        // Kiểm tra mã bảo mật CSRF.
        Session::verifyCsrf();

        // Lấy dữ liệu từ biểu mẫu.
        $email = Input::email($_POST, 'email');
        $password = Input::password($_POST, 'password');
        $name = Input::field($_POST, 'name', 120);

        $data['inputEmail'] = Input::field($_POST, 'email', 254);
        $data['inputName'] = $name;

        // Xử lý đăng ký hoặc đăng nhập.
        $message = $page === 'register'
            ? $this->register($name, $email, $password, $next)
            : $this->login($email, $password, $next);

        // Trả về thông báo nếu có lỗi.
        http_response_code(422);
        $data['formError'] = $message;

        return $data;
    }

    /**
     * Đăng ký tài khoản khách hàng.
     */
    private function register(
        string $name,
        string $email,
        string $password,
        string $next
    ): string {
        // Kiểm tra thông tin đăng ký.
        if (
            $name === ''
            || $email === ''
            || strlen($password) < 8
            || strlen($password) > 72
        ) {
            return 'Nhập họ tên, email hợp lệ và mật khẩu từ 8 đến 72 byte.';
        }

        // Kiểm tra xác nhận mật khẩu.
        if ($password !== Input::password($_POST, 'confirm')) {
            return 'Mật khẩu nhập lại chưa khớp.';
        }

        $users = new User($this->database->connection());

        // Băm mật khẩu trước khi lưu.
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Tạo tài khoản mới.
        $id = $users->register($email, $hash, $name);

        if ($id === null) {
            return 'Email đã được sử dụng.';
        }

        // Tự động đăng nhập sau khi đăng ký thành công.
        Session::signIn($id, $hash);

        Session::flash('Tài khoản đã được tạo.');

        // Tài khoản đăng ký mới không chuyển vào trang quản trị.
        if ($next === 'admin') {
            $next = 'account';
        }

        $this->redirectAfterAuth($next);
    }

    /**
     * Xử lý đăng nhập và phân quyền tài khoản.
     */
    private function login(
        string $email,
        string $password,
        string $next
    ): string {
        $users = new User($this->database->connection());

        // Tìm tài khoản theo email.
        $user = $email !== ''
            ? $users->credentials($email)
            : null;

        $hash = $user['password_hash'] ?? self::DUMMY_HASH;

        // Kiểm tra mật khẩu và trạng thái tài khoản.
        if (
            !password_verify($password, $hash)
            || $user === null
            || $user['status'] !== 'active'
        ) {
            return 'Email hoặc mật khẩu không đúng.';
        }

        $id = (int) $user['id'];

        // Cập nhật thuật toán băm mật khẩu nếu cần.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {

            $newHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if (!$users->replacePassword($id, $hash, $newHash)) {
                return 'Thông tin đăng nhập vừa thay đổi. Hãy thử lại.';
            }

            $hash = $newHash;
        }

        // Lấy danh sách quyền của tài khoản từ database.
        $permissions = $users->permissions($id);

        // Kiểm tra quyền quản trị.
        $isAdmin = in_array(
            'admin.access',
            $permissions,
            true
        );

        // Khởi tạo phiên đăng nhập.
        Session::signIn($id, $hash);

        // ADMIN ĐĂNG NHẬP
        // Chuyển thẳng đến Dashboard quản trị.
        if ($isAdmin) {
            $_SESSION['soft_enter'] = true;

            Response::redirect('admin');
        }

        // KHÁCH HÀNG ĐĂNG NHẬP
        // Không chuyển khách hàng vào trang quản trị.
        if ($next === 'admin') {
            $next = 'account';
        }

        // Giữ nguyên luồng đăng nhập của khách hàng.
        $this->redirectAfterAuth($next);
    }

    /**
     * Điều hướng sau khi đăng nhập thành công.
     */
    private function redirectAfterAuth(string $next): never
    {
        // Chuyển đến lịch sử đơn hàng.
        if ($next === 'orders') {
            Response::redirect('account', [
                'tab' => 'orders',
            ]);
        }

        // Chuyển đến trang đích tương ứng.
        Response::redirect($next);
    }

    /**
     * Đăng xuất tài khoản.
     */
    public function logout(): never
    {
        // Kiểm tra bảo mật CSRF.
        Session::verifyCsrf();

        // Xóa phiên đăng nhập.
        Session::signOut();

        // Chuyển về trang đăng nhập.
        Response::redirect(
            'login',
            \param('next') === 'admin'
                ? ['next' => 'admin']
                : []
        );
    }
}
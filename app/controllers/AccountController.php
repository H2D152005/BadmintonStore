<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Config\Database;
use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Models\Address;
use Store\Models\User;

final class AccountController
{
    private const ADDRESS_FIELDS = [
        'label'=>64, 'recipient_name'=>120, 'phone'=>25, 'address_line'=>255,
        'ward'=>120, 'district'=>120, 'province'=>120, 'country_code'=>2,
    ];

    private readonly User $users;
    private readonly Address $addresses;

    public function __construct(Database $database)
    {
        $this->users = new User($database->connection());
        $this->addresses = new Address($database->connection());
    }

    public function account(array $user, string $method): array
    {
        $id = (int) $user['id'];
        $tab = \param('tab');
        $tab = in_array($tab, ['profile','addresses','orders','account-password'], true) ? $tab : 'profile';
        $edit = $tab === 'addresses' ? Input::integer($_GET, 'edit') : 0;
        $data = [
            'tab'=>$tab, 'formError'=>'', 'profile'=>$user, 'editId'=>$edit,
            'addressForm'=>$edit ? $this->addresses->find($id, $edit) : ['country_code'=>'VN'],
        ];
        if ($method === 'POST') {
            Session::verifyCsrf();
            $action = Input::raw($_POST, 'action');
            $data = match ($action) {
                'profile-save' => $this->saveProfile($user, $data),
                'address-save' => $this->saveAddress($id, $data),
                'address-default', 'address-delete' => $this->changeAddress($id, $action),
                'password-change' => $this->changePassword($user, $data),
                default => throw new HttpError(400, 'Thao tác không hợp lệ.'),
            };
            http_response_code(422);
        }
        $data['addresses'] = $this->addresses->all($id);
        return $data;
    }

    private function saveProfile(array $user, array $data): array
    {
        $name = Input::field($_POST, 'display_name', 120);
        $email = Input::email($_POST, 'email');
        $phone = Input::field($_POST, 'phone', 25);
        $data['tab'] = 'profile';
        $data['profile'] = ['display_name'=>$name,'email'=>Input::field($_POST, 'email', 254),'phone'=>$phone];
        if ($name === '' || $email === '' || (trim(Input::raw($_POST, 'phone')) !== '' && !$this->validPhone($phone))) {
            $data['formError'] = 'Kiểm tra họ tên, email và số điện thoại.';
            return $data;
        }

        $hash = null;
        if ($email !== $user['email']) {
            $credentials = $this->users->credentials($user['email']);
            if (!$credentials || !password_verify(Input::password($_POST, 'current'), $credentials['password_hash'])) {
                $data['formError'] = 'Nhập đúng mật khẩu hiện tại để thay đổi email.';
                return $data;
            }
            $hash = $credentials['password_hash'];
        }
        if (!$this->users->updateProfile((int) $user['id'], $name, $email, $phone ?: null, $hash)) {
            $data['formError'] = 'Không thể lưu email. Kiểm tra email và thử lại.';
            return $data;
        }
        Session::flash('Đã lưu hồ sơ.');
        Response::redirect('account');
    }

    private function saveAddress(int $userId, array $data): array
    {
        $id = Input::integer($_POST, 'address_id');
        if ($id === 0 && array_key_exists('address_id', $_POST)) {
            throw new HttpError(400, 'Mã địa chỉ không hợp lệ.');
        }
        if ($id) {
            $this->addresses->find($userId, $id);
        }
        $values = [];
        $invalid = false;
        foreach (self::ADDRESS_FIELDS as $field => $max) {
            $raw = Input::raw($_POST, $field);
            $value = Input::field($_POST, $field, $max);
            $invalid = $invalid || ($value === '' && trim($raw) !== '');
            $values[$field] = $value !== '' ? $value : null;
        }
        $values['country_code'] = strtoupper($values['country_code'] ?? '');
        if ($invalid || !$values['recipient_name'] || !$values['address_line'] || !$values['province']
            || !$this->validPhone($values['phone'] ?? '') || !preg_match('/\A[A-Z]{2}\z/D', $values['country_code'])) {
            return array_replace($data, [
                'tab'=>'addresses', 'editId'=>$id, 'addressForm'=>$values,
                'formError'=>'Kiểm tra tên người nhận, số điện thoại, địa chỉ, tỉnh/thành và mã nước gồm hai chữ cái.',
            ]);
        }
        $this->addresses->save($userId, $id ?: null, $values, Input::raw($_POST, 'is_default') === '1');
        Session::flash('Đã lưu địa chỉ nhận hàng.');
        Response::redirect('account', ['tab'=>'addresses']);
    }

    private function changeAddress(int $userId, string $action): never
    {
        $id = Input::integer($_POST, 'address_id');
        if ($action === 'address-delete') {
            $this->addresses->delete($userId, $id);
            Session::flash('Đã xóa địa chỉ.');
        } else {
            $this->addresses->useAsDefault($userId, $id);
            Session::flash('Đã chọn địa chỉ mặc định.');
        }
        Response::redirect('account', ['tab'=>'addresses']);
    }

    private function changePassword(array $user, array $data): array
    {
        $data['tab'] = 'account-password';
        $password = Input::password($_POST, 'password');
        if (strlen($password) < 8 || $password !== Input::password($_POST, 'confirm')) {
            $data['formError'] = 'Kiểm tra mật khẩu mới và phần xác nhận.';
            return $data;
        }
        $credentials = $this->users->credentials($user['email']);
        if (!$credentials || !password_verify(Input::password($_POST, 'current'), $credentials['password_hash'])) {
            $data['formError'] = 'Không thể đổi mật khẩu. Kiểm tra mật khẩu hiện tại.';
            return $data;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$this->users->replacePassword((int) $user['id'], $credentials['password_hash'], $hash)) {
            $data['formError'] = 'Mật khẩu vừa thay đổi. Hãy thử lại.';
            return $data;
        }
        Session::signIn((int) $user['id'], $hash);
        Session::flash('Đã đổi mật khẩu.');
        Response::redirect('account', ['tab'=>'account-password']);
    }

    private function validPhone(string $phone): bool
    {
        return (bool) preg_match('/\A\+?[0-9][0-9 .()\-]{6,23}\z/D', $phone);
    }
}

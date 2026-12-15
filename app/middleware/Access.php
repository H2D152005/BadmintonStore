<?php

declare(strict_types=1);

namespace Store\Middleware;

use Store\Config\Database;
use Store\Helpers\HttpError;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Models\User;

final class Access
{
    public readonly ?array $user;

    private ?array $permissions = null;

    public function __construct(private readonly Database $database)
    {
        $this->user = $this->restoreUser();
    }

    private function restoreUser(): ?array
    {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }

        if (time() - ($_SESSION['last_active'] ?? 0) > 1800) {
            Session::signOut();
            return null;
        }

        $user = (new User($this->database->connection()))->active($id);
        if ($user === null || !hash_equals(hash('sha256', $user['password_hash']), $_SESSION['auth_version'] ?? '')) {
            Session::signOut();
            return null;
        }

        $_SESSION['last_active'] = time();
        unset($user['password_hash']);
        return $user;
    }

    public function allows(string $permission): bool
    {
        if ($this->user === null) {
            return false;
        }
        $this->permissions ??= (new User($this->database->connection()))->permissions((int) $this->user['id']);
        return in_array($permission, $this->permissions, true);
    }

    public function requirePermission(string $permission, string $next): void
    {
        if ($this->user === null) {
            Response::redirect('login', ['next' => $next]);
        }
        if (!$this->allows($permission)) {
            throw new HttpError(403, 'Tài khoản này không có quyền truy cập trang.');
        }
    }
}

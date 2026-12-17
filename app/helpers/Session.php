<?php

declare(strict_types=1);

namespace Store\Helpers;

use Store\Config\Environment;

final class Session
{
    public static function start(Environment $environment): void
    {
        $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        session_name('BADMINTONSESSID');
        $path = $environment->get('APP_SESSION_PATH');
        if ($environment->get('APP_SESSION_DRIVER') === 'mysql') {
            $db = new \Store\Config\Database($environment);
            if (!session_set_save_handler(new MysqlSession($db->connection()), true)) {
                throw new HttpError(503, 'Không thể mở phiên đăng nhập.');
            }
            ini_set('session.gc_probability', '1');
            ini_set('session.gc_divisor', '100');
        } elseif ($path !== '') {
            session_save_path($path);
        }
        if (!session_start([
            'use_only_cookies' => 1,
            'use_strict_mode' => 1,
            'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $environment->secureCookie(),
            'cookie_path' => rtrim($directory, '/') . '/',
        ])) {
            throw new HttpError(503, 'Phiên đăng nhập hiện chưa sẵn sàng.');
        }
        header('Cache-Control: no-store');
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifyCsrf(): void
    {
        $token = Input::raw($_POST, 'csrf');
        if ($token === '' || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
            throw new HttpError(403, 'Phiên biểu mẫu không hợp lệ. Hãy tải lại trang và thử lại.');
        }
    }

    public static function signIn(int $userId, string $passwordHash): void
    {
        $guestCart = $_SESSION['guest_cart'] ?? null;
        $cartSelected = $_SESSION['cart_selected'] ?? null;
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => $userId,
            'auth_version' => hash('sha256', $passwordHash),
            'last_active' => time(),
        ];
        if ($guestCart !== null) {
            $_SESSION['guest_cart'] = $guestCart;
        }
        if ($cartSelected !== null) {
            $_SESSION['cart_selected'] = $cartSelected;
        }
    }

    public static function signOut(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function flash(string $message): void
    {
        $_SESSION['notice'] = $message;
    }

    public static function takeFlash(): string
    {
        $message = $_SESSION['notice'] ?? '';
        unset($_SESSION['notice']);
        return $message;
    }
}

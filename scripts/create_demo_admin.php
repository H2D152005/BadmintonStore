<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use Store\Config\Database;
use Store\Config\Environment;
use Store\Models\Sql;

$email = strtolower(trim($argv[1] ?? 'admin.demo@example.test'));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '.test') || strlen($email) > 254) {
    fwrite(STDERR, "Email mẫu phải hợp lệ và kết thúc bằng .test.\n");
    exit(1);
}

try {
    $sql = new Sql((new Database(new Environment()))->connection());
    $password = bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $sql->transaction(static function () use ($sql, $email, $hash): void {
        $role = $sql->one("SELECT id FROM roles WHERE code = 'administrator'");
        if ($role === null) {
            throw new RuntimeException('No administrator role');
        }
        $sql->run(
            'INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?)',
            [$email, $hash, 'Quản trị mẫu']
        );
        $sql->run('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', [$sql->id(), $role['id']]);
    });
    printf("Email: %s\nMật khẩu dùng thử: %s\n", $email, $password);
} catch (PDOException $error) {
    $message = (int) ($error->errorInfo[1] ?? 0) === 1062
        ? "Email đã tồn tại. Hãy chọn email mẫu khác.\n"
        : "Chưa tạo được tài khoản. Kiểm tra kết nối, quyền và schema.\n";
    fwrite(STDERR, $message);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "Chưa tạo được tài khoản. Kiểm tra kết nối và vai trò trong schema.\n");
    exit(1);
}

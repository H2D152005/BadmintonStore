<?php

declare(strict_types=1);

namespace Store\Config;

use PDO;
use PDOException;
use Store\Helpers\HttpError;

final class Database
{
    private ?PDO $connection = null;

    public function __construct(
        private readonly Environment $environment
    ) {
    }

    public function connection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        if (!extension_loaded('pdo_mysql')) {
            error_log(
                'Badminton Store: pdo_mysql extension is unavailable'
            );

            throw new HttpError(
                503,
                'Cơ sở dữ liệu hiện chưa sẵn sàng.'
            );
        }

        // Đọc cấu hình từ Vercel hoặc config/local.php
        $host = trim(
            $this->environment->get('DB_HOST', '127.0.0.1')
        );

        $port = trim(
            $this->environment->get('DB_PORT', '3306')
        );

        $name = trim(
            $this->environment->get('DB_NAME', 'badminton_store')
        );

        $user = trim(
            $this->environment->get('DB_USER', 'badminton_app')
        );

        $password = $this->environment->get('DB_PASSWORD');

        // Kiểm tra thông tin kết nối
        if (
            !preg_match('/\A[a-z0-9_.:-]+\z/iD', $host)
            || !preg_match('/\A[0-9]{1,5}\z/D', $port)
            || (int) $port < 1
            || (int) $port > 65535
            || !preg_match('/\A[a-z0-9_]+\z/iD', $name)
            || $user === ''
        ) {
            error_log(
                'Badminton Store: invalid database configuration'
            );

            throw new HttpError(
                503,
                'Cấu hình cơ sở dữ liệu không hợp lệ.'
            );
        }

        // Nhận diện kết nối MySQL trên máy tính
        $isLocal = in_array(
            strtolower($host),
            ['localhost', '127.0.0.1', '::1'],
            true
        );

        // Cấu hình PDO
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
            PDO::MYSQL_ATTR_INIT_COMMAND =>
                "SET time_zone = '+00:00'",
        ];

        // Bắt buộc SSL khi kết nối database online
        if (!$isLocal) {
            $sslCa = __DIR__ . '/ca.pem';

            if (!is_file($sslCa) || !is_readable($sslCa)) {
                error_log(
                    'Badminton Store: SSL CA certificate missing'
                );

                throw new HttpError(
                    503,
                    'Thiếu chứng chỉ kết nối cơ sở dữ liệu.'
                );
            }

            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;

            $options[
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT
            ] = true;
        }

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $host,
                $port,
                $name
            );

            $pdo = new PDO(
                $dsn,
                $user,
                $password,
                $options
            );

            // Kiểm tra kết nối online thực sự được mã hóa
            if (!$isLocal) {
                $ssl = $pdo->query(
                    "SHOW SESSION STATUS LIKE 'Ssl_cipher'"
                )->fetch();

                if (!$ssl || empty($ssl['Value'])) {
                    error_log(
                        'Badminton Store: SSL connection required'
                    );

                    throw new HttpError(
                        503,
                        'Kết nối cơ sở dữ liệu chưa được mã hóa.'
                    );
                }
            }

            $this->connection = $pdo;

        } catch (PDOException $error) {
            error_log(
                'Badminton Store: database connection failed ('
                . $error->getCode()
                . ')'
            );

            throw new HttpError(
                503,
                'Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại sau.'
            );
        }

        return $this->connection;
    }
}
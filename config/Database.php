<?php

declare(strict_types=1);

namespace Store\Config;

use PDO;
use PDOException;
use Store\Helpers\HttpError;

final class Database
{
    private ?PDO $connection = null;

    public function __construct(private readonly Environment $environment)
    {
    }

    public function connection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        if (!extension_loaded('pdo_mysql')) {
            error_log('Badminton Store: pdo_mysql extension is unavailable');
            throw new HttpError(503, 'Cơ sở dữ liệu hiện chưa sẵn sàng.');
        }

        $host = $this->environment->get('DB_HOST', '127.0.0.1');
        $port = $this->environment->get('DB_PORT', '3306');
        $name = $this->environment->get('DB_NAME', 'badminton_store');
        $user = $this->environment->get('DB_USER', 'badminton_app');

        if (!preg_match('/\A[a-z0-9_.:-]+\z/iD', $host)
            || !preg_match('/\A[0-9]{1,5}\z/D', $port) || (int) $port < 1 || (int) $port > 65535
            || !preg_match('/\A[a-z0-9_]+\z/iD', $name)) {
            error_log('Badminton Store: invalid database configuration');
            throw new HttpError(503, 'Cơ sở dữ liệu hiện chưa sẵn sàng.');
        }

        try {
            $this->connection = new PDO(
                "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
                $user,
                $this->environment->get('DB_PASSWORD'),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
                ]
            );
        } catch (PDOException $error) {
            error_log('Badminton Store: database connection failed (' . $error->getCode() . ')');
            throw new HttpError(503, 'Cơ sở dữ liệu hiện chưa sẵn sàng.');
        }

        return $this->connection;
    }
}

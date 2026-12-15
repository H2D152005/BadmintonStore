<?php

declare(strict_types=1);

namespace Store\Models;

use PDO;
use PDOException;
use RuntimeException;

final class User
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function register(string $email, string $hash, string $name): ?int
    {
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare('INSERT INTO users (email, password_hash, display_name) VALUES (?, ?, ?)');
            $insert->execute([$email, $hash, $name]);
            $id = (int) $this->db->lastInsertId();
            $role = $this->db->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE code = 'customer'");
            $role->execute([$id]);
            if ($role->rowCount() !== 1) {
                throw new RuntimeException('Missing customer role');
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $error;
        }
    }

    public function credentials(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, password_hash, status FROM users WHERE email = ?'
        );
        $statement->execute([$email]);
        return $statement->fetch() ?: null;
    }

    public function active(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, email, display_name, phone, password_hash FROM users WHERE id = ? AND status = 'active'"
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public function permissions(int $id): array
    {
        $statement = $this->db->prepare('
            SELECT DISTINCT p.code
            FROM user_roles ur
            JOIN role_permissions rp ON rp.role_id = ur.role_id
            JOIN permissions p ON p.id = rp.permission_id
            WHERE ur.user_id = ?
        ');
        $statement->execute([$id]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function replacePassword(int $id, string $oldHash, string $newHash): bool
    {
        $statement = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?');
        $statement->execute([$newHash, $id, $oldHash]);
        return $statement->rowCount() === 1;
    }
    public function updateProfile(int $id, string $name, string $email, ?string $phone, ?string $hash): bool
    {
        $sql = "UPDATE users
                SET email_verified_at = IF(email = ?, email_verified_at, NULL),
                    email = ?, display_name = ?, phone = ?
                WHERE id = ? AND status = 'active'";
        $values = [$email, $email, $name, $phone, $id];
        if ($hash !== null) {
            $sql .= ' AND password_hash = ?';
            $values[] = $hash;
        }
        try {
            $statement = $this->db->prepare($sql);
            $statement->execute($values);
            return $hash === null || $statement->rowCount() === 1;
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $error;
        }
    }
}

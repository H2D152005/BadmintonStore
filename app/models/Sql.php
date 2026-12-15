<?php

declare(strict_types=1);

namespace Store\Models;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Sql
{
    public function __construct(public readonly PDO $db)
    {
    }

    public function run(string $sql, array $values = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($values);
        return $statement;
    }

    public function one(string $sql, array $values = []): ?array
    {
        return $this->run($sql, $values)->fetch() ?: null;
    }

    public function all(string $sql, array $values = []): array
    {
        return $this->run($sql, $values)->fetchAll();
    }

    public function id(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function transaction(callable $operation): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $this->db->beginTransaction();
            try {
                $result = $operation();
                $this->db->commit();
                return $result;
            } catch (Throwable $error) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                if ($attempt >= 3 || !$error instanceof PDOException ||
                    !in_array((int) ($error->errorInfo[1] ?? 0), [1205, 1213], true)) {
                    throw $error;
                }
            }
        }
    }
}

<?php
declare(strict_types=1);
namespace Store\Helpers;

final class MysqlSession implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    private ?string $lock = null;

    public function __construct(private \PDO $db) {}

    private function query(string $sql, array $params): \PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private function key(string $id): string
    {
        $key = hash('sha256', $id);
        if ($this->lock !== $key) {
            $this->close();
            if ((int)$this->query('SELECT GET_LOCK(?, 5)', [$key])->fetchColumn() !== 1) {
                throw new HttpError(503, 'Phiên đang bận. Vui lòng thử lại.');
            }
            $this->lock = $key;
        }
        return $key;
    }

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool
    {
        if ($this->lock !== null) {
            $this->query('SELECT RELEASE_LOCK(?)', [$this->lock]);
            $this->lock = null;
        }
        return true;
    }

    public function validateId(string $id): bool
    {
        return (bool)$this->query(
            'SELECT 1 FROM web_sessions WHERE sid=UNHEX(?) AND expires>UNIX_TIMESTAMP()',
            [$this->key($id)]
        )->fetchColumn();
    }

    public function read(string $id): string
    {
        return (string)$this->query(
            'SELECT payload FROM web_sessions WHERE sid=UNHEX(?) AND expires>UNIX_TIMESTAMP()',
            [$this->key($id)]
        )->fetchColumn();
    }

    public function write(string $id, string $data): bool
    {
        $this->query('INSERT INTO web_sessions (sid,payload,expires)
            VALUES (UNHEX(?),?,UNIX_TIMESTAMP()+7200)
            ON DUPLICATE KEY UPDATE payload=?, expires=UNIX_TIMESTAMP()+7200',
            [$this->key($id), $data, $data]);
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $this->query('DELETE FROM web_sessions WHERE sid=UNHEX(?)', [$this->key($id)]);
        return true;
    }

    public function gc(int $max_lifetime): int
    {
        return $this->db->exec('DELETE FROM web_sessions WHERE expires<=UNIX_TIMESTAMP() LIMIT 200');
    }
}

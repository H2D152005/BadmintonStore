<?php

declare(strict_types=1);

namespace Store\Models;

use PDO;
use Store\Helpers\HttpError;

final class Address
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function all(int $userId): array
    {
        $statement = $this->db->prepare('SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id');
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public function find(int $userId, int $id): array
    {
        $statement = $this->db->prepare('SELECT * FROM user_addresses WHERE user_id = ? AND id = ?');
        $statement->execute([$userId, $id]);
        return $statement->fetch() ?: throw new HttpError(404, 'Không tìm thấy địa chỉ.');
    }

    public function save(int $userId, ?int $id, array $address, bool $makeDefault): void
    {
        $this->change($userId, function () use ($userId, $id, $address, $makeDefault): void {
            $values = $address + ['user_id' => $userId];
            if ($id === null) {
                $statement = $this->db->prepare('
                    INSERT INTO user_addresses
                        (label, recipient_name, phone, address_line, ward, district, province, country_code, user_id)
                    VALUES (:label, :recipient_name, :phone, :address_line, :ward, :district, :province, :country_code, :user_id)
                ');
                $statement->execute($values);
                $id = (int) $this->db->lastInsertId();
            } else {
                $this->find($userId, $id);
                $statement = $this->db->prepare('
                    UPDATE user_addresses
                    SET province_code = IF(province = :previous_province AND country_code = :previous_country, province_code, NULL),
                        label = :label, recipient_name = :recipient_name, phone = :phone, address_line = :address_line,
                        ward = :ward, district = :district, province = :province, country_code = :country_code
                    WHERE user_id = :user_id AND id = :id
                ');
                $statement->execute($values + [
                    'id'=>$id, 'previous_province'=>$address['province'], 'previous_country'=>$address['country_code'],
                ]);
            }

            if ($makeDefault) {
                $this->markDefault($userId, $id);
            } else {
                $this->ensureDefault($userId);
            }
        });
    }

    public function useAsDefault(int $userId, int $id): void
    {
        $this->change($userId, function () use ($userId, $id): void {
            $this->find($userId, $id);
            $this->markDefault($userId, $id);
        });
    }

    public function delete(int $userId, int $id): void
    {
        $this->change($userId, function () use ($userId, $id): void {
            $this->find($userId, $id);
            $statement = $this->db->prepare('DELETE FROM user_addresses WHERE user_id = ? AND id = ?');
            $statement->execute([$userId, $id]);
            $this->ensureDefault($userId);
        });
    }

    private function markDefault(int $userId, int $id): void
    {
        $clear = $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ? AND is_default = 1');
        $clear->execute([$userId]);
        $set = $this->db->prepare('UPDATE user_addresses SET is_default = 1 WHERE user_id = ? AND id = ?');
        $set->execute([$userId, $id]);
    }

    private function ensureDefault(int $userId): void
    {
        $select = $this->db->prepare('SELECT id, is_default FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id LIMIT 1');
        $select->execute([$userId]);
        $first = $select->fetch();
        if ($first && !(int) $first['is_default']) {
            $this->markDefault($userId, (int) $first['id']);
        }
    }

    private function change(int $userId, callable $action): void
    {
        $this->db->beginTransaction();
        try {
            // Serialize mutations for this owner so choosing a default is atomic.
            $owner = $this->db->prepare("SELECT id FROM users WHERE id = ? AND status = 'active' FOR UPDATE");
            $owner->execute([$userId]);
            if (!$owner->fetchColumn()) {
                throw new HttpError(403, 'Tài khoản không còn hoạt động.');
            }
            $action();
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}

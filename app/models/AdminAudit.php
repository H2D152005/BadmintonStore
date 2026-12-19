<?php

declare(strict_types=1);

namespace Store\Models;

final class AdminAudit
{
    public function __construct(private readonly Sql $sql, private readonly int $actor)
    {
    }

    public function actorId(): int
    {
        return $this->actor;
    }

    public function record(string $action, string $entity, int|string $id): void
    {
        $this->sql->run(
            'INSERT INTO admin_audit_logs (actor_user_id, action_code, subject_type, subject_key) VALUES (?, ?, ?, ?)',
            [$this->actor, $action, $entity, (string) $id]
        );
    }
}

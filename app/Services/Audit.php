<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;

final class Audit
{
    public function __construct(private Database $db)
    {
    }

    public function log(?int $userId, string $action, ?string $target = null, array $meta = []): void
    {
        $this->db->insert('audit_log', [
            'user_id' => $userId, 'action' => mb_substr($action, 0, 60), 'target' => $target !== null ? mb_substr($target, 0, 120) : null,
            'meta' => $meta ? json_out($meta) : null, 'created_at' => now(),
        ]);
    }
}

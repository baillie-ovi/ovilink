<?php
declare(strict_types=1);

namespace OviLink\Blocks;

use OviLink\Core\Database;

/** Context available while validating editor input (tenant-scoped). */
final class BlockContext
{
    private array $cache = [];

    public function __construct(private Database $db, public readonly int $userId)
    {
    }

    public function ownsUpload(string $filename): bool
    {
        return $this->cache[$filename] ??= (bool) $this->db->value('SELECT 1 FROM uploads WHERE filename = ? AND user_id = ?', [$filename, $this->userId]);
    }
}

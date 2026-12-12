<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Fixed-window rate limiter stored in the database, so it works on shared
 * hosting without Redis. Bucket names never contain raw IPs (hashed).
 */
final class RateLimiter
{
    public function __construct(private Database $db, private string $key)
    {
    }

    public function bucket(string $name, string $subject): string
    {
        return $name . ':' . substr(hash_hmac('sha256', $subject, $this->key), 0, 40);
    }

    /** Record a hit; returns false if the limit is exceeded. */
    public function hit(string $bucket, int $max, int $window): bool
    {
        $start = intdiv(now(), $window) * $window;
        $this->db->increment('rate_limits', ['bucket' => $bucket, 'window_start' => $start]);
        $count = (int) $this->db->value('SELECT count FROM rate_limits WHERE bucket = ? AND window_start = ?', [$bucket, $start]);
        return $count <= $max;
    }

    public function tooMany(string $bucket, int $max, int $window): bool
    {
        $start = intdiv(now(), $window) * $window;
        $count = (int) $this->db->value('SELECT count FROM rate_limits WHERE bucket = ? AND window_start = ?', [$bucket, $start]);
        return $count >= $max;
    }

    public function clear(string $bucket): void
    {
        $this->db->delete('rate_limits', 'bucket = ?', [$bucket]);
    }

    public function prune(): void
    {
        $this->db->delete('rate_limits', 'window_start < ?', [now() - 86400 * 2]);
    }
}

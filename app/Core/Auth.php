<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Database-backed sessions. The browser only holds a random token; we store
 * its SHA-256, so a leaked database cannot be replayed as live sessions.
 */
final class Auth
{
    public const COOKIE = 'ovl_sid';
    private const LIFETIME = 30 * 86400;

    private ?array $user = null;
    private ?array $session = null;
    private bool $resolved = false;
    private ?string $viaToken = null;

    public function __construct(private Database $db, private Request $req)
    {
    }

    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function user(): ?array
    {
        if (!$this->resolved) {
            $this->resolved = true;
            try {
                $this->resolveSession();
            } catch (\PDOException) {
                $this->user = null; // not installed yet / database unavailable
            }
        }
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function isAdmin(): bool
    {
        return ($this->user()['role'] ?? '') === 'admin';
    }

    public function session(): ?array
    {
        $this->user();
        return $this->session;
    }

    public function viaApiToken(): bool
    {
        $this->user();
        return $this->viaToken !== null;
    }

    private function resolveSession(): void
    {
        // Bearer tokens (API) never fall back to cookies, and vice versa.
        $authz = (string) $this->req->header('authorization');
        if (str_starts_with($authz, 'Bearer ')) {
            $token = trim(substr($authz, 7));
            if (preg_match('/^ovl_[A-Za-z0-9_-]{20,80}$/', $token)) {
                $row = $this->db->one('SELECT t.id AS token_id, u.* FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ?', [hash('sha256', $token)]);
                if ($row && $row['status'] === 'active') {
                    $this->viaToken = (string) $row['token_id'];
                    $this->db->update('api_tokens', ['last_used_at' => now()], 'id = ?', [$row['token_id']]);
                    unset($row['token_id']);
                    $this->user = $row;
                }
            }
            return;
        }
        $token = $this->req->cookie(self::COOKIE);
        if (!$token || !preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token)) {
            return;
        }
        $s = $this->db->one('SELECT * FROM sessions WHERE token_hash = ?', [hash('sha256', $token)]);
        if (!$s || $s['expires_at'] < now()) {
            return;
        }
        $u = $this->db->one('SELECT * FROM users WHERE id = ?', [$s['user_id']]);
        if (!$u || $u['status'] !== 'active') {
            return;
        }
        if (now() - $s['last_seen_at'] > 300) {
            $this->db->update('sessions', ['last_seen_at' => now(), 'expires_at' => now() + self::LIFETIME], 'id = ?', [$s['id']]);
        }
        $this->session = $s;
        $this->user = $u;
    }

    /** Create a session and attach the cookie to the response. */
    public function login(array $user, Response $res): void
    {
        $token = random_token(32);
        $this->db->insert('sessions', [
            'token_hash' => hash('sha256', $token),
            'user_id' => $user['id'],
            'csrf_secret' => bin2hex(random_bytes(32)),
            'user_agent' => $this->req->userAgent(),
            'created_at' => now(),
            'last_seen_at' => now(),
            'expires_at' => now() + self::LIFETIME,
        ]);
        $this->db->update('users', ['last_login_at' => now()], 'id = ?', [$user['id']]);
        $res->cookie(self::COOKIE, $token, $this->cookieOptions(now() + self::LIFETIME));
        $this->resolved = false;
        $this->req->cookies[self::COOKIE] = $token;
    }

    public function logout(Response $res): void
    {
        $token = $this->req->cookie(self::COOKIE);
        if ($token) {
            $this->db->delete('sessions', 'token_hash = ?', [hash('sha256', $token)]);
        }
        $res->cookie(self::COOKIE, '', $this->cookieOptions(1));
        $this->user = null;
        $this->session = null;
    }

    /** Revoke every session for a user except (optionally) the current one. */
    public function revokeOthers(int $userId, bool $keepCurrent = true): void
    {
        $current = $keepCurrent ? ($this->session()['id'] ?? 0) : 0;
        $this->db->delete('sessions', 'user_id = ? AND id <> ?', [$userId, $current]);
    }

    public function cookieOptions(int $expires): array
    {
        return [
            'expires' => $expires,
            'path' => base_path() ?: '/',
            'secure' => $this->req->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public function refresh(): void
    {
        $this->resolved = false;
        $this->user = null;
    }
}

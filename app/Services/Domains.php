<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\Env;
use OviLink\Core\HttpException;
use OviLink\Core\UrlGuard;

/**
 * Custom domains with DNS TXT ownership verification.
 *
 * Only verified hostnames are ever routed. The Host header is normalised and
 * matched exactly against this table, so an attacker pointing a domain at the
 * server cannot hijack anyone's profile.
 */
final class Domains
{
    /** @var callable|null test seam: fn(string $name): string[] TXT values */
    public static $txtResolver = null;

    public function __construct(private Database $db, private Hooks $hooks)
    {
    }

    public static function appHost(): string
    {
        return strtolower((string) parse_url((string) Env::get('APP_URL', 'http://localhost'), PHP_URL_HOST));
    }

    public static function recordName(string $host): string
    {
        return '_ovilink.' . $host;
    }

    public static function recordValue(string $token): string
    {
        return 'ovilink-verification=' . $token;
    }

    public function forUser(int $userId): array
    {
        return $this->db->all('SELECT d.*, p.slug, p.title FROM domains d JOIN profiles p ON p.id = d.profile_id WHERE d.user_id = ? ORDER BY d.id', [$userId]);
    }

    public function owned(int $id, array $user): array
    {
        $d = $this->db->one('SELECT * FROM domains WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        if (!$d) {
            throw new HttpException(404, 'Domain not found');
        }
        return $d;
    }

    public function add(array $user, array $profile, string $hostname, Entitlements $ent): array
    {
        $host = UrlGuard::customDomain($hostname);
        if ($host === null) {
            throw new HttpException(422, '', ['hostname' => 'Enter a domain like links.example.com (no http://).']);
        }
        $app = self::appHost();
        if ($host === $app || str_ends_with($host, '.' . $app)) {
            throw new HttpException(422, '', ['hostname' => 'That domain belongs to this OviLink installation.']);
        }
        $count = (int) $this->db->value('SELECT COUNT(*) FROM domains WHERE user_id = ?', [$user['id']]);
        if (!$ent->within($user, 'custom_domains', $count)) {
            throw new HttpException(403, 'Your plan does not include more custom domains.');
        }
        $existing = $this->db->one('SELECT * FROM domains WHERE hostname = ?', [$host]);
        if ($existing) {
            $stale = $existing['status'] !== 'verified' && $existing['created_at'] < now() - 72 * 3600;
            if ((int) $existing['user_id'] === (int) $user['id']) {
                throw new HttpException(422, '', ['hostname' => 'You have already added this domain.']);
            }
            if (!$stale) {
                throw new HttpException(422, '', ['hostname' => 'This domain is already connected to another profile.']);
            }
            // Unverified claims expire after 72 hours so domains can't be squatted.
            $this->db->delete('domains', 'id = ?', [$existing['id']]);
        }
        $id = $this->db->insert('domains', [
            'user_id' => $user['id'], 'profile_id' => $profile['id'], 'hostname' => $host,
            'token' => bin2hex(random_bytes(16)), 'status' => 'pending', 'created_at' => now(),
        ]);
        return $this->db->one('SELECT * FROM domains WHERE id = ?', [$id]);
    }

    public static function txt(string $name): array
    {
        if (self::$txtResolver) {
            return (self::$txtResolver)($name);
        }
        $out = [];
        foreach (@dns_get_record($name, DNS_TXT) ?: [] as $r) {
            $out[] = isset($r['entries']) ? implode('', $r['entries']) : (string) ($r['txt'] ?? '');
        }
        return $out;
    }

    public function verify(array $domain): array
    {
        $values = self::txt(self::recordName($domain['hostname']));
        $ok = in_array(self::recordValue($domain['token']), array_map('trim', $values), true);
        $update = ['last_checked_at' => now()];
        if ($ok) {
            $update += ['status' => 'verified', 'verified_at' => $domain['verified_at'] ?: now(), 'last_error' => null];
        } else {
            $update += ['status' => $domain['status'] === 'verified' ? 'failed' : 'pending',
                'last_error' => $values ? 'TXT record found but the value does not match.' : 'No TXT record found yet. DNS changes can take a while.'];
        }
        $this->db->update('domains', $update, 'id = ?', [$domain['id']]);
        $this->syncBadge((int) $domain['profile_id']);
        return $this->db->one('SELECT * FROM domains WHERE id = ?', [$domain['id']]);
    }

    /** Profiles with a verified custom domain earn the "domain verified" badge automatically. */
    public function syncBadge(int $profileId): void
    {
        $p = $this->db->one('SELECT * FROM profiles WHERE id = ?', [$profileId]);
        if (!$p) {
            return;
        }
        $hasVerified = (bool) $this->db->value("SELECT 1 FROM domains WHERE profile_id = ? AND status = 'verified'", [$profileId]);
        if ($hasVerified && !$p['verified_at']) {
            $this->db->update('profiles', ['verified_at' => now(), 'verified_kind' => 'domain'], 'id = ?', [$profileId]);
            $this->hooks->dispatch('verification.changed', ['profile_id' => $profileId, 'verified' => true, 'kind' => 'domain'], (int) $p['user_id']);
        } elseif (!$hasVerified && $p['verified_kind'] === 'domain') {
            $this->db->update('profiles', ['verified_at' => null, 'verified_kind' => null], 'id = ?', [$profileId]);
            $this->hooks->dispatch('verification.changed', ['profile_id' => $profileId, 'verified' => false, 'kind' => 'domain'], (int) $p['user_id']);
        }
    }

    public function remove(array $domain): void
    {
        $this->db->delete('domains', 'id = ?', [$domain['id']]);
        $this->syncBadge((int) $domain['profile_id']);
    }

    /** Resolve a request host to a verified profile id. */
    public function profileForHost(string $host): ?int
    {
        if ($host === '') {
            return null;
        }
        $id = $this->db->value("SELECT profile_id FROM domains WHERE hostname = ? AND status = 'verified'", [$host]);
        return $id === null ? null : (int) $id;
    }

    public function isVerifiedHost(string $host): bool
    {
        return $this->profileForHost($host) !== null;
    }

    /** Re-check every domain (cron). */
    public function recheckAll(): array
    {
        $results = [];
        foreach ($this->db->all('SELECT * FROM domains WHERE last_checked_at IS NULL OR last_checked_at < ?', [now() - 6 * 3600]) as $d) {
            $results[$d['hostname']] = $this->verify($d)['status'];
        }
        return $results;
    }
}

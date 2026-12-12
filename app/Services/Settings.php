<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;

/** Platform settings stored in the database, editable by admins. */
final class Settings
{
    public const DEFAULTS = [
        'site_name' => 'OviLink',
        'registration' => 'open',            // open | closed
        'single_user' => '0',                // '1' = personal install: sign-ups closed (does NOT change what / shows)
        'default_theme' => 'ovi',
        'analytics_retention_days' => '730',
        'verification_min_account_days' => '7',
        'verification_min_links' => '3',
        'reserved_slugs' => '',
        'entitlements_enabled' => '0',       // future managed hosting; off for self-hosted
        'country_header' => '',              // e.g. CF-IPCountry when behind Cloudflare
        'abuse_contact' => '',
        'homepage_tagline' => 'One link for everything you make.',
    ];

    private ?array $cache = null;

    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = self::DEFAULTS;
            try {
                foreach ($this->db->all('SELECT ' . $this->db->ident('key') . ', value FROM settings') as $r) {
                    $this->cache[$r['key']] = (string) $r['value'];
                }
            } catch (\PDOException) {
                // Not installed yet.
            }
        }
        return $this->cache;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->all()[$key] ?? $default;
    }

    public function bool(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->get($key);
        return is_numeric($v) ? (int) $v : $default;
    }

    public function set(string $key, string $value): void
    {
        $k = $this->db->ident('key');
        if ($this->db->update('settings', ['value' => $value], "$k = ?", [$key]) === 0) {
            if ($this->db->value("SELECT 1 FROM settings WHERE $k = ?", [$key]) === null) {
                $this->db->insertRaw('settings', ['key' => $key, 'value' => $value]);
            }
        }
        $this->cache = null;
    }
}

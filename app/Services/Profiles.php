<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Blocks\BlockContext;
use OviLink\Blocks\BlockRegistry;
use OviLink\Core\Database;
use OviLink\Core\HttpException;

/**
 * Profiles and their blocks. Every method that takes a user enforces
 * ownership — this is the tenant boundary for the dashboard and the API.
 */
final class Profiles
{
    /** Paths the router owns; nobody can claim these as a profile URL. */
    public const RESERVED = [
        'admin', 'api', 'app', 'assets', 'auth', 'dashboard', 'docs', 'go', 'help', 'install', 'login', 'logout', 'media',
        'register', 'reset', 'robots.txt', 'sitemap.xml', 'settings', 'signup', 'static', 'support', 'verify', 'vcard', 's',
        'p', 'preview', 'report', 'track', 'health', 'well-known', 'favicon.ico', 'about', 'terms', 'privacy', 'legal',
        'ovi', 'ovilink', 'ovistack', 'root', 'www', 'mail', 'billing', 'account', 'security', 'status', 'plugins', 'internal',
        'forgot', 'new', 'edit', 'null', 'undefined', 'index', 'home', 'blog', 'examples', 'manifest', 'offline', 'features', 'themes', 'templates', 'github',
    ];

    public function __construct(private Database $db, private BlockRegistry $blocks, private Settings $settings, private Hooks $hooks)
    {
    }

    public function slugAvailable(string $slug, ?int $exceptProfileId = null): bool
    {
        $slug = strtolower($slug);
        $reserved = array_merge(self::RESERVED, array_filter(array_map('trim', explode(',', (string) $this->settings->get('reserved_slugs')))));
        if (in_array($slug, $reserved, true)) {
            return false;
        }
        $id = $this->db->value('SELECT id FROM profiles WHERE slug = ?', [$slug]);
        return $id === null || (int) $id === $exceptProfileId;
    }

    public function suggestSlug(string $base): string
    {
        $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base) ?: $base) ?? '', '-'));
        $s = substr($s ?: 'me', 0, 40);
        if (strlen($s) < 2) {
            $s .= '-page';
        }
        $candidate = $s;
        for ($i = 2; !$this->slugAvailable($candidate); $i++) {
            $candidate = $s . '-' . $i;
        }
        return $candidate;
    }

    public function forUser(int $userId): array
    {
        return $this->db->all('SELECT * FROM profiles WHERE user_id = ? ORDER BY created_at ASC, id ASC', [$userId]);
    }

    /** Fetch a profile only if the user owns it (or is an admin acting explicitly). */
    public function owned(int $profileId, array $user): array
    {
        $p = $this->db->one('SELECT * FROM profiles WHERE id = ? AND user_id = ?', [$profileId, $user['id']]);
        if (!$p) {
            throw new HttpException(404, 'Profile not found');
        }
        return $p;
    }

    public function bySlug(string $slug): ?array
    {
        return $this->db->one('SELECT * FROM profiles WHERE slug = ?', [strtolower($slug)]);
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM profiles WHERE id = ?', [$id]);
    }

    public function create(array $user, array $data): array
    {
        $slug = strtolower($data['slug'] ?? '');
        if (!$this->slugAvailable($slug)) {
            throw new HttpException(422, '', ['slug' => 'That URL is taken or reserved. Try another.']);
        }
        $now = now();
        $id = $this->db->insert('profiles', [
            'user_id' => $user['id'],
            'slug' => $slug,
            'title' => $data['title'],
            'bio' => $data['bio'] ?? '',
            'theme' => Themes::exists($data['theme'] ?? '') ? $data['theme'] : (string) $this->settings->get('default_theme', 'ovi'),
            'design' => json_out(['bg_type' => 'theme']),
            'is_published' => $data['is_published'] ?? true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $p = $this->find($id);
        $this->hooks->dispatch('profile.created', ['profile' => self::publicShape($p)], (int) $user['id']);
        return $p;
    }

    public function update(array $profile, array $changes): array
    {
        $allowed = ['slug', 'title', 'bio', 'avatar', 'theme', 'design', 'seo_title', 'seo_description', 'og_image', 'is_published', 'hide_branding', 'noindex'];
        $changes = array_intersect_key($changes, array_flip($allowed));
        if (isset($changes['slug'])) {
            $changes['slug'] = strtolower($changes['slug']);
            if (!$this->slugAvailable($changes['slug'], (int) $profile['id'])) {
                throw new HttpException(422, '', ['slug' => 'That URL is taken or reserved. Try another.']);
            }
        }
        if (isset($changes['design']) && is_array($changes['design'])) {
            $changes['design'] = json_out($changes['design']);
        }
        // Identity changes on a manually verified profile revoke the badge so a
        // verified page cannot be renamed into an impersonation.
        if ($profile['verified_at'] && $profile['verified_kind'] === 'manual'
            && ((isset($changes['slug']) && $changes['slug'] !== $profile['slug']) || (isset($changes['title']) && $changes['title'] !== $profile['title']))) {
            $changes['verified_at'] = null;
            $changes['verified_kind'] = null;
        }
        if ($changes) {
            $changes['updated_at'] = now();
            $this->db->update('profiles', $changes, 'id = ?', [$profile['id']]);
        }
        $p = $this->find((int) $profile['id']);
        $this->hooks->dispatch('profile.updated', ['profile' => self::publicShape($p)], (int) $p['user_id']);
        return $p;
    }

    /** Copy a profile (design + blocks) into a new, unpublished profile owned by the same user. */
    public function duplicate(array $user, array $profile): array
    {
        $profile = $this->owned((int) $profile['id'], $user);
        $base = preg_replace('/-copy(-\d+)?$/', '', $profile['slug']);
        $slug = '';
        for ($i = 1; $i < 100; $i++) {
            $cand = substr($base . ($i === 1 ? '-copy' : '-copy-' . $i), 0, 64);
            if ($this->slugAvailable($cand)) {
                $slug = $cand;
                break;
            }
        }
        if ($slug === '') {
            $slug = substr($base, 0, 50) . '-' . bin2hex(random_bytes(3));
        }
        $now = now();
        $newId = 0;
        $this->db->transaction(function () use ($profile, $slug, $now, &$newId) {
            $newId = $this->db->insert('profiles', [
                'user_id' => $profile['user_id'], 'slug' => $slug, 'title' => mb_substr($profile['title'] . ' (copy)', 0, 120), 'bio' => $profile['bio'],
                'avatar' => $profile['avatar'], 'theme' => $profile['theme'], 'design' => $profile['design'],
                'seo_title' => $profile['seo_title'], 'seo_description' => $profile['seo_description'], 'og_image' => $profile['og_image'],
                'is_published' => 0, 'hide_branding' => $profile['hide_branding'], 'noindex' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($this->db->all('SELECT * FROM blocks WHERE profile_id = ? ORDER BY position, id', [$profile['id']]) as $i => $b) {
                $this->db->insert('blocks', [
                    'profile_id' => $newId, 'type' => $b['type'], 'position' => $i, 'data' => $b['data'], 'is_enabled' => $b['is_enabled'],
                    'is_featured' => $b['is_featured'], 'starts_at' => $b['starts_at'], 'ends_at' => $b['ends_at'], 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
        $p = $this->find($newId);
        $this->hooks->dispatch('profile.created', ['profile' => self::publicShape($p)], (int) $user['id']);
        return $p;
    }

    public function delete(array $profile): void
    {
        $this->db->delete('profiles', 'id = ?', [$profile['id']]);
        $this->hooks->dispatch('profile.deleted', ['profile_id' => (int) $profile['id'], 'slug' => $profile['slug']], (int) $profile['user_id']);
    }

    // ---- Blocks -----------------------------------------------------------

    public function blocks(int $profileId): array
    {
        $rows = $this->db->all('SELECT * FROM blocks WHERE profile_id = ? ORDER BY position ASC, id ASC', [$profileId]);
        return array_map([$this, 'hydrateBlock'], $rows);
    }

    public function hydrateBlock(array $b): array
    {
        $b['data'] = json_in($b['data']);
        $b['is_enabled'] = (bool) $b['is_enabled'];
        $b['is_featured'] = (bool) $b['is_featured'];
        return $b;
    }

    /** Blocks a visitor should see right now (enabled, in schedule window, known type). */
    public function visibleBlocks(int $profileId, ?int $at = null): array
    {
        $at ??= now();
        return array_values(array_filter($this->blocks($profileId), function ($b) use ($at) {
            return $b['is_enabled']
                && $this->blocks->has($b['type'])
                && ($b['starts_at'] === null || $b['starts_at'] <= $at)
                && ($b['ends_at'] === null || $b['ends_at'] > $at);
        }));
    }

    public function ownedBlock(int $blockId, array $user): array
    {
        $b = $this->db->one('SELECT b.* FROM blocks b JOIN profiles p ON p.id = b.profile_id WHERE b.id = ? AND p.user_id = ?', [$blockId, $user['id']]);
        if (!$b) {
            throw new HttpException(404, 'Block not found');
        }
        return $this->hydrateBlock($b);
    }

    /** Validate and normalise block meta + data. */
    public function cleanBlock(array $user, string $type, array $input, ?array $existing = null): array
    {
        $bt = $this->blocks->get($type);
        if (!$bt) {
            throw new HttpException(422, '', ['type' => 'Unknown block type.']);
        }
        $data = array_key_exists('data', $input) ? (array) $input['data'] : ($existing['data'] ?? $bt->defaults());
        $clean = ['data' => json_out($bt->sanitize($data, new BlockContext($this->db, (int) $user['id'])))];
        $sup = $bt->supports();
        foreach (['is_enabled', 'is_featured'] as $k) {
            if (array_key_exists($k, $input)) {
                $clean[$k] = in_array($input[$k], [true, 1, '1', 'true', 'on'], true);
            }
        }
        if (!empty($clean['is_featured']) && empty($sup['featured'])) {
            $clean['is_featured'] = false;
        }
        foreach (['starts_at', 'ends_at'] as $k) {
            if (array_key_exists($k, $input)) {
                $v = $input[$k];
                if ($v === null || $v === '' || empty($sup['schedule'])) {
                    $clean[$k] = null;
                } elseif (is_int($v) || ctype_digit((string) $v)) {
                    $clean[$k] = (int) $v;
                } else {
                    $ts = strtotime((string) $v . (preg_match('/(Z|[+-]\d\d:?\d\d)$/', (string) $v) ? '' : ' UTC'));
                    if ($ts === false) {
                        throw new HttpException(422, '', [$k => 'Enter a valid date and time.']);
                    }
                    $clean[$k] = $ts;
                }
            }
        }
        $start = $clean['starts_at'] ?? $existing['starts_at'] ?? null;
        $end = $clean['ends_at'] ?? $existing['ends_at'] ?? null;
        if ($start !== null && $end !== null && $end <= $start) {
            throw new HttpException(422, '', ['ends_at' => 'The end must be after the start.']);
        }
        return $clean;
    }

    public function addBlock(array $user, array $profile, string $type, array $input, Entitlements $ent): array
    {
        $count = (int) $this->db->value('SELECT COUNT(*) FROM blocks WHERE profile_id = ?', [$profile['id']]);
        if (!$ent->within($user, 'blocks_per_profile', $count)) {
            throw new HttpException(403, 'Your plan’s block limit for this profile has been reached.');
        }
        $clean = $this->cleanBlock($user, $type, $input);
        $position = array_key_exists('position', $input) && is_numeric($input['position'])
            ? (int) $input['position']
            : (int) $this->db->value('SELECT COALESCE(MAX(position), -1) + 1 FROM blocks WHERE profile_id = ?', [$profile['id']]);
        $id = $this->db->insert('blocks', $clean + [
            'profile_id' => $profile['id'], 'type' => $type, 'position' => $position,
            'is_enabled' => $clean['is_enabled'] ?? true, 'is_featured' => $clean['is_featured'] ?? false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if (array_key_exists('position', $input)) {
            $this->normalisePositions((int) $profile['id'], $id, $position);
        }
        $this->touch((int) $profile['id']);
        return $this->hydrateBlock($this->db->one('SELECT * FROM blocks WHERE id = ?', [$id]));
    }

    public function updateBlock(array $user, array $block, array $input): array
    {
        $clean = $this->cleanBlock($user, $block['type'], $input, $block);
        $clean['updated_at'] = now();
        $this->db->update('blocks', $clean, 'id = ?', [$block['id']]);
        $this->touch((int) $block['profile_id']);
        return $this->hydrateBlock($this->db->one('SELECT * FROM blocks WHERE id = ?', [$block['id']]));
    }

    public function deleteBlock(array $block): void
    {
        $this->db->delete('blocks', 'id = ?', [$block['id']]);
        $this->touch((int) $block['profile_id']);
    }

    /** Re-order using a full list of block ids; unknown ids are rejected. */
    public function reorder(array $profile, array $ids): void
    {
        $ids = array_values(array_map('intval', $ids));
        $existing = array_map('intval', array_column($this->db->all('SELECT id FROM blocks WHERE profile_id = ?', [$profile['id']]), 'id'));
        sort($existing);
        $sorted = $ids;
        sort($sorted);
        if ($sorted !== $existing) {
            throw new HttpException(422, 'The block list changed. Refresh and try again.');
        }
        $this->db->transaction(function () use ($ids, $profile) {
            foreach ($ids as $pos => $id) {
                $this->db->update('blocks', ['position' => $pos], 'id = ? AND profile_id = ?', [$id, $profile['id']]);
            }
        });
        $this->touch((int) $profile['id']);
    }

    private function normalisePositions(int $profileId, int $insertedId, int $at): void
    {
        $ids = array_map('intval', array_column($this->db->all('SELECT id FROM blocks WHERE profile_id = ? AND id <> ? ORDER BY position, id', [$profileId, $insertedId]), 'id'));
        array_splice($ids, max(0, min($at, count($ids))), 0, [$insertedId]);
        foreach ($ids as $pos => $id) {
            $this->db->update('blocks', ['position' => $pos], 'id = ?', [$id]);
        }
    }

    public function duplicateBlock(array $block): array
    {
        $id = $this->db->insert('blocks', [
            'profile_id' => $block['profile_id'], 'type' => $block['type'], 'position' => $block['position'] + 1,
            'data' => json_out($block['data']), 'is_enabled' => $block['is_enabled'], 'is_featured' => false,
            'starts_at' => $block['starts_at'], 'ends_at' => $block['ends_at'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->normalisePositions((int) $block['profile_id'], $id, (int) $block['position'] + 1);
        return $this->hydrateBlock($this->db->one('SELECT * FROM blocks WHERE id = ?', [$id]));
    }

    private function touch(int $profileId): void
    {
        $this->db->update('profiles', ['updated_at' => now()], 'id = ?', [$profileId]);
    }

    /** Shape used in API responses and webhooks. */
    public static function publicShape(array $p): array
    {
        return [
            'id' => (int) $p['id'], 'slug' => $p['slug'], 'title' => $p['title'], 'bio' => (string) $p['bio'],
            'avatar' => $p['avatar'] ? url('media/' . $p['avatar']) : null, 'theme' => $p['theme'],
            'design' => json_in($p['design']), 'seo_title' => $p['seo_title'], 'seo_description' => $p['seo_description'],
            'is_published' => (bool) $p['is_published'], 'noindex' => (bool) $p['noindex'], 'hide_branding' => (bool) $p['hide_branding'],
            'verified' => $p['verified_at'] !== null, 'url' => url($p['slug']),
            'created_at' => gmdate('c', (int) $p['created_at']), 'updated_at' => gmdate('c', (int) $p['updated_at']),
        ];
    }

    public static function blockShape(array $b): array
    {
        return [
            'id' => (int) $b['id'], 'type' => $b['type'], 'position' => (int) $b['position'], 'data' => $b['data'],
            'is_enabled' => (bool) $b['is_enabled'], 'is_featured' => (bool) $b['is_featured'],
            'starts_at' => $b['starts_at'] ? gmdate('c', (int) $b['starts_at']) : null,
            'ends_at' => $b['ends_at'] ? gmdate('c', (int) $b['ends_at']) : null,
        ];
    }
}

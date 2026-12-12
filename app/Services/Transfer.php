<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Blocks\BlockRegistry;
use OviLink\Core\Database;
use OviLink\Core\HttpException;

/**
 * Import/export of a single profile as a portable JSON document.
 * Images are embedded (base64) so a file moves cleanly between installs.
 *
 * Format: { "format": "ovilink.profile", "version": 1, "profile": {...},
 *           "blocks": [...], "images": { "<filename>": "<base64>" } }
 */
final class Transfer
{
    public const FORMAT = 'ovilink.profile';
    public const MAX_IMPORT_BYTES = 25 * 1024 * 1024;

    public function __construct(private Database $db, private Profiles $profiles, private Uploads $uploads, private BlockRegistry $registry)
    {
    }

    public function export(array $profile, bool $withImages = true): array
    {
        $blocks = $this->profiles->blocks((int) $profile['id']);
        $design = json_in($profile['design']);
        $images = [];
        $collect = function (?string $f) use (&$images, $withImages) {
            if ($withImages && $f && !isset($images[$f]) && ($p = $this->uploads->path($f))) {
                $images[$f] = base64_encode((string) file_get_contents($p));
            }
        };
        $collect($profile['avatar']);
        $collect($profile['og_image']);
        $collect($design['bg_image'] ?? null);
        $outBlocks = [];
        foreach ($blocks as $b) {
            array_walk_recursive($b['data'], function ($v, $k) use ($collect) {
                if (is_string($v) && preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $v)) {
                    $collect($v);
                }
            });
            $outBlocks[] = [
                'type' => $b['type'], 'data' => $b['data'], 'is_enabled' => $b['is_enabled'], 'is_featured' => $b['is_featured'],
                'starts_at' => $b['starts_at'] ? gmdate('c', (int) $b['starts_at']) : null, 'ends_at' => $b['ends_at'] ? gmdate('c', (int) $b['ends_at']) : null,
            ];
        }
        return [
            'format' => self::FORMAT, 'version' => 1, 'exported_at' => gmdate('c'), 'generator' => 'OviLink ' . OVILINK_VERSION,
            'profile' => [
                'slug' => $profile['slug'], 'title' => $profile['title'], 'bio' => $profile['bio'], 'avatar' => $profile['avatar'],
                'theme' => $profile['theme'], 'design' => $design, 'seo_title' => $profile['seo_title'], 'seo_description' => $profile['seo_description'],
                'og_image' => $profile['og_image'], 'noindex' => (bool) $profile['noindex'], 'hide_branding' => (bool) $profile['hide_branding'],
            ],
            'blocks' => $outBlocks,
            'images' => (object) $images,
        ];
    }

    /**
     * Create a new profile from an export. Returns [profile, warnings].
     * @return array{0: array, 1: string[]}
     */
    public function import(array $user, string $json, Entitlements $ent): array
    {
        if (strlen($json) > self::MAX_IMPORT_BYTES) {
            throw new HttpException(422, 'That file is too large to import.');
        }
        $doc = json_decode($json, true, 64);
        if (!is_array($doc) || ($doc['format'] ?? '') !== self::FORMAT || !is_array($doc['profile'] ?? null)) {
            throw new HttpException(422, 'That is not an OviLink profile export.');
        }
        $count = count($this->profiles->forUser((int) $user['id']));
        if (!$ent->within($user, 'profiles', $count)) {
            throw new HttpException(403, 'Your plan’s profile limit has been reached.');
        }
        $warnings = [];
        return $this->db->transaction(function () use ($user, $doc, &$warnings) {
            // Re-upload images through the safe image pipeline; map old names to new.
            $map = [];
            foreach ((array) ($doc['images'] ?? []) as $old => $b64) {
                if (!is_string($old) || !is_string($b64) || !preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $old)) {
                    continue;
                }
                $bytes = base64_decode($b64, true);
                if ($bytes === false) {
                    $warnings[] = "Skipped an unreadable image ($old).";
                    continue;
                }
                try {
                    $map[$old] = $this->uploads->storeBytes($bytes, (int) $user['id'])['filename'];
                } catch (HttpException $e) {
                    $warnings[] = "Skipped an image: " . ($e->errors['file'] ?? $e->getMessage());
                }
            }
            $remap = function ($v) use (&$remap, $map) {
                if (is_array($v)) {
                    return array_map($remap, $v);
                }
                return is_string($v) && isset($map[$v]) ? $map[$v] : $v;
            };
            $p = $doc['profile'];
            $title = mb_substr(trim((string) ($p['title'] ?? 'Imported profile')), 0, 120) ?: 'Imported profile';
            $slug = (string) ($p['slug'] ?? '');
            $slug = preg_match('/^[a-z0-9](?:[a-z0-9_-]{0,62}[a-z0-9])?$/', $slug) && $this->profiles->slugAvailable($slug) ? $slug : $this->profiles->suggestSlug($slug ?: $title);
            $profile = $this->profiles->create($user, ['slug' => $slug, 'title' => $title, 'bio' => mb_substr((string) ($p['bio'] ?? ''), 0, 500), 'theme' => (string) ($p['theme'] ?? 'ovi'), 'is_published' => false]);
            $owns = fn (string $f) => (bool) $this->db->value('SELECT 1 FROM uploads WHERE filename = ? AND user_id = ?', [$f, $user['id']]);
            $avatar = $remap($p['avatar'] ?? null);
            $og = $remap($p['og_image'] ?? null);
            $profile = $this->profiles->update($profile, [
                'avatar' => is_string($avatar) && $owns($avatar) ? $avatar : null,
                'og_image' => is_string($og) && $owns($og) ? $og : null,
                'design' => Themes::cleanDesign($remap((array) ($p['design'] ?? [])), $owns),
                'seo_title' => isset($p['seo_title']) ? mb_substr((string) $p['seo_title'], 0, 120) : null,
                'seo_description' => isset($p['seo_description']) ? mb_substr((string) $p['seo_description'], 0, 300) : null,
                'noindex' => !empty($p['noindex']),
            ]);
            foreach (array_slice((array) ($doc['blocks'] ?? []), 0, 500) as $i => $b) {
                if (!is_array($b) || !$this->registry->has((string) ($b['type'] ?? ''))) {
                    $warnings[] = 'Skipped block ' . ($i + 1) . ': type "' . (string) ($b['type'] ?? '?') . '" is not installed.';
                    continue;
                }
                try {
                    $this->profiles->addBlock($user, $profile, $b['type'], [
                        'data' => $remap((array) ($b['data'] ?? [])), 'is_enabled' => $b['is_enabled'] ?? true, 'is_featured' => $b['is_featured'] ?? false,
                        'starts_at' => $b['starts_at'] ?? null, 'ends_at' => $b['ends_at'] ?? null,
                    ], new Entitlements(new Settings($this->db)));
                } catch (HttpException $e) {
                    $warnings[] = 'Skipped block ' . ($i + 1) . ' (' . $b['type'] . '): ' . ($e->errors ? implode(' ', $e->errors) : $e->getMessage());
                }
            }
            return [$this->profiles->find((int) $profile['id']), $warnings];
        });
    }
}

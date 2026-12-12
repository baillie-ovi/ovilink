<?php
declare(strict_types=1);

namespace OviLink\Blocks;

/** Social platform icons (Simple Icons, CC0) plus a few generic glyphs. */
final class SocialIcons
{
    private static ?array $brands = null;

    /** Generic, non-brand icons (24x24 stroke paths drawn for OviLink). */
    private const GENERIC = [
        'website' => ['Website', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'],
        'email' => ['Email', '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>'],
        'phone' => ['Phone', '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>'],
        'linkedin' => ['LinkedIn', '<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M8 7V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V7M3 12.5h18"/>'],
        'rss' => ['RSS', '<path d="M5 11a8 8 0 0 1 8 8M5 5a14 14 0 0 1 14 14"/><circle cx="6" cy="18" r="1.4"/>'],
    ];

    private static function brands(): array
    {
        return self::$brands ??= require __DIR__ . '/brand_icons.php';
    }

    public static function options(): array
    {
        $opts = [];
        foreach (self::brands() as $k => $b) {
            $opts[$k] = $b['label'];
        }
        foreach (self::GENERIC as $k => [$label]) {
            $opts[$k] = $label;
        }
        asort($opts, SORT_NATURAL | SORT_FLAG_CASE);
        return $opts;
    }

    public static function label(string $key): string
    {
        return self::brands()[$key]['label'] ?? self::GENERIC[$key][0] ?? 'Link';
    }

    public static function svg(string $key): string
    {
        $b = self::brands()[$key] ?? null;
        if ($b) {
            return '<svg class="ovl-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . e($b['path']) . '"/></svg>';
        }
        $g = self::GENERIC[$key] ?? self::GENERIC['website'];
        return '<svg class="ovl-ico is-stroke" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $g[1] . '</svg>';
    }

    /** Raw 24x24 path data for a brand icon ('' when unknown). */
    public static function path(string $key): string
    {
        return self::brands()[$key]['path'] ?? '';
    }

    public static function all(): array
    {
        $out = [];
        foreach (self::options() as $k => $label) {
            $out[$k] = ['label' => $label, 'svg' => self::svg($k)];
        }
        return $out;
    }
}

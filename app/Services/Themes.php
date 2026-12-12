<?php
declare(strict_types=1);

namespace OviLink\Services;

/**
 * Theme catalogue and design resolution.
 *
 * A theme is a set of tokens plus a button style, layout and type pairing.
 * Profile owners can override any token in the Design panel; overrides are
 * validated here before they reach CSS.
 */
final class Themes
{
    public const FONTS = [
        'instrument' => ['Instrument Sans', 'instrument-sans', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'inter' => ['Inter', 'inter', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'outfit' => ['Outfit', 'outfit', [400, 500, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'space' => ['Space Grotesk', 'space-grotesk', [400, 500, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'syne' => ['Syne', 'syne', [400, 600, 800], 'ui-sans-serif, system-ui, sans-serif'],
        'fraunces' => ['Fraunces', 'fraunces', [400, 600, 700], 'ui-serif, Georgia, serif'],
        'playfair' => ['Playfair Display', 'playfair-display', [400, 700], 'ui-serif, Georgia, serif'],
        'dmserif' => ['DM Serif Display', 'dm-serif-display', [400], 'ui-serif, Georgia, serif'],
        'mono' => ['JetBrains Mono', 'jetbrains-mono', [400, 600], 'ui-monospace, SFMono-Regular, Menlo, monospace'],
        'dmsans' => ['DM Sans', 'dm-sans', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'manrope' => ['Manrope', 'manrope', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'sora' => ['Sora', 'sora', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'bricolage' => ['Bricolage Grotesque', 'bricolage-grotesque', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'unbounded' => ['Unbounded', 'unbounded', [400, 500, 600, 700], 'ui-sans-serif, system-ui, sans-serif'],
        'lora' => ['Lora', 'lora', [400, 500, 600, 700], 'ui-serif, Georgia, serif'],
        'cormorant' => ['Cormorant Garamond', 'cormorant-garamond', [400, 500, 600, 700], 'ui-serif, Georgia, serif'],
        'caveat' => ['Caveat', 'caveat', [400, 500, 600, 700], 'cursive'],
        'custom' => ['Custom font', '', [], 'ui-sans-serif, system-ui, sans-serif'],
        'system' => ['System', '', [], 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
    ];

    public const BUTTON_STYLES = [
        'soft' => 'Soft', 'filled' => 'Filled', 'outline' => 'Outline', 'hard' => 'Hard shadow',
        'glass' => 'Glass', 'rule' => 'Ruled list', 'underline' => 'Underline',
    ];

    public const LAYOUTS = ['stack' => 'Stack', 'grid' => 'Grid', 'bento' => 'Bento'];
    public const GAPS = ['tight' => 8, 'normal' => 14, 'relaxed' => 22, 'airy' => 30];
    public const BORDERS = ['theme' => 'Theme', 'none' => 'None', 'thin' => 'Thin', 'thick' => 'Thick'];
    public const WIDTHS = ['narrow' => 480, 'normal' => 600, 'wide' => 760];
    public const LINK_ANIMS = ['none' => 'None', 'pulse' => 'Pulse', 'shine' => 'Shine', 'wiggle' => 'Wiggle', 'glow' => 'Glow', 'float' => 'Float', 'bounce' => 'Bounce'];
    public const BG_ANIMS = ['aurora' => 'Aurora', 'mesh' => 'Mesh drift', 'waves' => 'Waves', 'stars' => 'Starfield', 'gradient' => 'Shifting gradient', 'grain' => 'Film grain', 'dots' => 'Moving dots'];
    public const ENTRANCES = ['rise' => 'Rise', 'fade' => 'Fade', 'scale' => 'Pop', 'slide' => 'Slide', 'none' => 'None'];

    public const RADII = ['theme' => 'Theme default', 'square' => 'Square', 'rounded' => 'Rounded', 'pill' => 'Pill'];

    public static function all(): array
    {
        return [
            'ovi' => [
                'name' => 'Ovi Night', 'tagline' => 'Deep navy, crisp type, a quiet glow.', 'mode' => 'dark',
                'heading' => 'instrument', 'body' => 'instrument', 'button' => 'soft', 'radius' => '16px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#0B0D17', 'bg_image' => 'radial-gradient(120% 60% at 50% -10%, rgba(124,92,255,.22), transparent 60%)',
                'surface' => '#151829', 'border' => '#262A45', 'text' => '#F4F5FA', 'muted' => '#9EA3C0', 'accent' => '#8B7BFF', 'accent_text' => '#0B0D17',
            ],
            'paper' => [
                'name' => 'Paper', 'tagline' => 'Editorial serif on warm stock.', 'mode' => 'light',
                'heading' => 'fraunces', 'body' => 'instrument', 'button' => 'outline', 'radius' => '4px', 'align' => 'left', 'avatar' => 'square',
                'bg' => '#F3EEE4', 'bg_image' => 'none', 'surface' => '#FBF8F2', 'border' => '#1F1B16', 'text' => '#1F1B16', 'muted' => '#6B6257', 'accent' => '#9C3D1C', 'accent_text' => '#FFFFFF',
            ],
            'mono' => [
                'name' => 'Brutal Mono', 'tagline' => 'Thick borders, hard shadows, no apologies.', 'mode' => 'light',
                'heading' => 'mono', 'body' => 'mono', 'button' => 'hard', 'radius' => '0px', 'align' => 'center', 'avatar' => 'square',
                'bg' => '#FFFFFF', 'bg_image' => 'none', 'surface' => '#FFFFFF', 'border' => '#000000', 'text' => '#000000', 'muted' => '#4A4A4A', 'accent' => '#FF4F00', 'accent_text' => '#000000',
            ],
            'dusk' => [
                'name' => 'Dusk', 'tagline' => 'Late-summer sky behind frosted glass.', 'mode' => 'dark',
                'heading' => 'outfit', 'body' => 'outfit', 'button' => 'glass', 'radius' => '20px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#2A1636', 'bg_image' => 'linear-gradient(170deg, #2A1636 0%, #6B2D5C 55%, #E0795C 100%)',
                'surface' => 'rgba(255,255,255,.12)', 'border' => 'rgba(255,255,255,.22)', 'text' => '#FFF7F2', 'muted' => '#F1CFC4', 'accent' => '#FFC6A8', 'accent_text' => '#2A1636',
            ],
            'grove' => [
                'name' => 'Grove', 'tagline' => 'Forest green, cream and brass.', 'mode' => 'dark',
                'heading' => 'playfair', 'body' => 'inter', 'button' => 'filled', 'radius' => '999px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#13271F', 'bg_image' => 'none', 'surface' => '#1C3429', 'border' => '#2C4A3C', 'text' => '#EFE8D8', 'muted' => '#AEB9A6', 'accent' => '#C9A86A', 'accent_text' => '#13271F',
                'btn_bg' => '#EFE8D8', 'btn_text' => '#13271F',
            ],
            'clay' => [
                'name' => 'Terracotta', 'tagline' => 'Sun-baked clay and soft corners.', 'mode' => 'light',
                'heading' => 'outfit', 'body' => 'outfit', 'button' => 'filled', 'radius' => '14px', 'align' => 'center', 'avatar' => 'squircle',
                'bg' => '#EBDCC9', 'bg_image' => 'none', 'surface' => '#F5EADC', 'border' => '#D7BFA3', 'text' => '#3D2418', 'muted' => '#7D5A47', 'accent' => '#B4532E', 'accent_text' => '#FFFFFF',
                'btn_bg' => '#B4532E', 'btn_text' => '#FFF6EE',
            ],
            'signal' => [
                'name' => 'Signal', 'tagline' => 'Black, electric lime, numbered links.', 'mode' => 'dark',
                'heading' => 'space', 'body' => 'space', 'button' => 'outline', 'radius' => '10px', 'align' => 'left', 'avatar' => 'squircle',
                'bg' => '#0A0A0A', 'bg_image' => 'none', 'surface' => '#141414', 'border' => '#D4FF3A', 'text' => '#F5F5F0', 'muted' => '#9A9A92', 'accent' => '#D4FF3A', 'accent_text' => '#0A0A0A',
            ],
            'linen' => [
                'name' => 'Linen', 'tagline' => 'Quiet, airy and endlessly readable.', 'mode' => 'light',
                'heading' => 'inter', 'body' => 'inter', 'button' => 'soft', 'radius' => '12px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#F6F6F3', 'bg_image' => 'none', 'surface' => '#FFFFFF', 'border' => '#E6E5DF', 'text' => '#1C1C1A', 'muted' => '#6E6D66', 'accent' => '#2F6B4F', 'accent_text' => '#FFFFFF',
            ],
            'bloom' => [
                'name' => 'Bloom', 'tagline' => 'Blush pink with a serif flourish.', 'mode' => 'light',
                'heading' => 'dmserif', 'body' => 'instrument', 'button' => 'outline', 'radius' => '999px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#FCE7EA', 'bg_image' => 'none', 'surface' => '#FFF6F7', 'border' => '#E8A6B3', 'text' => '#43202C', 'muted' => '#8C5A69', 'accent' => '#C2416A', 'accent_text' => '#FFFFFF',
            ],
            'swiss' => [
                'name' => 'Swiss', 'tagline' => 'Grid discipline, ruled list, one red.', 'mode' => 'light',
                'heading' => 'inter', 'body' => 'inter', 'button' => 'rule', 'radius' => '0px', 'align' => 'left', 'avatar' => 'square',
                'bg' => '#FFFFFF', 'bg_image' => 'none', 'surface' => '#FFFFFF', 'border' => '#111111', 'text' => '#111111', 'muted' => '#5C5C5C', 'accent' => '#E10600', 'accent_text' => '#FFFFFF',
            ],
            'arcade' => [
                'name' => 'Arcade', 'tagline' => 'Neon on midnight purple. Press start.', 'mode' => 'dark',
                'heading' => 'syne', 'body' => 'space', 'button' => 'hard', 'radius' => '8px', 'align' => 'center', 'avatar' => 'squircle',
                'bg' => '#1A0F33', 'bg_image' => 'none', 'surface' => '#24164A', 'border' => '#FF4FD8', 'text' => '#F7F1FF', 'muted' => '#B9A8E0', 'accent' => '#3AF2FF', 'accent_text' => '#1A0F33',
                'shadow_color' => '#3AF2FF',
            ],
            'tide' => [
                'name' => 'Tide', 'tagline' => 'Sea-air blue and deep navy buttons.', 'mode' => 'light',
                'heading' => 'space', 'body' => 'instrument', 'button' => 'filled', 'radius' => '12px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#E4F0F5', 'bg_image' => 'none', 'surface' => '#F4F9FB', 'border' => '#B9D3DE', 'text' => '#0E2A3B', 'muted' => '#4E6B7C', 'accent' => '#0F4C6E', 'accent_text' => '#FFFFFF',
                'btn_bg' => '#0F4C6E', 'btn_text' => '#FFFFFF',
            ],
            'noir' => [
                'name' => 'Noir', 'tagline' => 'Black-tie editorial. Words do the work.', 'mode' => 'dark',
                'heading' => 'playfair', 'body' => 'inter', 'button' => 'underline', 'radius' => '0px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#0C0C0C', 'bg_image' => 'none', 'surface' => '#151515', 'border' => '#3A3A3A', 'text' => '#F2EFEA', 'muted' => '#9C978F', 'accent' => '#D9C29C', 'accent_text' => '#0C0C0C',
            ],
            'groove' => [
                'name' => 'Groove', 'tagline' => 'Seventies mustard, tomato and brown.', 'mode' => 'light',
                'heading' => 'dmserif', 'body' => 'outfit', 'button' => 'hard', 'radius' => '999px', 'align' => 'center', 'avatar' => 'circle',
                'bg' => '#F2C14E', 'bg_image' => 'none', 'surface' => '#F7D479', 'border' => '#4A2C1A', 'text' => '#3B2314', 'muted' => '#6E4A2E', 'accent' => '#E2603F', 'accent_text' => '#FFF4E0',
                'btn_bg' => '#E2603F', 'btn_text' => '#FFF4E0', 'shadow_color' => '#4A2C1A',
            ],
        ];
    }

    public static function get(string $key): array
    {
        $all = self::all();
        return ($all[$key] ?? $all['ovi']) + ['key' => isset($all[$key]) ? $key : 'ovi'];
    }

    public static function exists(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    /** Validate a design override payload from the Design panel. */
    public static function cleanDesign(array $in, callable $ownsUpload): array
    {
        $out = [];
        $hex = static fn ($v) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtoupper($v) : null;
        foreach (['bg', 'bg2', 'text', 'muted', 'accent', 'btn_bg', 'btn_text', 'surface'] as $k) {
            if (($v = $hex($in[$k] ?? null)) !== null) {
                $out[$k] = $v;
            }
        }
        $bgType = $in['bg_type'] ?? 'theme';
        $out['bg_type'] = in_array($bgType, ['theme', 'solid', 'gradient', 'image', 'animated', 'video'], true) ? $bgType : 'theme';
        $anim = (string) ($in['bg_anim'] ?? 'aurora');
        $out['bg_anim'] = isset(self::BG_ANIMS[$anim]) ? $anim : 'aurora';
        $vid = (string) ($in['bg_video'] ?? '');
        if ($vid !== '' && preg_match('/^[a-f0-9]{32}\.(mp4|webm)$/', $vid) && $ownsUpload($vid)) {
            $out['bg_video'] = $vid;
        } elseif ($out['bg_type'] === 'video') {
            $out['bg_type'] = 'theme';
        }
        $font = (string) ($in['font_custom'] ?? '');
        if ($font !== '' && preg_match('/^[a-f0-9]{32}\.woff2$/', $font) && $ownsUpload($font)) {
            $out['font_custom'] = $font;
        }
        foreach (['layout' => self::LAYOUTS, 'border' => self::BORDERS, 'link_anim' => self::LINK_ANIMS, 'entrance' => self::ENTRANCES] as $k => $set) {
            if (isset($in[$k]) && is_string($in[$k]) && isset($set[$in[$k]])) {
                $out[$k] = $in[$k];
            }
        }
        if (isset($in['gap']) && is_string($in['gap']) && isset(self::GAPS[$in['gap']])) {
            $out['gap'] = $in['gap'];
        }
        if (isset($in['width']) && is_string($in['width']) && isset(self::WIDTHS[$in['width']])) {
            $out['width'] = $in['width'];
        }
        if (isset($in['font_scale'])) {
            $out['font_scale'] = max(90, min(125, (int) $in['font_scale']));
        }
        $out['bg_angle'] = max(0, min(360, (int) ($in['bg_angle'] ?? 160)));
        $img = (string) ($in['bg_image'] ?? '');
        if ($img !== '' && preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $img) && $ownsUpload($img)) {
            $out['bg_image'] = $img;
        } elseif ($out['bg_type'] === 'image') {
            $out['bg_type'] = 'theme';
        }
        $out['bg_dim'] = max(0, min(80, (int) ($in['bg_dim'] ?? 35)));
        foreach (['font_heading', 'font_body'] as $k) {
            if (isset($in[$k]) && is_string($in[$k]) && isset(self::FONTS[$in[$k]]) && ($in[$k] !== 'custom' || isset($out['font_custom']))) {
                $out[$k] = $in[$k];
            }
        }
        if (isset($in['button']) && isset(self::BUTTON_STYLES[$in['button']])) {
            $out['button'] = $in['button'];
        }
        if (isset($in['radius']) && isset(self::RADII[$in['radius']])) {
            $out['radius'] = $in['radius'];
        }
        if (isset($in['align']) && in_array($in['align'], ['center', 'left'], true)) {
            $out['align'] = $in['align'];
        }
        if (isset($in['avatar']) && in_array($in['avatar'], ['circle', 'squircle', 'square', 'hidden'], true)) {
            $out['avatar'] = $in['avatar'];
        }
        $out['animations'] = !isset($in['animations']) || in_array($in['animations'], [true, 1, '1', 'true', 'on'], true);
        return $out;
    }

    /** Merge theme + overrides into final render tokens. */
    public static function resolve(string $themeKey, array $design): array
    {
        $t = self::get($themeKey);
        $r = $t;
        foreach (['text', 'muted', 'accent', 'surface'] as $k) {
            if (!empty($design[$k])) {
                $r[$k] = $design[$k];
            }
        }
        if (!empty($design['btn_bg'])) {
            $r['btn_bg'] = $design['btn_bg'];
        }
        if (!empty($design['btn_text'])) {
            $r['btn_text'] = $design['btn_text'];
        }
        $type = $design['bg_type'] ?? 'theme';
        if ($type === 'solid' && !empty($design['bg'])) {
            $r['bg'] = $design['bg'];
            $r['bg_image'] = 'none';
        } elseif ($type === 'gradient' && !empty($design['bg'])) {
            $r['bg'] = $design['bg'];
            $r['bg_image'] = sprintf('linear-gradient(%ddeg, %s, %s)', (int) ($design['bg_angle'] ?? 160), $design['bg'], $design['bg2'] ?? $design['bg']);
        } elseif ($type === 'image' && !empty($design['bg_image'])) {
            $src = media_url($design['bg_image']);
            $dim = ((int) ($design['bg_dim'] ?? 35)) / 100;
            $shade = $t['mode'] === 'dark' ? '0,0,0' : '255,255,255';
            $r['bg_image'] = sprintf('linear-gradient(rgba(%s,%.2f), rgba(%s,%.2f)), url("%s")', $shade, $dim, $shade, $dim, $src);
            $r['bg_cover'] = true;
        } elseif ($type === 'animated') {
            $r['bg_anim'] = $design['bg_anim'] ?? 'aurora';
            if (!empty($design['bg'])) {
                $r['bg'] = $design['bg'];
            }
            if (!empty($design['bg2'])) {
                $r['bg2'] = $design['bg2'];
            }
            $r['bg_image'] = 'none';
        } elseif ($type === 'video' && !empty($design['bg_video'])) {
            $r['bg_video'] = media_url($design['bg_video']);
            $r['bg_dim'] = (int) ($design['bg_dim'] ?? 35);
            $r['bg_image'] = 'none';
        }
        $r['custom_font'] = !empty($design['font_custom']) ? media_url($design['font_custom']) : null;
        $r['heading'] = $design['font_heading'] ?? $t['heading'];
        $r['body'] = $design['font_body'] ?? $t['body'];
        $r['button'] = $design['button'] ?? $t['button'];
        $radius = $design['radius'] ?? 'theme';
        $r['radius'] = match ($radius) {
            'square' => '0px', 'rounded' => '14px', 'pill' => '999px', default => $t['radius'],
        };
        $r['align'] = $design['align'] ?? $t['align'];
        $r['avatar'] = $design['avatar'] ?? $t['avatar'];
        $r['animations'] = $design['animations'] ?? true;
        $r['layout'] = $design['layout'] ?? 'stack';
        $r['gap'] = self::GAPS[$design['gap'] ?? 'normal'];
        $r['page_width'] = self::WIDTHS[$design['width'] ?? 'normal'];
        $r['border_mode'] = $design['border'] ?? 'theme';
        $r['link_anim'] = $design['link_anim'] ?? 'none';
        $r['entrance'] = $design['entrance'] ?? 'rise';
        $r['font_scale'] = (int) ($design['font_scale'] ?? 100);
        if ($r['heading'] === 'custom' && !$r['custom_font']) {
            $r['heading'] = $t['heading'];
        }
        if ($r['body'] === 'custom' && !$r['custom_font']) {
            $r['body'] = $t['body'];
        }
        $r['btn_bg'] ??= $r['surface'];
        $r['btn_text'] ??= $r['text'];
        $r['shadow_color'] ??= $r['border'];
        return $r;
    }

    /** CSS custom properties for a resolved theme. Values are pre-validated. */
    public static function cssVars(array $r): string
    {
        $font = static fn (string $k) => ($k === 'custom' ? '"OviCustom", ' : (self::FONTS[$k][0] === 'System' ? '' : '"' . self::FONTS[$k][0] . '", ')) . self::FONTS[$k][3];
        $safe = static fn (string $v) => preg_replace('/[^#a-zA-Z0-9(),.%\s"\/:_-]/', '', $v) ?? '';
        $vars = [
            '--bg' => $r['bg'], '--bg-image' => $r['bg_image'], '--surface' => $r['surface'], '--border' => $r['border'],
            '--text' => $r['text'], '--muted' => $r['muted'], '--accent' => $r['accent'], '--accent-text' => $r['accent_text'],
            '--btn-bg' => $r['btn_bg'], '--btn-text' => $r['btn_text'], '--radius' => $r['radius'], '--shadow-color' => $r['shadow_color'],
            '--font-h' => $font($r['heading']), '--font-b' => $font($r['body']),
            '--gap' => ($r['gap'] ?? 14) . 'px', '--page-w' => ($r['page_width'] ?? 600) . 'px',
            '--bw' => ['none' => '0px', 'thin' => '1px', 'thick' => '3px'][$r['border_mode'] ?? 'theme'] ?? '',
            '--bg2' => $r['bg2'] ?? ($r['accent']), '--dim' => (string) (((int) ($r['bg_dim'] ?? 35)) / 100), '--fs' => ((int) ($r['font_scale'] ?? 100)) . '%',
        ];
        if (($vars['--bw'] ?? '') === '') {
            unset($vars['--bw']);
        }
        $css = '';
        foreach ($vars as $k => $v) {
            $css .= $k . ':' . $safe((string) $v) . ';';
        }
        return $css;
    }

    /** @font-face rules for only the fonts a profile uses. */
    public static function fontFaces(array $keys, ?string $customUrl = null): string
    {
        $css = '';
        if ($customUrl && in_array('custom', $keys, true)) {
            $css .= '@font-face{font-family:"OviCustom";font-style:normal;font-weight:100 900;font-display:swap;src:url("' . $customUrl . '") format("woff2")}';
        }
        foreach (array_unique($keys) as $k) {
            if ($k === 'custom') {
                continue;
            }
            [$family, $slug, $weights] = self::FONTS[$k] ?? self::FONTS['system'];
            foreach ($weights as $w) {
                $css .= '@font-face{font-family:"' . $family . '";font-style:normal;font-weight:' . $w . ';font-display:swap;src:url("' . asset("fonts/$slug-latin-$w-normal.woff2") . '") format("woff2")}';
            }
        }
        return $css;
    }

    public static function forClient(): array
    {
        $out = [];
        foreach (self::all() as $k => $t) {
            $out[] = ['key' => $k, 'name' => $t['name'], 'tagline' => $t['tagline'], 'mode' => $t['mode'], 'bg' => $t['bg'], 'bg_image' => $t['bg_image'],
                'surface' => $t['surface'], 'text' => $t['text'], 'accent' => $t['accent'], 'btn_bg' => $t['btn_bg'] ?? $t['surface'], 'btn_text' => $t['btn_text'] ?? $t['text'],
                'border' => $t['border'], 'button' => $t['button'], 'radius' => $t['radius'], 'heading' => self::FONTS[$t['heading']][0], 'body' => self::FONTS[$t['body']][0]];
        }
        return $out;
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Services;

/**
 * In-memory example profiles. They are rendered through the real
 * ProfileRenderer + theme engine (never stored), which is how the home page,
 * the theme gallery and the builder show *accurate* theme previews.
 */
final class Samples
{
    public static function personas(): array
    {
        return ['maya' => 'Creator', 'cafe' => 'Business', 'band' => 'Musician'];
    }

    /** A gradient "photo" as an SVG data URI (only accepted by RenderContext in sample mode). */
    public static function art(string $a, string $b, string $shape = 'blob'): string
    {
        $inner = match ($shape) {
            'circle' => '<circle cx="50" cy="50" r="30" fill="#fff" opacity=".22"/>',
            'bars' => '<rect x="12" y="55" width="14" height="30" fill="#fff" opacity=".25"/><rect x="34" y="38" width="14" height="47" fill="#fff" opacity=".3"/><rect x="56" y="48" width="14" height="37" fill="#fff" opacity=".22"/><rect x="78" y="25" width="10" height="60" fill="#fff" opacity=".3"/>',
            default => '<ellipse cx="38" cy="38" rx="34" ry="26" fill="#fff" opacity=".2"/><ellipse cx="72" cy="70" rx="30" ry="24" fill="#fff" opacity=".14"/>',
        };
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $a . '"/><stop offset="1" stop-color="' . $b . '"/></linearGradient></defs><rect width="100" height="100" fill="url(#g)"/>' . $inner . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function build(string $persona, string $theme, array $design = []): array
    {
        $persona = isset(self::personas()[$persona]) ? $persona : 'maya';
        $t = Themes::get($theme);
        $profile = [
            'id' => 0, 'user_id' => 0, 'theme' => $t['key'], 'design' => json_encode($design), 'is_published' => 1, 'noindex' => 1,
            'hide_branding' => 0, 'verified_at' => null, 'verified_kind' => null, 'seo_title' => '', 'seo_description' => '', 'og_image' => null,
        ];
        $id = 0;
        $blk = function (string $type, array $data, bool $featured = false) use (&$id): array {
            return ['id' => ++$id, 'type' => $type, 'data' => $data, 'is_featured' => $featured ? 1 : 0, 'is_enabled' => 1, 'position' => $id];
        };
        $link = fn (string $title, string $sub = '', string $icon = '') => $blk('link', ['title' => $title, 'url' => 'https://example.com', 'subtitle' => $sub, 'icon' => $icon, 'thumbnail' => '']);
        switch ($persona) {
            case 'cafe':
                $profile += ['slug' => 'north-street-coffee', 'title' => 'North Street Coffee', 'bio' => 'Small-batch roasters in Leeds. Open daily 7–5.', 'avatar' => self::art('#7A4B2A', '#D9A05B', 'circle')];
                $blocks = [
                    $blk('social', ['items' => [['platform' => 'instagram', 'url' => 'https://example.com'], ['platform' => 'tiktok', 'url' => 'https://example.com'], ['platform' => 'googlemaps', 'url' => 'https://example.com']], 'style' => 'icons']),
                    $blk('product', ['image' => self::art('#5B3A1E', '#C9884A', 'circle'), 'image2' => self::art('#C9884A', '#F2D3A5', 'blob'), 'image3' => '', 'title' => 'House Blend 250g', 'price' => '£9.50', 'was_price' => '£11.00', 'rating' => '5', 'badge' => 'Bestseller', 'description' => 'Chocolate, toasted hazelnut, a little orange.', 'details' => "Roasted to order\nFree UK delivery over £25", 'url' => 'https://example.com', 'button' => 'Add to basket'], true),
                    $link('Order for collection', 'Skip the queue', 'website'),
                    $link('Wholesale enquiries', 'For cafés and offices', 'email'),
                    $link('Brew guides', 'V60, AeroPress, moka', 'website'),
                    $link('Visit us', '14 North Street, Leeds', 'googlemaps'),
                ];
                break;
            case 'band':
                $profile += ['slug' => 'the-velvet-hours', 'title' => 'The Velvet Hours', 'bio' => 'Dream-pop from Sheffield. New EP out now.', 'avatar' => self::art('#2B1B4D', '#C2417A', 'bars')];
                $blocks = [
                    $blk('social', ['items' => [['platform' => 'spotify', 'url' => 'https://example.com'], ['platform' => 'applemusic', 'url' => 'https://example.com'], ['platform' => 'bandcamp', 'url' => 'https://example.com'], ['platform' => 'youtube', 'url' => 'https://example.com']], 'style' => 'icons']),
                    $blk('carousel', ['title' => 'Latest', 'style' => 'cover', 'autoplay' => false, 'items' => [
                        ['image' => self::art('#C2417A', '#2B1B4D', 'bars'), 'title' => 'Slow Weather EP', 'subtitle' => 'Out now on all platforms', 'url' => 'https://example.com'],
                        ['image' => self::art('#3B2A7A', '#E8A1C1', 'circle'), 'title' => 'Live at The Leadmill', 'subtitle' => 'Watch the full set', 'url' => 'https://example.com'],
                        ['image' => self::art('#1B3A4D', '#7AD0C0', 'blob'), 'title' => 'Tour posters', 'subtitle' => 'Limited run prints', 'url' => 'https://example.com'],
                    ]]),
                    $link('Tour dates', 'Autumn run · 9 shows', 'website'),
                    $link('Merch', 'Tees, posters, vinyl', 'website'),
                    $blk('signup', ['title' => 'Join the list', 'text' => 'Presale codes and rare demos.', 'button' => 'Subscribe', 'placeholder' => 'you@email.com', 'consent' => 'No spam. Unsubscribe any time.', 'collect_name' => false, 'success' => 'Thanks!']),
                ];
                break;
            default:
                $profile += ['slug' => 'maya-quinn', 'title' => 'Maya Quinn', 'bio' => 'Product designer & illustrator. Making calm software and loud zines.', 'avatar' => self::art('#7C5CFF', '#2DD4BF', 'blob')];
                $blocks = [
                    $blk('social', ['items' => [['platform' => 'instagram', 'url' => 'https://example.com'], ['platform' => 'dribbble', 'url' => 'https://example.com'], ['platform' => 'bluesky', 'url' => 'https://example.com'], ['platform' => 'github', 'url' => 'https://example.com']], 'style' => 'icons']),
                    $blk('featured', ['eyebrow' => 'New case study', 'title' => 'Redesigning a council bin app', 'text' => 'How one screen learned to do one job.', 'url' => 'https://example.com', 'button' => 'Read the story', 'image' => self::art('#7C5CFF', '#2DD4BF', 'blob')], true),
                    $link('Portfolio', 'Selected work 2019–2026', 'website'),
                    $link('Illustration prints', 'Small-batch risograph', 'etsy'),
                    $link('Newsletter', 'One idea every other Sunday', 'substack'),
                    $link('Book a call', '30 minutes, no pitch', 'calendly'),
                ];
        }
        $profile['_blocks'] = $blocks;
        return $profile;
    }
}

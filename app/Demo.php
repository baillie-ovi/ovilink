<?php
declare(strict_types=1);

namespace OviLink;

/**
 * Starter templates for new profiles, and the demonstration profiles shipped
 * for screenshots and evaluation (`php bin/ovilink demo`). Demo people and
 * businesses are fictional.
 */
final class Demo
{
    /**
     * Template library. Each template is a theme + design preset + starter blocks.
     * 'persona' selects which in-memory sample is used for live previews.
     */
    public static function templates(): array
    {
        $social = fn (array $p) => ['social', ['items' => array_map(fn ($x) => ['platform' => $x, 'url' => 'https://example.com/'], $p), 'style' => 'icons']];
        return [
            'blank' => ['label' => 'Blank', 'blurb' => 'One link to start. Build the rest your way.', 'persona' => 'maya', 'theme' => 'linen', 'design' => [],
                'blocks' => [['link', ['title' => 'My first link', 'url' => 'https://example.com', 'subtitle' => 'Edit me in the builder', 'icon' => '']]]],
            'creator' => ['label' => 'Creator', 'blurb' => 'Videos, shop and a weekly letter.', 'persona' => 'maya', 'theme' => 'ovi', 'design' => ['link_anim' => 'shine'],
                'blocks' => [$social(['instagram', 'youtube', 'tiktok']),
                    ['link', ['title' => 'My latest video', 'url' => 'https://youtube.com/', 'subtitle' => 'New every Friday', 'icon' => 'youtube']],
                    ['link', ['title' => 'Shop my favourites', 'url' => 'https://example.com/', 'subtitle' => '', 'icon' => '']],
                    ['signup', ['heading' => 'Get the weekly letter', 'text' => 'Behind the scenes, once a week.', 'button' => 'Subscribe']]]],
            'bento' => ['label' => 'Bento portfolio', 'blurb' => 'A tiled grid of your best work.', 'persona' => 'maya', 'theme' => 'paper', 'design' => ['layout' => 'bento', 'gap' => 'tight'],
                'blocks' => [$social(['instagram', 'dribbble', 'github']),
                    ['link', ['title' => 'Portfolio', 'url' => 'https://example.com/', 'subtitle' => 'Selected work', 'icon' => 'website', '_size' => 'big']],
                    ['link', ['title' => 'Journal', 'url' => 'https://example.com/', 'subtitle' => 'Notes & essays', 'icon' => 'substack']],
                    ['link', ['title' => 'Book a call', 'url' => 'https://example.com/', 'subtitle' => '30 minutes', 'icon' => 'calendly']],
                    ['link', ['title' => 'Prints', 'url' => 'https://example.com/', 'subtitle' => 'Small batch', 'icon' => 'etsy', '_size' => 'wide']]]],
            'shop' => ['label' => 'Small shop', 'blurb' => 'Product cards, delivery info and contact.', 'persona' => 'cafe', 'theme' => 'clay', 'design' => ['layout' => 'stack'],
                'blocks' => [$social(['instagram', 'tiktok']),
                    ['product', ['title' => 'Signature product', 'price' => '£24.00', 'was_price' => '', 'badge' => 'New', 'rating' => '5', 'description' => 'Describe what makes it special.', 'details' => "Made to order\nFree delivery over £30", 'url' => 'https://example.com/', 'button' => 'Buy now'], true],
                    ['link', ['title' => 'Order for collection', 'url' => 'https://example.com/', 'subtitle' => 'Skip the queue', 'icon' => 'website']],
                    ['contact', ['name' => '', 'role' => 'Get in touch', 'email' => 'hello@example.com', 'phone' => '', 'website' => 'https://example.com', 'location' => '', 'vcard' => true]]]],
            'musician' => ['label' => 'Musician', 'blurb' => 'Releases carousel, tour dates and a mailing list.', 'persona' => 'band', 'theme' => 'dusk', 'design' => ['bg_type' => 'animated', 'bg_anim' => 'aurora'],
                'blocks' => [$social(['spotify', 'applemusic', 'instagram']),
                    ['carousel', ['title' => 'Latest', 'style' => 'cover', 'autoplay' => false, 'items' => [['image' => '', 'title' => 'New single', 'subtitle' => 'Out now everywhere', 'url' => 'https://open.spotify.com/'], ['image' => '', 'title' => 'Live session', 'subtitle' => 'Watch the video', 'url' => 'https://youtube.com/']]]],
                    ['link', ['title' => 'Tour dates', 'url' => 'https://example.com/tour', 'subtitle' => 'Tickets on sale now', 'icon' => '']],
                    ['link', ['title' => 'Merch', 'url' => 'https://example.com/merch', 'subtitle' => '', 'icon' => 'bandcamp']]]],
            'business' => ['label' => 'Local business', 'blurb' => 'Bookings, services and a contact card.', 'persona' => 'cafe', 'theme' => 'grove', 'design' => [],
                'blocks' => [['link', ['title' => 'Book an appointment', 'url' => 'https://example.com/book', 'subtitle' => 'Mon–Sat, 9am–6pm', 'icon' => 'calendly']],
                    ['link', ['title' => 'See our services', 'url' => 'https://example.com/', 'subtitle' => '', 'icon' => 'website']],
                    ['contact', ['name' => '', 'role' => 'Get in touch', 'email' => 'hello@example.com', 'phone' => '', 'website' => 'https://example.com', 'location' => '', 'vcard' => true]],
                    $social(['facebook', 'instagram'])]],
        ];
    }

    /** Apply a template's design preset and blocks to a freshly created profile. */
    public static function starter(App $app, array $user, array $profile, string $kind): array
    {
        $tpl = self::templates()[$kind] ?? self::templates()['blank'];
        $design = \OviLink\Services\Themes::cleanDesign(['bg_type' => 'theme'] + $tpl['design'], fn () => false);
        $profile = $app->profiles()->update($profile, ['theme' => $tpl['theme'], 'design' => $design]);
        foreach ($tpl['blocks'] as $b) {
            [$type, $data] = $b;
            if ($type === 'contact' && ($data['name'] ?? '') === '') {
                $data['name'] = $profile['title'];
            }
            $app->profiles()->addBlock($user, $profile, $type, ['data' => $data, 'is_featured' => $b[2] ?? false], $app->entitlements());
        }
        return $profile;
    }

    /** Demo images are drawn with GD so the repository ships no third-party photos. */
    public static function image(App $app, int $userId, array $from, array $to, string $shape = 'circle', int $w = 600, int $h = 600, ?string $glyph = null): string
    {
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / max(1, $h - 1);
            $c = imagecolorallocate($im, (int) ($from[0] + ($to[0] - $from[0]) * $t), (int) ($from[1] + ($to[1] - $from[1]) * $t), (int) ($from[2] + ($to[2] - $from[2]) * $t));
            imageline($im, 0, $y, $w, $y, $c);
        }
        imageantialias($im, true);
        $white = imagecolorallocatealpha($im, 255, 255, 255, 70);
        $soft = imagecolorallocatealpha($im, 255, 255, 255, 105);
        if ($shape === 'circle') {
            imagefilledellipse($im, (int) ($w * .5), (int) ($h * .42), (int) ($w * .36), (int) ($w * .36), $white);
            imagefilledellipse($im, (int) ($w * .5), (int) ($h * 1.02), (int) ($w * .78), (int) ($h * .7), $white);
        } elseif ($shape === 'product') {
            imagefilledrectangle($im, (int) ($w * .3), (int) ($h * .25), (int) ($w * .7), (int) ($h * .78), $white);
            imagefilledellipse($im, (int) ($w * .5), (int) ($h * .25), (int) ($w * .4), (int) ($h * .1), $soft);
        } else {
            for ($i = 0; $i < 7; $i++) {
                imagefilledellipse($im, random_int(0, $w), random_int(0, $h), random_int((int) ($w * .2), (int) ($w * .6)), random_int((int) ($h * .2), (int) ($h * .6)), $soft);
            }
        }
        ob_start();
        imagepng($im);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);
        return $app->uploads()->storeBytes($bytes, $userId)['filename'];
    }

    public static function seedFor(App $app, int $userId): array
    {
        $user = $app->db()->one('SELECT * FROM users WHERE id = ?', [$userId]);
        $made = [];
        foreach (self::profiles() as $def) {
            if (!$app->profiles()->slugAvailable($def['slug'])) {
                continue;
            }
            $p = $app->profiles()->create($user, ['slug' => $def['slug'], 'title' => $def['title'], 'bio' => $def['bio'], 'theme' => $def['theme']]);
            $avatar = self::image($app, $userId, $def['colors'][0], $def['colors'][1], 'circle');
            $p = $app->profiles()->update($p, ['avatar' => $avatar, 'seo_description' => $def['bio']]);
            foreach ($def['blocks'] as $b) {
                $data = $b[1];
                if (($b[0] === 'product' || $b[0] === 'featured') && empty($data['image'])) {
                    $data['image'] = self::image($app, $userId, $def['colors'][1], $def['colors'][0], $b[0] === 'product' ? 'product' : 'blob', 800, $b[0] === 'product' ? 800 : 500);
                }
                if ($b[0] === 'gallery') {
                    foreach ($data['items'] as $i => &$it) {
                        $it['image'] = self::image($app, $userId, $def['colors'][$i % 2], $def['colors'][($i + 1) % 2], 'blob', 600, 600);
                    }
                    unset($it);
                }
                $app->profiles()->addBlock($user, $p, $b[0], ['data' => $data, 'is_featured' => $b[2] ?? false], $app->entitlements());
            }
            $made[] = $p;
        }
        return $made;
    }

    public static function profiles(): array
    {
        return [
            [
                'slug' => 'maya-quinn', 'title' => 'Maya Quinn', 'theme' => 'ovi', 'colors' => [[124, 92, 255], [45, 212, 191]],
                'bio' => 'Product designer & illustrator in Leeds. Making calm software and loud zines.',
                'blocks' => [
                    ['social', ['items' => [['platform' => 'instagram', 'url' => 'https://instagram.com/'], ['platform' => 'dribbble', 'url' => 'https://dribbble.com/'], ['platform' => 'bluesky', 'url' => 'https://bsky.app/'], ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/']], 'style' => 'icons']],
                    ['featured', ['eyebrow' => 'New case study', 'title' => 'Redesigning a council bin-collection app', 'text' => 'How we cut missed collections by making one screen do one job.', 'url' => 'https://example.com/case-study', 'button' => 'Read the story'], true],
                    ['link', ['title' => 'Portfolio', 'url' => 'https://example.com', 'subtitle' => 'Selected work 2019–2026', 'icon' => 'website']],
                    ['link', ['title' => 'Zine shop', 'url' => 'https://example.com/shop', 'subtitle' => 'Risograph prints, ships from Yorkshire', 'icon' => 'etsy']],
                    ['product', ['title' => 'Field Notes Zine #4', 'price' => '£8.00', 'badge' => 'New', 'description' => '28 pages, two-colour riso, hand-stapled.', 'url' => 'https://example.com/zine', 'button' => 'Buy a copy']],
                    ['signup', ['heading' => 'Studio letters', 'text' => 'A short note when something new is out. Roughly monthly.', 'button' => 'Subscribe', 'collect_name' => false, 'success' => 'Thanks — see you in your inbox.', 'consent' => 'No spam. Unsubscribe any time.']],
                ],
            ],
            [
                'slug' => 'north-street-coffee', 'title' => 'North Street Coffee', 'theme' => 'clay', 'colors' => [[180, 83, 46], [235, 220, 201]],
                'bio' => 'Small-batch roastery & café. Open 7am–4pm, Tuesday to Sunday.',
                'blocks' => [
                    ['link', ['title' => 'Order ahead', 'url' => 'https://example.com/order', 'subtitle' => 'Skip the queue', 'icon' => ''], true],
                    ['link', ['title' => 'Today’s menu', 'url' => 'https://example.com/menu', 'subtitle' => '', 'icon' => 'website']],
                    ['gallery', ['title' => 'From the bar', 'layout' => 'carousel', 'items' => [['image' => '', 'alt' => 'Flat white on the counter', 'url' => ''], ['image' => '', 'alt' => 'Roaster at work', 'url' => ''], ['image' => '', 'alt' => 'Fresh pastries', 'url' => '']]]],
                    ['contact', ['name' => 'North Street Coffee', 'role' => 'Café & roastery', 'email' => 'hello@example.com', 'phone' => '+44 113 496 0000', 'website' => 'https://example.com', 'location' => 'Leeds, UK', 'vcard' => true]],
                    ['social', ['items' => [['platform' => 'instagram', 'url' => 'https://instagram.com/'], ['platform' => 'tiktok', 'url' => 'https://tiktok.com/']], 'style' => 'chips']],
                ],
            ],
            [
                'slug' => 'the-velvet-hours', 'title' => 'The Velvet Hours', 'theme' => 'arcade', 'colors' => [[255, 79, 216], [58, 242, 255]],
                'bio' => 'Four-piece synth band. New album “Night Bus” out now.',
                'blocks' => [
                    ['video', ['url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'title' => 'Night Bus — official video']],
                    ['link', ['title' => 'Stream the album', 'url' => 'https://open.spotify.com/', 'subtitle' => '', 'icon' => 'spotify'], true],
                    ['link', ['title' => 'UK tour 2027', 'url' => 'https://example.com/tour', 'subtitle' => 'Leeds · Manchester · Glasgow · London', 'icon' => '']],
                    ['link', ['title' => 'Merch', 'url' => 'https://example.com/merch', 'subtitle' => '', 'icon' => 'bandcamp']],
                    ['divider', ['style' => 'dots', 'size' => 'md']],
                    ['social', ['items' => [['platform' => 'spotify', 'url' => 'https://open.spotify.com/'], ['platform' => 'applemusic', 'url' => 'https://music.apple.com/'], ['platform' => 'youtube', 'url' => 'https://youtube.com/'], ['platform' => 'instagram', 'url' => 'https://instagram.com/']], 'style' => 'icons']],
                ],
            ],
            [
                'slug' => 'dr-ada-okafor', 'title' => 'Dr Ada Okafor', 'theme' => 'paper', 'colors' => [[156, 61, 28], [243, 238, 228]],
                'bio' => 'Historian of science. Writing about instruments, measurement and the people who made them.',
                'blocks' => [
                    ['heading', ['text' => 'Writing', 'size' => 'sm']],
                    ['link', ['title' => 'The Weight of a Second', 'url' => 'https://example.com/book', 'subtitle' => 'New book, out spring 2027', 'icon' => ''], true],
                    ['link', ['title' => 'Essays & articles', 'url' => 'https://example.com/essays', 'subtitle' => '', 'icon' => 'substack']],
                    ['heading', ['text' => 'Speaking', 'size' => 'sm']],
                    ['text', ['text' => 'Available for lectures and panels on the history of timekeeping. Get in touch with dates and audience size.', 'align' => 'inherit']],
                    ['contact', ['name' => 'Dr Ada Okafor', 'role' => 'Historian & author', 'email' => 'office@example.com', 'phone' => '', 'website' => 'https://example.com', 'location' => 'York, UK', 'vcard' => true]],
                ],
            ],
        ];
    }

    /**
     * Fill the last N days with clearly synthetic analytics for demo
     * profiles only (used for screenshots). Never run on real data.
     */
    public static function sampleStats(App $app, int $days = 30): int
    {
        $db = $app->db();
        $n = 0;
        $slugs = array_column(self::profiles(), 'slug');
        foreach ($db->all('SELECT id, slug FROM profiles') as $p) {
            if (!in_array($p['slug'], $slugs, true)) {
                continue;
            }
            $blocks = $db->all("SELECT id FROM blocks WHERE profile_id = ? AND type IN ('link','featured','product','social')", [$p['id']]);
            mt_srand(crc32($p['slug']));
            for ($d = $days - 1; $d >= 0; $d--) {
                $day = gmdate('Y-m-d', now() - $d * 86400);
                $base = 40 + (int) (30 * sin(($days - $d) / 4)) + mt_rand(0, 25) + ($days - $d);
                $visitors = (int) ($base * 0.78);
                $clicks = 0;
                foreach ($blocks as $i => $b) {
                    $c = (int) ($base * (0.22 / ($i + 1)) + mt_rand(0, 4));
                    $clicks += $c;
                    $db->increment('stats_daily', ['profile_id' => $p['id'], 'day' => $day, 'block_id' => $b['id'], 'metric' => 'click'], 'count', $c);
                }
                $db->increment('stats_daily', ['profile_id' => $p['id'], 'day' => $day, 'block_id' => 0, 'metric' => 'view'], 'count', $base);
                $db->increment('stats_daily', ['profile_id' => $p['id'], 'day' => $day, 'block_id' => 0, 'metric' => 'visitor'], 'count', $visitors);
                $db->increment('stats_daily', ['profile_id' => $p['id'], 'day' => $day, 'block_id' => 0, 'metric' => 'click'], 'count', $clicks);
                foreach (['referrer' => ['instagram.com' => .38, 'Direct' => .24, 'x.com' => .14, 'google' => .1, 'linkedin.com' => .08, 'newsletter' => .06],
                          'device' => ['mobile' => .74, 'desktop' => .21, 'tablet' => .05],
                          'browser' => ['Safari' => .46, 'Chrome' => .38, 'Samsung Internet' => .09, 'Firefox' => .07]] as $dim => $mix) {
                    foreach ($mix as $value => $share) {
                        $db->increment('stats_dims', ['profile_id' => $p['id'], 'day' => $day, 'dim' => $dim, 'value' => $value], 'count', max(0, (int) round($base * $share)));
                    }
                }
                $n++;
            }
        }
        return $n;
    }
}

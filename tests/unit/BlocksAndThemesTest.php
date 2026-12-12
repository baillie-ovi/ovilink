<?php
declare(strict_types=1);

use OviLink\Blocks\BlockRegistry;
use OviLink\Blocks\Types\TextBlock;
use OviLink\Blocks\Types\VideoBlock;
use OviLink\Services\Analytics;
use OviLink\Services\Themes;

test('At least 12 themes, each genuinely distinct', function () {
    $all = Themes::all();
    T::true(count($all) >= 12, 'theme count');
    $signatures = [];
    foreach ($all as $k => $t) {
        foreach (['name', 'tagline', 'mode', 'heading', 'body', 'button', 'radius', 'bg', 'text', 'accent'] as $req) {
            T::true(isset($t[$req]) && $t[$req] !== '', "$k.$req");
        }
        $signatures[] = implode('|', [$t['bg'], $t['heading'], $t['button'], $t['radius'], $t['accent']]);
    }
    T::same(count($signatures), count(array_unique($signatures)), 'no duplicate theme designs');
    T::true(count(array_unique(array_column($all, 'button'))) >= 6, 'button styles vary');
    T::true(count(array_unique(array_column($all, 'heading'))) >= 7, 'typography varies');
    $css = file_get_contents(OVILINK_ROOT . '/public/assets/css/public.css');
    foreach (array_keys($all) as $k) {
        T::contains(".t-$k ", $css, "theme $k has its own signature CSS");
    }
});

test('Design overrides are validated before reaching CSS', function () {
    $d = Themes::cleanDesign(['bg' => 'red;}body{display:none', 'accent' => '#ABCDEF', 'bg_type' => 'image', 'bg_image' => str_repeat('a', 32) . '.webp', 'font_heading' => 'comic-sans', 'button' => 'hard', 'radius' => 'pill'], fn () => false);
    T::same(false, isset($d['bg']), 'invalid colour dropped');
    T::same('#ABCDEF', $d['accent']);
    T::same('theme', $d['bg_type'], 'unowned background image rejected');
    T::same(false, isset($d['font_heading']));
    $css = Themes::cssVars(Themes::resolve('ovi', $d));
    T::notContains('}', $css);
    T::notContains(';display', $css);
});

test('Block registry has the built-in blocks and loads community plugins', function () {
    $r = BlockRegistry::withDefaults();
    foreach (['link', 'social', 'heading', 'text', 'image', 'video', 'product', 'contact', 'signup', 'divider', 'gallery', 'featured'] as $k) {
        T::true($r->has($k), $k);
    }
    T::true($r->has('countdown'), 'example plugin block loaded');
    T::same([], $r->pluginErrors());
    T::throws(fn () => $r->register(new OviLink\Blocks\Types\LinkBlock()), InvalidArgumentException::class);
});

test('Video URLs map to privacy-friendly embeds only', function () {
    T::same('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', VideoBlock::embed('https://www.youtube.com/watch?v=dQw4w9WgXcQ')['src']);
    T::same('tall', VideoBlock::embed('https://youtube.com/shorts/abcdefghijk')['ratio']);
    T::contains('player.vimeo.com/video/76979871?dnt=1', VideoBlock::embed('https://vimeo.com/76979871')['src']);
    T::contains('open.spotify.com/embed/album/', VideoBlock::embed('https://open.spotify.com/album/1DFixLWuPkv3KT3TnV35m3')['src']);
    T::same(null, VideoBlock::embed('https://evil.example/watch?v=dQw4w9WgXcQ'));
    T::same(null, VideoBlock::embed('https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'));
});

test('Text blocks escape HTML and only linkify http(s)', function () {
    $html = TextBlock::format("<script>alert(1)</script>\nVisit https://example.com/x?a=1&b=2 or javascript:alert(1)");
    T::notContains('<script>', $html);
    T::contains('&lt;script&gt;', $html);
    T::contains('<a href="https://example.com/x?a=1&amp;b=2"', $html);
    T::notContains('href="javascript', $html);
});

test('Analytics helpers classify without storing personal data', function () {
    T::same('mobile', Analytics::device('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148'));
    T::same('tablet', Analytics::device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
    T::same('desktop', Analytics::device('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0'));
    T::same('x.com', Analytics::referrer('https://t.co/abc', 'links.test'));
    T::same('Direct', Analytics::referrer('https://links.test/maya', 'links.test'));
    T::same('google', Analytics::referrer('https://www.google.co.uk/search?q=secret', 'links.test'));
    T::same('newsletter', Analytics::referrer('https://x.com', 'links.test', 'newsletter'));
    T::true(Analytics::isBot('Googlebot/2.1'));
    T::true(Analytics::isBot(''));
    T::same("'=HYPERLINK(1)", Analytics::csvSafe('=HYPERLINK(1)'));
});

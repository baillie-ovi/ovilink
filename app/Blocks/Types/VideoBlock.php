<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

/**
 * Privacy-friendly embeds: nothing loads from the provider until the
 * visitor presses play (click-to-load facade).
 */
final class VideoBlock extends BlockType
{
    public function key(): string { return 'video'; }
    public function label(): string { return 'Video & audio'; }
    public function description(): string { return 'Embed YouTube, Vimeo or Spotify. Loads only when played.'; }
    public function icon(): string { return 'play'; }
    public function category(): string { return 'media'; }

    public function fields(): array
    {
        return [
            ['name' => 'url', 'type' => 'url', 'label' => 'YouTube, Vimeo or Spotify link', 'required' => true, 'web_only' => true],
            ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'max' => 120],
        ];
    }

    protected function validate(array $clean): array
    {
        return self::embed($clean['url']) ? [] : ['url' => 'Use a YouTube, Vimeo or Spotify link.'];
    }

    /** @return array{provider:string,src:string,ratio:string}|null */
    public static function embed(string $url): ?array
    {
        $p = parse_url($url);
        $host = strtolower(preg_replace('/^(www|m|music)\./', '', $p['host'] ?? '') ?? '');
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);
        $yt = null;
        if ($host === 'youtu.be') {
            $yt = trim($path, '/');
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if (!empty($q['v'])) {
                $yt = (string) $q['v'];
            } elseif (preg_match('#^/(?:embed|shorts|live)/([^/?]+)#', $path, $m)) {
                $yt = $m[1];
            }
        }
        if ($yt !== null && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $yt)) {
            $short = str_contains($path, '/shorts/');
            return ['provider' => 'YouTube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $yt . '?autoplay=1&rel=0', 'ratio' => $short ? 'tall' : 'wide'];
        }
        if ($host === 'vimeo.com' && preg_match('#^/(\d{4,12})#', $path, $m)) {
            return ['provider' => 'Vimeo', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&autoplay=1', 'ratio' => 'wide'];
        }
        if ($host === 'player.vimeo.com' && preg_match('#^/video/(\d{4,12})#', $path, $m)) {
            return ['provider' => 'Vimeo', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&autoplay=1', 'ratio' => 'wide'];
        }
        if ($host === 'open.spotify.com' && preg_match('#^/(?:intl-[a-z]{2}/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]{10,40})#', $path, $m)) {
            return ['provider' => 'Spotify', 'src' => 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2], 'ratio' => in_array($m[1], ['track', 'episode'], true) ? 'audio' : 'player'];
        }
        return null;
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $em = self::embed($d['url']);
        if (!$em) {
            return '';
        }
        $title = $d['title'] !== '' ? $d['title'] : $em['provider'];
        return '<div class="ovl-embed is-' . e($em['ratio']) . '" data-ovl-embed="' . e($em['src']) . '" data-title="' . e($title) . '">'
            . '<button type="button" class="ovl-embed__play" aria-label="' . e('Play: ' . $title) . '">'
            . '<span class="ovl-embed__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z"/></svg></span>'
            . '<span class="ovl-embed__meta"><strong>' . e($title) . '</strong><small>' . e($em['provider']) . ' · loads when you press play</small></span></button>'
            . '<noscript><a href="' . e($d['url']) . '" target="_blank" rel="noopener">Watch on ' . e($em['provider']) . '</a></noscript></div>';
    }
}

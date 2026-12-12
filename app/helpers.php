<?php
declare(strict_types=1);

use OviLink\App;
use OviLink\Core\Env;

/** HTML-escape for text and attribute contexts. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function app(): App
{
    return App::instance();
}

/** Path portion of APP_URL (supports sub-directory installs). */
function base_path(): string
{
    // Custom domains always serve from their root.
    if (App::hasInstance() && app()->mode === 'domain') {
        return '';
    }
    $p = parse_url((string) Env::get('APP_URL', ''), PHP_URL_PATH) ?: '';
    return rtrim($p, '/');
}

/** Site-relative path including any install sub-directory. */
function path(string $p = '/'): string
{
    return base_path() . '/' . ltrim($p, '/');
}

/** Absolute URL on the primary app host. */
function url(string $p = '/'): string
{
    $root = rtrim((string) Env::get('APP_URL', 'http://localhost:8080'), '/');
    return $root . '/' . ltrim($p, '/');
}

function asset(string $p): string
{
    static $ver = null;
    $ver ??= substr(md5(OVILINK_VERSION . (Env::get('APP_KEY') ? '' : 'x')), 0, 8);
    return path('assets/' . ltrim($p, '/')) . '?v=' . $ver;
}

function now(): int
{
    return App::hasInstance() ? app()->clock() : time();
}

function random_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function json_out(mixed $v): string
{
    return json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: 'null';
}

function json_in(?string $v): array
{
    if ($v === null || $v === '') {
        return [];
    }
    $d = json_decode($v, true);
    return is_array($d) ? $d : [];
}

function csrf_token(): string
{
    return app()->csrf()->token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Human date for dashboards. */
function human_date(?int $ts, string $fmt = 'j M Y'): string
{
    return $ts ? gmdate($fmt, $ts) : '—';
}

function human_ago(?int $ts): string
{
    if (!$ts) {
        return 'never';
    }
    $d = now() - $ts;
    return match (true) {
        $d < 60 => 'just now',
        $d < 3600 => intdiv($d, 60) . ' min ago',
        $d < 86400 => intdiv($d, 3600) . ' h ago',
        $d < 86400 * 30 => intdiv($d, 86400) . ' d ago',
        default => gmdate('j M Y', $ts),
    };
}

function number_short(int|float $n): string
{
    return match (true) {
        $n >= 1_000_000 => round($n / 1_000_000, 1) . 'M',
        $n >= 10_000 => round($n / 1000) . 'k',
        $n >= 1000 => round($n / 1000, 1) . 'k',
        default => (string) $n,
    };
}

/** Inline SVG icon from the UI icon set (views/partials/icons.php). */
function icon(string $name, string $class = 'i'): string
{
    static $icons = null;
    $icons ??= require OVILINK_ROOT . '/views/partials/icons.php';
    $p = $icons[$name] ?? $icons['dot'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
}

function media_url(?string $filename): ?string
{
    if (!$filename || !preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $filename)) {
        return null;
    }
    return path('media/' . $filename);
}

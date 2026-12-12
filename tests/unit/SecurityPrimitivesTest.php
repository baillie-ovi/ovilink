<?php
declare(strict_types=1);

use OviLink\Core\SafeHttp;
use OviLink\Core\UrlGuard;
use OviLink\Core\Validator;
use OviLink\Core\HttpException;

test('UrlGuard rejects dangerous link schemes', function () {
    foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', ' javascript:alert(1)', "java\tscript:alert(1)", 'data:text/html,<script>', 'vbscript:x', 'file:///etc/passwd', 'https://user:pass@example.com', 'https://', 'ftp://example.com'] as $bad) {
        T::same(null, UrlGuard::cleanLink($bad), $bad);
    }
});

test('UrlGuard normalises friendly input', function () {
    T::same('https://example.com/a?b=1', UrlGuard::cleanLink('example.com/a?b=1'));
    T::same('mailto:hi@example.com', UrlGuard::cleanLink('hi@example.com'));
    T::same('tel:+441134960000', UrlGuard::cleanLink('+44 113 496 0000'));
    T::same('https://bücher.example/x', UrlGuard::cleanLink('https://bücher.example/x'));
});

test('UrlGuard blocks private and reserved addresses for SSRF', function () {
    foreach (['127.0.0.1', '10.1.2.3', '172.16.5.4', '192.168.1.1', '169.254.169.254', '0.0.0.0', '100.64.0.1', '::1', 'fd00::1', 'fe80::1', '::ffff:10.0.0.1', '::ffff:127.0.0.1', '224.0.0.1'] as $ip) {
        T::same(false, UrlGuard::isPublicIp($ip), $ip);
    }
    T::true(UrlGuard::isPublicIp('8.8.8.8'));
    T::true(UrlGuard::isPublicIp('2606:4700:4700::1111'));
});

test('SafeHttp refuses private destinations and pins the checked IP', function () {
    SafeHttp::$resolver = fn ($h) => $h === 'internal.example' ? ['10.0.0.5'] : ['93.184.216.34'];
    $seen = null;
    SafeHttp::$transport = function ($req) use (&$seen) { $seen = $req; return ['ok' => true, 'status' => 200, 'body' => '', 'error' => null]; };
    try {
        $r = SafeHttp::post('https://internal.example/hook', '{}');
        T::same(false, $r['ok']);
        T::contains('private', $r['error']);
        T::same(null, $seen, 'transport must not be called');
        T::same(false, SafeHttp::post('http://127.0.0.1/', '{}')['ok']);
        T::same(false, SafeHttp::post('https://example.com:8443/', '{}')['ok'], 'non-standard port');
        T::same(false, SafeHttp::post('gopher://example.com/', '{}')['ok']);
        $r = SafeHttp::post('https://hooks.example.com/x', '{}');
        T::true($r['ok']);
        T::same('93.184.216.34', $seen['ip'], 'connection pinned to resolved IP');
    } finally {
        SafeHttp::$resolver = null;
        SafeHttp::$transport = null;
    }
});

test('Custom domain validation', function () {
    T::same('links.example.com', UrlGuard::customDomain('https://Links.Example.com/path'));
    foreach (['localhost', 'foo.local', '127.0.0.1', 'example', 'a.internal', 'x.onion', ''] as $bad) {
        T::same(null, UrlGuard::customDomain($bad), $bad);
    }
});

test('Validator enforces rules and normalises values', function () {
    $v = Validator::make(['email' => 'Hi@Example.COM', 'slug' => 'My-Page', 'n' => '5', 'b' => 'on'], ['email' => 'required|email', 'slug' => 'required|slug', 'n' => 'int', 'b' => 'bool'])->validated();
    T::same('hi@example.com', $v['email']);
    T::same('my-page', $v['slug']);
    T::same(5, $v['n']);
    T::same(true, $v['b']);
    $e = T::throws(fn () => Validator::make(['slug' => '-bad-', 'password' => 'short'], ['slug' => 'slug', 'password' => 'password', 'x' => 'required'])->validated(), HttpException::class);
    T::same(422, $e->status);
    T::true(isset($e->errors['slug'], $e->errors['password'], $e->errors['x']));
});

test('Router supports constraints containing braces', function () {
    $r = new OviLink\Core\Router();
    $r->get('/media/{file:[a-f0-9]{32}\.(?:webp|png)}', fn () => 'ok');
    T::same('ok', ($r->match('GET', '/media/' . str_repeat('a', 32) . '.webp')[0])());
    T::same(null, $r->match('GET', '/media/../../etc/passwd')[0]);
    T::same(true, $r->match('POST', '/media/' . str_repeat('a', 32) . '.png')[3], 'method mismatch flagged');
});

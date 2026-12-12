<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Blocks\Types\ContactBlock;
use OviLink\Core\Env;
use OviLink\Core\HttpException;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Services\ProfileRenderer;

final class PublicController extends Controller
{
    public function home(Request $req): Response
    {
        $s = $this->app->settings();
        // The root of the application host is ALWAYS the marketing home page.
        // Profiles live at /{slug}; only a verified custom domain may map its
        // own root to a profile (see App::dispatch and Routes::domain).
        $count = (int) $this->app->db()->value('SELECT COUNT(*) FROM profiles WHERE is_published = 1');
        $slug = strtolower(trim((string) Env::get('MARKETING_EXAMPLE_SLUG', '')));
        $example = $slug === '' ? null : $this->app->db()->one(
            'SELECT p.slug, p.title FROM profiles p JOIN users u ON u.id = p.user_id WHERE p.slug = ? AND p.is_published = ? AND u.status = ?',
            [$slug, true, 'active']
        );
        return $this->view('public/home', [
            'featuredExample' => $example,
            'siteName' => $s->get('site_name'),
            'tagline' => $s->get('homepage_tagline'),
            'canRegister' => $s->get('registration') === 'open' && !$s->bool('single_user'),
            'profileCount' => $count,
        ], 'layouts/marketing');
    }

    public function selfHosting(Request $req): Response
    {
        return $this->view('public/self-hosting', ['siteName' => $this->app->settings()->get('site_name'), 'title' => 'Self-hosting guide'], 'layouts/marketing');
    }

    public function profile(Request $req, string $slug): Response
    {
        $p = $this->app->profiles()->bySlug($slug);
        if (!$p || !$p['is_published']) {
            throw new HttpException(404, 'There’s no page here yet.');
        }
        if ($p['slug'] !== $slug) {
            return Response::redirect(path($p['slug']), 301);
        }
        $owner = $this->app->db()->one('SELECT status FROM users WHERE id = ?', [$p['user_id']]);
        if (($owner['status'] ?? '') !== 'active') {
            throw new HttpException(404, 'There’s no page here yet.');
        }
        return $this->show($p, $req);
    }

    public function domainProfile(Request $req): Response
    {
        $p = $this->app->profiles()->find((int) $this->app->domainProfileId);
        if (!$p || !$p['is_published']) {
            throw new HttpException(404, 'This page is not published.');
        }
        return $this->show($p, $req);
    }

    private function show(array $p, Request $req, ?string $canonical = null): Response
    {
        $notices = [];
        if (isset($req->query['subscribed']) && ctype_digit((string) $req->query['subscribed'])) {
            $bid = (int) $req->query['subscribed'];
            $b = $this->app->db()->one('SELECT * FROM blocks WHERE id = ? AND profile_id = ?', [$bid, $p['id']]);
            if ($b) {
                $notices[$bid] = json_in($b['data'])['success'] ?? 'Thanks — you’re on the list.';
            }
        }
        $isOwner = $this->app->auth()->id() === (int) $p['user_id'];
        if (!$isOwner && $req->method === 'GET') {
            try {
                $this->app->analytics()->recordView($p, $req);
            } catch (\Throwable $e) {
                error_log('OviLink analytics: ' . $e->getMessage());
            }
        }
        return (new ProfileRenderer($this->app))->render($p, false, $notices, $canonical);
    }

    /** Real renderer, in-memory sample profile: /examples/{theme}?p=maya|cafe|band&layout=&anim=&button= */
    public function example(Request $req, string $theme): Response
    {
        if (!\OviLink\Services\Themes::exists($theme)) {
            throw new HttpException(404);
        }
        $q = $req->query;
        $design = [];
        foreach (['layout' => 'layout', 'button' => 'button', 'link_anim' => 'link_anim', 'bg_anim' => 'bg_anim', 'entrance' => 'entrance'] as $in => $out) {
            if (isset($q[$in]) && is_string($q[$in])) {
                $design[$out] = $q[$in];
            }
        }
        if (!empty($design['bg_anim'])) {
            $design['bg_type'] = 'animated';
        }
        if (isset($q['mini'])) {
            $design['entrance'] = 'none';
        }
        $design = \OviLink\Services\Themes::cleanDesign($design, fn () => false);
        $p = \OviLink\Services\Samples::build((string) ($q['p'] ?? 'maya'), $theme, $design);
        $blocks = $p['_blocks'];
        unset($p['_blocks']);
        $res = (new ProfileRenderer($this->app))->render($p, true, [], null, $blocks);
        $res->header('cache-control', 'public, max-age=300');
        $res->header('x-robots-tag', 'noindex');
        return $res;
    }

    public function manifest(Request $req): Response
    {
        $name = (string) $this->app->settings()->get('site_name', 'OviLink');
        $m = [
            'name' => $name, 'short_name' => mb_strimwidth($name, 0, 12), 'description' => 'Your link-in-bio pages, analytics and editor.',
            'id' => path('dashboard'), 'start_url' => path('dashboard') . '?source=pwa', 'scope' => rtrim(path('/'), '/') . '/',
            'display' => 'standalone', 'orientation' => 'any', 'background_color' => '#0C0D11', 'theme_color' => '#5B3DF5', 'categories' => ['productivity', 'social'],
            'icons' => [
                ['src' => asset('img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('img/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [['name' => 'New page', 'url' => path('dashboard/new')], ['name' => 'My pages', 'url' => path('dashboard')]],
        ];
        return new Response(json_encode($m, JSON_UNESCAPED_SLASHES), 200, ['content-type' => 'application/manifest+json; charset=utf-8', 'cache-control' => 'public, max-age=3600']);
    }

    public function serviceWorker(Request $req): Response
    {
        $js = (string) file_get_contents(OVILINK_ROOT . '/public/assets/js/sw.js');
        $js = str_replace(['__VERSION__', "'__BASE__'"], [trim((string) @file_get_contents(OVILINK_ROOT . '/VERSION')), json_encode(base_path())], $js);
        return new Response($js, 200, ['content-type' => 'text/javascript; charset=utf-8', 'cache-control' => 'no-cache', 'service-worker-allowed' => rtrim(path('/'), '/') . '/']);
    }

    public function preview(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        // Theme thumbnails: ?theme=key shows the owner's own content in that theme (never saved).
        // Colour/background overrides are dropped so the thumbnail shows the theme itself.
        $try = (string) ($req->query['theme'] ?? '');
        if ($try !== '' && isset(\OviLink\Services\Themes::all()[$try])) {
            $d = json_in($p['design']);
            foreach (['bg_type', 'bg', 'bg2', 'bg_angle', 'bg_image', 'bg_video', 'bg_anim', 'text', 'accent', 'btn_bg', 'btn_text', 'font_heading', 'font_body', 'button', 'radius', 'border'] as $k) unset($d[$k]);
            $p['theme'] = $try;
            $p['design'] = json_encode($d ?: new \stdClass());
        }
        return (new ProfileRenderer($this->app))->render($p, true);
    }

    /** Click beacon: navigator.sendBeacon('/api/track', {b: blockId}). */
    public function track(Request $req): Response
    {
        $raw = $req->json() ?: (json_decode($req->body, true) ?: []);
        $bid = (int) ($raw['b'] ?? $req->post['b'] ?? 0);
        if ($bid > 0 && !\OviLink\Services\Analytics::isBot($req->userAgent())) {
            $b = $this->app->db()->one('SELECT b.id, b.profile_id, p.user_id FROM blocks b JOIN profiles p ON p.id = b.profile_id WHERE b.id = ? AND p.is_published = 1', [$bid]);
            if ($b && ($this->app->mode !== 'domain' || (int) $b['profile_id'] === $this->app->domainProfileId) && $this->app->auth()->id() !== (int) $b['user_id']) {
                $this->app->analytics()->recordClick((int) $b['profile_id'], (int) $b['id']);
            }
        }
        return new Response('', 204, ['content-type' => 'text/plain', 'cache-control' => 'no-store']);
    }

    public function subscribe(Request $req, string $id): Response
    {
        $bid = (int) $id;
        $b = $this->app->db()->one("SELECT b.*, p.slug, p.user_id, p.is_published FROM blocks b JOIN profiles p ON p.id = b.profile_id WHERE b.id = ? AND b.type = 'signup' AND b.is_enabled = 1", [$bid]);
        if (!$b || !$b['is_published'] || ($this->app->mode === 'domain' && (int) $b['profile_id'] !== $this->app->domainProfileId)) {
            throw new HttpException(404);
        }
        $back = ($this->app->mode === 'domain' ? '/' : path($b['slug']));
        $json = $req->wantsJson();
        $fail = function (string $msg, int $status = 422) use ($json, $back, $bid) {
            if ($json) {
                return Response::json(['ok' => false, 'message' => $msg], $status);
            }
            $this->app->flash('error', $msg);
            return Response::redirect($back . '#b' . $bid);
        };
        if (!$this->app->csrf()->validateFormToken('signup:' . $bid, $req->str('_ft')) || !$this->app->csrf()->sameOrigin()) {
            return $fail('This form expired. Please refresh the page and try again.', 419);
        }
        if ($req->str('website') !== '') {
            // Honeypot tripped: pretend success, store nothing.
            return $json ? Response::json(['ok' => true]) : Response::redirect($back . '?subscribed=' . $bid . '#b' . $bid);
        }
        $email = strtolower($req->str('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            return $fail('Please enter a valid email address.');
        }
        $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $req->str('name')) ?? '', 0, 120);
        try {
            $this->app->db()->insert('subscribers', ['profile_id' => $b['profile_id'], 'block_id' => $bid, 'email' => $email, 'name' => $name !== '' ? $name : null, 'created_at' => now()]);
            $this->app->analytics()->recordSignup((int) $b['profile_id'], $bid);
            $this->app->hooks()->dispatch('subscriber.created', ['profile_id' => (int) $b['profile_id'], 'block_id' => $bid, 'email' => $email, 'name' => $name ?: null], (int) $b['user_id']);
        } catch (\PDOException $e) {
            if (!\OviLink\Core\Database::isUniqueViolation($e)) {
                throw $e;
            }
            // Already subscribed — respond identically so addresses can't be probed.
        }
        $msg = json_in($b['data'])['success'] ?? 'Thanks — you’re on the list.';
        return $json ? Response::json(['ok' => true, 'message' => $msg]) : Response::redirect($back . '?subscribed=' . $bid . '#b' . $bid);
    }

    public function vcard(Request $req, string $id): Response
    {
        $b = $this->app->db()->one("SELECT b.*, p.is_published FROM blocks b JOIN profiles p ON p.id = b.profile_id WHERE b.id = ? AND b.type = 'contact' AND b.is_enabled = 1", [(int) $id]);
        if (!$b || !$b['is_published'] || ($this->app->mode === 'domain' && (int) $b['profile_id'] !== $this->app->domainProfileId)) {
            throw new HttpException(404);
        }
        $type = $this->app->blocks()->get('contact');
        $d = array_merge($type->defaults(), json_in($b['data']));
        if (empty($d['vcard'])) {
            throw new HttpException(404);
        }
        return Response::download(ContactBlock::vcard($d), preg_replace('/[^A-Za-z0-9]+/', '-', $d['name']) . '.vcf', 'text/vcard; charset=utf-8');
    }

    public function media(Request $req, string $file): Response
    {
        $path = $this->app->uploads()->path($file);
        if (!$path) {
            throw new HttpException(404);
        }
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        $mime = match ($ext) {
            'webp' => 'image/webp', 'png' => 'image/png', 'gif' => 'image/gif', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'woff2' => 'font/woff2', default => 'image/jpeg',
        };
        $size = (int) filesize($path);
        $etag = '"' . substr(md5($file . $size), 0, 16) . '"';
        if (($req->header('if-none-match') ?? '') === $etag) {
            return new Response('', 304, ['etag' => $etag, 'cache-control' => 'public, max-age=31536000, immutable']);
        }
        $headers = [
            'content-type' => $mime,
            'cache-control' => 'public, max-age=31536000, immutable',
            'etag' => $etag,
            'accept-ranges' => 'bytes',
            'content-security-policy' => "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox",
            'cross-origin-resource-policy' => 'cross-origin',
        ];
        // Byte ranges: Safari/iOS will not play video without them.
        if (in_array($ext, ['mp4', 'webm'], true) && preg_match('/^bytes=(\d*)-(\d*)$/', (string) $req->header('range'), $m) && ($m[1] !== '' || $m[2] !== '')) {
            $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
            $end = $m[1] === '' || $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
            if ($start > $end || $start >= $size) {
                return new Response('', 416, ['content-range' => "bytes */$size"]);
            }
            $fh = fopen($path, 'rb');
            fseek($fh, $start);
            $chunk = (string) fread($fh, $end - $start + 1);
            fclose($fh);
            return new Response($req->method === 'HEAD' ? '' : $chunk, 206, $headers + ['content-range' => "bytes $start-$end/$size", 'content-length' => (string) strlen($chunk)]);
        }
        $res = new Response('', 200, $headers + ['content-length' => (string) $size]);
        $res->file = $req->method === 'HEAD' ? null : $path;
        return $res;
    }

    public function reportForm(Request $req, string $slug): Response
    {
        $p = $this->app->profiles()->bySlug($slug);
        if (!$p || !$p['is_published']) {
            throw new HttpException(404);
        }
        return $this->view('public/report', ['profile' => $p, 'token' => $this->app->csrf()->formToken('report:' . $p['id']), 'done' => isset($req->query['sent'])], 'layouts/minimal');
    }

    public const REPORT_REASONS = [
        'impersonation' => 'Impersonation', 'scam' => 'Scam, fraud or phishing', 'malware' => 'Malware or harmful links',
        'hate' => 'Hate or harassment', 'adult' => 'Sexual content', 'copyright' => 'Copyright or trademark', 'other' => 'Something else',
    ];

    public function report(Request $req, string $slug): Response
    {
        $p = $this->app->profiles()->bySlug($slug);
        if (!$p) {
            throw new HttpException(404);
        }
        if (!$this->app->csrf()->validateFormToken('report:' . $p['id'], $req->str('_ft'))) {
            throw new HttpException(419);
        }
        $reason = $req->str('reason');
        $details = mb_substr($req->str('details'), 0, 2000);
        $email = strtolower($req->str('email'));
        if (!isset(self::REPORT_REASONS[$reason])) {
            throw new HttpException(422, '', ['reason' => 'Choose a reason.']);
        }
        if (mb_strlen($details) < 10) {
            throw new HttpException(422, '', ['details' => 'Please describe the problem (at least 10 characters).']);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpException(422, '', ['email' => 'Enter a valid email or leave it empty.']);
        }
        if ($req->str('website') === '') {
            $id = $this->app->db()->insert('abuse_reports', ['profile_id' => $p['id'], 'reason' => $reason, 'details' => $details, 'reporter_email' => $email ?: null, 'status' => 'open', 'created_at' => now()]);
            $this->app->hooks()->dispatch('report.created', ['report_id' => $id, 'profile_id' => (int) $p['id'], 'reason' => $reason]);
        }
        return Response::redirect(path('report/' . $p['slug']) . '?sent=1');
    }

    public function robots(Request $req): Response
    {
        $body = "User-agent: *\nDisallow: /dashboard\nDisallow: /admin\nDisallow: /api/\nDisallow: /preview/\nDisallow: /report/\n";
        if ($this->app->mode === 'app') {
            $body .= 'Sitemap: ' . url('sitemap.xml') . "\n";
        }
        return Response::text($body);
    }

    public function sitemap(Request $req): Response
    {
        $rows = $this->app->db()->all("SELECT p.slug, p.updated_at FROM profiles p JOIN users u ON u.id = p.user_id WHERE p.is_published = 1 AND p.noindex = 0 AND u.status = 'active' ORDER BY p.id LIMIT 50000");
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($rows as $r) {
            $xml .= '<url><loc>' . e(url($r['slug'])) . '</loc><lastmod>' . gmdate('Y-m-d', (int) $r['updated_at']) . '</lastmod></url>';
        }
        return Response::text($xml . '</urlset>', 200, 'application/xml; charset=utf-8');
    }

    public function health(Request $req): Response
    {
        try {
            $this->app->db()->value('SELECT 1');
            return Response::json(['status' => 'ok', 'version' => OVILINK_VERSION]);
        } catch (\Throwable) {
            return Response::json(['status' => 'error'], 503);
        }
    }

    /**
     * For Caddy "on_demand_tls { ask ... }" and similar: 200 only for
     * verified custom domains, so certificates are never issued for junk hosts.
     */
    public function tlsCheck(Request $req): Response
    {
        $host = strtolower((string) ($req->query['domain'] ?? ''));
        return $this->app->domains()->isVerifiedHost($host) ? Response::text('ok') : Response::text('unknown', 404);
    }

    public function pluginAsset(Request $req, string $plugin, string $file): Response
    {
        $base = realpath(OVILINK_ROOT . '/plugins/blocks/' . $plugin);
        $path = $base ? realpath($base . '/' . $file) : false;
        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new HttpException(404);
        }
        $type = str_ends_with($file, '.css') ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8';
        return new Response((string) file_get_contents($path), 200, ['content-type' => $type, 'cache-control' => 'public, max-age=3600']);
    }
}

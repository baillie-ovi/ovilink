<?php
declare(strict_types=1);

namespace OviLink;

use OviLink\Blocks\BlockRegistry;
use OviLink\Core\Auth;
use OviLink\Core\Csrf;
use OviLink\Core\Database;
use OviLink\Core\Env;
use OviLink\Core\HttpException;
use OviLink\Core\RateLimiter;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\Router;
use OviLink\Core\View;
use OviLink\Services;

/**
 * Application kernel: wires services, routes a Request to a Response, and
 * applies the cross-cutting security policy (host routing, CSRF, headers).
 */
final class App
{
    private static ?App $instance = null;

    public Request $req;
    private ?Database $db = null;
    private ?Auth $auth = null;
    private ?Csrf $csrf = null;
    private array $services = [];
    private array $flashOut = [];
    private ?array $flashIn = null;
    public string $nonce;
    /** 'app' | 'domain' | 'install' */
    public string $mode = 'app';
    public ?int $domainProfileId = null;
    private ?int $clockOverride = null;

    public static function instance(): self
    {
        if (!self::$instance) {
            throw new \LogicException('App not booted');
        }
        return self::$instance;
    }

    public static function hasInstance(): bool
    {
        return self::$instance !== null;
    }

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
        $this->nonce = random_token(16);
        self::$instance = $this;
    }

    public static function installed(): bool
    {
        return (bool) Env::get('APP_KEY') && Env::get('INSTALLED', '0') === '1';
    }

    // ---- Services -------------------------------------------------------

    public function db(): Database
    {
        if ($this->db === null) {
            $this->db = Database::fromConfig([
                'driver' => Env::get('DB_DRIVER', 'sqlite'),
                'database' => Env::get('DB_DATABASE', Env::get('DB_DRIVER', 'sqlite') === 'sqlite' ? 'storage/database/ovilink.sqlite' : 'ovilink'),
                'host' => Env::get('DB_HOST', '127.0.0.1'),
                'port' => Env::get('DB_PORT'),
                'username' => Env::get('DB_USERNAME'),
                'password' => Env::get('DB_PASSWORD'),
                'sslmode' => Env::get('DB_SSLMODE'),
            ]);
        }
        return $this->db;
    }

    /** Swap the connection (installer, tests). Resets dependent services. */
    public function useDatabase(Database $db): void
    {
        $this->db = $db;
        $this->auth = null;
        $this->csrf = null;
        $this->services = [];
    }

    public function key(): string
    {
        $k = (string) Env::get('APP_KEY', '');
        if ($k === '') {
            // Only reachable before installation completes.
            $k = 'ovilink-preinstall-' . __DIR__;
        }
        return $k;
    }

    public function auth(): Auth
    {
        return $this->auth ??= new Auth($this->db(), $this->req);
    }

    public function csrf(): Csrf
    {
        return $this->csrf ??= new Csrf($this->auth(), $this->req, $this->key());
    }

    public function user(): ?array
    {
        return $this->installed() || $this->db ? $this->auth()->user() : null;
    }

    public function clock(): int
    {
        return $this->clockOverride ?? time();
    }

    public function setClock(?int $ts): void
    {
        $this->clockOverride = $ts;
    }

    private function svc(string $name, callable $make): object
    {
        return $this->services[$name] ??= $make();
    }

    public function settings(): Services\Settings
    {
        return $this->svc('settings', fn () => new Services\Settings($this->db()));
    }

    public function blocks(): BlockRegistry
    {
        return $this->svc('blocks', fn () => BlockRegistry::withDefaults());
    }

    public function hooks(): Services\Hooks
    {
        return $this->svc('hooks', function () {
            $h = new Services\Hooks($this->db());
            foreach ($this->integrations() as $i) {
                if ($i->configured()) {
                    $i->register($h);
                }
            }
            return $h;
        });
    }

    /** @return Integrations\Integration[] */
    public function integrations(): array
    {
        return $this->svc('integrations', fn () => new \ArrayObject([new Integrations\OviAnalytics(), new Integrations\OviSocial(), new Integrations\OviBot()]))->getArrayCopy();
    }

    public function profiles(): Services\Profiles
    {
        return $this->svc('profiles', fn () => new Services\Profiles($this->db(), $this->blocks(), $this->settings(), $this->hooks()));
    }

    public function entitlements(): Services\Entitlements
    {
        return $this->svc('entitlements', fn () => new Services\Entitlements($this->settings()));
    }

    public function uploads(): Services\Uploads
    {
        return $this->svc('uploads', fn () => new Services\Uploads($this->db(), Env::get('UPLOADS_DIR') ?: OVILINK_ROOT . '/storage/uploads'));
    }

    public function analytics(): Services\Analytics
    {
        return $this->svc('analytics', fn () => new Services\Analytics($this->db(), $this->settings(), $this->key()));
    }

    public function domains(): Services\Domains
    {
        return $this->svc('domains', fn () => new Services\Domains($this->db(), $this->hooks()));
    }

    public function verification(): Services\Verification
    {
        return $this->svc('verification', fn () => new Services\Verification($this->db(), $this->settings(), $this->hooks()));
    }

    public function transfer(): Services\Transfer
    {
        return $this->svc('transfer', fn () => new Services\Transfer($this->db(), $this->profiles(), $this->uploads(), $this->blocks()));
    }

    public function audit(): Services\Audit
    {
        return $this->svc('audit', fn () => new Services\Audit($this->db()));
    }

    public function limiter(): RateLimiter
    {
        return $this->svc('limiter', fn () => new RateLimiter($this->db(), $this->key()));
    }

    // ---- Flash messages (signed cookie, no server session needed) -------

    public function flash(string $type, string $message): void
    {
        $this->flashOut[] = [$type, $message];
    }

    public function flashes(): array
    {
        if ($this->flashIn === null) {
            $this->flashIn = [];
            $raw = $this->req->cookie('ovl_flash');
            if ($raw && str_contains($raw, '.')) {
                [$payload, $sig] = explode('.', $raw, 2);
                if (hash_equals(hash_hmac('sha256', $payload, $this->key()), $sig)) {
                    $d = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
                    $this->flashIn = is_array($d) ? $d : [];
                }
            }
        }
        return $this->flashIn;
    }

    // ---- Request handling -------------------------------------------------

    public function handle(Request $req): Response
    {
        $this->req = $req;
        $this->auth = null;
        $this->csrf = null;
        View::share('app', $this);
        View::share('nonce', $this->nonce);
        try {
            $res = $this->dispatch($req);
        } catch (HttpException $e) {
            $res = $this->errorResponse($e->status, $e->getMessage(), $e->errors);
        } catch (\Throwable $e) {
            error_log('OviLink error: ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $msg = Env::bool('APP_DEBUG') ? $e::class . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() : 'Something went wrong on our side.';
            $res = $this->errorResponse(500, $msg);
        }
        return $this->finalise($res);
    }

    private function errorResponse(int $status, string $message, array $errors = []): Response
    {
        if ($this->req->wantsJson()) {
            $body = ['error' => ['status' => $status, 'message' => $message]];
            if ($errors) {
                $body['error']['fields'] = $errors;
            }
            return Response::json($body, $status);
        }
        // Validation failures on classic forms go back with the messages.
        if ($status === 422 && $this->req->method === 'POST' && ($back = $this->safeBack())) {
            $this->flash('error', $errors ? implode(' ', array_unique(array_values($errors))) : $message);
            return Response::redirect($back);
        }
        if ($status === 401) {
            return Response::redirect(path('login') . '?next=' . rawurlencode($this->req->path));
        }
        try {
            return new Response(View::render('errors/error', ['status' => $status, 'message' => $message], 'layouts/minimal'), $status);
        } catch (\Throwable) {
            return Response::text("$status — $message", $status);
        }
    }

    public function safeBack(): ?string
    {
        $ref = (string) $this->req->header('referer');
        if ($ref === '' || strtolower((string) parse_url($ref, PHP_URL_HOST)) !== $this->req->host()) {
            return null;
        }
        $p = parse_url($ref, PHP_URL_PATH) ?: '/';
        $q = parse_url($ref, PHP_URL_QUERY);
        return $p . ($q ? '?' . $q : '');
    }

    private function appHosts(): array
    {
        $base = Services\Domains::appHost();
        $hosts = [$base];
        if ($base !== '' && !str_starts_with($base, 'www.') && !filter_var($base, FILTER_VALIDATE_IP) && $base !== 'localhost') {
            $hosts[] = 'www.' . $base; // www.<app host> is never a customer domain
        }
        foreach (explode(',', (string) Env::get('APP_ALIASES', '')) as $h) {
            if (trim($h) !== '') {
                $hosts[] = strtolower(trim($h));
            }
        }
        return array_filter($hosts);
    }

    private function dispatch(Request $req): Response
    {
        $router = new Router();
        if (!self::installed()) {
            $this->mode = 'install';
            Routes::install($router);
            [$h, $params] = $router->match($req->method, $req->path);
            if ($h === null) {
                if (preg_match('#^/assets/#', $req->path)) {
                    throw new HttpException(404);
                }
                return Response::redirect(path('install'));
            }
            if ($req->method === 'POST' && !$this->csrf()->validate()) {
                throw new HttpException(419);
            }
            return $this->call($h, $params);
        }

        $host = $req->host();
        if ($host !== '' && !in_array($host, $this->appHosts(), true) && !Env::bool('ALLOW_ANY_HOST')) {
            $pid = $this->domains()->profileForHost($host);
            if ($pid === null) {
                return new Response(View::render('errors/error', ['status' => 404, 'message' => 'This domain is not connected to a profile.'], 'layouts/minimal'), 404);
            }
            $this->mode = 'domain';
            $this->domainProfileId = $pid;
            Routes::domain($router);
        } else {
            Routes::app($router);
        }

        [$h, $params, $opts, $mismatch] = $router->match($req->method, $req->path);
        if ($h === null) {
            throw new HttpException($mismatch ? 405 : 404);
        }
        $this->maybeMaintain();

        // CSRF: required for unsafe methods with cookie auth. Bearer-token API
        // calls are exempt (no ambient credentials). Public forms use signed
        // form tokens and opt out with 'csrf' => false.
        if (!in_array($req->method, ['GET', 'HEAD', 'OPTIONS'], true) && ($opts['csrf'] ?? true)) {
            $bearer = str_starts_with((string) $req->header('authorization'), 'Bearer ');
            if (!$bearer && !$this->csrf()->validate()) {
                throw new HttpException(419);
            }
        }
        if (($opts['auth'] ?? null) !== null) {
            $user = $this->auth()->user();
            if (!$user) {
                throw new HttpException(401);
            }
            if ($opts['auth'] === 'admin' && $user['role'] !== 'admin') {
                throw new HttpException(403);
            }
            if (($opts['session_only'] ?? false) && $this->auth()->viaApiToken()) {
                throw new HttpException(403, 'This action requires signing in to the dashboard.');
            }
        }
        if (isset($opts['limit'])) {
            [$name, $max, $window] = $opts['limit'];
            $subject = $req->ip() . ($this->auth()->id() ? '|u' . $this->auth()->id() : '');
            if (!$this->limiter()->hit($this->limiter()->bucket($name, $subject), $max, $window)) {
                throw new HttpException(429);
            }
        }
        return $this->call($h, $params);
    }

    private function call(callable|array $h, array $params): Response
    {
        if (is_array($h) && is_string($h[0])) {
            $h = [new $h[0]($this), $h[1]];
        }
        $res = $h($this->req, ...array_values($params));
        return $res instanceof Response ? $res : new Response((string) $res);
    }

    /** Lightweight pseudo-cron for hosts without a scheduler. */
    private function maybeMaintain(): void
    {
        if (Env::bool('DISABLE_PSEUDO_CRON') || random_int(1, 500) !== 1) {
            return;
        }
        register_shutdown_function(function () {
            try {
                (new Maintenance($this))->run(false);
            } catch (\Throwable $e) {
                error_log('OviLink maintenance: ' . $e->getMessage());
            }
        });
    }

    private function finalise(Response $res): Response
    {
        if ($this->mode !== 'install' || $this->csrf !== null) {
            $this->csrf?->attach($res);
        }
        if ($this->flashOut) {
            $payload = rtrim(strtr(base64_encode(json_encode($this->flashOut) ?: '[]'), '+/', '-_'), '=');
            $res->cookie('ovl_flash', $payload . '.' . hash_hmac('sha256', $payload, $this->key()), ['expires' => 0, 'path' => base_path() ?: '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $this->req->isSecure()]);
        } elseif ($this->flashIn) {
            $res->cookie('ovl_flash', '', ['expires' => 1, 'path' => base_path() ?: '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $this->req->isSecure()]);
        }
        $h = &$res->headers;
        $h['x-content-type-options'] ??= 'nosniff';
        $h['referrer-policy'] ??= 'strict-origin-when-cross-origin';
        $h['permissions-policy'] ??= 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()';
        $h['cross-origin-opener-policy'] ??= 'same-origin';
        $h['x-frame-options'] ??= 'DENY';
        if (!isset($h['content-security-policy']) && str_starts_with($h['content-type'] ?? '', 'text/html')) {
            $frameAncestors = $h['x-frame-options'] === 'SAMEORIGIN' ? "'self'" : "'none'";
            $h['content-security-policy'] = "default-src 'self'; script-src 'self' 'nonce-{$this->nonce}'; style-src 'self' 'nonce-{$this->nonce}'; style-src-attr 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-src 'self'; form-action 'self'; base-uri 'none'; object-src 'none'; frame-ancestors $frameAncestors";
        }
        if ($this->req->isSecure()) {
            $h['strict-transport-security'] ??= 'max-age=31536000';
        }
        if ($this->auth?->check() && !isset($h['cache-control'])) {
            $h['cache-control'] = 'private, no-store';
        }
        return $res;
    }
}

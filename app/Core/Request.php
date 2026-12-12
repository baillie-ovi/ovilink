<?php
declare(strict_types=1);

namespace OviLink\Core;

final class Request
{
    public array $attributes = [];
    private ?array $json = null;

    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public array $server = [],
        public array $cookies = [],
        public array $files = [],
        public string $body = '',
    ) {
        $this->method = strtoupper($method);
        $this->path = '/' . ltrim(rawurldecode($path), '/');
        if ($this->path !== '/' && str_ends_with($this->path, '/')) {
            $this->path = rtrim($this->path, '/');
        }
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        // Support installs in a sub-directory (e.g. https://example.com/links/).
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/');
        $base = str_ends_with($script, '/index.php') ? rtrim(str_replace('\\', '/', dirname($script)), '/') : '';
        if (str_ends_with($base, '/public')) {
            $base = substr($base, 0, -7); // whole project uploaded as web root (root .htaccess rewrites into public/)
        }
        if ($base !== '' && $base !== '/' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        } elseif ($base !== '' && $path === $base) {
            $path = '/';
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $body = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? (string) file_get_contents('php://input', false, null, 0, 12_000_000) : '';
        return new self($method, $path, $_GET, $_POST, $_SERVER, $_COOKIE, $_FILES, $body);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function str(string $key, string $default = ''): string
    {
        $v = $this->input($key, $default);
        return is_scalar($v) ? trim((string) $v) : $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json());
    }

    public function json(): array
    {
        if ($this->json !== null) {
            return $this->json;
        }
        $this->json = [];
        if ($this->body !== '' && str_contains(strtolower($this->header('content-type') ?? ''), 'application/json')) {
            $d = json_decode($this->body, true, 64);
            $this->json = is_array($d) ? $d : [];
        }
        return $this->json;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (strtolower($name) === 'content-type') {
            return $this->server['CONTENT_TYPE'] ?? $this->server[$key] ?? null;
        }
        return $this->server[$key] ?? null;
    }

    public function cookie(string $name): ?string
    {
        $v = $this->cookies[$name] ?? null;
        return is_string($v) ? $v : null;
    }

    /** Normalised host without port, lower-case; empty string when invalid. */
    public function host(): string
    {
        $h = strtolower((string) ($this->server['HTTP_HOST'] ?? $this->server['SERVER_NAME'] ?? ''));
        $h = preg_replace('/:\d+$/', '', $h) ?? '';
        if (str_starts_with($h, '[')) {
            return $h; // IPv6 literal
        }
        return preg_match('/^[a-z0-9.-]{1,253}$/', $h) ? rtrim($h, '.') : '';
    }

    public function isSecure(): bool
    {
        if (($this->server['HTTPS'] ?? '') !== '' && strtolower((string) $this->server['HTTPS']) !== 'off') {
            return true;
        }
        if (Env::bool('TRUST_PROXY') && strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        return str_starts_with((string) Env::get('APP_URL', ''), 'https://') && Env::bool('FORCE_HTTPS', false);
    }

    public function ip(): string
    {
        if (Env::bool('TRUST_PROXY')) {
            foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
                if (!empty($this->server[$h])) {
                    $ip = trim(explode(',', (string) $this->server[$h])[0]);
                    if (filter_var($ip, FILTER_VALIDATE_IP)) {
                        return $ip;
                    }
                }
            }
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return mb_substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function wantsJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains((string) $this->header('accept'), 'application/json')
            || str_contains(strtolower((string) $this->header('content-type')), 'application/json');
    }

    public function isMethod(string $m): bool
    {
        return $this->method === strtoupper($m);
    }
}

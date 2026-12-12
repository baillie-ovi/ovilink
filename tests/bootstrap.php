<?php
declare(strict_types=1);

/*
 * Minimal, dependency-free test harness.
 *   php tests/run.php                 # SQLite (in a temp file)
 *   TEST_DB_DRIVER=pgsql TEST_DB_HOST=127.0.0.1 TEST_DB_NAME=ovilink_test TEST_DB_USER=... TEST_DB_PASSWORD=... php tests/run.php
 *   TEST_DB_DRIVER=mysql ... php tests/run.php
 */

define('OVILINK_TESTING', true);
putenv('OVILINK_ENV_FILE=' . sys_get_temp_dir() . '/ovilink-test-' . getmypid() . '.env');
require dirname(__DIR__) . '/app/bootstrap.php';

use OviLink\App;
use OviLink\Core\Database;
use OviLink\Core\Env;
use OviLink\Core\Migrator;
use OviLink\Core\Request;
use OviLink\Core\Response;

final class TestFailure extends Exception
{
}

final class T
{
    public static array $tests = [];
    public static int $assertions = 0;

    public static function true(mixed $cond, string $msg = 'Expected true'): void
    {
        self::$assertions++;
        if ($cond !== true) {
            throw new TestFailure($msg);
        }
    }

    public static function same(mixed $expected, mixed $actual, string $msg = ''): void
    {
        self::$assertions++;
        if ($expected !== $actual) {
            throw new TestFailure(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public static function contains(string $needle, string $haystack, string $msg = ''): void
    {
        self::$assertions++;
        if (!str_contains($haystack, $needle)) {
            throw new TestFailure(($msg ? "$msg: " : '') . "expected to find '$needle' in: " . mb_substr($haystack, 0, 400));
        }
    }

    public static function notContains(string $needle, string $haystack, string $msg = ''): void
    {
        self::$assertions++;
        if (str_contains($haystack, $needle)) {
            throw new TestFailure(($msg ? "$msg: " : '') . "did not expect '$needle'");
        }
    }

    public static function status(int $expected, Response $res, string $msg = ''): void
    {
        self::$assertions++;
        if ($res->status !== $expected) {
            throw new TestFailure(($msg ? "$msg: " : '') . "expected HTTP $expected, got {$res->status}. Body: " . mb_substr($res->body, 0, 600) . ' Location: ' . ($res->headers['location'] ?? '-'));
        }
    }

    public static function throws(callable $fn, string $class = Throwable::class): Throwable
    {
        self::$assertions++;
        try {
            $fn();
        } catch (Throwable $e) {
            if ($e instanceof $class) {
                return $e;
            }
            throw new TestFailure('Expected ' . $class . ', got ' . $e::class . ': ' . $e->getMessage());
        }
        throw new TestFailure('Expected exception ' . $class);
    }
}

function test(string $name, callable $fn): void
{
    T::$tests[] = [$name, $fn];
}

/** A fresh, migrated, installed application with a cookie-jar HTTP client. */
final class TestApp
{
    public App $app;
    public Database $db;
    public array $cookies = [];
    public string $host = 'links.test.local';
    public string $uploads;
    private static int $n = 0;

    public function __construct()
    {
        self::$n++;
        Env::load('/nonexistent');
        Env::set('APP_URL', 'https://links.test.local');
        Env::set('APP_KEY', str_repeat('ab', 32));
        Env::set('INSTALLED', '1');
        Env::set('DISABLE_PSEUDO_CRON', 'true');
        Env::set('MAIL_DRIVER', 'log');
        $this->uploads = sys_get_temp_dir() . '/ovilink-test-uploads-' . getmypid() . '-' . self::$n;
        @mkdir($this->uploads, 0777, true);
        Env::set('UPLOADS_DIR', $this->uploads);
        $this->db = self::freshDatabase();
        (new Migrator($this->db))->migrate();
        $this->app = new App($this->db);
        $this->app->req = new Request('GET', '/', server: ['HTTP_HOST' => $this->host]);
        \OviLink\Core\Mailer::$sent = [];
    }

    public static function freshDatabase(): Database
    {
        $driver = getenv('TEST_DB_DRIVER') ?: 'sqlite';
        if ($driver === 'sqlite') {
            $file = sys_get_temp_dir() . '/ovilink-test-' . getmypid() . '-' . self::$n . '.sqlite';
            @unlink($file);
            return Database::fromConfig(['driver' => 'sqlite', 'database' => $file]);
        }
        $db = Database::fromConfig([
            'driver' => $driver, 'host' => getenv('TEST_DB_HOST') ?: '127.0.0.1', 'port' => getenv('TEST_DB_PORT') ?: ($driver === 'pgsql' ? 5432 : 3306),
            'database' => getenv('TEST_DB_NAME') ?: 'ovilink_test', 'username' => getenv('TEST_DB_USER') ?: null, 'password' => getenv('TEST_DB_PASSWORD') ?: null,
        ]);
        // Drop everything for isolation.
        if ($driver === 'pgsql') {
            $db->pdo()->exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        } else {
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($db->all('SHOW TABLES') as $row) {
                $db->pdo()->exec('DROP TABLE `' . array_values($row)[0] . '`');
            }
            $db->pdo()->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        return $db;
    }

    public function request(string $method, string $path, array $data = [], array $headers = [], bool $json = false, array $files = []): Response
    {
        $query = [];
        if (str_contains($path, '?')) {
            [$path, $qs] = explode('?', $path, 2);
            parse_str($qs, $query);
        }
        $server = ['HTTP_HOST' => $headers['Host'] ?? $this->host, 'REMOTE_ADDR' => $headers['ip'] ?? '203.0.113.10', 'HTTP_USER_AGENT' => $headers['User-Agent'] ?? 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1', 'HTTPS' => 'on', 'REQUEST_METHOD' => $method];
        foreach ($headers as $k => $v) {
            if (in_array($k, ['Host', 'ip'], true)) {
                continue;
            }
            $key = strtolower($k) === 'content-type' ? 'CONTENT_TYPE' : 'HTTP_' . strtoupper(str_replace('-', '_', $k));
            if ($v === null) {
                unset($server[$key]);
            } else {
                $server[$key] = $v;
            }
        }
        if (!isset($headers['Origin']) && $method !== 'GET') {
            $server['HTTP_ORIGIN'] = 'https://' . ($headers['Host'] ?? $this->host);
        }
        $body = '';
        $post = [];
        if ($json) {
            $body = json_encode($data);
            $server['CONTENT_TYPE'] = 'application/json';
        } elseif ($method === 'GET') {
            $query = array_merge($query, $data);
        } else {
            $post = $data;
        }
        if (isset($headers['raw'])) {
            $body = $headers['raw'];
        }
        $req = new Request($method, $path, $query, $post, $server, $this->cookies, $files, $body);
        $app = new App($this->db);
        $res = $app->handle($req);
        $this->app = $app;
        foreach ($res->cookies as [$name, $value, $opts]) {
            if ($value === '' || ($opts['expires'] ?? 0) === 1) {
                unset($this->cookies[$name]);
            } else {
                $this->cookies[$name] = $value;
            }
        }
        return $res;
    }

    /** CSRF token for the current cookie jar (fetches a page if needed). */
    public function token(): string
    {
        $app = new App($this->db);
        $app->req = new Request('GET', '/', [], [], ['HTTP_HOST' => $this->host], $this->cookies);
        $t = $app->csrf()->token();
        $res = new Response();
        $app->csrf()->attach($res);
        foreach ($res->cookies as [$n, $v]) {
            $this->cookies[$n] = $v;
        }
        return $t;
    }

    public function post(string $path, array $data = [], array $headers = []): Response
    {
        // Browsers send a Referer on form posts; validation errors redirect back to it.
        return $this->request('POST', $path, $data + ['_token' => $this->token()], $headers + ['Referer' => 'https://' . ($headers['Host'] ?? $this->host) . '/form']);
    }

    public function api(string $method, string $path, array $data = [], ?string $bearer = null): array
    {
        $headers = $bearer ? ['Authorization' => 'Bearer ' . $bearer, 'Origin' => null] : ['X-Csrf-Token' => $this->token()];
        $res = $this->request($method, '/api/v1' . $path, $data, $headers, $method !== 'GET');
        return [$res->status, json_decode($res->body, true) ?? [], $res];
    }

    public function createUser(string $email, string $role = 'user', string $password = 'correct horse battery'): array
    {
        $id = $this->db->insert('users', ['email' => $email, 'password_hash' => \OviLink\Core\Auth::hashPassword($password), 'name' => ucfirst(explode('@', $email)[0]), 'role' => $role, 'status' => 'active', 'plan' => 'selfhosted', 'created_at' => time() - 86400 * 30, 'updated_at' => time()]);
        return $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function login(string $email, string $password = 'correct horse battery'): Response
    {
        $this->cookies = [];
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    public function profileFor(array $user, string $slug, array $extra = []): array
    {
        $this->app->req = new Request('GET', '/', server: ['HTTP_HOST' => $this->host]);
        return $this->app->profiles()->create($user, ['slug' => $slug, 'title' => $extra['title'] ?? ucfirst($slug)] + $extra);
    }

    public static function png(int $w = 40, int $h = 30): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 120, 80, 200));
        ob_start();
        imagepng($im);
        return (string) ob_get_clean();
    }
}

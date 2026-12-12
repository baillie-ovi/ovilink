<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Core\Auth;
use OviLink\Core\Database;
use OviLink\Core\Env;
use OviLink\Core\HttpException;
use OviLink\Core\Migrator;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\Validator;
use OviLink\Services\Settings;

/**
 * One-screen web installer. Only reachable until INSTALLED=1 is written.
 * Set INSTALL_TOKEN in the environment to require a secret on public servers.
 */
final class InstallController extends Controller
{
    public static function requirements(): array
    {
        $root = OVILINK_ROOT;
        return [
            ['PHP 8.2 or newer', PHP_VERSION_ID >= 80200, 'You have ' . PHP_VERSION],
            ['PDO with SQLite, PostgreSQL or MySQL', extension_loaded('pdo') && (extension_loaded('pdo_sqlite') || extension_loaded('pdo_pgsql') || extension_loaded('pdo_mysql')), implode(', ', array_filter(['sqlite' => extension_loaded('pdo_sqlite'), 'pgsql' => extension_loaded('pdo_pgsql'), 'mysql' => extension_loaded('pdo_mysql')]) ? array_keys(array_filter(['sqlite' => extension_loaded('pdo_sqlite'), 'pgsql' => extension_loaded('pdo_pgsql'), 'mysql' => extension_loaded('pdo_mysql')])) : ['none'])],
            ['GD (image uploads)', extension_loaded('gd'), extension_loaded('gd') ? 'Installed' . (function_exists('imagewebp') ? ' with WebP' : '') : 'Missing'],
            ['mbstring, fileinfo, json', extension_loaded('mbstring') && extension_loaded('fileinfo') && extension_loaded('json'), ''],
            ['zip (backups)', extension_loaded('zip'), extension_loaded('zip') ? 'Installed' : 'Optional — needed for one-click backups'],
            ['storage/ is writable', is_writable($root . '/storage'), $root . '/storage'],
            ['Configuration file can be written', is_writable($root) || (is_file($root . '/.env') && is_writable($root . '/.env')), is_writable($root) ? 'Yes' : 'No — you will be shown the file to create manually'],
        ];
    }

    public function show(Request $req): Response
    {
        $guess = ($req->isSecure() ? 'https://' : 'http://') . ($req->server['HTTP_HOST'] ?? 'localhost') . base_path();
        return $this->view('install/index', [
            'requirements' => self::requirements(),
            'appUrl' => Env::get('APP_URL') ?: $guess,
            'needsToken' => (bool) Env::get('INSTALL_TOKEN'),
            'drivers' => array_values(array_filter(['sqlite', 'pgsql', 'mysql'], fn ($d) => extension_loaded('pdo_' . $d))),
            'old' => [],
        ], 'layouts/minimal');
    }

    public function store(Request $req): Response
    {
        if (Env::get('INSTALL_TOKEN') && !hash_equals((string) Env::get('INSTALL_TOKEN'), $req->str('install_token'))) {
            throw new HttpException(403, 'The install token is incorrect.');
        }
        foreach (self::requirements() as [$label, $ok]) {
            if (!$ok && !str_contains($label, 'zip') && !str_contains($label, 'Configuration')) {
                throw new HttpException(422, "Requirement not met: $label");
            }
        }
        $v = Validator::make($req->all(), [
            'site_name' => 'required|string|max:60',
            'app_url' => 'required|string|max:200',
            'mode' => 'required|in:multi,single',
            'db_driver' => 'required|in:sqlite,pgsql,mysql',
            'db_host' => 'nullable|string|max:200',
            'db_port' => 'nullable|int',
            'db_database' => 'nullable|string|max:200',
            'db_username' => 'nullable|string|max:200',
            'db_password' => 'nullable|string|max:200',
            'name' => 'required|string|max:120',
            'email' => 'required|email',
            'password' => 'required|password',
            'demo' => 'bool',
        ]);
        $d = $v->validated();
        $appUrl = rtrim($d['app_url'], '/');
        if (!preg_match('#^https?://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#i', $appUrl)) {
            throw new HttpException(422, '', ['app_url' => 'Enter the full address, e.g. https://links.example.com']);
        }
        $db = [
            'driver' => $d['db_driver'],
            'database' => $d['db_driver'] === 'sqlite' ? 'storage/database/ovilink.sqlite' : (string) $d['db_database'],
            'host' => $d['db_host'] ?: '127.0.0.1',
            'port' => $d['db_port'] ?: ($d['db_driver'] === 'pgsql' ? 5432 : 3306),
            'username' => $d['db_username'],
            'password' => $d['db_password'],
        ];
        try {
            $conn = Database::fromConfig($db);
        } catch (\Throwable $e) {
            throw new HttpException(422, '', ['db_driver' => 'Could not connect to the database: ' . preg_replace('/\s+/', ' ', $e->getMessage())]);
        }
        (new Migrator($conn))->migrate();
        if ((int) $conn->value('SELECT COUNT(*) FROM users') > 0) {
            throw new HttpException(422, 'This database already contains an OviLink installation. Restore your .env instead of reinstalling.');
        }

        $env = [
            'APP_URL' => $appUrl,
            'APP_KEY' => bin2hex(random_bytes(32)),
            'APP_DEBUG' => 'false',
            'INSTALLED' => '1',
            'DB_DRIVER' => $db['driver'],
            'DB_DATABASE' => $db['database'],
        ];
        if ($db['driver'] !== 'sqlite') {
            $env += ['DB_HOST' => $db['host'], 'DB_PORT' => (string) $db['port'], 'DB_USERNAME' => (string) $db['username'], 'DB_PASSWORD' => (string) $db['password']];
        }
        $env += ['MAIL_DRIVER' => 'log', 'TRUST_PROXY' => 'false'];

        $now = now();
        $uid = $conn->insert('users', [
            'email' => $d['email'], 'password_hash' => Auth::hashPassword($d['password']), 'name' => $d['name'],
            'role' => 'admin', 'status' => 'active', 'plan' => 'selfhosted', 'email_verified_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $settings = new Settings($conn);
        $settings->set('site_name', $d['site_name']);
        $settings->set('single_user', $d['mode'] === 'single' ? '1' : '0');
        $settings->set('registration', $d['mode'] === 'single' ? 'closed' : 'open');

        $envFile = Env::file();
        try {
            Env::write($envFile, $env);
        } catch (\RuntimeException) {
            $content = '';
            foreach ($env as $k => $val) {
                $content .= "$k=\"" . addcslashes($val, '"\\') . "\"\n";
            }
            return $this->view('install/manual', ['content' => $content, 'path' => $envFile], 'layouts/minimal');
        }

        // Continue as an installed app so the session uses the new key and database.
        $this->app->useDatabase($conn);
        $res = Response::redirect(path('dashboard/new?welcome=1'));
        $this->app->auth()->login($conn->one('SELECT * FROM users WHERE id = ?', [$uid]), $res);
        if (!empty($d['demo'])) {
            \OviLink\Demo::seedFor($this->app, (int) $uid);
            $res = Response::redirect(path('dashboard?welcome=1'));
            $this->app->auth()->login($conn->one('SELECT * FROM users WHERE id = ?', [$uid]), $res);
        }
        return $res;
    }
}

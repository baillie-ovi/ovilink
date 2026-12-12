<?php
declare(strict_types=1);

namespace OviLink;

use OviLink\Controllers as C;
use OviLink\Core\Router;

/** Route table. Options: auth (user|admin), csrf (bool), limit [name, max, seconds], session_only. */
final class Routes
{
    public static function install(Router $r): void
    {
        $r->get('/install', [C\InstallController::class, 'show']);
        $r->post('/install', [C\InstallController::class, 'store'], ['limit' => ['install', 20, 600]]);
    }

    /** Requests arriving on a verified custom domain only see that profile. */
    public static function domain(Router $r): void
    {
        $r->get('/', [C\PublicController::class, 'domainProfile']);
        self::publicShared($r);
    }

    private static function publicShared(Router $r): void
    {
        $r->post('/s/{id:\d+}', [C\PublicController::class, 'subscribe'], ['csrf' => false, 'limit' => ['subscribe', 10, 600]]);
        $r->get('/vcard/{id:\d+}', [C\PublicController::class, 'vcard']);
        $r->post('/api/track', [C\PublicController::class, 'track'], ['csrf' => false, 'limit' => ['track', 120, 60]]);
        $r->get('/media/{file:[a-f0-9]{32}\.(?:webp|jpg|png|gif|mp4|webm|woff2)}', [C\PublicController::class, 'media']);
        $r->get('/report/{slug}', [C\PublicController::class, 'reportForm']);
        $r->post('/report/{slug}', [C\PublicController::class, 'report'], ['csrf' => false, 'limit' => ['report', 5, 3600]]);
        $r->get('/robots.txt', [C\PublicController::class, 'robots']);
        $r->get('/plugins/{plugin:[a-z0-9-]+}/{file:[a-z0-9_.-]+\.(?:css|js)}', [C\PublicController::class, 'pluginAsset']);
    }

    public static function app(Router $r): void
    {
        $u = ['auth' => 'user'];
        $a = ['auth' => 'admin'];

        // Public
        $r->get('/', [C\PublicController::class, 'home']);
        $r->get('/sitemap.xml', [C\PublicController::class, 'sitemap']);
        $r->get('/examples/{theme:[a-z0-9]+}', [C\PublicController::class, 'example']);
        $r->get('/manifest.webmanifest', [C\PublicController::class, 'manifest']);
        $r->get('/sw.js', [C\PublicController::class, 'serviceWorker']);
        $r->get('/health', [C\PublicController::class, 'health']);
        $r->get('/internal/tls-check', [C\PublicController::class, 'tlsCheck']);
        $r->get('/docs/self-hosting', [C\PublicController::class, 'selfHosting']);
        $r->get('/docs/api', [C\ApiController::class, 'docs']);
        $r->get('/api/v1/openapi.json', [C\ApiController::class, 'openapi']);
        self::publicShared($r);

        // Auth
        $r->get('/login', [C\AuthController::class, 'loginForm']);
        $r->post('/login', [C\AuthController::class, 'login'], ['limit' => ['login', 10, 300]]);
        $r->get('/register', [C\AuthController::class, 'registerForm']);
        $r->post('/register', [C\AuthController::class, 'register'], ['limit' => ['register', 5, 3600]]);
        $r->post('/logout', [C\AuthController::class, 'logout']);
        $r->get('/forgot', [C\AuthController::class, 'forgotForm']);
        $r->post('/forgot', [C\AuthController::class, 'forgot'], ['limit' => ['forgot', 5, 3600]]);
        $r->get('/reset/{token:[A-Za-z0-9_-]{20,80}}', [C\AuthController::class, 'resetForm']);
        $r->post('/reset/{token:[A-Za-z0-9_-]{20,80}}', [C\AuthController::class, 'reset'], ['limit' => ['reset', 10, 3600]]);
        $r->get('/verify-email/{token:[A-Za-z0-9_-]{20,80}}', [C\AuthController::class, 'verifyEmail']);

        // Dashboard
        $r->get('/dashboard', [C\DashboardController::class, 'index'], $u);
        $r->get('/dashboard/new', [C\DashboardController::class, 'newProfile'], $u);
        $r->post('/dashboard/new', [C\DashboardController::class, 'createProfile'], $u + ['limit' => ['newprofile', 20, 3600]]);
        $r->post('/dashboard/p/{id:\d+}/duplicate', [C\DashboardController::class, 'duplicateProfile'], $u + ['limit' => ['newprofile', 20, 3600]]);
        $r->post('/dashboard/import', [C\DashboardController::class, 'import'], $u + ['limit' => ['import', 10, 3600]]);
        $r->get('/dashboard/p/{id:\d+}', [C\DashboardController::class, 'builder'], $u);
        $r->get('/dashboard/p/{id:\d+}/paste-links', [C\DashboardController::class, 'pasteLinks'], $u);
        $r->post('/dashboard/p/{id:\d+}/paste-links', [C\DashboardController::class, 'pasteLinks'], $u + ['limit' => ['pasteLinks', 30, 3600]]);
        $r->get('/dashboard/p/{id:\d+}/analytics', [C\DashboardController::class, 'analytics'], $u);
        $r->get('/dashboard/p/{id:\d+}/analytics.csv', [C\DashboardController::class, 'analyticsCsv'], $u);
        $r->get('/dashboard/p/{id:\d+}/audience', [C\DashboardController::class, 'subscribers'], $u);
        $r->get('/dashboard/p/{id:\d+}/audience.csv', [C\DashboardController::class, 'subscribersCsv'], $u);
        $r->post('/dashboard/p/{id:\d+}/audience/{sid:\d+}/delete', [C\DashboardController::class, 'deleteSubscriber'], $u);
        $r->get('/dashboard/p/{id:\d+}/settings', [C\DashboardController::class, 'settings'], $u);
        $r->post('/dashboard/p/{id:\d+}/domains', [C\DashboardController::class, 'addDomain'], $u + ['limit' => ['domain', 20, 3600]]);
        $r->post('/dashboard/p/{id:\d+}/domains/{did:\d+}/verify', [C\DashboardController::class, 'verifyDomain'], $u + ['limit' => ['dnscheck', 30, 600]]);
        $r->post('/dashboard/p/{id:\d+}/domains/{did:\d+}/delete', [C\DashboardController::class, 'deleteDomain'], $u);
        $r->post('/dashboard/p/{id:\d+}/verification', [C\DashboardController::class, 'requestVerification'], $u + ['limit' => ['verifyreq', 5, 86400]]);
        $r->get('/dashboard/p/{id:\d+}/export', [C\DashboardController::class, 'export'], $u);
        $r->post('/dashboard/p/{id:\d+}/delete', [C\DashboardController::class, 'deleteProfile'], $u);
        $r->get('/preview/{id:\d+}', [C\PublicController::class, 'preview'], $u);
        $r->get('/dashboard/account', [C\AccountController::class, 'show'], $u);
        $r->post('/dashboard/account', [C\AccountController::class, 'update'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/password', [C\AccountController::class, 'password'], $u + ['session_only' => true, 'limit' => ['password', 10, 3600]]);
        $r->post('/dashboard/account/tokens', [C\AccountController::class, 'createToken'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/tokens/{tid:\d+}/delete', [C\AccountController::class, 'deleteToken'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/webhooks', [C\AccountController::class, 'createWebhook'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/webhooks/{wid:\d+}/delete', [C\AccountController::class, 'deleteWebhook'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/webhooks/{wid:\d+}/test', [C\AccountController::class, 'testWebhook'], $u + ['session_only' => true, 'limit' => ['hooktest', 10, 600]]);
        $r->post('/dashboard/account/verify-email', [C\AccountController::class, 'sendVerification'], $u + ['limit' => ['verifymail', 3, 3600]]);
        $r->get('/dashboard/account/export', [C\AccountController::class, 'exportData'], $u + ['session_only' => true]);
        $r->post('/dashboard/account/delete', [C\AccountController::class, 'deleteAccount'], $u + ['session_only' => true, 'limit' => ['deleteacct', 5, 3600]]);

        // REST API (session + CSRF, or Bearer token)
        $r->get('/api/v1/me', [C\ApiController::class, 'me'], $u);
        $r->get('/api/v1/block-types', [C\ApiController::class, 'blockTypes'], $u);
        $r->get('/api/v1/themes', [C\ApiController::class, 'themes'], $u);
        $r->get('/api/v1/profiles', [C\ApiController::class, 'profiles'], $u);
        $r->post('/api/v1/profiles', [C\ApiController::class, 'createProfile'], $u + ['limit' => ['newprofile', 20, 3600]]);
        $r->post('/api/v1/profiles/import', [C\ApiController::class, 'import'], $u + ['limit' => ['import', 10, 3600]]);
        $r->get('/api/v1/profiles/{id:\d+}', [C\ApiController::class, 'profile'], $u);
        $r->add(['PATCH', 'POST'], '/api/v1/profiles/{id:\d+}', [C\ApiController::class, 'updateProfile'], $u + ['limit' => ['api-write', 240, 60]]);
        $r->add('DELETE', '/api/v1/profiles/{id:\d+}', [C\ApiController::class, 'deleteProfile'], $u);
        $r->post('/api/v1/profiles/{id:\d+}/duplicate', [C\ApiController::class, 'duplicateProfile'], $u + ['limit' => ['newprofile', 20, 3600]]);
        $r->get('/api/v1/profiles/{id:\d+}/blocks', [C\ApiController::class, 'blocks'], $u);
        $r->post('/api/v1/profiles/{id:\d+}/blocks', [C\ApiController::class, 'addBlock'], $u + ['limit' => ['api-write', 240, 60]]);
        $r->post('/api/v1/profiles/{id:\d+}/blocks/reorder', [C\ApiController::class, 'reorder'], $u + ['limit' => ['api-write', 240, 60]]);
        $r->get('/api/v1/profiles/{id:\d+}/analytics', [C\ApiController::class, 'analytics'], $u);
        $r->get('/api/v1/profiles/{id:\d+}/subscribers', [C\ApiController::class, 'subscribers'], $u);
        $r->get('/api/v1/profiles/{id:\d+}/export', [C\ApiController::class, 'export'], $u);
        $r->add(['PATCH', 'POST'], '/api/v1/blocks/{id:\d+}', [C\ApiController::class, 'updateBlock'], $u + ['limit' => ['api-write', 240, 60]]);
        $r->add('DELETE', '/api/v1/blocks/{id:\d+}', [C\ApiController::class, 'deleteBlock'], $u);
        $r->post('/api/v1/blocks/{id:\d+}/duplicate', [C\ApiController::class, 'duplicateBlock'], $u);
        $r->get('/api/v1/uploads', [C\ApiController::class, 'uploads'], $u);
        $r->post('/api/v1/uploads', [C\ApiController::class, 'upload'], $u + ['limit' => ['upload', 60, 3600]]);
        $r->post('/api/v1/uploads/video', [C\ApiController::class, 'uploadVideo'], $u + ['limit' => ['upload', 60, 3600]]);
        $r->post('/api/v1/uploads/font', [C\ApiController::class, 'uploadFont'], $u + ['limit' => ['upload', 60, 3600]]);
        $r->add('DELETE', '/api/v1/uploads/{id:\d+}', [C\ApiController::class, 'deleteUpload'], $u);

        // Admin
        $r->get('/admin', [C\AdminController::class, 'overview'], $a);
        $r->get('/admin/users', [C\AdminController::class, 'users'], $a);
        $r->post('/admin/users/{id:\d+}', [C\AdminController::class, 'updateUser'], $a + ['session_only' => true]);
        $r->post('/admin/users/{id:\d+}/delete', [C\AdminController::class, 'deleteUser'], $a + ['session_only' => true]);
        $r->get('/admin/profiles', [C\AdminController::class, 'profiles'], $a);
        $r->post('/admin/profiles/{id:\d+}', [C\AdminController::class, 'profileAction'], $a + ['session_only' => true]);
        $r->get('/admin/reports', [C\AdminController::class, 'reports'], $a);
        $r->post('/admin/reports/{id:\d+}', [C\AdminController::class, 'resolveReport'], $a + ['session_only' => true]);
        $r->get('/admin/verification', [C\AdminController::class, 'verification'], $a);
        $r->post('/admin/verification/{id:\d+}', [C\AdminController::class, 'decideVerification'], $a + ['session_only' => true]);
        $r->get('/admin/settings', [C\AdminController::class, 'settings'], $a);
        $r->post('/admin/settings', [C\AdminController::class, 'saveSettings'], $a + ['session_only' => true]);
        $r->get('/admin/audit', [C\AdminController::class, 'audit'], $a);
        $r->post('/admin/backup', [C\AdminController::class, 'backup'], $a + ['session_only' => true, 'limit' => ['backup', 10, 3600]]);

        // Profiles live at the root: keep this last.
        $r->get('/{slug:[A-Za-z0-9_-]{1,64}}', [C\PublicController::class, 'profile']);
    }
}

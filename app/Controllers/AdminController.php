<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Core\Env;
use OviLink\Core\HttpException;
use OviLink\Core\Mailer;
use OviLink\Core\Migrator;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Services\Backup;
use OviLink\Services\Settings;
use OviLink\Services\Themes;

final class AdminController extends Controller
{
    private function counts(): array
    {
        $db = $this->app->db();
        return [
            'users' => (int) $db->value('SELECT COUNT(*) FROM users'),
            'profiles' => (int) $db->value('SELECT COUNT(*) FROM profiles'),
            'blocks' => (int) $db->value('SELECT COUNT(*) FROM blocks'),
            'reports' => (int) $db->value("SELECT COUNT(*) FROM abuse_reports WHERE status = 'open'"),
            'verification' => (int) $db->value("SELECT COUNT(*) FROM verification_requests WHERE status = 'pending'"),
            'domains' => (int) $db->value("SELECT COUNT(*) FROM domains WHERE status = 'verified'"),
        ];
    }

    private function adminView(string $tpl, array $data): Response
    {
        return $this->view($tpl, $data + ['counts' => $this->counts(), 'section' => explode('/', $tpl)[1] ?? 'overview']);
    }

    public function overview(Request $req): Response
    {
        $db = $this->app->db();
        $storage = OVILINK_ROOT . '/storage';
        $since = gmdate('Y-m-d', now() - 6 * 86400);
        $pending = (new Migrator($db))->pending();
        $health = [
            ['Version', OVILINK_VERSION, true],
            ['PHP', PHP_VERSION, PHP_VERSION_ID >= 80200],
            ['Database', $db->driver() . ' ' . $db->serverVersion(), true],
            ['Migrations', $pending ? count($pending) . ' pending — run php bin/ovilink migrate' : 'Up to date', !$pending],
            ['Storage writable', is_writable($storage) ? 'Yes' : 'No', is_writable($storage)],
            ['Uploads', number_short((int) $db->value('SELECT COALESCE(SUM(size),0) FROM uploads') / 1048576) . ' MB in ' . (int) $db->value('SELECT COUNT(*) FROM uploads') . ' files', true],
            ['Free disk', function_exists('disk_free_space') && @disk_free_space($storage) ? round(disk_free_space($storage) / 1073741824, 1) . ' GB' : 'Unknown', !function_exists('disk_free_space') || (@disk_free_space($storage) ?: 2e9) > 1e9],
            ['GD / WebP', extension_loaded('gd') ? (function_exists('imagewebp') ? 'GD with WebP' : 'GD without WebP') : 'Missing', extension_loaded('gd')],
            ['Backups (zip)', extension_loaded('zip') ? 'Available' : 'zip extension missing', extension_loaded('zip')],
            ['Email delivery', Mailer::configured() ? Env::get('MAIL_DRIVER') : 'Log only (storage/logs/mail.log)', Mailer::configured()],
            ['HTTPS', str_starts_with((string) Env::get('APP_URL'), 'https://') ? 'Yes' : 'APP_URL is not https', str_starts_with((string) Env::get('APP_URL'), 'https://')],
            ['Debug mode', Env::bool('APP_DEBUG') ? 'ON — disable in production' : 'Off', !Env::bool('APP_DEBUG')],
            ['Block plugins', count($this->app->blocks()->all()) . ' types' . ($this->app->blocks()->pluginErrors() ? ', errors: ' . implode('; ', array_map(fn ($k, $v) => "$k: $v", array_keys($this->app->blocks()->pluginErrors()), $this->app->blocks()->pluginErrors())) : ''), !$this->app->blocks()->pluginErrors()],
        ];
        return $this->adminView('admin/overview', [
            'health' => $health,
            'views7' => (int) $db->value("SELECT COALESCE(SUM(count),0) FROM stats_daily WHERE block_id = 0 AND metric = 'view' AND day >= ?", [$since]),
            'clicks7' => (int) $db->value("SELECT COALESCE(SUM(count),0) FROM stats_daily WHERE block_id = 0 AND metric = 'click' AND day >= ?", [$since]),
            'newUsers7' => (int) $db->value('SELECT COUNT(*) FROM users WHERE created_at >= ?', [now() - 7 * 86400]),
            'recentUsers' => $db->all('SELECT id, name, email, created_at FROM users ORDER BY id DESC LIMIT 6'),
            'integrations' => $this->app->integrations(),
        ]);
    }

    public function users(Request $req): Response
    {
        $q = trim((string) ($req->query['q'] ?? ''));
        $db = $this->app->db();
        $page = max(1, (int) ($req->query['page'] ?? 1));
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($q)) . '%';
            $where = "(LOWER(email) LIKE ? OR LOWER(name) LIKE ?)";
            $params = [$like, $like];
        }
        $rows = $db->all("SELECT u.*, (SELECT COUNT(*) FROM profiles p WHERE p.user_id = u.id) AS profiles_count FROM users u WHERE $where ORDER BY u.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $params);
        return $this->adminView('admin/users', ['rows' => $rows, 'q' => $q, 'page' => $page, 'plans' => $this->app->entitlements()->plans(), 'me' => $this->user()]);
    }

    public function updateUser(Request $req, string $id): Response
    {
        $me = $this->user();
        $db = $this->app->db();
        $u = $db->one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$u) {
            throw new HttpException(404);
        }
        $changes = [];
        $role = $req->str('role');
        $status = $req->str('status');
        $plan = $req->str('plan');
        if (in_array($role, ['user', 'admin'], true)) {
            $changes['role'] = $role;
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $changes['status'] = $status;
        }
        if ($plan !== '' && isset($this->app->entitlements()->plans()[$plan])) {
            $changes['plan'] = $plan;
        }
        if ((int) $u['id'] === (int) $me['id'] && (($changes['role'] ?? 'admin') !== 'admin' || ($changes['status'] ?? 'active') !== 'active')) {
            throw new HttpException(422, 'You can’t demote or suspend yourself.');
        }
        if ($changes) {
            $changes['updated_at'] = now();
            $db->update('users', $changes, 'id = ?', [$u['id']]);
            if (($changes['status'] ?? '') === 'suspended') {
                $db->delete('sessions', 'user_id = ?', [$u['id']]);
                $db->delete('api_tokens', 'user_id = ?', [$u['id']]);
            }
            $this->app->audit()->log((int) $me['id'], 'user.updated', 'user:' . $u['id'], $changes);
        }
        $this->app->flash('ok', 'User updated.');
        return $this->back('/admin/users');
    }

    public function deleteUser(Request $req, string $id): Response
    {
        $me = $this->user();
        if ((int) $id === (int) $me['id']) {
            throw new HttpException(422, 'Delete your own account from Account settings.');
        }
        $u = $this->app->db()->one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$u) {
            throw new HttpException(404);
        }
        foreach ($this->app->uploads()->forUser((int) $u['id']) as $f) {
            $this->app->uploads()->delete((int) $u['id'], (int) $f['id']);
        }
        $this->app->db()->delete('users', 'id = ?', [$u['id']]);
        $this->app->audit()->log((int) $me['id'], 'user.deleted', 'user:' . $u['id'], ['email' => $u['email']]);
        $this->app->flash('ok', 'User and all of their profiles were deleted.');
        return $this->redirect('admin/users');
    }

    public function profiles(Request $req): Response
    {
        $q = trim((string) ($req->query['q'] ?? ''));
        $params = [];
        $where = '1=1';
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($q)) . '%';
            $where = '(LOWER(p.slug) LIKE ? OR LOWER(p.title) LIKE ? OR LOWER(u.email) LIKE ?)';
            $params = [$like, $like, $like];
        }
        $rows = $this->app->db()->all("SELECT p.*, u.email, u.name AS owner_name, (SELECT COUNT(*) FROM abuse_reports r WHERE r.profile_id = p.id AND r.status = 'open') AS open_reports FROM profiles p JOIN users u ON u.id = p.user_id WHERE $where ORDER BY p.id DESC LIMIT 100", $params);
        return $this->adminView('admin/profiles', ['rows' => $rows, 'q' => $q]);
    }

    public function profileAction(Request $req, string $id): Response
    {
        $me = $this->user();
        $p = $this->app->profiles()->find((int) $id);
        if (!$p) {
            throw new HttpException(404);
        }
        $action = $req->str('action');
        $db = $this->app->db();
        switch ($action) {
            case 'unpublish':
            case 'publish':
                $db->update('profiles', ['is_published' => $action === 'publish', 'updated_at' => now()], 'id = ?', [$p['id']]);
                break;
            case 'verify':
                $db->update('profiles', ['verified_at' => now(), 'verified_kind' => 'manual'], 'id = ?', [$p['id']]);
                break;
            case 'unverify':
                $this->app->verification()->revoke((int) $p['id']);
                break;
            case 'delete':
                $this->app->profiles()->delete($p);
                break;
            default:
                throw new HttpException(422, 'Unknown action');
        }
        $this->app->audit()->log((int) $me['id'], 'profile.' . $action, 'profile:' . $p['id'], ['slug' => $p['slug']]);
        $this->app->flash('ok', 'Done: ' . $action . ' /' . $p['slug']);
        return $this->back('/admin/profiles');
    }

    public function reports(Request $req): Response
    {
        $status = in_array($req->query['status'] ?? 'open', ['open', 'actioned', 'dismissed'], true) ? (string) ($req->query['status'] ?? 'open') : 'open';
        $rows = $this->app->db()->all('SELECT r.*, p.slug, p.title, p.is_published FROM abuse_reports r JOIN profiles p ON p.id = r.profile_id WHERE r.status = ? ORDER BY r.id DESC LIMIT 200', [$status]);
        return $this->adminView('admin/reports', ['rows' => $rows, 'status' => $status, 'reasons' => PublicController::REPORT_REASONS]);
    }

    public function resolveReport(Request $req, string $id): Response
    {
        $me = $this->user();
        $db = $this->app->db();
        $r = $db->one('SELECT * FROM abuse_reports WHERE id = ?', [(int) $id]);
        if (!$r) {
            throw new HttpException(404);
        }
        $action = $req->str('action');
        if (!in_array($action, ['dismiss', 'unpublish', 'suspend'], true)) {
            throw new HttpException(422, 'Unknown action');
        }
        $db->transaction(function () use ($db, $r, $action, $me, $req) {
            $db->update('abuse_reports', ['status' => $action === 'dismiss' ? 'dismissed' : 'actioned', 'resolution' => mb_substr($req->str('note'), 0, 1000) ?: $action, 'resolved_by' => $me['id'], 'resolved_at' => now()], 'id = ?', [$r['id']]);
            if ($action === 'unpublish' || $action === 'suspend') {
                $db->update('profiles', ['is_published' => false, 'verified_at' => null, 'verified_kind' => null], 'id = ?', [$r['profile_id']]);
            }
            if ($action === 'suspend') {
                $owner = $db->value('SELECT user_id FROM profiles WHERE id = ?', [$r['profile_id']]);
                if ((int) $owner !== (int) $me['id']) {
                    $db->update('users', ['status' => 'suspended'], 'id = ?', [$owner]);
                    $db->delete('sessions', 'user_id = ?', [$owner]);
                }
            }
        });
        $this->app->audit()->log((int) $me['id'], 'report.' . $action, 'report:' . $r['id']);
        $this->app->flash('ok', 'Report resolved.');
        return $this->redirect('admin/reports');
    }

    public function verification(Request $req): Response
    {
        $rows = $this->app->db()->all("SELECT v.*, p.slug, p.title, p.avatar, u.email, u.created_at AS user_created FROM verification_requests v JOIN profiles p ON p.id = v.profile_id JOIN users u ON u.id = p.user_id WHERE v.status = 'pending' ORDER BY v.id ASC");
        $recent = $this->app->db()->all("SELECT v.*, p.slug FROM verification_requests v JOIN profiles p ON p.id = v.profile_id WHERE v.status <> 'pending' ORDER BY v.decided_at DESC LIMIT 20");
        return $this->adminView('admin/verification', ['rows' => $rows, 'recent' => $recent]);
    }

    public function decideVerification(Request $req, string $id): Response
    {
        $me = $this->user();
        $approve = $req->str('decision') === 'approve';
        $this->app->verification()->decide((int) $id, $approve, $me, $req->str('note'));
        $this->app->audit()->log((int) $me['id'], $approve ? 'verification.approved' : 'verification.rejected', 'request:' . (int) $id);
        $this->app->flash('ok', $approve ? 'Profile verified.' : 'Request rejected.');
        return $this->redirect('admin/verification');
    }

    public function settings(Request $req): Response
    {
        return $this->adminView('admin/settings', ['s' => $this->app->settings()->all(), 'themes' => Themes::all(), 'plans' => $this->app->entitlements()->plans()]);
    }

    public function saveSettings(Request $req): Response
    {
        $me = $this->user();
        $s = $this->app->settings();
        $in = $req->all();
        $set = function (string $k, ?string $v) use ($s) {
            if ($v !== null) {
                $s->set($k, $v);
            }
        };
        $set('site_name', isset($in['site_name']) ? mb_substr(trim((string) $in['site_name']), 0, 60) ?: 'OviLink' : null);
        $set('homepage_tagline', isset($in['homepage_tagline']) ? mb_substr(trim((string) $in['homepage_tagline']), 0, 140) : null);
        $set('registration', in_array($in['registration'] ?? '', ['open', 'closed'], true) ? $in['registration'] : null);
        $set('single_user', !empty($in['single_user']) ? '1' : '0');
        $set('entitlements_enabled', !empty($in['entitlements_enabled']) ? '1' : '0');
        $set('default_theme', isset($in['default_theme']) && Themes::exists((string) $in['default_theme']) ? (string) $in['default_theme'] : null);
        foreach (['analytics_retention_days' => [0, 3650], 'verification_min_account_days' => [0, 365], 'verification_min_links' => [0, 50]] as $k => [$min, $max]) {
            if (isset($in[$k]) && is_numeric($in[$k])) {
                $set($k, (string) max($min, min($max, (int) $in[$k])));
            }
        }
        if (isset($in['country_header'])) {
            $h = trim((string) $in['country_header']);
            $set('country_header', preg_match('/^[A-Za-z0-9-]{0,40}$/', $h) ? $h : '');
        }
        if (isset($in['reserved_slugs'])) {
            $slugs = array_filter(array_map(fn ($x) => strtolower(trim($x)), explode(',', (string) $in['reserved_slugs'])), fn ($x) => preg_match('/^[a-z0-9_-]{1,64}$/', $x));
            $set('reserved_slugs', implode(',', array_unique($slugs)));
        }
        if (isset($in['abuse_contact'])) {
            $c = trim((string) $in['abuse_contact']);
            $set('abuse_contact', $c === '' || filter_var($c, FILTER_VALIDATE_EMAIL) ? $c : null);
        }
        $this->app->audit()->log((int) $me['id'], 'settings.updated');
        $this->app->flash('ok', 'Settings saved.');
        return $this->redirect('admin/settings');
    }

    public function audit(Request $req): Response
    {
        $rows = $this->app->db()->all('SELECT a.*, u.email FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 200');
        return $this->adminView('admin/audit', ['rows' => $rows]);
    }

    public function backup(Request $req): Response
    {
        $me = $this->user();
        $tmp = tempnam(sys_get_temp_dir(), 'ovlbak');
        try {
            (new Backup($this->app->db(), $this->app->uploads()->dir()))->create($tmp);
            $body = (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
        $this->app->audit()->log((int) $me['id'], 'backup.downloaded');
        return Response::download($body, 'ovilink-backup-' . gmdate('Ymd-His') . '.zip', 'application/zip');
    }
}

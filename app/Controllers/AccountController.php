<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\App;
use OviLink\Core\Auth;
use OviLink\Core\HttpException;
use OviLink\Core\Mailer;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\SafeHttp;
use OviLink\Core\UrlGuard;
use OviLink\Core\Validator;
use OviLink\Services\Hooks;

final class AccountController extends Controller
{
    public function show(Request $req): Response
    {
        return $this->view('dashboard/account', $this->viewData($this->user()) + ['newToken' => null]);
    }

    public function update(Request $req): Response
    {
        $u = $this->user();
        $d = Validator::make($req->all(), ['name' => 'required|string|max:120', 'email' => 'required|email'])->validated();
        $changes = ['name' => $d['name'], 'updated_at' => now()];
        if ($d['email'] !== $u['email']) {
            if (!Auth::verifyPassword($req->str('current_password'), $u['password_hash'])) {
                throw new HttpException(422, '', ['current_password' => 'Enter your current password to change your email.']);
            }
            if ($this->app->db()->value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$d['email'], $u['id']])) {
                throw new HttpException(422, '', ['email' => 'That email is already in use.']);
            }
            $changes['email'] = $d['email'];
            $changes['email_verified_at'] = null;
        }
        $this->app->db()->update('users', $changes, 'id = ?', [$u['id']]);
        $this->app->flash('ok', 'Account updated.');
        return $this->redirect('dashboard/account');
    }

    public function password(Request $req): Response
    {
        $u = $this->user();
        if (!Auth::verifyPassword($req->str('current_password'), $u['password_hash'])) {
            throw new HttpException(422, '', ['current_password' => 'Your current password is incorrect.']);
        }
        $d = Validator::make($req->all(), ['password' => 'required|password'])->validated();
        $this->app->db()->update('users', ['password_hash' => Auth::hashPassword($d['password']), 'updated_at' => now()], 'id = ?', [$u['id']]);
        $this->app->auth()->revokeOthers((int) $u['id']);
        $this->app->flash('ok', 'Password changed. Other devices have been signed out.');
        return $this->redirect('dashboard/account');
    }

    public function createToken(Request $req): Response
    {
        $u = $this->user();
        if (!$this->app->entitlements()->allows($u, 'api')) {
            throw new HttpException(403, 'API access is not included in your plan.');
        }
        $name = mb_substr($req->str('name') ?: 'API token', 0, 80);
        if ((int) $this->app->db()->value('SELECT COUNT(*) FROM api_tokens WHERE user_id = ?', [$u['id']]) >= 25) {
            throw new HttpException(422, 'You can have up to 25 tokens. Revoke one first.');
        }
        $token = 'ovl_' . random_token(30);
        $this->app->db()->insert('api_tokens', ['user_id' => $u['id'], 'name' => $name, 'token_hash' => hash('sha256', $token), 'prefix' => substr($token, 0, 10), 'created_at' => now()]);
        $this->app->audit()->log((int) $u['id'], 'token.created', $name);
        // Re-render with the token visible exactly once.
        return $this->view('dashboard/account', array_merge($this->viewData($u), ['newToken' => $token]));
    }

    private function viewData(array $u): array
    {
        $db = $this->app->db();
        return [
            'user' => $u,
            'tokens' => $db->all('SELECT * FROM api_tokens WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
            'webhooks' => $db->all('SELECT * FROM webhooks WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
            'sessions' => (int) $db->value('SELECT COUNT(*) FROM sessions WHERE user_id = ? AND expires_at > ?', [$u['id'], now()]),
            'plan' => $this->app->entitlements()->plan($u),
            'entitlementsOn' => $this->app->entitlements()->enabled(),
            'mailConfigured' => Mailer::configured(),
            'usedBytes' => $this->app->uploads()->usedBytes((int) $u['id']),
            'integrations' => $this->app->integrations(),
        ];
    }

    public function deleteToken(Request $req, string $tid): Response
    {
        $u = $this->user();
        $this->app->db()->delete('api_tokens', 'id = ? AND user_id = ?', [(int) $tid, $u['id']]);
        $this->app->flash('ok', 'Token revoked.');
        return $this->redirect('dashboard/account#api');
    }

    public function createWebhook(Request $req): Response
    {
        $u = $this->user();
        if (!$this->app->entitlements()->allows($u, 'webhooks')) {
            throw new HttpException(403, 'Webhooks are not included in your plan.');
        }
        $url = UrlGuard::cleanLink($req->str('url'));
        if ($url === null || !preg_match('#^https?://#', $url)) {
            throw new HttpException(422, '', ['url' => 'Enter a full http(s) URL.']);
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        foreach (SafeHttp::resolve($host) ?: ['0.0.0.0'] as $ip) {
            if (!\OviLink\Core\Env::bool('OUTBOUND_ALLOW_PRIVATE') && !UrlGuard::isPublicIp($ip)) {
                throw new HttpException(422, '', ['url' => 'Webhook URLs must resolve to a public internet address.']);
            }
        }
        $events = array_values(array_intersect((array) ($req->input('events') ?? []), Hooks::EVENTS));
        if (!$events) {
            throw new HttpException(422, '', ['events' => 'Choose at least one event.']);
        }
        if ((int) $this->app->db()->value('SELECT COUNT(*) FROM webhooks WHERE user_id = ?', [$u['id']]) >= 10) {
            throw new HttpException(422, 'You can have up to 10 webhooks.');
        }
        $this->app->db()->insert('webhooks', ['user_id' => $u['id'], 'url' => $url, 'secret' => bin2hex(random_bytes(24)), 'events' => implode(',', $events), 'is_active' => true, 'created_at' => now()]);
        $this->app->flash('ok', 'Webhook added. Its signing secret is shown below.');
        return $this->redirect('dashboard/account#webhooks');
    }

    public function deleteWebhook(Request $req, string $wid): Response
    {
        $this->app->db()->delete('webhooks', 'id = ? AND user_id = ?', [(int) $wid, $this->user()['id']]);
        $this->app->flash('ok', 'Webhook removed.');
        return $this->redirect('dashboard/account#webhooks');
    }

    public function testWebhook(Request $req, string $wid): Response
    {
        $u = $this->user();
        $h = $this->app->db()->one('SELECT * FROM webhooks WHERE id = ? AND user_id = ?', [(int) $wid, $u['id']]);
        if (!$h) {
            throw new HttpException(404);
        }
        $r = $this->app->hooks()->deliver($h, 'ping', ['message' => 'Hello from OviLink']);
        $this->app->flash($r['ok'] ? 'ok' : 'error', $r['ok'] ? "Delivered (HTTP {$r['status']})." : 'Delivery failed: ' . ($r['error'] ?? 'HTTP ' . $r['status']));
        return $this->redirect('dashboard/account#webhooks');
    }

    public static function sendVerificationEmail(App $app, array $user): void
    {
        $token = random_token(32);
        $app->db()->delete('password_resets', 'user_id = ? AND purpose = ?', [$user['id'], 'verify']);
        $app->db()->insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'purpose' => 'verify', 'expires_at' => now() + 86400 * 2, 'created_at' => now()]);
        Mailer::send($user['email'], 'Confirm your email for ' . $app->settings()->get('site_name'), "Hi {$user['name']},\n\nConfirm your email address:\n\n" . url('verify-email/' . $token) . "\n\nThis link works for 48 hours.\n");
    }

    public function sendVerification(Request $req): Response
    {
        self::sendVerificationEmail($this->app, $this->user());
        $this->app->flash('ok', 'Confirmation email sent.');
        return $this->redirect('dashboard/account');
    }

    /** GDPR-style export of everything we store about the account. */
    public function exportData(Request $req): Response
    {
        $u = $this->user();
        $db = $this->app->db();
        $profiles = [];
        foreach ($this->app->profiles()->forUser((int) $u['id']) as $p) {
            $profiles[] = $this->app->transfer()->export($p, false) + ['subscribers' => $db->all('SELECT email, name, created_at FROM subscribers WHERE profile_id = ?', [$p['id']])];
        }
        $data = [
            'account' => array_diff_key($u, ['password_hash' => 1]),
            'profiles' => $profiles,
            'api_tokens' => $db->all('SELECT name, prefix, created_at, last_used_at FROM api_tokens WHERE user_id = ?', [$u['id']]),
            'webhooks' => $db->all('SELECT url, events, created_at FROM webhooks WHERE user_id = ?', [$u['id']]),
            'uploads' => $db->all('SELECT filename, size, created_at FROM uploads WHERE user_id = ?', [$u['id']]),
        ];
        return Response::download((string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'ovilink-account-export.json', 'application/json');
    }

    public function deleteAccount(Request $req): Response
    {
        $u = $this->user();
        if (!Auth::verifyPassword($req->str('current_password'), $u['password_hash'])) {
            throw new HttpException(422, '', ['current_password' => 'Your password is incorrect.']);
        }
        if ($u['role'] === 'admin' && (int) $this->app->db()->value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'") <= 1) {
            throw new HttpException(422, 'You are the only administrator. Promote someone else first.');
        }
        foreach ($this->app->uploads()->forUser((int) $u['id']) as $f) {
            $this->app->uploads()->delete((int) $u['id'], (int) $f['id']);
        }
        $this->app->db()->delete('users', 'id = ?', [$u['id']]);
        $res = $this->redirect('/');
        $this->app->auth()->logout($res);
        return $res;
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Core\Auth;
use OviLink\Core\HttpException;
use OviLink\Core\Mailer;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\Validator;

final class AuthController extends Controller
{
    public function loginForm(Request $req): Response
    {
        if ($this->app->auth()->check()) {
            return $this->redirect('dashboard');
        }
        return $this->view('auth/login', ['next' => $req->str('next'), 'canRegister' => $this->registrationOpen()], 'layouts/auth');
    }

    public function login(Request $req): Response
    {
        $email = strtolower($req->str('email'));
        $limiter = $this->app->limiter();
        // Per-account lockout in addition to the per-IP route limit.
        $acctBucket = $limiter->bucket('login-acct', $email);
        if ($limiter->tooMany($acctBucket, 8, 900)) {
            throw new HttpException(429, 'Too many failed attempts for this account. Wait 15 minutes or reset your password.');
        }
        $user = $this->app->db()->one('SELECT * FROM users WHERE email = ?', [$email]);
        // Always run a hash check so response time doesn't reveal which emails exist.
        $hash = $user['password_hash'] ?? (defined('PASSWORD_ARGON2ID') ? '$argon2id$v=19$m=65536,t=4,p=1$ZkIxWWw3Z0NCM2pUSTZ0eg$bP8+r7MiLclVlm5cWwf1YDZTaxkl80zVL2svQHgwbwg' : '$2y$10$NcBqNEho0wJdNB.kYpuc7OG2d/Jds8PKrwLgkXp075fBWu8qjAd82');
        $ok = Auth::verifyPassword($req->str('password'), $hash) && $user !== null;
        if (!$ok) {
            $limiter->hit($acctBucket, 8, 900);
            $this->app->flash('error', 'That email and password don’t match.');
            return Response::redirect(path('login') . ($req->str('next') ? '?next=' . rawurlencode($req->str('next')) : ''));
        }
        if ($user['status'] !== 'active') {
            $this->app->flash('error', 'This account is suspended. Contact the site administrator.');
            return $this->redirect('login');
        }
        if (password_needs_rehash($user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            $this->app->db()->update('users', ['password_hash' => Auth::hashPassword($req->str('password'))], 'id = ?', [$user['id']]);
        }
        $limiter->clear($acctBucket);
        $res = Response::redirect($this->safeNext($req->str('next') ?: null));
        $this->app->auth()->login($user, $res);
        return $res;
    }

    private function registrationOpen(): bool
    {
        $s = $this->app->settings();
        return $s->get('registration') === 'open' && !$s->bool('single_user');
    }

    public function registerForm(Request $req): Response
    {
        if (!$this->registrationOpen()) {
            return $this->view('auth/closed', [], 'layouts/auth', 403);
        }
        return $this->view('auth/register', [], 'layouts/auth');
    }

    public function register(Request $req): Response
    {
        if (!$this->registrationOpen()) {
            throw new HttpException(403, 'Registration is closed on this site.');
        }
        if ($req->str('website') !== '') { // honeypot
            throw new HttpException(422, 'Registration failed.');
        }
        $d = Validator::make($req->all(), [
            'name' => 'required|string|max:120',
            'email' => 'required|email',
            'password' => 'required|password',
            'slug' => 'required|slug',
        ])->validated();
        $db = $this->app->db();
        if ($db->value('SELECT 1 FROM users WHERE email = ?', [$d['email']])) {
            throw new HttpException(422, '', ['email' => 'An account with that email already exists. Try signing in.']);
        }
        if (!$this->app->profiles()->slugAvailable($d['slug'])) {
            throw new HttpException(422, '', ['slug' => 'That URL is taken or reserved. Try another.']);
        }
        $user = $db->transaction(function () use ($db, $d) {
            $now = now();
            $first = (int) $db->value('SELECT COUNT(*) FROM users') === 0;
            $id = $db->insert('users', [
                'email' => $d['email'], 'password_hash' => Auth::hashPassword($d['password']), 'name' => $d['name'],
                'role' => $first ? 'admin' : 'user', 'status' => 'active', 'plan' => $first ? 'selfhosted' : (string) ($this->app->entitlements()->enabled() ? 'free' : 'selfhosted'),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $user = $db->one('SELECT * FROM users WHERE id = ?', [$id]);
            $this->app->profiles()->create($user, ['slug' => $d['slug'], 'title' => $d['name'], 'bio' => '']);
            return $user;
        });
        if (Mailer::configured()) {
            AccountController::sendVerificationEmail($this->app, $user);
        }
        $p = $this->app->profiles()->forUser((int) $user['id'])[0];
        $res = Response::redirect(path('dashboard/p/' . $p['id'] . '?welcome=1'));
        $this->app->auth()->login($user, $res);
        return $res;
    }

    public function logout(Request $req): Response
    {
        $res = $this->redirect('login');
        $this->app->auth()->logout($res);
        return $res;
    }

    public function forgotForm(Request $req): Response
    {
        return $this->view('auth/forgot', ['mailConfigured' => Mailer::configured()], 'layouts/auth');
    }

    public function forgot(Request $req): Response
    {
        $email = strtolower($req->str('email'));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->app->db()->one('SELECT * FROM users WHERE email = ? AND status = ?', [$email, 'active']) : null;
        if ($user) {
            $token = random_token(32);
            $this->app->db()->delete('password_resets', 'user_id = ? AND purpose = ?', [$user['id'], 'reset']);
            $this->app->db()->insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'purpose' => 'reset', 'expires_at' => now() + 3600, 'created_at' => now()]);
            Mailer::send($user['email'], 'Reset your ' . $this->app->settings()->get('site_name') . ' password',
                "Hi {$user['name']},\n\nUse this link within the next hour to choose a new password:\n\n" . url('reset/' . $token) . "\n\nIf you didn't ask for this, you can ignore this email.\n");
        }
        // Same response either way: don't reveal which emails have accounts.
        $this->app->flash('ok', 'If that email has an account, a reset link is on its way.');
        return $this->redirect('forgot');
    }

    private function resetRow(string $token, string $purpose): ?array
    {
        return $this->app->db()->one('SELECT * FROM password_resets WHERE token_hash = ? AND purpose = ? AND expires_at > ?', [hash('sha256', $token), $purpose, now()]);
    }

    public function resetForm(Request $req, string $token): Response
    {
        if (!$this->resetRow($token, 'reset')) {
            return $this->view('auth/expired', [], 'layouts/auth', 410);
        }
        return $this->view('auth/reset', ['token' => $token], 'layouts/auth');
    }

    public function reset(Request $req, string $token): Response
    {
        $row = $this->resetRow($token, 'reset');
        if (!$row) {
            return $this->view('auth/expired', [], 'layouts/auth', 410);
        }
        $d = Validator::make($req->all(), ['password' => 'required|password'])->validated();
        $db = $this->app->db();
        $db->update('users', ['password_hash' => Auth::hashPassword($d['password']), 'updated_at' => now()], 'id = ?', [$row['user_id']]);
        $db->delete('password_resets', 'user_id = ?', [$row['user_id']]);
        $db->delete('sessions', 'user_id = ?', [$row['user_id']]);
        $this->app->flash('ok', 'Password updated. Sign in with your new password.');
        return $this->redirect('login');
    }

    public function verifyEmail(Request $req, string $token): Response
    {
        $row = $this->resetRow($token, 'verify');
        if (!$row) {
            return $this->view('auth/expired', [], 'layouts/auth', 410);
        }
        $this->app->db()->update('users', ['email_verified_at' => now()], 'id = ?', [$row['user_id']]);
        $this->app->db()->delete('password_resets', 'id = ?', [$row['id']]);
        $this->app->flash('ok', 'Email confirmed. Thank you!');
        return $this->redirect($this->app->auth()->check() ? 'dashboard/account' : 'login');
    }
}

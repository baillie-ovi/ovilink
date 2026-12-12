<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * CSRF protection.
 *  - Signed-in users: token = HMAC(app key, session csrf secret).
 *  - Guests (login/register forms): double-submit cookie, HMAC-bound.
 * Unsafe requests must also carry a same-origin Origin/Referer when the
 * browser sends one.
 */
final class Csrf
{
    public const GUEST_COOKIE = 'ovl_csrf';
    private ?string $guestSeed = null;

    public function __construct(private Auth $auth, private Request $req, private string $key)
    {
    }

    public function token(): string
    {
        $s = $this->auth->session();
        if ($s) {
            return hash_hmac('sha256', 'csrf|' . $s['csrf_secret'], $this->key);
        }
        return hash_hmac('sha256', 'guest|' . $this->guestSeed(), $this->key);
    }

    private function guestSeed(): string
    {
        if ($this->guestSeed === null) {
            $c = $this->req->cookie(self::GUEST_COOKIE);
            $this->guestSeed = ($c && preg_match('/^[A-Za-z0-9_-]{32,64}$/', $c)) ? $c : random_token(24);
        }
        return $this->guestSeed;
    }

    /** Ensure the guest seed cookie is set when we issued a guest token. */
    public function attach(Response $res): void
    {
        if ($this->guestSeed !== null && $this->req->cookie(self::GUEST_COOKIE) !== $this->guestSeed) {
            $res->cookie(self::GUEST_COOKIE, $this->guestSeed, [
                'expires' => 0, 'path' => base_path() ?: '/', 'secure' => $this->req->isSecure(), 'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
    }

    public function validate(): bool
    {
        $sent = (string) ($this->req->header('x-csrf-token') ?? $this->req->input('_token', ''));
        if ($sent === '' || !hash_equals($this->token(), $sent)) {
            return false;
        }
        return $this->sameOrigin();
    }

    public function sameOrigin(): bool
    {
        $origin = $this->req->header('origin') ?? $this->req->header('referer');
        if ($origin === null || $origin === '' || $origin === 'null') {
            return $origin !== 'null';
        }
        $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
        return $host === $this->req->host();
    }

    /** Stateless, cookie-free token for public forms on profiles (signup/report). */
    public function formToken(string $scope): string
    {
        $bucket = intdiv(now(), 3600);
        return hash_hmac('sha256', "form|$scope|$bucket", $this->key);
    }

    public function validateFormToken(string $scope, string $token): bool
    {
        $bucket = intdiv(now(), 3600);
        foreach ([$bucket, $bucket - 1, $bucket - 2] as $b) {
            if (hash_equals(hash_hmac('sha256', "form|$scope|$b", $this->key), $token)) {
                return true;
            }
        }
        return false;
    }
}

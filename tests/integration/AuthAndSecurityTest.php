<?php
declare(strict_types=1);

test('Registration creates an account, a profile and a session', function () {
    $t = new TestApp();
    $res = $t->post('/register', ['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'password' => 'analytical-engine', 'slug' => 'ada']);
    T::status(303, $res);
    T::contains('/dashboard/p/', $res->headers['location']);
    $u = $t->db->one('SELECT * FROM users WHERE email = ?', ['ada@example.com']);
    T::same('admin', $u['role'], 'first user becomes admin');
    T::true(str_starts_with($u['password_hash'], '$argon2id$') || str_starts_with($u['password_hash'], '$2y$'), 'password hashed');
    T::same(1, (int) $t->db->value('SELECT COUNT(*) FROM profiles WHERE slug = ?', ['ada']));
    T::status(200, $t->request('GET', '/dashboard'));
    T::status(200, $t->request('GET', '/ada'));
    // Second user is a normal user; reserved and taken slugs are refused.
    $t->cookies = [];
    T::status(303, $t->post('/register', ['name' => 'B', 'email' => 'b@example.com', 'password' => 'another-password', 'slug' => 'admin']));
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM users WHERE email = ?', ['b@example.com']), 'reserved slug refused');
    T::status(303, $t->post('/register', ['name' => 'B', 'email' => 'b@example.com', 'password' => 'another-password', 'slug' => 'ada']));
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM users WHERE email = ?', ['b@example.com']), 'taken slug refused');
});

test('Login, logout and wrong passwords', function () {
    $t = new TestApp();
    $t->createUser('sam@example.com');
    $res = $t->login('sam@example.com', 'wrong password!!');
    T::contains('/login', $res->headers['location']);
    T::status(303, $t->request('GET', '/dashboard'), 'still a guest');
    $res = $t->login('sam@example.com');
    T::same('/dashboard', $res->headers['location']);
    T::status(303, $t->request('GET', '/dashboard'), 'no profiles → redirect to new');
    T::status(200, $t->request('GET', '/dashboard/new'));
    T::status(303, $t->post('/logout'));
    T::status(303, $t->request('GET', '/dashboard/new'));
});

test('CSRF: missing token, wrong token and cross-origin posts are rejected', function () {
    $t = new TestApp();
    $t->createUser('c@example.com');
    $t->login('c@example.com');
    T::status(419, $t->request('POST', '/dashboard/new', ['title' => 'X', 'slug' => 'xx']));
    T::status(419, $t->request('POST', '/dashboard/new', ['title' => 'X', 'slug' => 'xx', '_token' => str_repeat('0', 64)]));
    T::status(419, $t->request('POST', '/dashboard/new', ['title' => 'X', 'slug' => 'xx', '_token' => $t->token()], ['Origin' => 'https://evil.example']));
    T::status(303, $t->post('/dashboard/new', ['title' => 'X', 'slug' => 'xx']));
    // JSON API from a session also needs the header token.
    $res = $t->request('POST', '/api/v1/profiles', ['title' => 'Y', 'slug' => 'yy'], [], true);
    T::status(419, $res);
});

test('Login is rate limited per IP and per account', function () {
    $t = new TestApp();
    $t->createUser('r@example.com');
    for ($i = 0; $i < 8; $i++) {
        $t->post('/login', ['email' => 'r@example.com', 'password' => 'nope nope nope'], ['ip' => '198.51.100.' . $i]);
    }
    $res = $t->post('/login', ['email' => 'r@example.com', 'password' => 'correct horse battery'], ['ip' => '198.51.100.99']);
    T::status(429, $res, 'account locked after repeated failures');
    for ($i = 0; $i < 11; $i++) {
        $res = $t->post('/login', ['email' => "x$i@example.com", 'password' => 'whatever-123'], ['ip' => '192.0.2.50']);
    }
    T::status(429, $res, 'IP limited');
});

test('Open redirects via ?next= are blocked', function () {
    $t = new TestApp();
    $t->createUser('o@example.com');
    $t->cookies = [];
    $res = $t->post('/login', ['email' => 'o@example.com', 'password' => 'correct horse battery', 'next' => '//evil.example/x']);
    T::same('/dashboard', $res->headers['location']);
    $t->cookies = [];
    $res = $t->post('/login', ['email' => 'o@example.com', 'password' => 'correct horse battery', 'next' => '/dashboard/account']);
    T::same('/dashboard/account', $res->headers['location']);
});

test('Security headers are sent on every page', function () {
    $t = new TestApp();
    $res = $t->request('GET', '/login');
    T::contains("frame-ancestors 'none'", $res->headers['content-security-policy']);
    T::contains("script-src 'self' 'nonce-", $res->headers['content-security-policy']);
    T::same('nosniff', $res->headers['x-content-type-options']);
    T::same('DENY', $res->headers['x-frame-options']);
    T::contains('max-age', $res->headers['strict-transport-security']);
    $cookie = null;
    $t->createUser('h@example.com');
    $res = $t->login('h@example.com');
    foreach ($res->cookies as [$n, $v, $o]) {
        if ($n === 'ovl_sid') {
            $cookie = $o;
        }
    }
    T::true($cookie['httponly'] && $cookie['secure'] && $cookie['samesite'] === 'Lax', 'session cookie flags');
});

test('Password reset flow uses single-use, hashed, expiring tokens', function () {
    $t = new TestApp();
    $t->createUser('p@example.com');
    T::status(303, $t->post('/forgot', ['email' => 'p@example.com']));
    T::status(303, $t->post('/forgot', ['email' => 'nobody@example.com']), 'same response for unknown emails');
    $mail = end(\OviLink\Core\Mailer::$sent);
    preg_match('#/reset/([A-Za-z0-9_-]+)#', $mail['text'], $m);
    T::true(isset($m[1]));
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM password_resets WHERE token_hash = ?', [$m[1]]), 'token stored hashed');
    T::status(303, $t->post('/reset/' . $m[1], ['password' => 'a-brand-new-password']));
    T::status(410, $t->request('GET', '/reset/' . $m[1]), 'single use');
    T::contains('/dashboard', $t->login('p@example.com', 'a-brand-new-password')->headers['location']);
});

test('API tokens authenticate without cookies and cannot manage the account', function () {
    $t = new TestApp();
    $u = $t->createUser('api@example.com');
    $t->login('api@example.com');
    $res = $t->post('/dashboard/account/tokens', ['name' => 'Script']);
    T::status(200, $res);
    preg_match('/(ovl_[A-Za-z0-9_-]+)/', $res->body, $m);
    $token = $m[1];
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM api_tokens WHERE token_hash = ?', [$token]), 'stored hashed');
    $t->cookies = [];
    [$s, $body] = $t->api('GET', '/me', [], $token);
    T::same(200, $s);
    T::same('api@example.com', $body['data']['email']);
    [$s] = $t->api('GET', '/me', [], 'ovl_' . str_repeat('x', 40));
    T::same(401, $s, 'bad token');
    $res = $t->request('POST', '/dashboard/account/password', ['current_password' => 'correct horse battery', 'password' => 'hijacked-password'], ['Authorization' => 'Bearer ' . $token]);
    T::status(403, $res, 'tokens cannot change passwords');
    // Suspension revokes tokens.
    $t->db->update('users', ['status' => 'suspended'], 'id = ?', [$u['id']]);
    [$s] = $t->api('GET', '/me', [], $token);
    T::same(401, $s);
});

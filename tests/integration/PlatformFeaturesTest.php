<?php
declare(strict_types=1);

use OviLink\Services\Domains;

test('Analytics: views, unique visitors, clicks, CTR, bots and owners excluded, CSV export', function () {
    $t = new TestApp();
    $u = $t->createUser('stats@example.com');
    $p = $t->profileFor($u, 'stats');
    $b = $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => '=cmd|calc', 'url' => 'https://example.com']], $t->app->entitlements());
    $t->request('GET', '/stats', [], ['Referer' => 'https://t.co/abc', 'ip' => '198.51.100.1']);
    $t->request('GET', '/stats', [], ['Referer' => 'https://t.co/abc', 'ip' => '198.51.100.1']);
    $t->request('GET', '/stats', [], ['ip' => '198.51.100.2', 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36']);
    $t->request('GET', '/stats', [], ['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)']);
    $t->request('GET', '/stats', [], ['ip' => '198.51.100.3', 'Dnt' => '1']);
    $t->request('POST', '/api/track', ['b' => $b['id']], ['Origin' => null], true);
    $t->request('POST', '/api/track', ['b' => 999999], [], true);
    $t->login('stats@example.com');
    $t->request('GET', '/stats'); // owner view: not counted
    $t->request('POST', '/api/track', ['b' => $b['id']], [], true); // owner click: not counted
    [$s, $r] = $t->api('GET', '/profiles/' . $p['id'] . '/analytics?days=7');
    T::same(200, $s);
    $tot = $r['data']['totals'];
    T::same(4, $tot['views'], 'views');
    T::same(2, $tot['visitors'], 'unique visitors (DNT not hashed)');
    T::same(1, $tot['clicks'], 'clicks');
    T::same(25.0, (float) $tot['ctr']);
    $refs = array_column($r['data']['dimensions']['referrer'], 'count', 'value');
    T::same(2, $refs['x.com']);
    $devices = array_column($r['data']['dimensions']['device'], 'count', 'value');
    T::same(2, $devices['mobile']);
    T::same(1, $devices['desktop']);
    // No raw IPs or user agents anywhere in the database.
    foreach (['stats_daily', 'stats_dims', 'visitor_hashes'] as $tbl) {
        $dump = json_encode($t->db->all("SELECT * FROM $tbl"));
        T::notContains('198.51.100', $dump, $tbl);
        T::notContains('Mozilla', $dump, $tbl);
    }
    $csv = $t->request('GET', '/dashboard/p/' . $p['id'] . '/analytics.csv');
    T::status(200, $csv);
    T::contains("'=cmd|calc", $csv->body, 'formula injection neutralised');
    T::status(200, $t->request('GET', '/dashboard/p/' . $p['id'] . '/analytics'));
});

test('Email signup: token, honeypot, duplicates, export', function () {
    $t = new TestApp();
    $u = $t->createUser('list@example.com');
    $p = $t->profileFor($u, 'list');
    $b = $t->app->profiles()->addBlock($u, $p, 'signup', ['data' => ['heading' => 'Join', 'success' => 'Welcome aboard']], $t->app->entitlements());
    $html = $t->request('GET', '/list')->body;
    preg_match('/name="_ft" value="([a-f0-9]+)"/', $html, $m);
    $ft = $m[1];
    T::status(419, $t->request('POST', '/s/' . $b['id'], ['email' => 'fan@example.com', '_ft' => 'bad'], ['Accept' => 'application/json']));
    $res = $t->request('POST', '/s/' . $b['id'], ['email' => 'fan@example.com', '_ft' => $ft], ['Accept' => 'application/json']);
    T::status(200, $res);
    T::contains('Welcome aboard', $res->body);
    T::status(200, $t->request('POST', '/s/' . $b['id'], ['email' => 'FAN@example.com', '_ft' => $ft], ['Accept' => 'application/json']), 'duplicate looks the same');
    T::status(200, $t->request('POST', '/s/' . $b['id'], ['email' => 'bot@example.com', 'website' => 'spam', '_ft' => $ft], ['Accept' => 'application/json']));
    $res = $t->request('POST', '/s/' . $b['id'], ['email' => 'nojs@example.com', '_ft' => $ft]);
    T::status(303, $res);
    T::contains('subscribed=' . $b['id'], $res->headers['location']);
    T::contains('Welcome aboard', $t->request('GET', '/list?subscribed=' . $b['id'])->body);
    T::same(['fan@example.com', 'nojs@example.com'], array_column($t->db->all('SELECT email FROM subscribers ORDER BY id'), 'email'));
    $t->login('list@example.com');
    $csv = $t->request('GET', '/dashboard/p/' . $p['id'] . '/audience.csv');
    T::contains('fan@example.com', $csv->body);
});

test('Custom domains: DNS verification, host routing and automatic badge', function () {
    $t = new TestApp();
    $u = $t->createUser('dom@example.com');
    $p = $t->profileFor($u, 'dom', ['title' => 'Dom Page']);
    $other = $t->profileFor($t->createUser('other@example.com'), 'other');
    $t->login('dom@example.com');
    T::status(303, $t->post('/dashboard/p/' . $p['id'] . '/domains', ['hostname' => 'https://Links.Dom-Example.com/']));
    $d = $t->db->one('SELECT * FROM domains');
    T::same('links.dom-example.com', $d['hostname']);
    T::status(303, $t->post('/dashboard/p/' . $p['id'] . '/domains', ['hostname' => 'evil.links.test.local']));
    T::same(1, (int) $t->db->value('SELECT COUNT(*) FROM domains'), 'own app host refused');
    // Not verified yet: the host is not routed.
    T::status(404, $t->request('GET', '/', [], ['Host' => 'links.dom-example.com']));
    Domains::$txtResolver = fn ($name) => $name === '_ovilink.links.dom-example.com' ? ['some-other', 'ovilink-verification=wrong'] : [];
    $t->post('/dashboard/p/' . $p['id'] . '/domains/' . $d['id'] . '/verify');
    T::same('pending', $t->db->value('SELECT status FROM domains'));
    Domains::$txtResolver = fn ($name) => $name === '_ovilink.links.dom-example.com' ? [Domains::recordValue($d['token'])] : [];
    $t->post('/dashboard/p/' . $p['id'] . '/domains/' . $d['id'] . '/verify');
    T::same('verified', $t->db->value('SELECT status FROM domains'));
    T::same('domain', $t->db->value('SELECT verified_kind FROM profiles WHERE id = ?', [$p['id']]));
    $cookies = $t->cookies;
    $t->cookies = [];
    $home = $t->request('GET', '/', [], ['Host' => 'links.dom-example.com']);
    T::status(200, $home);
    T::contains('Dom Page', $home->body);
    T::contains('https://links.dom-example.com/', $home->body, 'canonical uses custom domain');
    T::status(404, $t->request('GET', '/other', [], ['Host' => 'links.dom-example.com']), 'other profiles not reachable on the domain');
    T::status(404, $t->request('GET', '/dashboard', [], ['Host' => 'links.dom-example.com']), 'dashboard not served on custom domains');
    T::status(404, $t->request('GET', '/', [], ['Host' => 'unknown-domain.example']));
    T::status(200, $t->request('GET', '/internal/tls-check?domain=links.dom-example.com'));
    T::status(404, $t->request('GET', '/internal/tls-check?domain=unknown.example'));
    // DNS record removed → re-check fails → badge revoked.
    $t->cookies = $cookies;
    Domains::$txtResolver = fn () => [];
    $t->post('/dashboard/p/' . $p['id'] . '/domains/' . $d['id'] . '/verify');
    T::same('failed', $t->db->value('SELECT status FROM domains'));
    T::same(null, $t->db->value('SELECT verified_at FROM profiles WHERE id = ?', [$p['id']]));
    Domains::$txtResolver = null;
});

test('Manual verification: rules, admin review and revocation on rename', function () {
    $t = new TestApp();
    $admin = $t->createUser('boss@example.com', 'admin');
    $u = $t->createUser('vip@example.com');
    $p = $t->profileFor($u, 'vip', ['title' => 'Very Important']);
    $t->login('vip@example.com');
    T::status(303, $t->post('/dashboard/p/' . $p['id'] . '/verification', ['evidence' => 'I am the real VIP — see https://vip.example']));
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM verification_requests'), 'ineligible: no avatar/bio/links');
    $img = $t->app->uploads()->storeBytes(TestApp::png(), (int) $u['id'])['filename'];
    $t->app->profiles()->update($p, ['avatar' => $img, 'bio' => 'Official page of the VIP.']);
    foreach ([1, 2, 3] as $i) {
        $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => "L$i", 'url' => "https://vip.example/$i"]], $t->app->entitlements());
    }
    T::status(303, $t->post('/dashboard/p/' . $p['id'] . '/verification', ['evidence' => 'I am the real VIP — see https://vip.example']));
    $req = $t->db->one('SELECT * FROM verification_requests');
    T::same('pending', $req['status']);
    T::status(403, $t->post('/admin/verification/' . $req['id'], ['decision' => 'approve']), 'users cannot approve');
    $t->login('boss@example.com');
    T::status(200, $t->request('GET', '/admin/verification'));
    T::status(303, $t->post('/admin/verification/' . $req['id'], ['decision' => 'approve']));
    T::same('manual', $t->db->value('SELECT verified_kind FROM profiles WHERE id = ?', [$p['id']]));
    T::contains('ovl-verified', $t->request('GET', '/vip')->body);
    $t->login('vip@example.com');
    [$s] = $t->api('PATCH', '/profiles/' . $p['id'], ['title' => 'Totally Someone Else']);
    T::same(200, $s);
    T::same(null, $t->db->value('SELECT verified_at FROM profiles WHERE id = ?', [$p['id']]), 'rename revokes badge');
});

test('Admin: access control, suspension, reports, settings and audit trail', function () {
    $t = new TestApp();
    $t->createUser('root@example.com', 'admin');
    $u = $t->createUser('spam@example.com');
    $p = $t->profileFor($u, 'spammy');
    $t->login('spam@example.com');
    T::status(403, $t->request('GET', '/admin'));
    T::status(403, $t->post('/admin/users/' . $u['id'], ['role' => 'admin']));
    // A visitor reports the page.
    $t->cookies = [];
    $form = $t->request('GET', '/report/spammy')->body;
    preg_match('/name="_ft" value="([a-f0-9]+)"/', $form, $m);
    T::status(303, $t->request('POST', '/report/spammy', ['_ft' => $m[1], 'reason' => 'scam', 'details' => 'Phishing for bank logins', 'email' => '']));
    T::same(1, (int) $t->db->value("SELECT COUNT(*) FROM abuse_reports WHERE status = 'open'"));
    $t->login('root@example.com');
    foreach (['/admin', '/admin/users', '/admin/profiles', '/admin/reports', '/admin/verification', '/admin/settings', '/admin/audit'] as $page) {
        T::status(200, $t->request('GET', $page), $page);
    }
    T::contains('Phishing for bank logins', $t->request('GET', '/admin/reports')->body);
    $rid = $t->db->value('SELECT id FROM abuse_reports');
    T::status(303, $t->post('/admin/reports/' . $rid, ['action' => 'suspend']));
    T::same('suspended', $t->db->value('SELECT status FROM users WHERE id = ?', [$u['id']]));
    T::status(404, $t->request('GET', '/spammy'), 'suspended profile hidden');
    $rootId = $t->db->value("SELECT id FROM users WHERE email='root@example.com'");
    $t->post('/admin/users/' . $rootId, ['role' => 'user']);
    T::same('admin', $t->db->value('SELECT role FROM users WHERE id = ?', [$rootId]), 'admins cannot demote themselves');
    T::status(303, $t->post('/admin/settings', ['site_name' => 'Ovi Links', 'registration' => 'closed', 'analytics_retention_days' => '99999']));
    T::same('Ovi Links', $t->app->settings()->get('site_name'));
    T::same('3650', $t->app->settings()->get('analytics_retention_days'), 'clamped');
    $t->cookies = [];
    T::status(403, $t->request('GET', '/register'), 'registration closed');
    T::true((int) $t->db->value('SELECT COUNT(*) FROM audit_log') >= 2, 'audit entries recorded');
});

test('Entitlements are off for self-hosting and enforce limits when enabled', function () {
    $t = new TestApp();
    $u = $t->createUser('plan@example.com');
    $t->login('plan@example.com');
    for ($i = 1; $i <= 3; $i++) {
        [$s] = $t->api('POST', '/profiles', ['title' => "P$i", 'slug' => "plan-$i"]);
        T::same(201, $s, 'unlimited by default');
    }
    $t->app->settings()->set('entitlements_enabled', '1');
    $t->db->update('users', ['plan' => 'free'], 'id = ?', [$u['id']]);
    [$s] = $t->api('POST', '/profiles', ['title' => 'P4', 'slug' => 'plan-4']);
    T::same(403, $s, 'free plan limited to one profile');
    $pid = $t->db->value("SELECT id FROM profiles WHERE slug = 'plan-1'");
    [$s] = $t->api('PATCH', '/profiles/' . $pid, ['hide_branding' => true]);
    T::same(0, (int) $t->db->value('SELECT hide_branding FROM profiles WHERE id = ?', [$pid]), 'branding stays on free plan');
});

test('Profile export → import round trip, including images', function () {
    $t = new TestApp();
    $u = $t->createUser('move@example.com');
    $p = $t->profileFor($u, 'mover', ['title' => 'Mover', 'theme' => 'swiss']);
    $img = $t->app->uploads()->storeBytes(TestApp::png(), (int) $u['id'])['filename'];
    $t->app->profiles()->update($p, ['avatar' => $img, 'bio' => 'Bio here', 'design' => ['accent' => '#112233', 'bg_type' => 'theme']]);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'Exported link', 'url' => 'https://example.com']], $t->app->entitlements());
    $t->app->profiles()->addBlock($u, $p, 'image', ['data' => ['image' => $img, 'alt' => 'pic']], $t->app->entitlements());
    $t->login('move@example.com');
    $export = $t->request('GET', '/dashboard/p/' . $p['id'] . '/export');
    T::status(200, $export);
    $doc = json_decode($export->body, true);
    T::same('ovilink.profile', $doc['format']);
    T::true(isset($doc['images'][$img]));
    // Import into a different account.
    $v = $t->createUser('newhome@example.com');
    $t->login('newhome@example.com');
    $res = $t->request('POST', '/api/v1/profiles/import', [], ['X-Csrf-Token' => $t->token(), 'Content-Type' => 'application/json', 'raw' => $export->body]);
    T::status(201, $res);
    $new = json_decode($res->body, true);
    T::same('mover-2', $new['data']['slug'], 'slug conflict resolved');
    T::same(false, $new['data']['is_published'], 'imports start unpublished');
    T::same('swiss', $new['data']['theme']);
    $np = $t->db->one('SELECT * FROM profiles WHERE id = ?', [$new['data']['id']]);
    T::true($np['avatar'] !== null && $np['avatar'] !== $img, 'avatar re-uploaded under new owner');
    T::same((int) $v['id'], (int) $t->db->value('SELECT user_id FROM uploads WHERE filename = ?', [$np['avatar']]));
    T::same(2, (int) $t->db->value('SELECT COUNT(*) FROM blocks WHERE profile_id = ?', [$np['id']]));
    T::same('#112233', json_decode($np['design'], true)['accent']);
    $bad = $t->request('POST', '/api/v1/profiles/import', [], ['X-Csrf-Token' => $t->token(), 'Content-Type' => 'application/json', 'raw' => '{"format":"something"}']);
    T::status(422, $bad);
});

test('Backup and restore round trip', function () {
    $t = new TestApp();
    $u = $t->createUser('bak@example.com');
    $p = $t->profileFor($u, 'backed-up');
    $t->app->uploads()->storeBytes(TestApp::png(), (int) $u['id']);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'Keep me', 'url' => 'https://example.com']], $t->app->entitlements());
    $file = sys_get_temp_dir() . '/ovl-backup-test-' . getmypid() . '.zip';
    $m = (new OviLink\Services\Backup($t->db, $t->uploads))->create($file);
    T::same(1, $m['tables']['profiles']);
    T::same(1, $m['uploads']);
    // Restore into a brand-new database.
    $t2 = new TestApp();
    $r = (new OviLink\Services\Backup($t2->db, $t2->uploads))->restore($file);
    T::same(1, $r['tables']['blocks']);
    T::same('Keep me', json_decode($t2->db->value('SELECT data FROM blocks'), true)['title']);
    T::same(1, count(glob($t2->uploads . '/*')));
    // New rows still get fresh ids after restore (sequence reset on PostgreSQL).
    $id = $t2->db->insert('users', ['email' => 'after@example.com', 'password_hash' => 'x', 'name' => 'After', 'created_at' => time(), 'updated_at' => time()]);
    T::true($id > (int) $u['id']);
    T::status(200, $t2->request('GET', '/backed-up'));
    @unlink($file);
});

test('Single-user mode closes sign-ups but never replaces the home page', function () {
    $t = new TestApp();
    $a = $t->createUser('solo@example.com', 'admin');
    $t->profileFor($a, 'solo', ['title' => 'Solo Artist']);
    T::contains('the open-source link-in-bio platform', $t->request('GET', '/')->body);
    $t->app->settings()->set('single_user', '1');
    $home = $t->request('GET', '/');
    T::contains('the open-source link-in-bio platform', $home->body);
    T::true(!str_contains($home->body, 'Solo Artist'), 'profile must not render at /');
    T::contains('Solo Artist', $t->request('GET', '/solo')->body);
    T::status(403, $t->request('GET', '/register'));
});

test('Webhooks are SSRF-protected and HMAC-signed', function () {
    $t = new TestApp();
    $u = $t->createUser('hook@example.com');
    $t->login('hook@example.com');
    OviLink\Core\SafeHttp::$resolver = fn ($h) => $h === 'metadata.internal.example' ? ['169.254.169.254'] : ['93.184.216.34'];
    $sent = [];
    OviLink\Core\SafeHttp::$transport = function ($r) use (&$sent) { $sent[] = $r; return ['ok' => true, 'status' => 200, 'body' => '', 'error' => null]; };
    try {
        $t->post('/dashboard/account/webhooks', ['url' => 'http://127.0.0.1:8080/x', 'events' => ['subscriber.created']]);
        $t->post('/dashboard/account/webhooks', ['url' => 'https://metadata.internal.example/latest', 'events' => ['subscriber.created']]);
        T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM webhooks'), 'private targets refused');
        $t->post('/dashboard/account/webhooks', ['url' => 'https://hooks.example.com/ovl', 'events' => ['subscriber.created', 'not.real']]);
        $h = $t->db->one('SELECT * FROM webhooks');
        T::same('subscriber.created', $h['events']);
        $hooks = new OviLink\Services\Hooks($t->db);
        $hooks->deferDelivery = false;
        $hooks->dispatch('subscriber.created', ['email' => 'x@example.com'], (int) $u['id']);
        T::same(1, count($sent));
        $sig = $sent[0]['headers']['X-OviLink-Signature'];
        $expected = 'sha256=' . hash_hmac('sha256', $sent[0]['headers']['X-OviLink-Timestamp'] . '.' . $sent[0]['body'], $h['secret']);
        T::same($expected, $sig);
    } finally {
        OviLink\Core\SafeHttp::$resolver = null;
        OviLink\Core\SafeHttp::$transport = null;
    }
});

test('Every dashboard page renders for a signed-in user', function () {
    $t = new TestApp();
    $u = $t->createUser('tour@example.com', 'admin');
    $p = $t->profileFor($u, 'tour');
    $t->login('tour@example.com');
    foreach (['/dashboard', '/dashboard/new', "/dashboard/p/{$p['id']}", "/dashboard/p/{$p['id']}?tab=design", "/dashboard/p/{$p['id']}/analytics?days=30", "/dashboard/p/{$p['id']}/audience", "/dashboard/p/{$p['id']}/settings", '/dashboard/account', "/preview/{$p['id']}", '/docs/api', '/api/v1/openapi.json', '/api/v1/block-types', '/api/v1/themes'] as $page) {
        T::status(200, $t->request('GET', $page), $page);
    }
    T::same('SAMEORIGIN', $t->request('GET', "/preview/{$p['id']}")->headers['x-frame-options'], 'preview frameable by builder only');
    T::status(303, $t->post("/dashboard/p/{$p['id']}/delete", ['confirm' => 'wrong']));
    T::same(1, (int) $t->db->value('SELECT COUNT(*) FROM profiles'));
    T::status(303, $t->post("/dashboard/p/{$p['id']}/delete", ['confirm' => 'tour']));
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM profiles'));
});

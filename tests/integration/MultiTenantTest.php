<?php
declare(strict_types=1);

use OviLink\Services\Themes;

const HOME_MARK = 'the open-source link-in-bio platform';

test('Root always shows the marketing page; profiles live on their own paths', function () {
    $t = new TestApp();
    $admin = $t->createUser('admin@example.com', 'admin');
    $alice = $t->createUser('alice@example.com');
    $bob = $t->createUser('bob@example.com');
    T::contains(HOME_MARK, $t->request('GET', '/')->body);
    $pa = $t->profileFor($alice, 'alice-page', ['title' => 'Alice Unique Title']);
    $pb = $t->profileFor($bob, 'bob-page', ['title' => 'Bob Unique Title']);
    $t->db->update('profiles', ['is_published' => 1], 'id IN (?, ?)', [$pa['id'], $pb['id']]);
    $t->profileFor($admin, 'admin-page', ['title' => 'Admin Unique Title']);
    $t->db->update('profiles', ['is_published' => 1], 'user_id = ?', [$admin['id']]);
    foreach ([false, true] as $single) {
        $t->app->settings()->set('single_user', $single ? '1' : '0');
        $home = $t->request('GET', '/')->body;
        T::contains(HOME_MARK, $home);
        foreach (['Alice Unique Title', 'Bob Unique Title', 'Admin Unique Title'] as $n) {
            T::notContains($n, $home, "root must not render $n");
        }
    }
    T::contains('Alice Unique Title', $t->request('GET', '/alice-page')->body);
    T::contains('Bob Unique Title', $t->request('GET', '/bob-page')->body);
    T::contains(HOME_MARK, $t->request('GET', '/', [], ['Host' => 'www.' . $t->host])->body, 'www host of the app is still the app');
});

test('Creating, editing, unpublishing and deleting one profile never affects another or the home page', function () {
    $t = new TestApp();
    $alice = $t->createUser('alice@example.com');
    $bob = $t->createUser('bob@example.com');
    $pa = $t->profileFor($alice, 'alice-page', ['title' => 'Alice Page']);
    $pb = $t->profileFor($bob, 'bob-page', ['title' => 'Bob Page']);
    $t->db->update('profiles', ['is_published' => 1], 'id IN (?, ?)', [$pa['id'], $pb['id']]);
    $t->login('bob@example.com');
    [$s, $blk] = $t->api('POST', '/profiles/' . $pb['id'] . '/blocks', ['type' => 'link', 'data' => ['title' => 'Bobs link', 'url' => 'https://bob.example']]);
    T::same(201, $s);
    $strip = fn (string $h) => preg_replace('/nonce="[^"]*"|name="_token" value="[^"]*"|content="[A-Za-z0-9_\-]{20,}"/', '', $h);
    $snapshot = fn () => md5($strip($t->request('GET', '/alice-page')->body) . $t->db->value('SELECT design FROM profiles WHERE id = ?', [$pa['id']]) . $t->db->value('SELECT COUNT(*) FROM blocks WHERE profile_id = ?', [$pa['id']]));
    $home = fn () => $t->request('GET', '/')->body;
    $before = $snapshot();
    $homeBefore = $home();
    // Bob edits, restyles, unpublishes, duplicates, deletes.
    [$s] = $t->api('PATCH', '/profiles/' . $pb['id'], ['title' => 'Bob Renamed', 'theme' => 'paper', 'design' => ['bg_type' => 'animated', 'bg_anim' => 'aurora', 'layout' => 'bento']]);
    T::same(200, $s);
    [$s] = $t->api('PATCH', '/profiles/' . $pb['id'], ['is_published' => false]);
    T::same(200, $s);
    [$s, $dup] = $t->api('POST', '/profiles/' . $pb['id'] . '/duplicate');
    T::same(201, $s);
    [$s] = $t->api('DELETE', '/profiles/' . $pb['id']);
    T::true($s === 200 || $s === 204, 'delete status ' . $s);
    T::same($before, $snapshot(), "Alice's page, design and blocks are untouched");
    T::same(md5($strip($homeBefore)), md5($strip($home())), 'home page unchanged');
    T::same(404, $t->request('GET', '/bob-page')->status);
    T::contains('Alice Page', $t->request('GET', '/alice-page')->body);
});

test('Users cannot touch, duplicate or preview each other\'s profiles', function () {
    $t = new TestApp();
    $alice = $t->createUser('alice@example.com');
    $bob = $t->createUser('bob@example.com');
    $pa = $t->profileFor($alice, 'alice-page');
    $t->login('bob@example.com');
    foreach ([['PATCH', ['title' => 'Hacked']], ['DELETE', []], ] as [$m, $d]) {
        [$s] = $t->api($m, '/profiles/' . $pa['id'], $d);
        T::true(in_array($s, [403, 404], true), "$m on another user's profile → $s");
    }
    [$s] = $t->api('POST', '/profiles/' . $pa['id'] . '/duplicate');
    T::true(in_array($s, [403, 404], true), 'duplicate foreign → ' . $s);
    T::same(404, $t->request('GET', '/preview/' . $pa['id'])->status);
    T::same(404, $t->request('GET', '/dashboard/p/' . $pa['id'])->status);
    T::same(404, $t->post('/dashboard/p/' . $pa['id'] . '/duplicate')->status);
    T::same('Alice-page', $t->db->value('SELECT title FROM profiles WHERE id = ?', [$pa['id']]), 'title unchanged');
    T::same(1, (int) $t->db->value('SELECT COUNT(*) FROM profiles'));
});

test('A verified custom domain serves only its own profile and cannot hijack the app host', function () {
    $t = new TestApp();
    $alice = $t->createUser('alice@example.com');
    $bob = $t->createUser('bob@example.com');
    $pa = $t->profileFor($alice, 'alice-page', ['title' => 'Alice Page']);
    $pb = $t->profileFor($bob, 'bob-page', ['title' => 'Bob Page']);
    $t->db->update('profiles', ['is_published' => 1], 'id IN (?, ?)', [$pa['id'], $pb['id']]);
    $t->login('alice@example.com');
    // Unverified domains must not route at all.
    $t->post('/dashboard/p/' . $pa['id'] . '/domains', ['hostname' => 'links.alice-example.com']);
    $t->cookies = [];
    T::true(!str_contains($t->request('GET', '/', [], ['Host' => 'links.alice-example.com'])->body, 'Alice Page'), 'unverified domain not routed');
    $t->db->update('domains', ['status' => 'verified'], 'profile_id = ?', [$pa['id']]);
    T::contains('Alice Page', $t->request('GET', '/', [], ['Host' => 'links.alice-example.com'])->body);
    T::same(404, $t->request('GET', '/bob-page', [], ['Host' => 'links.alice-example.com'])->status, "Bob's profile is not served on Alice's domain");
    // The app host itself is still the marketing page.
    T::contains(HOME_MARK, $t->request('GET', '/')->body);
    // A domain equal to the app host cannot be registered.
    $t->login('alice@example.com');
    $t->post('/dashboard/p/' . $pa['id'] . '/domains', ['hostname' => $t->host]);
    T::same(0, (int) $t->db->value('SELECT COUNT(*) FROM domains WHERE hostname = ?', [$t->host]));
});

test('Duplicating a profile copies blocks and design as an unpublished draft', function () {
    $t = new TestApp();
    $u = $t->createUser('dup@example.com');
    $p = $t->profileFor($u, 'orig', ['title' => 'Original']);
    $t->login('dup@example.com');
    $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => 'link', 'data' => ['title' => 'One', 'url' => 'https://one.example']]);
    $t->api('PATCH', '/profiles/' . $p['id'], ['is_published' => true, 'design' => ['layout' => 'grid', 'gap' => 'airy']]);
    [$s, $d] = $t->api('POST', '/profiles/' . $p['id'] . '/duplicate');
    T::same(201, $s);
    $copy = $t->db->one('SELECT * FROM profiles WHERE slug <> ?', ['orig']);
    T::same(0, (int) $copy['is_published'], 'copy starts as draft');
    T::true($copy['slug'] !== 'orig');
    T::same(1, (int) $t->db->value('SELECT COUNT(*) FROM blocks WHERE profile_id = ?', [$copy['id']]));
    T::contains('grid', (string) $copy['design']);
    [$s] = $t->api('POST', '/profiles/' . $p['id'] . '/duplicate');
    T::same(201, $s, 'second duplicate gets a unique slug');
    T::same(3, (int) $t->db->value('SELECT COUNT(*) FROM profiles'));
});

test('New design options are validated and rendered as safe CSS', function () {
    $d = Themes::cleanDesign(['layout' => 'bento', 'gap' => 'airy', 'width' => 'wide', 'border' => 'thick', 'link_anim' => 'lift', 'entrance' => 'fade',
        'bg_type' => 'animated', 'bg_anim' => 'aurora', 'font_scale' => 500, 'bg_video' => '../../etc/passwd', 'layout_x' => '1', 'text' => 'red;}</style><script>'], fn () => false);
    T::same('bento', $d['layout'] ?? null);
    T::true(!isset($d['bg_video']), 'video must be an uploaded filename');
    T::true(!isset($d['text']), 'non-hex colour dropped');
    T::true(($d['font_scale'] ?? 100) <= 125, 'font scale clamped');
    $css = Themes::cssVars(Themes::resolve('ovi', $d));
    T::notContains('<', $css);
    T::notContains('script', $css);
    $bad = Themes::cleanDesign(['layout' => 'zigzag', 'bg_anim' => 'nope', 'gap' => 'huge'], fn () => false);
    T::true(!isset($bad['layout']) && !isset($bad['gap']), 'unknown enum values dropped');
    T::true(isset(Themes::BG_ANIMS[$bad['bg_anim'] ?? '']), 'unknown animation falls back to a valid one');
});

test('Example profiles render with the real renderer for every theme, and the preview never leaks data', function () {
    $t = new TestApp();
    $u = $t->createUser('prev@example.com');
    $p = $t->profileFor($u, 'secret-slug', ['title' => 'Private Title']);
    foreach (array_keys(Themes::all()) as $key) {
        $r = $t->request('GET', '/examples/' . $key . '?persona=maya&mini=1');
        T::status(200, $r, $key);
        T::contains('Maya', $r->body);
        T::notContains('Private Title', $r->body);
    }
    T::status(404, $t->request('GET', '/examples/not-a-theme'));
    // ?theme= on the owner's preview shows the owner's content in that theme, and is owner-only.
    $t->login('prev@example.com');
    $r = $t->request('GET', '/preview/' . $p['id'], ['theme' => 'paper']);
    T::status(200, $r);
    T::contains('Private Title', $r->body);
    $t->cookies = [];
    T::status(303, $t->request('GET', '/preview/' . $p['id'], ['theme' => 'paper']), 'signed-out users are sent to login');
});

test('PWA manifest and service worker are served correctly and never cache the dashboard', function () {
    $t = new TestApp();
    $m = $t->request('GET', '/manifest.webmanifest');
    T::status(200, $m);
    $j = json_decode($m->body, true);
    T::true(is_array($j) && ($j['display'] ?? '') === 'standalone', 'standalone display');
    T::true(count($j['icons'] ?? []) >= 3, 'icons declared');
    $sw = $t->request('GET', '/sw.js');
    T::status(200, $sw);
    T::contains('javascript', (string) ($sw->headers['content-type'] ?? ''));
    $allowed = (string) ($sw->headers['service-worker-allowed'] ?? '/');
    T::true($allowed !== '//' && str_starts_with($allowed, '/'), 'Service-Worker-Allowed is a valid path: ' . $allowed);
    T::notContains('__VERSION__', $sw->body);
    T::notContains('__BASE__', $sw->body);
    // Only /assets/ is cached; pages (dashboard included) are network-only, so nothing private is stored.
    T::contains("path.indexOf('/assets/') === 0", $sw->body);
    T::notContains('cache.put', str_replace("c.put(req, res.clone())", '', $sw->body));
});

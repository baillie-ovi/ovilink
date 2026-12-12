<?php
declare(strict_types=1);

test('Tenant isolation: users cannot touch each other’s profiles, blocks or images', function () {
    $t = new TestApp();
    $a = $t->createUser('alice@example.com');
    $b = $t->createUser('bob@example.com');
    $pa = $t->profileFor($a, 'alice');
    $t->login('alice@example.com');
    [$s, $blk] = $t->api('POST', '/profiles/' . $pa['id'] . '/blocks', ['type' => 'link', 'data' => ['title' => 'Mine', 'url' => 'https://alice.example']]);
    T::same(201, $s);
    $up = $t->request('POST', '/api/v1/uploads', [], ['X-Csrf-Token' => $t->token()], false, ['file' => self_upload()]);
    T::status(201, $up);
    $aliceImage = json_decode($up->body, true)['data']['filename'];

    $t->login('bob@example.com');
    $pb = $t->profileFor($b, 'bob');
    foreach ([['GET', '/profiles/' . $pa['id']], ['PATCH', '/profiles/' . $pa['id']], ['DELETE', '/profiles/' . $pa['id']], ['GET', '/profiles/' . $pa['id'] . '/blocks'],
              ['PATCH', '/blocks/' . $blk['data']['id']], ['DELETE', '/blocks/' . $blk['data']['id']], ['GET', '/profiles/' . $pa['id'] . '/analytics'], ['GET', '/profiles/' . $pa['id'] . '/export'],
              ['POST', '/profiles/' . $pa['id'] . '/blocks/reorder']] as [$m, $p]) {
        [$s] = $t->api($m, $p, ['title' => 'pwned', 'order' => [$blk['data']['id']]]);
        T::same(404, $s, "$m $p");
    }
    T::status(404, $t->request('GET', '/dashboard/p/' . $pa['id']));
    T::status(404, $t->request('GET', '/preview/' . $pa['id']));
    T::status(404, $t->request('GET', '/dashboard/p/' . $pa['id'] . '/audience.csv'));
    // Reordering own profile with another tenant's block id is refused.
    [$s] = $t->api('POST', '/profiles/' . $pb['id'] . '/blocks/reorder', ['order' => [$blk['data']['id']]]);
    T::same(422, $s);
    // Using Alice's uploaded image in Bob's block or avatar is refused.
    [$s, $body] = $t->api('POST', '/profiles/' . $pb['id'] . '/blocks', ['type' => 'image', 'data' => ['image' => $aliceImage]]);
    T::same(422, $s);
    [$s] = $t->api('PATCH', '/profiles/' . $pb['id'], ['avatar' => $aliceImage]);
    T::same(422, $s);
    [$s] = $t->api('DELETE', '/uploads/1');
    T::same(404, $s);
    T::same('Mine', json_decode($t->db->value('SELECT data FROM blocks WHERE id = ?', [$blk['data']['id']]), true)['title']);
});

function self_upload(string $bytes = ''): array
{
    $f = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($f, $bytes ?: TestApp::png());
    return ['name' => 'x.png', 'type' => 'image/png', 'tmp_name' => $f, 'error' => UPLOAD_ERR_OK, 'size' => filesize($f)];
}

test('Block lifecycle through the API: create, validate, reorder, duplicate, delete', function () {
    $t = new TestApp();
    $u = $t->createUser('blocks@example.com');
    $p = $t->profileFor($u, 'blocks');
    $t->login('blocks@example.com');
    [$s, $e] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => 'link', 'data' => ['title' => 'Bad', 'url' => 'javascript:alert(document.cookie)']]);
    T::same(422, $s);
    T::true(isset($e['error']['fields']['url']));
    [$s] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => 'nope', 'data' => []]);
    T::same(422, $s);
    $ids = [];
    foreach (['One', 'Two', 'Three'] as $title) {
        [$s, $b] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => 'link', 'data' => ['title' => $title, 'url' => 'example.com/' . strtolower($title)]]);
        T::same(201, $s);
        T::same('https://example.com/' . strtolower($title), $b['data']['data']['url'], 'url normalised');
        $ids[] = $b['data']['id'];
    }
    [$s] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks/reorder', ['order' => array_reverse($ids)]);
    T::same(200, $s);
    [, $list] = $t->api('GET', '/profiles/' . $p['id'] . '/blocks');
    T::same(['Three', 'Two', 'One'], array_map(fn ($b) => $b['data']['title'], $list['data']));
    [$s, $dup] = $t->api('POST', '/blocks/' . $ids[0] . '/duplicate');
    T::same(201, $s);
    [, $list] = $t->api('GET', '/profiles/' . $p['id'] . '/blocks');
    T::same(['Three', 'Two', 'One', 'One'], array_map(fn ($b) => $b['data']['title'], $list['data']));
    [$s] = $t->api('DELETE', '/blocks/' . $dup['data']['id']);
    T::same(204, $s);
    [$s, $b] = $t->api('PATCH', '/blocks/' . $ids[1], ['is_featured' => true, 'starts_at' => '2030-01-01T10:00:00Z', 'ends_at' => '2029-01-01T10:00:00Z']);
    T::same(422, $s, 'end before start refused');
    [$s, $b] = $t->api('PATCH', '/blocks/' . $ids[1], ['is_featured' => true]);
    T::same(true, $b['data']['is_featured']);
    [$s, $d] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => 'divider', 'is_featured' => true, 'data' => ['style' => 'dots', 'size' => 'lg']]);
    T::same(false, $d['data']['is_featured'], 'divider cannot be featured');
    // Every built-in type can be created with valid data.
    $img = json_decode($t->request('POST', '/api/v1/uploads', [], ['X-Csrf-Token' => $t->token()], false, ['file' => self_upload()])->body, true)['data']['filename'];
    $samples = [
        'social' => ['items' => [['platform' => 'instagram', 'url' => 'https://instagram.com/x'], ['platform' => 'email', 'url' => 'me@example.com']], 'style' => 'chips'],
        'heading' => ['text' => 'Hello', 'size' => 'lg'], 'text' => ['text' => "Para\n\nTwo", 'align' => 'left'],
        'image' => ['image' => $img, 'alt' => 'x', 'ratio' => 'square'], 'video' => ['url' => 'https://youtu.be/dQw4w9WgXcQ'],
        'product' => ['title' => 'Mug', 'price' => '£10', 'url' => 'https://shop.example', 'image' => $img],
        'contact' => ['name' => 'Ann', 'email' => 'ann@example.com', 'phone' => '+44 1234 567890', 'vcard' => true],
        'signup' => ['heading' => 'News'], 'gallery' => ['items' => [['image' => $img, 'alt' => 'a'], ['image' => $img, 'alt' => 'b']], 'layout' => 'carousel'],
        'featured' => ['title' => 'Big thing', 'url' => 'https://example.com', 'image' => $img], 'countdown' => ['title' => 'Launch', 'target' => '2030-01-01 10:00'],
    ];
    foreach ($samples as $type => $data) {
        [$s, $r] = $t->api('POST', '/profiles/' . $p['id'] . '/blocks', ['type' => $type, 'data' => $data]);
        T::same(201, $s, "create $type: " . json_encode($r));
    }
    $html = $t->request('GET', '/blocks')->body;
    foreach (['ovl-block--social', 'ovl-block--video', 'ovl-block--product', 'ovl-block--contact', 'ovl-block--signup', 'ovl-block--gallery', 'ovl-block--featured', 'ovl-block--countdown', 'is-featured', 'youtube-nocookie.com'] as $needle) {
        T::contains($needle, $html, $needle);
    }
    T::contains('/plugins/countdown/style.css', $html, 'plugin stylesheet included');
    T::status(200, $t->request('GET', '/plugins/countdown/style.css'));
    T::status(404, $t->request('GET', '/plugins/countdown/block.php'));
    $vcard = $t->request('GET', '/vcard/' . $t->db->value("SELECT id FROM blocks WHERE type = 'contact'"));
    T::status(200, $vcard);
    T::contains('BEGIN:VCARD', $vcard->body);
    T::contains('FN:Ann', $vcard->body);
});

test('Scheduled blocks only appear inside their window; hidden blocks never', function () {
    $t = new TestApp();
    $u = $t->createUser('sched@example.com');
    $p = $t->profileFor($u, 'sched');
    $ent = $t->app->entitlements();
    $now = time();
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'FUTURE-LINK', 'url' => 'https://a.example'], 'starts_at' => $now + 3600], $ent);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'PAST-LINK', 'url' => 'https://b.example'], 'ends_at' => $now - 60], $ent);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'NOW-LINK', 'url' => 'https://c.example'], 'starts_at' => $now - 60, 'ends_at' => $now + 3600], $ent);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => 'HIDDEN-LINK', 'url' => 'https://d.example'], 'is_enabled' => false], $ent);
    $html = $t->request('GET', '/sched')->body;
    T::contains('NOW-LINK', $html);
    T::notContains('FUTURE-LINK', $html);
    T::notContains('PAST-LINK', $html);
    T::notContains('HIDDEN-LINK', $html);
    $vis = $t->app->profiles()->visibleBlocks((int) $p['id'], $now + 7200);
    T::same(['FUTURE-LINK'], array_map(fn ($b) => $b['data']['title'], $vis));
});

test('User content is escaped everywhere (XSS)', function () {
    $t = new TestApp();
    $u = $t->createUser('xss@example.com');
    $p = $t->profileFor($u, 'xss', ['title' => '<img src=x onerror=alert(1)>']);
    $t->app->profiles()->update($p, ['bio' => '"><script>alert(2)</script>', 'seo_title' => '</title><script>alert(3)</script>']);
    $t->app->profiles()->addBlock($u, $p, 'link', ['data' => ['title' => '<svg onload=alert(4)>', 'url' => 'https://example.com/"onmouseover="alert(5)', 'subtitle' => '<b>bold</b>']], $t->app->entitlements());
    $t->app->profiles()->addBlock($u, $p, 'text', ['data' => ['text' => '<iframe src=javascript:alert(6)>']], $t->app->entitlements());
    $html = $t->request('GET', '/xss')->body;
    foreach (['<img src=x', '<script>alert', '<svg onload', '<iframe', '<b>bold', '"onmouseover="'] as $bad) {
        T::notContains($bad, $html, $bad);
    }
    T::contains('&lt;img src=x onerror=alert(1)&gt;', $html);
    $t->login('xss@example.com');
    $dash = $t->request('GET', '/dashboard')->body;
    T::notContains('<img src=x', $dash);
    $builder = $t->request('GET', '/dashboard/p/' . $p['id'])->body;
    T::notContains('<img src=x', $builder);
    T::notContains('</script><script>', $builder, 'JSON bootstrap is script-safe');
});

test('Public profile, custom 404s and unpublished pages', function () {
    $t = new TestApp();
    $u = $t->createUser('pub@example.com');
    $p = $t->profileFor($u, 'pub');
    $res = $t->request('GET', '/pub');
    T::status(200, $res);
    T::contains('<meta property="og:title"', $res->body);
    T::contains('application/ld+json', $res->body);
    T::contains('frame-src https://www.youtube-nocookie.com', $res->headers['content-security-policy']);
    T::status(301, $t->request('GET', '/PUB'), 'case-insensitive slug redirects');
    $t->app->profiles()->update($p, ['is_published' => false]);
    T::status(404, $t->request('GET', '/pub'));
    T::notContains('/pub<', $t->request('GET', '/sitemap.xml')->body);
    T::status(404, $t->request('GET', '/does-not-exist'));
});

test('Image uploads are validated, re-encoded and served safely', function () {
    $t = new TestApp();
    $t->createUser('img@example.com');
    $t->login('img@example.com');
    $tok = $t->token();
    $ok = $t->request('POST', '/api/v1/uploads', [], ['X-Csrf-Token' => $tok], false, ['file' => self_upload()]);
    T::status(201, $ok);
    $file = json_decode($ok->body, true)['data']['filename'];
    T::true((bool) preg_match('/^[a-f0-9]{32}\.(webp|png|jpg)$/', $file));
    foreach (['<?php echo "pwned"; ?>', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>', '<html><script>alert(1)</script></html>', "GIF89a<?php system(\$_GET['c']); ?>"] as $payload) {
        $res = $t->request('POST', '/api/v1/uploads', [], ['X-Csrf-Token' => $tok], false, ['file' => self_upload($payload)]);
        T::status(422, $res, 'rejected: ' . substr($payload, 0, 20));
    }
    // A real image with an appended PHP payload is accepted but the payload is stripped by re-encoding.
    $poly = TestApp::png() . '<?php system("id"); ?>';
    $res = $t->request('POST', '/api/v1/uploads', [], ['X-Csrf-Token' => $tok], false, ['file' => self_upload($poly)]);
    T::status(201, $res);
    $stored = file_get_contents($t->uploads . '/' . json_decode($res->body, true)['data']['filename']);
    T::notContains('<?php', $stored);
    $media = $t->request('GET', '/media/' . $file);
    T::status(200, $media);
    T::same('nosniff', $media->headers['x-content-type-options']);
    T::contains('sandbox', $media->headers['content-security-policy']);
    T::status(404, $t->request('GET', '/media/' . str_repeat('0', 32) . '.webp'));
});

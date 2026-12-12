<?php
declare(strict_types=1);

test('Paste links previews, adds once, and never changes another profile', function () {
    $t = new TestApp();
    $a = $t->createUser('a@example.com');
    $b = $t->createUser('b@example.com');
    $one = $t->profileFor($a, 'owner-page', ['is_published' => false]);
    $two = $t->profileFor($b, 'other-page', ['is_published' => false]);
    $route = fn ($p) => '/dashboard/p/' . $p['id'] . '/paste-links';
    $links = "Shop | https://example.com/shop\nhttps://example.org/\nhttps://example.org/";
    $t->login('a@example.com');
    T::status(200, $t->request('GET', $route($one)));
    T::status(404, $t->post($route($two), ['links' => $links, 'stage' => 'add']));
    T::status(419, $t->request('POST', $route($one), ['links' => $links, 'stage' => 'add']));
    $preview = $t->post($route($one), ['links' => $links]);
    T::status(200, $preview);
    T::contains('No links have been added yet', $preview->body);
    T::same(0, count($t->app->profiles()->blocks((int) $one['id'])));
    T::status(422, $t->post($route($one), ['links' => "Shop | https://example.com/shop\ninvalid-url", 'stage' => 'add']));
    T::same(0, count($t->app->profiles()->blocks((int) $one['id'])));
    for ($i = 0; $i < 2; $i++) {
        T::status(303, $t->post($route($one), ['links' => $links, 'stage' => 'add']));
    }
    $blocks = $t->app->profiles()->blocks((int) $one['id']);
    T::same(['Shop', 'example.org'], array_map(fn ($block) => $block['data']['title'], $blocks));
    T::same(0, count($t->app->profiles()->blocks((int) $two['id'])));
    T::status(404, $t->request('GET', '/owner-page'));
});

test('Featured example is optional and disappears when unpublished', function () {
    $t = new TestApp();
    $a = $t->createUser('a@example.com');
    $p = $t->profileFor($a, 'example-page', ['title' => 'Example Company']);
    T::notContains('Example Company', $t->request('GET', '/')->body);
    \OviLink\Core\Env::set('MARKETING_EXAMPLE_SLUG', 'example-page');
    T::contains('Example Company', $t->request('GET', '/')->body);
    $t->app->profiles()->update($p, ['is_published' => false]);
    T::notContains('Example Company', $t->request('GET', '/')->body);
});

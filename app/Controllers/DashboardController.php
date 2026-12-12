<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Core\HttpException;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\Validator;
use OviLink\Services\Analytics;
use OviLink\Services\Domains;
use OviLink\Services\Profiles;
use OviLink\Services\Themes;
use OviLink\Blocks\SocialIcons;

final class DashboardController extends Controller
{
    public function index(Request $req): Response
    {
        $u = $this->user();
        $profiles = $this->app->profiles()->forUser((int) $u['id']);
        if (!$profiles) {
            return $this->redirect('dashboard/new');
        }
        $db = $this->app->db();
        $since = gmdate('Y-m-d', now() - 6 * 86400);
        foreach ($profiles as &$p) {
            $p['blocks_count'] = (int) $db->value('SELECT COUNT(*) FROM blocks WHERE profile_id = ?', [$p['id']]);
            $p['views7'] = (int) $db->value("SELECT COALESCE(SUM(count),0) FROM stats_daily WHERE profile_id = ? AND block_id = 0 AND metric = 'view' AND day >= ?", [$p['id'], $since]);
            $p['clicks7'] = (int) $db->value("SELECT COALESCE(SUM(count),0) FROM stats_daily WHERE profile_id = ? AND block_id = 0 AND metric = 'click' AND day >= ?", [$p['id'], $since]);
            $p['theme_data'] = Themes::get($p['theme']);
        }
        unset($p);
        return $this->view('dashboard/index', ['profiles' => $profiles, 'user' => $u, 'canCreate' => $this->app->entitlements()->within($u, 'profiles', count($profiles))]);
    }

    public function newProfile(Request $req): Response
    {
        $u = $this->user();
        return $this->view('dashboard/new', ['templates' => \OviLink\Demo::templates(), 'themes' => Themes::all(), 'suggested' => $this->app->profiles()->suggestSlug($u['name']), 'user' => $u, 'welcome' => isset($req->query['welcome'])]);
    }

    public function createProfile(Request $req): Response
    {
        $u = $this->user();
        $count = count($this->app->profiles()->forUser((int) $u['id']));
        if (!$this->app->entitlements()->within($u, 'profiles', $count)) {
            throw new HttpException(403, 'Your plan’s profile limit has been reached.');
        }
        $d = Validator::make($req->all(), ['title' => 'required|string|max:120', 'slug' => 'required|slug', 'theme' => 'nullable|string|max:40', 'starter' => 'nullable|string|max:30', 'template' => 'nullable|string|max:30'])->validated();
        $tplKey = $d['template'] ?? $d['starter'] ?? 'blank';
        $tpl = \OviLink\Demo::templates()[$tplKey] ?? \OviLink\Demo::templates()['blank'];
        $p = $this->app->profiles()->create($u, $d);
        // A theme picked explicitly wins over the template's own theme.
        $picked = ($d['theme'] ?? '') !== '' && \OviLink\Services\Themes::exists($d['theme']) ? $d['theme'] : null;
        $p = \OviLink\Demo::starter($this->app, $u, $p, $tplKey);
        if ($picked !== null && $picked !== $tpl['theme']) {
            $this->app->profiles()->update($p, ['theme' => $picked]);
        }
        return $this->redirect('dashboard/p/' . $p['id'] . ($count === 0 ? '?welcome=1' : ''));
    }

    public function duplicateProfile(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $count = count($this->app->profiles()->forUser((int) $u['id']));
        if (!$this->app->entitlements()->within($u, 'profiles', $count)) {
            throw new HttpException(403, 'Your plan’s profile limit has been reached.');
        }
        $copy = $this->app->profiles()->duplicate($u, $p);
        $this->app->flash('ok', 'Duplicated as “' . $copy['title'] . '”. The copy is a draft until you publish it.');
        return $this->redirect('dashboard/p/' . $copy['id']);
    }

    public function import(Request $req): Response
    {
        $u = $this->user();
        $file = $req->files['file'] ?? null;
        if (!is_array($file) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, '', ['file' => 'Choose an OviLink export (.json) to import.']);
        }
        if (($file['size'] ?? 0) > \OviLink\Services\Transfer::MAX_IMPORT_BYTES) {
            throw new HttpException(422, '', ['file' => 'That file is too large.']);
        }
        [$p, $warnings] = $this->app->transfer()->import($u, (string) file_get_contents((string) $file['tmp_name']), $this->app->entitlements());
        $this->app->flash('ok', 'Imported “' . $p['title'] . '”. It is unpublished until you’re ready.' . ($warnings ? ' ' . implode(' ', array_slice($warnings, 0, 3)) : ''));
        return $this->redirect('dashboard/p/' . $p['id']);
    }

    public function builder(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $bootstrap = [
            'profile' => Profiles::publicShape($p) + ['avatar_file' => $p['avatar'], 'og_image_file' => $p['og_image']],
            'blocks' => array_map([Profiles::class, 'blockShape'], $this->app->profiles()->blocks((int) $p['id'])),
            'types' => $this->app->blocks()->forClient(),
            'themes' => Themes::forClient(),
            'fonts' => array_map(fn ($f) => $f[0], Themes::FONTS),
            'buttonStyles' => Themes::BUTTON_STYLES,
            'radii' => Themes::RADII,
            'layouts' => Themes::LAYOUTS, 'gaps' => array_keys(Themes::GAPS), 'borders' => Themes::BORDERS, 'widths' => array_keys(Themes::WIDTHS),
            'linkAnims' => Themes::LINK_ANIMS, 'bgAnims' => Themes::BG_ANIMS, 'entrances' => Themes::ENTRANCES,
            'social' => SocialIcons::all(),
            'urls' => [
                'api' => path('api/v1'),
                'preview' => path('preview/' . $p['id']),
                'public' => url($p['slug']),
                'base' => url('/'),
                'media' => path('media/'),
                'examples' => path('examples'),
                'analytics' => path('dashboard/p/' . $p['id'] . '/analytics'),
            ],
            'canHideBranding' => $this->app->entitlements()->allows($u, 'remove_branding'),
            'csrf' => csrf_token(),
        ];
        return $this->view('dashboard/builder', ['profile' => $p, 'bootstrap' => $bootstrap, 'tab' => $req->query['tab'] ?? 'blocks', 'welcome' => isset($req->query['welcome'])], 'layouts/builder');
    }

    public function pasteLinks(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $input = is_string($req->post['links'] ?? null) ? $req->post['links'] : '';
        $rows = [];
        $error = null;
        if ($req->method === 'POST') {
            try {
                $rows = \OviLink\Services\PastedLinks::parse($input);
                if (($req->post['stage'] ?? '') === 'add') {
                    $this->app->db()->transaction(function () use ($rows, $u, $p) {
                        $existing = [];
                        foreach ($this->app->profiles()->blocks((int) $p['id']) as $block) {
                            if ($block['type'] === 'link') {
                                $existing[$block['data']['url'] ?? ''] = true;
                            }
                        }
                        $added = 0;
                        foreach ($rows as $row) {
                            if (!isset($existing[$row['url']])) {
                                $this->app->profiles()->addBlock($u, $p, 'link', ['data' => $row], $this->app->entitlements());
                                $added++;
                            }
                        }
                        $this->app->flash('ok', $added . ' link(s) added. Links already on your page were skipped.');
                    });
                    return $this->redirect('dashboard/p/' . $p['id']);
                }
            } catch (HttpException $e) {
                $error = $e->status === 403 ? 'These links would exceed this page’s block limit. No links were added.' : $e->getMessage();
                $rows = [];
            }
        }
        return $this->view('dashboard/paste-links', [
            'profile' => $p, 'input' => mb_substr($input, 0, 12000), 'rows' => $rows, 'error' => $error,
        ], 'layouts/app', $error === null ? 200 : 422);
    }

    public function analytics(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        [$from, $to] = ApiController::range($req);
        $summary = $this->app->analytics()->summary((int) $p['id'], $from, $to);
        $titles = $this->blockTitles((int) $p['id']);
        $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
        return $this->view('dashboard/analytics', ['profile' => $p, 'summary' => $summary, 'titles' => $titles, 'days' => $days, 'countryEnabled' => trim((string) $this->app->settings()->get('country_header')) !== '']);
    }

    private function blockTitles(int $profileId): array
    {
        $titles = [];
        foreach ($this->app->profiles()->blocks($profileId) as $b) {
            $t = $this->app->blocks()->get($b['type']);
            $titles[$b['id']] = ['title' => $t ? $t->summary(array_merge($t->defaults(), $b['data'])) : $b['type'], 'type' => $b['type']];
        }
        return $titles;
    }

    public function analyticsCsv(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        [$from, $to] = ApiController::range($req);
        $titles = array_map(fn ($t) => $t['title'], $this->blockTitles((int) $p['id']));
        return Response::download($this->app->analytics()->csv((int) $p['id'], $from, $to, $titles), "ovilink-{$p['slug']}-{$from}-{$to}.csv", 'text/csv; charset=utf-8');
    }

    public function subscribers(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $rows = $this->app->db()->all('SELECT * FROM subscribers WHERE profile_id = ? ORDER BY id DESC LIMIT 1000', [$p['id']]);
        $total = (int) $this->app->db()->value('SELECT COUNT(*) FROM subscribers WHERE profile_id = ?', [$p['id']]);
        return $this->view('dashboard/audience', ['profile' => $p, 'rows' => $rows, 'total' => $total]);
    }

    public function subscribersCsv(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $f = fopen('php://temp', 'w+');
        fputcsv($f, ['email', 'name', 'subscribed_at_utc'], ',', '"', '');
        foreach ($this->app->db()->all('SELECT email, name, created_at FROM subscribers WHERE profile_id = ? ORDER BY id', [$p['id']]) as $r) {
            fputcsv($f, [Analytics::csvSafe($r['email']), Analytics::csvSafe((string) $r['name']), gmdate('Y-m-d H:i:s', (int) $r['created_at'])], ',', '"', '');
        }
        rewind($f);
        return Response::download((string) stream_get_contents($f), "ovilink-{$p['slug']}-subscribers.csv", 'text/csv; charset=utf-8');
    }

    public function deleteSubscriber(Request $req, string $id, string $sid): Response
    {
        $p = $this->ownedProfile($id);
        $this->app->db()->delete('subscribers', 'id = ? AND profile_id = ?', [(int) $sid, $p['id']]);
        $this->app->flash('ok', 'Subscriber removed.');
        return $this->redirect('dashboard/p/' . $p['id'] . '/audience');
    }

    public function settings(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $domains = array_values(array_filter($this->app->domains()->forUser((int) $u['id']), fn ($d) => (int) $d['profile_id'] === (int) $p['id']));
        $ver = $this->app->verification();
        return $this->view('dashboard/settings', [
            'profile' => $p,
            'domains' => $domains,
            'appHost' => Domains::appHost(),
            'checks' => $ver->checks($p, $u),
            'eligible' => $ver->eligible($p, $u),
            'pendingRequest' => $ver->pending((int) $p['id']),
            'latestRequest' => $ver->latest((int) $p['id']),
            'canAddDomain' => $this->app->entitlements()->within($u, 'custom_domains', count($this->app->domains()->forUser((int) $u['id']))),
        ]);
    }

    public function addDomain(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $d = $this->app->domains()->add($u, $p, $req->str('hostname'), $this->app->entitlements());
        $this->app->flash('ok', 'Domain added. Create the DNS records below, then press Verify.');
        return Response::redirect(path('dashboard/p/' . $p['id'] . '/settings') . '#domain-' . $d['id']);
    }

    public function verifyDomain(Request $req, string $id, string $did): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $d = $this->app->domains()->owned((int) $did, $u);
        if ((int) $d['profile_id'] !== (int) $p['id']) {
            throw new HttpException(404);
        }
        $d = $this->app->domains()->verify($d);
        $this->app->flash($d['status'] === 'verified' ? 'ok' : 'error', $d['status'] === 'verified' ? 'Verified! ' . $d['hostname'] . ' now shows this profile once its DNS points here.' : (string) $d['last_error']);
        return Response::redirect(path('dashboard/p/' . $p['id'] . '/settings') . '#domain-' . $d['id']);
    }

    public function deleteDomain(Request $req, string $id, string $did): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $d = $this->app->domains()->owned((int) $did, $u);
        if ((int) $d['profile_id'] !== (int) $p['id']) {
            throw new HttpException(404);
        }
        $this->app->domains()->remove($d);
        $this->app->flash('ok', 'Domain removed.');
        return $this->redirect('dashboard/p/' . $p['id'] . '/settings');
    }

    public function requestVerification(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $this->app->verification()->request($p, $u, $req->str('evidence'));
        $this->app->flash('ok', 'Request sent. An administrator will review it.');
        return Response::redirect(path('dashboard/p/' . $p['id'] . '/settings') . '#verification');
    }

    public function export(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $json = json_encode($this->app->transfer()->export($p), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return Response::download((string) $json, 'ovilink-' . $p['slug'] . '.json', 'application/json');
    }

    public function deleteProfile(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        if ($req->str('confirm') !== $p['slug']) {
            throw new HttpException(422, '', ['confirm' => 'Type the profile URL exactly to confirm.']);
        }
        $this->app->profiles()->delete($p);
        $this->app->flash('ok', 'Profile deleted.');
        return $this->redirect('dashboard');
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\Core\HttpException;
use OviLink\Core\Request;
use OviLink\Core\Response;
use OviLink\Core\Validator;
use OviLink\Core\View;
use OviLink\Services\Profiles;
use OviLink\Services\Themes;

/**
 * REST API v1. Used by the dashboard (session + CSRF) and by integrations
 * (Authorization: Bearer ovl_...). Every resource is scoped to the caller.
 */
final class ApiController extends Controller
{
    public function me(Request $req): Response
    {
        $u = $this->user();
        $plan = $this->app->entitlements()->plan($u);
        return Response::json(['data' => [
            'id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'],
            'plan' => ['key' => $u['plan'], 'label' => $plan['label'], 'limits' => array_diff_key($plan, ['label' => 1])],
            'entitlements_enforced' => $this->app->entitlements()->enabled(),
        ]]);
    }

    public function blockTypes(Request $req): Response
    {
        return Response::json(['data' => $this->app->blocks()->forClient()]);
    }

    public function themes(Request $req): Response
    {
        return Response::json(['data' => Themes::forClient(), 'fonts' => array_map(fn ($f) => $f[0], Themes::FONTS)]);
    }

    public function profiles(Request $req): Response
    {
        return Response::json(['data' => array_map([Profiles::class, 'publicShape'], $this->app->profiles()->forUser((int) $this->user()['id']))]);
    }

    public function profile(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $data = Profiles::publicShape($p);
        $data['avatar_file'] = $p['avatar'];
        $data['og_image_file'] = $p['og_image'];
        $data['blocks'] = array_map([Profiles::class, 'blockShape'], $this->app->profiles()->blocks((int) $p['id']));
        return Response::json(['data' => $data]);
    }

    public function createProfile(Request $req): Response
    {
        $u = $this->user();
        $count = count($this->app->profiles()->forUser((int) $u['id']));
        if (!$this->app->entitlements()->within($u, 'profiles', $count)) {
            throw new HttpException(403, 'Your plan’s profile limit has been reached.');
        }
        $d = Validator::make($req->all(), ['title' => 'required|string|max:120', 'slug' => 'required|slug', 'bio' => 'nullable|string|max:500', 'theme' => 'nullable|string|max:40'])->validated();
        $p = $this->app->profiles()->create($u, $d);
        return Response::json(['data' => Profiles::publicShape($p)], 201);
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
        return Response::json(['data' => Profiles::publicShape($copy) + ['edit_url' => url('dashboard/p/' . $copy['id'])]], 201);
    }

    public function updateProfile(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $in = $req->all();
        $rules = [
            'title' => 'string|max:120', 'slug' => 'slug', 'bio' => 'nullable|string|max:500', 'theme' => 'string|max:40',
            'seo_title' => 'nullable|string|max:120', 'seo_description' => 'nullable|string|max:300',
            'is_published' => 'bool', 'noindex' => 'bool', 'hide_branding' => 'bool',
        ];
        $present = array_intersect_key($rules, $in);
        $d = Validator::make($in, $present)->validated();
        if (array_key_exists('title', $d) && $d['title'] === null) {
            unset($d['title']);
        }
        if (isset($d['theme']) && !Themes::exists($d['theme'])) {
            throw new HttpException(422, '', ['theme' => 'Unknown theme.']);
        }
        if (array_key_exists('title', $in) && trim((string) $in['title']) === '') {
            throw new HttpException(422, '', ['title' => 'Your page needs a name.']);
        }
        $owns = fn (string $f) => (bool) $this->app->db()->value('SELECT 1 FROM uploads WHERE filename = ? AND user_id = ?', [$f, $u['id']]);
        foreach (['avatar', 'og_image'] as $img) {
            if (array_key_exists($img, $in)) {
                $v = $in[$img];
                if ($v === null || $v === '') {
                    $d[$img] = null;
                } elseif (is_string($v) && preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $v) && $owns($v)) {
                    $d[$img] = $v;
                } else {
                    throw new HttpException(422, '', [$img => 'Choose an image you have uploaded.']);
                }
            }
        }
        if (array_key_exists('design', $in)) {
            $merged = array_merge(json_in($p['design']), is_array($in['design']) ? $in['design'] : []);
            $d['design'] = Themes::cleanDesign($merged, $owns);
        }
        if (!empty($d['hide_branding']) && !$this->app->entitlements()->allows($u, 'remove_branding')) {
            $d['hide_branding'] = false;
        }
        $p = $this->app->profiles()->update($p, $d);
        $data = Profiles::publicShape($p);
        $data['avatar_file'] = $p['avatar'];
        $data['og_image_file'] = $p['og_image'];
        return Response::json(['data' => $data]);
    }

    public function deleteProfile(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $this->app->profiles()->delete($p);
        return new Response('', 204);
    }

    public function blocks(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        return Response::json(['data' => array_map([Profiles::class, 'blockShape'], $this->app->profiles()->blocks((int) $p['id']))]);
    }

    public function addBlock(Request $req, string $id): Response
    {
        $u = $this->user();
        $p = $this->ownedProfile($id);
        $type = $req->str('type');
        $b = $this->app->profiles()->addBlock($u, $p, $type, $req->all(), $this->app->entitlements());
        return Response::json(['data' => Profiles::blockShape($b)], 201);
    }

    public function updateBlock(Request $req, string $id): Response
    {
        $u = $this->user();
        $b = $this->app->profiles()->ownedBlock((int) $id, $u);
        $b = $this->app->profiles()->updateBlock($u, $b, $req->all());
        return Response::json(['data' => Profiles::blockShape($b)]);
    }

    public function deleteBlock(Request $req, string $id): Response
    {
        $b = $this->app->profiles()->ownedBlock((int) $id, $this->user());
        $this->app->profiles()->deleteBlock($b);
        return new Response('', 204);
    }

    public function duplicateBlock(Request $req, string $id): Response
    {
        $b = $this->app->profiles()->ownedBlock((int) $id, $this->user());
        return Response::json(['data' => Profiles::blockShape($this->app->profiles()->duplicateBlock($b))], 201);
    }

    public function reorder(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $ids = $req->input('order');
        if (!is_array($ids)) {
            throw new HttpException(422, '', ['order' => 'Send the full list of block ids in order.']);
        }
        $this->app->profiles()->reorder($p, $ids);
        return Response::json(['data' => ['ok' => true]]);
    }

    public static function range(Request $req): array
    {
        $to = (string) ($req->query['to'] ?? gmdate('Y-m-d', now()));
        $from = (string) ($req->query['from'] ?? gmdate('Y-m-d', now() - 29 * 86400));
        if (isset($req->query['days']) && ctype_digit((string) $req->query['days'])) {
            $days = max(1, min(730, (int) $req->query['days']));
            $to = gmdate('Y-m-d', now());
            $from = gmdate('Y-m-d', now() - ($days - 1) * 86400);
        }
        foreach ([$from, $to] as $d) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false) {
                throw new HttpException(422, 'Dates must be YYYY-MM-DD.');
            }
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 730) {
            $from = gmdate('Y-m-d', strtotime($to) - 730 * 86400);
        }
        return [$from, $to];
    }

    public function analytics(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        [$from, $to] = self::range($req);
        return Response::json(['data' => $this->app->analytics()->summary((int) $p['id'], $from, $to)]);
    }

    public function subscribers(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        $rows = $this->app->db()->all('SELECT id, block_id, email, name, created_at FROM subscribers WHERE profile_id = ? ORDER BY id DESC LIMIT 5000', [$p['id']]);
        return Response::json(['data' => array_map(fn ($r) => ['id' => (int) $r['id'], 'block_id' => (int) $r['block_id'], 'email' => $r['email'], 'name' => $r['name'], 'created_at' => gmdate('c', (int) $r['created_at'])], $rows)]);
    }

    public function export(Request $req, string $id): Response
    {
        $p = $this->ownedProfile($id);
        return Response::json($this->app->transfer()->export($p, ($req->query['images'] ?? '1') !== '0'));
    }

    public function import(Request $req): Response
    {
        [$p, $warnings] = $this->app->transfer()->import($this->user(), $req->body, $this->app->entitlements());
        return Response::json(['data' => Profiles::publicShape($p), 'warnings' => $warnings], 201);
    }

    public function uploads(Request $req): Response
    {
        $u = $this->user();
        return Response::json(['data' => array_map(fn ($r) => $r + ['url' => media_url($r['filename'])], $this->app->uploads()->forUser((int) $u['id'])),
            'used_bytes' => $this->app->uploads()->usedBytes((int) $u['id'])]);
    }

    public function upload(Request $req): Response
    {
        $u = $this->user();
        $mb = $this->app->entitlements()->limit($u, 'storage_mb');
        $file = $req->files['file'] ?? null;
        if (!is_array($file)) {
            throw new HttpException(422, '', ['file' => 'Choose an image to upload.']);
        }
        return Response::json(['data' => $this->app->uploads()->storeUploaded($file, (int) $u['id'], $mb === null ? null : $mb * 1024 * 1024)], 201);
    }

    public function uploadVideo(Request $req): Response
    {
        return $this->uploadKind($req, 'storeVideo', 'Choose a video to upload.');
    }

    public function uploadFont(Request $req): Response
    {
        return $this->uploadKind($req, 'storeFont', 'Choose a .woff2 font to upload.');
    }

    private function uploadKind(Request $req, string $method, string $missing): Response
    {
        $u = $this->user();
        $mb = $this->app->entitlements()->limit($u, 'storage_mb');
        $file = $req->files['file'] ?? null;
        if (!is_array($file)) {
            throw new HttpException(422, '', ['file' => $missing]);
        }
        return Response::json(['data' => $this->app->uploads()->$method($file, (int) $u['id'], $mb === null ? null : $mb * 1024 * 1024)], 201);
    }

    public function deleteUpload(Request $req, string $id): Response
    {
        $this->app->uploads()->delete((int) $this->user()['id'], (int) $id);
        return new Response('', 204);
    }

    public function openapi(Request $req): Response
    {
        $spec = json_decode((string) file_get_contents(OVILINK_ROOT . '/docs/openapi.json'), true) ?: [];
        $spec['servers'] = [['url' => url('api/v1')]];
        $spec['info']['version'] = OVILINK_VERSION;
        return Response::json($spec);
    }

    public function docs(Request $req): Response
    {
        $spec = json_decode((string) file_get_contents(OVILINK_ROOT . '/docs/openapi.json'), true) ?: [];
        return new Response(View::render('public/api-docs', ['spec' => $spec], 'layouts/minimal'));
    }
}

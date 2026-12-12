<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\App;
use OviLink\Blocks\RenderContext;
use OviLink\Core\Response;
use OviLink\Core\View;

/** Renders a public profile page (also used for previews). */
final class ProfileRenderer
{
    public function __construct(private App $app)
    {
    }

    public function render(array $profile, bool $preview = false, array $notices = [], ?string $canonical = null, ?array $sampleBlocks = null): Response
    {
        $design = json_in($profile['design']);
        $theme = Themes::resolve($profile['theme'], $design);
        $csrf = $this->app->csrf();
        $ctx = new RenderContext($profile, $theme, $preview, fn (string $scope) => $csrf->formToken($scope));
        $ctx->notices = $notices;
        $ctx->sample = $sampleBlocks !== null;
        $registry = $this->app->blocks();
        $blocks = $sampleBlocks ?? ($preview && isset($this->app->req->query['all']) ? $this->app->profiles()->blocks((int) $profile['id']) : $this->app->profiles()->visibleBlocks((int) $profile['id']));
        $html = [];
        $styles = [];
        $scripts = [];
        foreach ($blocks as $b) {
            $type = $registry->get($b['type']);
            if (!$type) {
                continue;
            }
            try {
                $inner = $type->render(array_merge($type->defaults(), $b['data']), $ctx, $b);
            } catch (\Throwable $e) {
                error_log("OviLink block {$b['id']} ({$b['type']}) failed to render: " . $e->getMessage());
                $inner = $preview ? '<div class="ovl-card ovl-error">This block could not be displayed.</div>' : '';
            }
            if ($inner === '') {
                continue;
            }
            $classes = 'ovl-block ovl-block--' . $b['type'] . ($b['is_featured'] ? ' is-featured' : '');
            $size = (string) ($b['data']['_size'] ?? '');
            if (isset(\OviLink\Blocks\BlockType::SIZES[$size]) && $size !== '') {
                $classes .= ' sz-' . $size;
            }
            $anim = (string) ($b['data']['_anim'] ?? '');
            if (isset(\OviLink\Blocks\BlockType::ANIMS[$anim]) && $anim !== '') {
                $classes .= ' an-' . $anim;
            }
            $html[] = '<div class="' . e($classes) . '" id="block-' . (int) $b['id'] . '" data-type="' . e($b['type']) . '">' . $inner . '</div>';
            if ($type->stylesheet()) {
                $styles[$b['type']] = path('plugins/' . basename(dirname($type->stylesheet())) . '/' . basename($type->stylesheet()));
            }
            if ($type->script()) {
                $scripts[$b['type']] = path('plugins/' . basename(dirname($type->script())) . '/' . basename($type->script()));
            }
        }
        $title = $profile['seo_title'] ?: $profile['title'];
        $desc = $profile['seo_description'] ?: mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string) $profile['bio']) ?? ''), 0, 160, '…');
        $canonical ??= $this->app->mode === 'domain' ? 'https://' . $this->app->req->host() . '/' : url($profile['slug']);
        $ogImage = $sampleBlocks !== null ? null : ($profile['og_image'] ?: $profile['avatar']);
        $owner = $sampleBlocks !== null ? null : $this->app->db()->one('SELECT name FROM users WHERE id = ?', [$profile['user_id']]);
        $body = View::render('public/profile', [
            'profile' => $profile,
            'theme' => $theme,
            'blocksHtml' => $html,
            'preview' => $preview,
            'meta' => [
                'title' => $title,
                'description' => $desc,
                'canonical' => $canonical,
                'image' => $ogImage ? ($this->app->mode === 'domain' ? 'https://' . $this->app->req->host() . '/media/' . $ogImage : url('media/' . $ogImage)) : null,
                'noindex' => $preview || (bool) $profile['noindex'] || !$profile['is_published'],
                'author' => $owner['name'] ?? null,
            ],
            'fontCss' => Themes::fontFaces([$theme['heading'], $theme['body']], $theme['custom_font'] ?? null),
            'pluginStyles' => array_values($styles),
            'pluginScripts' => array_values($scripts),
            'showBranding' => $sampleBlocks !== null ? false : (!$profile['hide_branding'] || !$this->app->entitlements()->allows($this->app->db()->one('SELECT * FROM users WHERE id = ?', [$profile['user_id']]) ?? [], 'remove_branding')),
            'isSample' => $sampleBlocks !== null,
            'siteName' => $this->app->settings()->get('site_name'),
            'reportUrl' => $this->app->mode === 'domain' ? null : path('report/' . $profile['slug']),
        ], 'layouts/public');
        $res = new \OviLink\Core\Response($body);
        $n = $this->app->nonce;
        $res->header('content-security-policy', "default-src 'self'; script-src 'self' 'nonce-$n'; style-src 'self' 'nonce-$n'; style-src-attr 'unsafe-inline'; img-src 'self' data:; media-src 'self'; font-src 'self'; connect-src 'self'; frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://open.spotify.com; form-action 'self'; base-uri 'none'; object-src 'none'; frame-ancestors " . ($preview ? "'self'" : "'none'"));
        if ($preview) {
            $res->header('x-frame-options', 'SAMEORIGIN');
            $res->header('cache-control', 'no-store');
        } else {
            $res->header('cache-control', 'no-cache');
        }
        return $res;
    }
}

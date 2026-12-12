<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;
use OviLink\Blocks\SocialIcons;

final class SocialBlock extends BlockType
{
    public function key(): string { return 'social'; }
    public function label(): string { return 'Social icons'; }
    public function description(): string { return 'A row of icons for your social profiles.'; }
    public function icon(): string { return 'at'; }
    public function category(): string { return 'links'; }
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'items', 'type' => 'list', 'label' => 'Profiles', 'max_items' => 24, 'required' => true, 'item_label' => 'platform', 'fields' => [
                ['name' => 'platform', 'type' => 'select', 'label' => 'Platform', 'options' => SocialIcons::options(), 'default' => 'instagram', 'required' => true],
                ['name' => 'url', 'type' => 'url', 'label' => 'Link or handle URL', 'required' => true, 'placeholder' => 'https://'],
            ]],
            ['name' => 'style', 'type' => 'select', 'label' => 'Style', 'options' => ['icons' => 'Icons', 'chips' => 'Labelled chips'], 'default' => 'icons'],
        ];
    }

    public function summary(array $d): string
    {
        $names = array_map(fn ($i) => SocialIcons::label($i['platform'] ?? ''), $d['items'] ?? []);
        return $names ? implode(', ', array_slice($names, 0, 5)) . (count($names) > 5 ? '…' : '') : 'No profiles yet';
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $chips = ($d['style'] ?? 'icons') === 'chips';
        $out = '<ul class="ovl-social' . ($chips ? ' is-chips' : '') . '" role="list">';
        foreach ($d['items'] as $item) {
            $label = SocialIcons::label($item['platform']);
            $out .= '<li><a ' . $ctx->linkAttrs($item['url'], $block, 'ovl-social__a') . ' aria-label="' . e($label) . '" title="' . e($label) . '">'
                . SocialIcons::svg($item['platform']) . ($chips ? '<span>' . e($label) . '</span>' : '') . '</a></li>';
        }
        return $out . '</ul>';
    }
}

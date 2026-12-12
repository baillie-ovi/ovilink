<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;
use OviLink\Blocks\SocialIcons;

final class LinkBlock extends BlockType
{
    public function key(): string { return 'link'; }
    public function label(): string { return 'Link'; }
    public function description(): string { return 'A button that sends visitors anywhere.'; }
    public function icon(): string { return 'link'; }
    public function category(): string { return 'links'; }
    public function supports(): array { return ['featured' => true, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true, 'max' => 100, 'placeholder' => 'My latest project'],
            ['name' => 'url', 'type' => 'url', 'label' => 'Link', 'required' => true, 'placeholder' => 'https://'],
            ['name' => 'subtitle', 'type' => 'text', 'label' => 'Subtitle', 'max' => 140, 'placeholder' => 'Optional short description'],
            ['name' => 'icon', 'type' => 'select', 'label' => 'Icon', 'options' => ['' => 'None'] + SocialIcons::options(), 'default' => ''],
            ['name' => 'thumbnail', 'type' => 'image', 'label' => 'Thumbnail'],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $lead = '';
        if (!empty($d['thumbnail'])) {
            $lead = '<span class="ovl-btn__thumb">' . $ctx->image($d['thumbnail'], '') . '</span>';
        } elseif (!empty($d['icon'])) {
            $lead = '<span class="ovl-btn__icon">' . SocialIcons::svg($d['icon']) . '</span>';
        }
        $sub = $d['subtitle'] !== '' ? '<span class="ovl-btn__sub">' . e($d['subtitle']) . '</span>' : '';
        return '<a ' . $ctx->linkAttrs($d['url'], $block, 'ovl-btn' . ($lead ? ' has-lead' : '')) . '>' . $lead
            . '<span class="ovl-btn__text"><span class="ovl-btn__title">' . e($d['title']) . '</span>' . $sub . '</span>'
            . '<span class="ovl-btn__arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></svg></span></a>';
    }
}

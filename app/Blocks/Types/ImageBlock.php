<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class ImageBlock extends BlockType
{
    public function key(): string { return 'image'; }
    public function label(): string { return 'Image'; }
    public function description(): string { return 'A single photo or graphic, optionally linked.'; }
    public function icon(): string { return 'image'; }
    public function category(): string { return 'media'; }
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'image', 'type' => 'image', 'label' => 'Image', 'required' => true],
            ['name' => 'alt', 'type' => 'text', 'label' => 'Description for screen readers', 'max' => 200, 'help' => 'Describe what the image shows.'],
            ['name' => 'caption', 'type' => 'text', 'label' => 'Caption', 'max' => 200],
            ['name' => 'url', 'type' => 'url', 'label' => 'Link (optional)'],
            ['name' => 'ratio', 'type' => 'select', 'label' => 'Shape', 'options' => ['auto' => 'Original', 'square' => 'Square', 'wide' => 'Wide 16:9', 'tall' => 'Portrait 4:5'], 'default' => 'auto'],
        ];
    }

    public function summary(array $d): string
    {
        return $d['caption'] ?: ($d['alt'] ?: 'Image');
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $img = $ctx->image($d['image'], $d['alt']);
        if (!empty($d['url'])) {
            $img = '<a ' . $ctx->linkAttrs($d['url'], $block) . '>' . $img . '</a>';
        }
        $cap = $d['caption'] !== '' ? '<figcaption>' . e($d['caption']) . '</figcaption>' : '';
        return '<figure class="ovl-image is-' . e($d['ratio'] ?: 'auto') . '">' . $img . $cap . '</figure>';
    }
}

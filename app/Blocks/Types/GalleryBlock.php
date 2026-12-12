<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class GalleryBlock extends BlockType
{
    public function key(): string { return 'gallery'; }
    public function label(): string { return 'Image gallery'; }
    public function description(): string { return 'Up to 12 images as a grid or swipeable carousel.'; }
    public function icon(): string { return 'gallery'; }
    public function category(): string { return 'media'; }
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'max' => 100],
            ['name' => 'layout', 'type' => 'select', 'label' => 'Layout', 'options' => ['grid' => 'Grid', 'carousel' => 'Carousel'], 'default' => 'grid'],
            ['name' => 'items', 'type' => 'list', 'label' => 'Images', 'max_items' => 12, 'required' => true, 'item_label' => 'alt', 'fields' => [
                ['name' => 'image', 'type' => 'image', 'label' => 'Image', 'required' => true],
                ['name' => 'alt', 'type' => 'text', 'label' => 'Description', 'max' => 200],
                ['name' => 'url', 'type' => 'url', 'label' => 'Link (optional)'],
            ]],
        ];
    }

    public function summary(array $d): string
    {
        return ($d['title'] ?: 'Gallery') . ' · ' . count($d['items'] ?? []) . ' images';
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $layout = $d['layout'] === 'carousel' ? 'carousel' : 'grid';
        $out = '<section class="ovl-gallery is-' . $layout . '"' . ($d['title'] !== '' ? ' aria-label="' . e($d['title']) . '"' : '') . '>';
        if ($d['title'] !== '') {
            $out .= '<h3 class="ovl-heading is-sm">' . e($d['title']) . '</h3>';
        }
        $out .= '<ul role="list"' . ($layout === 'carousel' ? ' tabindex="0"' : '') . '>';
        foreach ($d['items'] as $it) {
            $img = $ctx->image($it['image'], $it['alt']);
            $out .= '<li>' . ($it['url'] !== '' ? '<a ' . $ctx->linkAttrs($it['url'], $block) . '>' . $img . '</a>' : $img) . '</li>';
        }
        return $out . '</ul></section>';
    }
}

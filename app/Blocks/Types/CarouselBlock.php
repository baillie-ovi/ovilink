<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

/** A swipeable carousel of featured content. Works without JavaScript (CSS scroll-snap). */
final class CarouselBlock extends BlockType
{
    public function key(): string { return 'carousel'; }
    public function label(): string { return 'Carousel'; }
    public function description(): string { return 'Swipeable featured content: releases, posts, offers.'; }
    public function icon(): string { return 'layers'; }
    public function category(): string { return 'media'; }
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'type' => 'text', 'label' => 'Heading', 'max' => 80, 'placeholder' => 'Latest'],
            ['name' => 'style', 'type' => 'select', 'label' => 'Card style', 'options' => ['cover' => 'Image with caption overlay', 'card' => 'Image above text', 'wide' => 'Wide banner'], 'default' => 'cover'],
            ['name' => 'autoplay', 'type' => 'toggle', 'label' => 'Advance automatically', 'default' => false],
            ['name' => 'items', 'type' => 'list', 'label' => 'Slides', 'max_items' => 12, 'required' => true, 'item_label' => 'title', 'fields' => [
                ['name' => 'image', 'type' => 'image', 'label' => 'Image'],
                ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true, 'max' => 80],
                ['name' => 'subtitle', 'type' => 'text', 'label' => 'Caption', 'max' => 120],
                ['name' => 'url', 'type' => 'url', 'label' => 'Link'],
            ]],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $items = array_values(array_filter($d['items'] ?? [], fn ($i) => ($i['title'] ?? '') !== ''));
        if (!$items) {
            return '';
        }
        $style = in_array($d['style'], ['cover', 'card', 'wide'], true) ? $d['style'] : 'cover';
        $out = '<section class="ovl-carousel is-' . $style . '"' . (!empty($d['autoplay']) ? ' data-autoplay="1"' : '') . ' aria-roledescription="carousel" aria-label="' . e($d['title'] !== '' ? $d['title'] : 'Featured') . '">';
        if ($d['title'] !== '') {
            $out .= '<h2 class="ovl-carousel__title">' . e($d['title']) . '</h2>';
        }
        $out .= '<ul class="ovl-carousel__track" role="list" tabindex="0">';
        foreach ($items as $i => $it) {
            $inner = ($it['image'] ? '<span class="ovl-slide__img">' . $ctx->image($it['image'], '') . '</span>' : '<span class="ovl-slide__img is-empty"></span>')
                . '<span class="ovl-slide__text"><strong>' . e($it['title']) . '</strong>' . ($it['subtitle'] !== '' ? '<small>' . e($it['subtitle']) . '</small>' : '') . '</span>';
            $label = ' aria-roledescription="slide" aria-label="' . ($i + 1) . ' of ' . count($items) . '"';
            $out .= '<li class="ovl-slide"' . $label . '>' . ($it['url'] !== ''
                ? '<a ' . $ctx->linkAttrs($it['url'], $block, 'ovl-slide__a') . '>' . $inner . '</a>'
                : '<div class="ovl-slide__a">' . $inner . '</div>') . '</li>';
        }
        return $out . '</ul></section>';
    }
}

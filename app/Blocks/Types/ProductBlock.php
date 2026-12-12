<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class ProductBlock extends BlockType
{
    public function key(): string { return 'product'; }
    public function label(): string { return 'Product'; }
    public function description(): string { return 'Showcase something you sell, with price and buy button.'; }
    public function icon(): string { return 'bag'; }
    public function category(): string { return 'commerce'; }
    public function supports(): array { return ['featured' => true, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'image', 'type' => 'image', 'label' => 'Product image'],
            ['name' => 'image2', 'type' => 'image', 'label' => 'Second image'],
            ['name' => 'image3', 'type' => 'image', 'label' => 'Third image'],
            ['name' => 'title', 'type' => 'text', 'label' => 'Product name', 'required' => true, 'max' => 100],
            ['name' => 'price', 'type' => 'text', 'label' => 'Price', 'max' => 30, 'placeholder' => '£24.00'],
            ['name' => 'was_price', 'type' => 'text', 'label' => 'Original price (struck through)', 'max' => 30, 'placeholder' => '£32.00'],
            ['name' => 'rating', 'type' => 'select', 'label' => 'Rating', 'options' => ['' => 'None', '3' => '3 stars', '4' => '4 stars', '5' => '5 stars'], 'default' => ''],
            ['name' => 'badge', 'type' => 'text', 'label' => 'Badge', 'max' => 24, 'placeholder' => 'New'],
            ['name' => 'description', 'type' => 'textarea', 'label' => 'Description', 'max' => 400],
            ['name' => 'details', 'type' => 'textarea', 'label' => 'Highlights (one per line, shown on "Details")', 'max' => 600],
            ['name' => 'url', 'type' => 'url', 'label' => 'Shop link', 'required' => true],
            ['name' => 'button', 'type' => 'text', 'label' => 'Button label', 'max' => 30, 'default' => 'Buy now'],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $imgs = array_values(array_filter([$d['image'], $d['image2'] ?? '', $d['image3'] ?? '']));
        $media = '';
        if ($imgs) {
            $media = '<div class="ovl-product__media" data-gallery>' . ($d['badge'] !== '' ? '<span class="ovl-badge">' . e($d['badge']) . '</span>' : '');
            foreach ($imgs as $i => $f) {
                $media .= $ctx->image($f, $i === 0 ? $d['title'] : '', 'ovl-product__img' . ($i === 0 ? ' is-on' : ''));
            }
            if (count($imgs) > 1) {
                $media .= '<span class="ovl-product__dots" role="group" aria-label="Product images">';
                foreach ($imgs as $i => $f) {
                    $media .= '<button type="button" class="' . ($i === 0 ? 'is-on' : '') . '" aria-label="Image ' . ($i + 1) . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '"></button>';
                }
                $media .= '</span>';
            }
            $media .= '</div>';
        }
        $stars = '';
        if ((int) ($d['rating'] ?? 0) > 0) {
            $n = (int) $d['rating'];
            $stars = '<span class="ovl-stars" role="img" aria-label="' . $n . ' out of 5 stars">' . str_repeat('★', $n) . str_repeat('☆', 5 - $n) . '</span>';
        }
        $price = ($d['price'] !== '' ? '<span class="ovl-price">' . e($d['price']) . (($d['was_price'] ?? '') !== '' ? ' <s>' . e($d['was_price']) . '</s>' : '') . '</span>' : '');
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($d['details'] ?? '')) ?: [])));
        $more = $lines ? '<details class="ovl-product__more"><summary>Details</summary><ul>' . implode('', array_map(fn ($l) => '<li>' . e($l) . '</li>', array_slice($lines, 0, 8))) . '</ul></details>' : '';
        return '<article class="ovl-card ovl-product' . ($media ? '' : ' no-media') . '">' . $media . '<div class="ovl-product__body">'
            . '<div class="ovl-product__top"><h3>' . e($d['title']) . '</h3>' . $price . '</div>' . $stars
            . ($d['description'] !== '' ? '<p>' . nl2br(e($d['description']), false) . '</p>' : '') . $more
            . '<a ' . $ctx->linkAttrs($d['url'], $block, 'ovl-cta') . '>' . e($d['button'] ?: 'Buy now') . '</a></div></article>';
    }
}

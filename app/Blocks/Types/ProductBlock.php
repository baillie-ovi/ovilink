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
            ['name' => 'title', 'type' => 'text', 'label' => 'Product name', 'required' => true, 'max' => 100],
            ['name' => 'price', 'type' => 'text', 'label' => 'Price', 'max' => 30, 'placeholder' => '£24.00'],
            ['name' => 'badge', 'type' => 'text', 'label' => 'Badge', 'max' => 24, 'placeholder' => 'New'],
            ['name' => 'description', 'type' => 'textarea', 'label' => 'Description', 'max' => 400],
            ['name' => 'url', 'type' => 'url', 'label' => 'Shop link', 'required' => true],
            ['name' => 'button', 'type' => 'text', 'label' => 'Button label', 'max' => 30, 'default' => 'Buy now'],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $img = $d['image'] ? '<div class="ovl-product__media">' . $ctx->image($d['image'], $d['title']) . ($d['badge'] !== '' ? '<span class="ovl-badge">' . e($d['badge']) . '</span>' : '') . '</div>' : '';
        return '<article class="ovl-card ovl-product' . ($img ? '' : ' no-media') . '">' . $img . '<div class="ovl-product__body">'
            . '<div class="ovl-product__top"><h3>' . e($d['title']) . '</h3>' . ($d['price'] !== '' ? '<span class="ovl-price">' . e($d['price']) . '</span>' : '') . '</div>'
            . ($d['description'] !== '' ? '<p>' . nl2br(e($d['description']), false) . '</p>' : '')
            . '<a ' . $ctx->linkAttrs($d['url'], $block, 'ovl-cta') . '>' . e($d['button'] ?: 'Buy now') . '</a></div></article>';
    }
}

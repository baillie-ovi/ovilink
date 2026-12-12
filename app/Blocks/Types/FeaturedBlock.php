<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class FeaturedBlock extends BlockType
{
    public function key(): string { return 'featured'; }
    public function label(): string { return 'Featured content'; }
    public function description(): string { return 'A large spotlight card for your most important thing.'; }
    public function icon(): string { return 'star'; }
    public function category(): string { return 'links'; }
    public function supports(): array { return ['featured' => true, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'image', 'type' => 'image', 'label' => 'Cover image'],
            ['name' => 'eyebrow', 'type' => 'text', 'label' => 'Eyebrow', 'max' => 40, 'placeholder' => 'Out now'],
            ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true, 'max' => 120],
            ['name' => 'text', 'type' => 'textarea', 'label' => 'Description', 'max' => 400],
            ['name' => 'url', 'type' => 'url', 'label' => 'Link'],
            ['name' => 'button', 'type' => 'text', 'label' => 'Button label', 'max' => 30, 'default' => 'Take a look'],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $media = $d['image'] ? '<div class="ovl-feature__media">' . $ctx->image($d['image'], '') . '</div>' : '';
        $cta = $d['url'] !== '' ? '<a ' . $ctx->linkAttrs($d['url'], $block, 'ovl-cta') . '>' . e($d['button'] ?: 'Take a look') . '</a>' : '';
        return '<article class="ovl-card ovl-feature' . ($media ? ' has-media' : '') . '">' . $media . '<div class="ovl-feature__body">'
            . ($d['eyebrow'] !== '' ? '<span class="ovl-eyebrow">' . e($d['eyebrow']) . '</span>' : '')
            . '<h3>' . e($d['title']) . '</h3>' . ($d['text'] !== '' ? '<p>' . nl2br(e($d['text']), false) . '</p>' : '') . $cta . '</div></article>';
    }
}

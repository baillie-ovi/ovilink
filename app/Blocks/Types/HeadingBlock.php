<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class HeadingBlock extends BlockType
{
    public function key(): string { return 'heading'; }
    public function label(): string { return 'Heading'; }
    public function description(): string { return 'A section title to group your content.'; }
    public function icon(): string { return 'heading'; }
    public function category(): string { return 'content'; }

    public function fields(): array
    {
        return [
            ['name' => 'text', 'type' => 'text', 'label' => 'Heading', 'required' => true, 'max' => 120],
            ['name' => 'size', 'type' => 'select', 'label' => 'Size', 'options' => ['sm' => 'Small label', 'md' => 'Medium', 'lg' => 'Large'], 'default' => 'md'],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $tag = ($d['size'] ?? 'md') === 'lg' ? 'h2' : 'h3';
        return "<$tag class=\"ovl-heading is-" . e($d['size'] ?: 'md') . '">' . e($d['text']) . "</$tag>";
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class DividerBlock extends BlockType
{
    public function key(): string { return 'divider'; }
    public function label(): string { return 'Divider & spacer'; }
    public function description(): string { return 'A line, dots or empty space between sections.'; }
    public function icon(): string { return 'divider'; }
    public function category(): string { return 'layout'; }
    public function supports(): array { return ['featured' => false, 'schedule' => false, 'clicks' => false]; }

    public function fields(): array
    {
        return [
            ['name' => 'style', 'type' => 'select', 'label' => 'Style', 'options' => ['line' => 'Line', 'dots' => 'Dots', 'space' => 'Empty space'], 'default' => 'line'],
            ['name' => 'size', 'type' => 'select', 'label' => 'Spacing', 'options' => ['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'], 'default' => 'md'],
        ];
    }

    public function summary(array $d): string
    {
        return ['line' => 'Line', 'dots' => 'Dots', 'space' => 'Spacer'][$d['style']] ?? 'Divider';
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $style = in_array($d['style'], ['line', 'dots', 'space'], true) ? $d['style'] : 'line';
        $size = in_array($d['size'], ['sm', 'md', 'lg'], true) ? $d['size'] : 'md';
        return $style === 'dots'
            ? '<div class="ovl-divider is-dots is-' . $size . '" role="separator"><span></span><span></span><span></span></div>'
            : '<hr class="ovl-divider is-' . $style . ' is-' . $size . '"' . ($style === 'space' ? ' aria-hidden="true"' : '') . '>';
    }
}

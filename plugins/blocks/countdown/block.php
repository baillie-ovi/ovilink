<?php
declare(strict_types=1);

/*
 * Example community block: a countdown to a launch, release or event.
 * Use this folder as a template for your own blocks (see docs/blocks.md).
 */

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

return new class extends BlockType {
    public function key(): string { return 'countdown'; }
    public function label(): string { return 'Countdown'; }
    public function description(): string { return 'Count down to a launch, release or event.'; }
    public function icon(): string { return 'clock'; }
    public function category(): string { return 'engage'; }
    public function supports(): array { return ['featured' => true, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true, 'max' => 80, 'placeholder' => 'New album drops in'],
            ['name' => 'target', 'type' => 'datetime', 'label' => 'Date and time (UTC)', 'required' => true, 'placeholder' => '2027-03-01 18:00'],
            ['name' => 'done', 'type' => 'text', 'label' => 'Message when finished', 'max' => 80, 'default' => 'It’s here!'],
            ['name' => 'url', 'type' => 'url', 'label' => 'Link (optional)'],
        ];
    }

    public function stylesheet(): ?string { return __DIR__ . '/style.css'; }
    public function script(): ?string { return __DIR__ . '/script.js'; }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $ts = strtotime($d['target'] . ' UTC') ?: 0;
        $left = max(0, $ts - time());
        $days = intdiv($left, 86400);
        $hours = intdiv($left % 86400, 3600);
        $mins = intdiv($left % 3600, 60);
        $unit = static fn (int $n, string $l) => '<span><strong>' . $n . '</strong><small>' . $l . '</small></span>';
        $body = $left > 0
            ? '<div class="ovl-countdown__units" aria-hidden="true">' . $unit($days, 'days') . $unit($hours, 'hours') . $unit($mins, 'mins') . '</div>'
              . '<p class="ovl-sr">' . e(gmdate('j F Y, H:i', $ts)) . ' UTC</p>'
            : '<p class="ovl-countdown__done">' . e($d['done'] ?: 'It’s here!') . '</p>';
        $inner = '<h3>' . e($d['title']) . '</h3>' . $body;
        $attrs = 'class="ovl-card ovl-countdown" data-ovl-countdown="' . $ts . '" data-done="' . e($d['done'] ?: 'It’s here!') . '"';
        if (!empty($d['url'])) {
            return '<a ' . $ctx->linkAttrs($d['url'], $block) . ' ' . $attrs . '>' . $inner . '</a>';
        }
        return '<div ' . $attrs . '>' . $inner . '</div>';
    }
};

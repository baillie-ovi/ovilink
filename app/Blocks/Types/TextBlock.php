<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class TextBlock extends BlockType
{
    public function key(): string { return 'text'; }
    public function label(): string { return 'Text'; }
    public function description(): string { return 'A paragraph of text. Web addresses become links.'; }
    public function icon(): string { return 'text'; }
    public function category(): string { return 'content'; }

    public function fields(): array
    {
        return [
            ['name' => 'text', 'type' => 'textarea', 'label' => 'Text', 'required' => true, 'max' => 2000],
            ['name' => 'align', 'type' => 'select', 'label' => 'Alignment', 'options' => ['inherit' => 'Theme default', 'left' => 'Left', 'center' => 'Centre'], 'default' => 'inherit'],
        ];
    }

    public static function format(string $text): string
    {
        $paras = preg_split('/\n{2,}/', str_replace("\r", '', $text)) ?: [];
        $out = '';
        foreach ($paras as $p) {
            $html = e($p);
            // Linkify escaped text conservatively: only https?:// URLs.
            $html = preg_replace_callback('#\bhttps?://[^\s<>"\']+[^\s<>"\'.,;:!?)]#u', static function ($m) {
                $url = html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (\OviLink\Core\UrlGuard::cleanLink($url) === null) {
                    return $m[0];
                }
                return '<a href="' . e($url) . '" target="_blank" rel="noopener ugc nofollow">' . $m[0] . '</a>';
            }, $html) ?? $html;
            $out .= '<p>' . nl2br($html, false) . '</p>';
        }
        return $out;
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $align = in_array($d['align'] ?? '', ['left', 'center'], true) ? ' is-' . $d['align'] : '';
        return '<div class="ovl-text' . $align . '">' . self::format($d['text']) . '</div>';
    }
}

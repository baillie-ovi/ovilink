<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class ContactBlock extends BlockType
{
    public function key(): string { return 'contact'; }
    public function label(): string { return 'Contact card'; }
    public function description(): string { return 'Email, phone and a "Save contact" button (vCard).'; }
    public function icon(): string { return 'card'; }
    public function category(): string { return 'engage'; }
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => true]; }

    public function fields(): array
    {
        return [
            ['name' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'max' => 100],
            ['name' => 'role', 'type' => 'text', 'label' => 'Role or company', 'max' => 120],
            ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'max' => 190],
            ['name' => 'phone', 'type' => 'text', 'label' => 'Phone', 'max' => 30],
            ['name' => 'website', 'type' => 'url', 'label' => 'Website', 'web_only' => true],
            ['name' => 'location', 'type' => 'text', 'label' => 'Location', 'max' => 120],
            ['name' => 'vcard', 'type' => 'toggle', 'label' => 'Show "Save contact" button', 'default' => true],
        ];
    }

    protected function validate(array $c): array
    {
        if ($c['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{5,30}$/', $c['phone'])) {
            return ['phone' => 'Use digits, spaces and an optional leading +.'];
        }
        return [];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $rows = '';
        if ($d['email'] !== '') {
            $rows .= '<a ' . $ctx->linkAttrs('mailto:' . $d['email'], $block, 'ovl-contact__row') . '><span>Email</span><strong>' . e($d['email']) . '</strong></a>';
        }
        if ($d['phone'] !== '') {
            $rows .= '<a ' . $ctx->linkAttrs('tel:' . preg_replace('/[^0-9+]/', '', $d['phone']), $block, 'ovl-contact__row') . '><span>Phone</span><strong>' . e($d['phone']) . '</strong></a>';
        }
        if ($d['website'] !== '') {
            $rows .= '<a ' . $ctx->linkAttrs($d['website'], $block, 'ovl-contact__row') . '><span>Web</span><strong>' . e(preg_replace('#^https?://(www\.)?#', '', rtrim($d['website'], '/'))) . '</strong></a>';
        }
        if ($d['location'] !== '') {
            $rows .= '<div class="ovl-contact__row"><span>Based in</span><strong>' . e($d['location']) . '</strong></div>';
        }
        $btn = !empty($d['vcard']) && !empty($block['id']) ? '<a class="ovl-cta is-ghost" href="' . e(path('vcard/' . (int) $block['id'])) . '" download>Save contact</a>' : '';
        return '<section class="ovl-card ovl-contact" aria-label="Contact details"><header><strong>' . e($d['name']) . '</strong>'
            . ($d['role'] !== '' ? '<span>' . e($d['role']) . '</span>' : '') . '</header>' . $rows . $btn . '</section>';
    }

    /** RFC 6350 vCard text. */
    public static function vcard(array $d): string
    {
        $esc = static fn (string $s) => str_replace(["\\", "\n", ',', ';'], ['\\\\', '\\n', '\\,', '\;'], $s);
        $lines = ['BEGIN:VCARD', 'VERSION:4.0', 'FN:' . $esc($d['name'])];
        if ($d['role'] !== '') {
            $lines[] = 'TITLE:' . $esc($d['role']);
        }
        if ($d['email'] !== '') {
            $lines[] = 'EMAIL:' . $esc($d['email']);
        }
        if ($d['phone'] !== '') {
            $lines[] = 'TEL;VALUE=uri:tel:' . preg_replace('/[^0-9+]/', '', $d['phone']);
        }
        if ($d['website'] !== '') {
            $lines[] = 'URL:' . $d['website'];
        }
        if ($d['location'] !== '') {
            $lines[] = 'ADR:;;;' . $esc($d['location']) . ';;;';
        }
        $lines[] = 'END:VCARD';
        return implode("\r\n", $lines) . "\r\n";
    }
}

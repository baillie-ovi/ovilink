<?php
declare(strict_types=1);

namespace OviLink\Blocks\Types;

use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

final class SignupBlock extends BlockType
{
    public function key(): string { return 'signup'; }
    public function label(): string { return 'Email signup'; }
    public function description(): string { return 'Collect email addresses. Export them any time as CSV.'; }
    public function icon(): string { return 'mail'; }
    public function category(): string { return 'engage'; }

    public function fields(): array
    {
        return [
            ['name' => 'heading', 'type' => 'text', 'label' => 'Heading', 'max' => 100, 'default' => 'Join my newsletter'],
            ['name' => 'text', 'type' => 'textarea', 'label' => 'Description', 'max' => 300],
            ['name' => 'button', 'type' => 'text', 'label' => 'Button label', 'max' => 30, 'default' => 'Subscribe'],
            ['name' => 'collect_name', 'type' => 'toggle', 'label' => 'Ask for a first name', 'default' => false],
            ['name' => 'success', 'type' => 'text', 'label' => 'Thank-you message', 'max' => 160, 'default' => 'Thanks — you’re on the list.'],
            ['name' => 'consent', 'type' => 'text', 'label' => 'Consent note', 'max' => 200, 'default' => 'I’ll only email you about my work. Unsubscribe any time.'],
        ];
    }

    public function summary(array $d): string
    {
        return $d['heading'] ?: 'Email signup';
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        $id = (int) ($block['id'] ?? 0);
        $notice = $ctx->notice($id);
        $inner = $notice !== null
            ? '<p class="ovl-signup__done" role="status">' . e($notice) . '</p>'
            : '<form class="ovl-signup__form" method="post" action="' . e(path('s/' . $id)) . '" data-ovl-signup>'
              . '<input type="hidden" name="_ft" value="' . e($ctx->formToken('signup:' . $id)) . '">'
              . '<div class="ovl-hp" aria-hidden="true"><label>Leave empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
              . (!empty($d['collect_name']) ? '<label class="ovl-field"><span>First name</span><input type="text" name="name" maxlength="120" autocomplete="given-name"></label>' : '')
              . '<div class="ovl-signup__row"><label class="ovl-field"><span class="ovl-sr">Email address</span><input type="email" name="email" required maxlength="190" placeholder="you@example.com" autocomplete="email"></label>'
              . '<button type="submit" class="ovl-cta"' . ($ctx->preview ? ' disabled title="Disabled in preview"' : '') . '>' . e($d['button'] ?: 'Subscribe') . '</button></div>'
              . ($d['consent'] !== '' ? '<p class="ovl-signup__consent">' . e($d['consent']) . '</p>' : '')
              . '<p class="ovl-signup__msg" role="status" aria-live="polite" data-success="' . e($d['success'] ?: 'Thanks!') . '"></p></form>';
        return '<section class="ovl-card ovl-signup" id="b' . $id . '">' . ($d['heading'] !== '' ? '<h3>' . e($d['heading']) . '</h3>' : '')
            . ($d['text'] !== '' ? '<p>' . e($d['text']) . '</p>' : '') . $inner . '</section>';
    }
}

# Blocks & plugins

Every piece of a profile is a **block**. Built-in blocks and community blocks
use the same API, so anything core can do, a plugin can do.

## Anatomy

```
plugins/blocks/countdown/
├── block.php    # returns new class extends OviLink\Blocks\BlockType { … }
├── style.css    # optional, loaded only on pages that use the block
├── script.js    # optional progressive enhancement
└── README.md
```

```php
<?php
use OviLink\Blocks\BlockType;
use OviLink\Blocks\RenderContext;

return new class extends BlockType {
    public function key(): string { return 'quote'; }          // unique, a-z0-9-
    public function label(): string { return 'Quote'; }
    public function description(): string { return 'A pull quote with attribution.'; }
    public function icon(): string { return 'text'; }          // name from views/partials/icons.php
    public function category(): string { return 'content'; }   // links|content|media|commerce|engage|layout
    public function supports(): array { return ['featured' => false, 'schedule' => true, 'clicks' => false]; }

    public function fields(): array
    {
        return [
            ['name' => 'quote', 'type' => 'textarea', 'label' => 'Quote', 'required' => true, 'max' => 400],
            ['name' => 'by', 'type' => 'text', 'label' => 'Attribution', 'max' => 80],
        ];
    }

    public function render(array $d, RenderContext $ctx, array $block): string
    {
        return '<blockquote class="ovl-card" style="padding:18px 20px">' . e($d['quote'])
            . ($d['by'] !== '' ? '<footer>— ' . e($d['by']) . '</footer>' : '') . '</blockquote>';
    }
};
```

Drop the folder in `plugins/blocks/`. It appears in the builder's *Add block*
sheet and in `GET /api/v1/block-types`. A plugin that throws while loading is
skipped and reported under *Admin → System health*.

## Field types

| Type | Stored value | Notes |
|---|---|---|
| `text`, `textarea` | string | `max` length (defaults 200 / 2000); control characters stripped |
| `url` | string | Validated by `UrlGuard::cleanLink` (http/https/mailto/tel/sms only). `web_only => true` requires http(s) |
| `email` | string | |
| `image` | upload filename | Must belong to the editing user |
| `select` | key of `options` | |
| `toggle` | bool | |
| `color` | `#RRGGBB` | |
| `datetime` | string | Anything `strtotime` accepts |
| `list` | array of objects | Repeating group with its own `fields`, `max_items`, and `item_label` (field shown in the editor header) |

Common keys: `name`, `label`, `required`, `default`, `placeholder`, `help`.
For cross-field rules, override `protected function validate(array $clean): array`
and return `['field' => 'message']`.

## Rendering rules

- **Escape everything** with `e()`. Data is validated, but treat it as hostile anyway.
- Use `$ctx->linkAttrs($url, $block, 'class')` for outbound links. It adds safe
  `rel`/`target` and anonymous click tracking.
- Use `$ctx->image($filename, $alt)` for images.
- Use theme variables (`var(--text)`, `--muted`, `--accent`, `--accent-text`,
  `--surface`, `--border`, `--radius`, `--font-h`, `--font-b`) so your block fits all 14 themes.
- No inline `<script>`: the CSP blocks it. Ship `script.js` and return its path from `script()`.
- Third-party iframes are limited by the profile CSP (`frame-src`). Plugins that need
  other origins should be proposed as a core change.
- `$ctx->preview` is true inside the builder preview.

## Testing a block

```php
$type = require 'plugins/blocks/quote/block.php';
$clean = $type->sanitize(['quote' => 'Hello'], $blockContext);
```

See `tests/unit/BlocksAndThemesTest.php` for examples.

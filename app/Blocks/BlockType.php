<?php
declare(strict_types=1);

namespace OviLink\Blocks;

use OviLink\Core\HttpException;
use OviLink\Core\UrlGuard;

/**
 * Base class for every content block — built-in or community.
 *
 * A block type declares:
 *   - key/label/icon/category    identity in the builder
 *   - fields()                    declarative editor schema (also drives validation)
 *   - render()                    server-side HTML for public profiles
 *
 * See docs/blocks.md for the full extension guide.
 */
abstract class BlockType
{
    /** Unique machine name, a-z0-9 and dashes. */
    abstract public function key(): string;

    abstract public function label(): string;

    /**
     * Editor fields. Supported types: text, textarea, url, email, image,
     * select, toggle, color, datetime, list (repeating group with 'fields').
     */
    abstract public function fields(): array;

    /** Produce safe HTML. All user data must be escaped with e(). */
    abstract public function render(array $data, RenderContext $ctx, array $block): string;

    public function description(): string
    {
        return '';
    }

    /** Name of an icon in views/partials/icons.php. */
    public function icon(): string
    {
        return 'square';
    }

    /** links | content | media | commerce | engage | layout */
    public function category(): string
    {
        return 'content';
    }

    /** featured: can be highlighted; schedule: start/end dates; clicks: count clicks. */
    public function supports(): array
    {
        return ['featured' => false, 'schedule' => true, 'clicks' => false];
    }

    /** Optional absolute path to a CSS file shipped with a plugin block. */
    public function stylesheet(): ?string
    {
        return null;
    }

    /** Optional absolute path to a JS file shipped with a plugin block. */
    public function script(): ?string
    {
        return null;
    }

    /** One-line summary shown in the builder's block list. */
    public function summary(array $data): string
    {
        foreach (['title', 'text', 'heading', 'name', 'label', 'url'] as $k) {
            if (!empty($data[$k]) && is_string($data[$k])) {
                return mb_strimwidth($data[$k], 0, 70, '…');
            }
        }
        return $this->label();
    }

    public function defaults(): array
    {
        $out = [];
        foreach ($this->fields() as $f) {
            $out[$f['name']] = $f['default'] ?? match ($f['type']) {
                'toggle' => false,
                'list' => [],
                default => '',
            };
        }
        return $out;
    }

    /** Extra cross-field validation. Return [field => message]. */
    protected function validate(array $clean): array
    {
        return [];
    }

    /** Validate + normalise editor input against fields(). */
    final public function sanitize(array $input, BlockContext $ctx): array
    {
        $errors = [];
        $clean = $this->sanitizeFields($this->fields(), $input, $ctx, $errors, '');
        if (!$errors) {
            $errors = $this->validate($clean);
        }
        if ($errors) {
            throw new HttpException(422, 'Please check the block settings', $errors);
        }
        // Appearance options shared by every block type (reserved "_" keys).
        $size = (string) ($input['_size'] ?? '');
        if (isset(self::SIZES[$size]) && $size !== '') {
            $clean['_size'] = $size;
        }
        $anim = (string) ($input['_anim'] ?? '');
        if (isset(self::ANIMS[$anim]) && $anim !== '') {
            $clean['_anim'] = $anim;
        }
        return $clean;
    }

    /** Bento/grid footprint of a block. */
    public const SIZES = ['' => 'Automatic', 'half' => 'Half width', 'wide' => 'Full width', 'tall' => 'Tall (2 rows)', 'big' => 'Large (2×2)'];

    /** Per-block animation. */
    public const ANIMS = ['' => 'Theme default', 'none' => 'None', 'pulse' => 'Pulse', 'shine' => 'Shine', 'wiggle' => 'Wiggle', 'glow' => 'Glow', 'float' => 'Float', 'bounce' => 'Bounce'];

    private function sanitizeFields(array $fields, array $input, BlockContext $ctx, array &$errors, string $prefix): array
    {
        $clean = [];
        foreach ($fields as $f) {
            $name = $f['name'];
            $key = $prefix . $name;
            $raw = $input[$name] ?? ($f['default'] ?? null);
            $required = !empty($f['required']);
            switch ($f['type']) {
                case 'toggle':
                    $clean[$name] = in_array($raw, [true, 1, '1', 'true', 'on'], true);
                    break;
                case 'list':
                    $items = is_array($raw) ? array_values($raw) : [];
                    $max = $f['max_items'] ?? 20;
                    if (count($items) > $max) {
                        $errors[$key] = "Add at most $max items.";
                        $items = array_slice($items, 0, $max);
                    }
                    if ($required && !$items) {
                        $errors[$key] = 'Add at least one item.';
                    }
                    $clean[$name] = [];
                    foreach ($items as $i => $item) {
                        $clean[$name][] = $this->sanitizeFields($f['fields'], is_array($item) ? $item : [], $ctx, $errors, "$key.$i.");
                    }
                    break;
                default:
                    $v = is_scalar($raw) ? trim((string) $raw) : '';
                    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
                    if ($v === '') {
                        if ($required) {
                            $errors[$key] = ($f['label'] ?? $name) . ' is required.';
                        }
                        $clean[$name] = '';
                        break;
                    }
                    $max = $f['max'] ?? match ($f['type']) {
                        'textarea' => 2000,
                        'url' => 2048,
                        default => 200,
                    };
                    if (mb_strlen($v) > $max) {
                        $errors[$key] = "Keep this under $max characters.";
                        break;
                    }
                    switch ($f['type']) {
                        case 'url':
                            $u = UrlGuard::cleanLink($v);
                            if ($u === null) {
                                $errors[$key] = 'Enter a valid link (https://…, an email or a phone number).';
                            } elseif (!empty($f['web_only']) && !preg_match('#^https?://#i', $u)) {
                                $errors[$key] = 'Enter a web address starting with https://';
                            } else {
                                $v = $u;
                            }
                            break;
                        case 'email':
                            if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
                                $errors[$key] = 'Enter a valid email address.';
                            }
                            break;
                        case 'image':
                            if (!preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif)$/', $v) || !$ctx->ownsUpload($v)) {
                                $errors[$key] = 'Choose an image you have uploaded.';
                            }
                            break;
                        case 'select':
                            if (!array_key_exists($v, $f['options'] ?? [])) {
                                $errors[$key] = 'Choose a valid option.';
                            }
                            break;
                        case 'color':
                            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                                $errors[$key] = 'Use a hex colour like #1A2B3C.';
                            }
                            break;
                        case 'datetime':
                            if (strtotime($v) === false) {
                                $errors[$key] = 'Enter a valid date and time.';
                            }
                            break;
                    }
                    $clean[$name] = $v;
            }
        }
        return $clean;
    }

    /** Public description of the type for the builder UI. */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'description' => $this->description(),
            'icon' => $this->icon(),
            'category' => $this->category(),
            'fields' => $this->fields(),
            'defaults' => $this->defaults(),
            'supports' => $this->supports(),
            'sizes' => self::SIZES,
            'anims' => self::ANIMS,
        ];
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Blocks;

/**
 * Everything a block needs while rendering a public profile.
 */
final class RenderContext
{
    public array $notices = [];

    public function __construct(
        public readonly array $profile,
        public readonly array $theme,
        public readonly bool $preview,
        private \Closure $formToken,
    ) {
    }

    public function formToken(string $scope): string
    {
        return ($this->formToken)($scope);
    }

    /** Escaped attributes for an outbound link with privacy-friendly click tracking. */
    public function linkAttrs(string $url, array $block, string $class = ''): string
    {
        $isWeb = (bool) preg_match('#^https?://#i', $url);
        $attrs = 'href="' . e($url) . '"';
        if ($class !== '') {
            $attrs .= ' class="' . e($class) . '"';
        }
        if ($isWeb) {
            $attrs .= ' target="_blank" rel="noopener ugc"';
        }
        if (!empty($block['id'])) {
            $attrs .= ' data-ovl-b="' . (int) $block['id'] . '"';
        }
        return $attrs;
    }

    public function image(?string $file, string $alt = '', string $class = '', string $loading = 'lazy'): string
    {
        $src = media_url($file);
        if (!$src) {
            return '';
        }
        return '<img src="' . e($src) . '" alt="' . e($alt) . '"' . ($class ? ' class="' . e($class) . '"' : '') . ' loading="' . $loading . '" decoding="async">';
    }

    public function notice(int $blockId): ?string
    {
        return $this->notices[$blockId] ?? null;
    }
}

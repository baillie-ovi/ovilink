<?php
declare(strict_types=1);

namespace OviLink\Blocks;

/**
 * Holds every available block type. Built-ins are registered first, then
 * community blocks are discovered from plugins/blocks/<name>/block.php,
 * each of which must `return new class extends \OviLink\Blocks\BlockType {...}`.
 */
final class BlockRegistry
{
    /** @var array<string, BlockType> */
    private array $types = [];
    private array $pluginErrors = [];

    public static function withDefaults(?string $pluginDir = null): self
    {
        $r = new self();
        foreach ([
            Types\LinkBlock::class, Types\FeaturedBlock::class, Types\SocialBlock::class, Types\HeadingBlock::class,
            Types\TextBlock::class, Types\ImageBlock::class, Types\GalleryBlock::class, Types\VideoBlock::class,
            Types\ProductBlock::class, Types\CarouselBlock::class, Types\ContactBlock::class, Types\SignupBlock::class, Types\DividerBlock::class,
        ] as $cls) {
            $r->register(new $cls());
        }
        $r->loadPlugins($pluginDir ?? OVILINK_ROOT . '/plugins/blocks');
        return $r;
    }

    public function register(BlockType $type): void
    {
        $key = $type->key();
        if (!preg_match('/^[a-z][a-z0-9-]{1,39}$/', $key)) {
            throw new \InvalidArgumentException("Invalid block key '$key'");
        }
        if (isset($this->types[$key])) {
            throw new \InvalidArgumentException("Block type '$key' is already registered");
        }
        $this->types[$key] = $type;
    }

    public function loadPlugins(string $dir): void
    {
        if (\OviLink\Core\Env::bool('PLUGINS_DISABLED')) {
            return;
        }
        foreach (glob($dir . '/*/block.php') ?: [] as $file) {
            try {
                $type = (static fn () => require $file)();
                if (!$type instanceof BlockType) {
                    throw new \RuntimeException('block.php must return a BlockType instance');
                }
                $this->register($type);
            } catch (\Throwable $e) {
                $this->pluginErrors[basename(dirname($file))] = $e->getMessage();
                error_log('OviLink plugin ' . basename(dirname($file)) . ' failed: ' . $e->getMessage());
            }
        }
    }

    public function get(string $key): ?BlockType
    {
        return $this->types[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    /** @return array<string, BlockType> */
    public function all(): array
    {
        return $this->types;
    }

    public function pluginErrors(): array
    {
        return $this->pluginErrors;
    }

    public function forClient(): array
    {
        return array_values(array_map(fn (BlockType $t) => $t->toArray(), $this->types));
    }
}

<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Small regex router. Patterns use {name} for a path segment and
 * {name:regex} for a custom constraint.
 */
final class Router
{
    private array $routes = [];

    public function add(string|array $methods, string $pattern, callable|array $handler, array $opts = []): void
    {
        $regex = self::compile($pattern);
        foreach ((array) $methods as $m) {
            $this->routes[] = [strtoupper($m), '#^' . $regex . '$#u', $handler, $opts];
        }
    }

    /** Convert "/x/{id:\d+}" to a regex, allowing braces inside constraints. */
    private static function compile(string $pattern): string
    {
        $out = '';
        $len = strlen($pattern);
        for ($i = 0; $i < $len; $i++) {
            $ch = $pattern[$i];
            if ($ch !== '{') {
                $out .= preg_quote($ch, '#');
                continue;
            }
            $depth = 1;
            $j = $i + 1;
            while ($j < $len && $depth > 0) {
                $depth += $pattern[$j] === '{' ? 1 : ($pattern[$j] === '}' ? -1 : 0);
                $j++;
            }
            $inner = substr($pattern, $i + 1, $j - $i - 2);
            [$name, $constraint] = array_pad(explode(':', $inner, 2), 2, '[^/]+');
            $out .= '(?P<' . $name . '>' . $constraint . ')';
            $i = $j - 1;
        }
        return $out;
    }

    public function get(string $p, callable|array $h, array $o = []): void
    {
        $this->add(['GET', 'HEAD'], $p, $h, $o);
    }

    public function post(string $p, callable|array $h, array $o = []): void
    {
        $this->add('POST', $p, $h, $o);
    }

    /** @return array{0: callable|array|null, 1: array, 2: array, 3: bool} handler, params, opts, methodMismatch */
    public function match(string $method, string $path): array
    {
        $mismatch = false;
        foreach ($this->routes as [$m, $regex, $handler, $opts]) {
            if (preg_match($regex, $path, $mm)) {
                if ($m !== $method) {
                    $mismatch = true;
                    continue;
                }
                return [$handler, array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY), $opts, false];
            }
        }
        return [null, [], [], $mismatch];
    }
}

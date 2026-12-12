<?php
declare(strict_types=1);

namespace OviLink\Controllers;

use OviLink\App;
use OviLink\Core\HttpException;
use OviLink\Core\Response;
use OviLink\Core\View;

abstract class Controller
{
    public function __construct(protected App $app)
    {
    }

    protected function view(string $template, array $data = [], string $layout = 'layouts/app', int $status = 200): Response
    {
        return new Response(View::render($template, $data, $layout), $status);
    }

    protected function user(): array
    {
        $u = $this->app->auth()->user();
        if (!$u) {
            throw new HttpException(401);
        }
        return $u;
    }

    protected function back(string $fallback = '/dashboard'): Response
    {
        return Response::redirect($this->app->safeBack() ?? path($fallback));
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect(path($to));
    }

    /** Only allow local, same-site "next" redirects (prevents open redirects). */
    protected function safeNext(?string $next, string $fallback = '/dashboard'): string
    {
        if (is_string($next) && preg_match('#^/(?![/\\\\])[A-Za-z0-9/_.?=&%-]*$#', $next)) {
            return path($next);
        }
        return path($fallback);
    }

    protected function ownedProfile(int|string $id): array
    {
        return $this->app->profiles()->owned((int) $id, $this->user());
    }
}

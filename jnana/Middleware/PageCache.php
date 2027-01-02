<?php

declare(strict_types=1);

namespace Jnana\Middleware;

use Jnana\Http\Request;
use Jnana\Http\Response;

/** Decides which pages CacheSaveMiddleware and CacheServeMiddleware may share between visitors. */
final class PageCache
{
    /** Only plain page views of visitors who are not signed in and have no message or form error waiting. */
    public static function mayUse(Request $request): bool
    {
        return $request->getMethod() === 'GET'
            && empty($_SESSION['user'])
            && empty($_SESSION['_flash_messages'])
            && empty($_SESSION['_errors'])
            && empty($_SESSION['_old_input']);
    }

    public static function mayStore(Response $response): bool
    {
        $body = $response->getBody();
        if ($response->getStatusCode() !== 200 || $response->isFileStreaming() || $response->isCacheHit() || !is_string($body)) {
            return false;
        }

        foreach ($response->getHeaders() as $name => $value) {
            $name = strtolower((string) $name);
            if ($name === 'set-cookie' || ($name === 'cache-control' && preg_match('/no-store|private/i', $value))) {
                return false;
            }
        }

        // A form token belongs to one visitor only.
        return !str_contains($body, 'easy-csrf-token') && !str_contains($body, 'name="csrf-token"');
    }

    public static function key(Request $request): string
    {
        return hash('sha256', implode("\0", [
            $request->getHeader('host') ?? '',
            $request->getFullUri(),
            $request->getHeader('accept') ?? '',
            $request->isAjax() ? 'ajax' : '',
        ]));
    }
}

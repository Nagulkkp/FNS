<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class AppCache
{
    private const VERSION_KEY = 'fns:data_v';

    /**
     * Current monotonic cache-busting version.
     */
    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    /**
     * Bump version so all read caches invalidate cleanly in O(1).
     */
    public static function bump(): void
    {
        $next = self::version() + 1;
        Cache::forever(self::VERSION_KEY, $next);
    }

    /**
     * Remember a value scoped by the active data version and active sheet.
     */
    public static function remember(string $key, int $seconds, callable $callback): mixed
    {
        $scoped = 'fns:v' . self::version() . ':s' . SheetContext::activeId() . ':' . $key;

        return Cache::remember($scoped, $seconds, $callback);
    }
}

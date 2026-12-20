<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AppCache
{
    private const VERSION_KEY = 'fns:data_v';

    private static ?int $requestVersion = null;

    private static bool $bumpPending = false;

    private static bool $commitHookRegistered = false;

    /** @var array<int, int> */
    private static array $txVersionSnapshots = [];

    /**
     * Reset per-request memoized cache state (called on every HTTP request start).
     */
    public static function resetRequestCache(): void
    {
        self::$requestVersion = null;
        self::$bumpPending = false;
        self::$commitHookRegistered = false;
        self::$txVersionSnapshots = [];
    }

    /**
     * Roll back an uncommitted version bump if the active DB transaction or savepoint aborts.
     */
    public static function rollbackPendingBump(): void
    {
        $level = DB::transactionLevel();
        $rolledBackLevels = array_filter(array_keys(self::$txVersionSnapshots), fn (int $lvl) => $lvl > $level);

        if (! empty($rolledBackLevels)) {
            $lowest = min($rolledBackLevels);
            self::$requestVersion = self::$txVersionSnapshots[$lowest];
            foreach ($rolledBackLevels as $lvl) {
                unset(self::$txVersionSnapshots[$lvl]);
            }
        }

        if (empty(self::$txVersionSnapshots)) {
            self::$bumpPending = false;
            self::$commitHookRegistered = false;
        }
    }

    /**
     * Current monotonic cache-busting version (memoized per request).
     */
    public static function version(): int
    {
        if (self::$requestVersion !== null) {
            return self::$requestVersion;
        }

        return self::$requestVersion = (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    /**
     * Bump version so all read caches invalidate cleanly in O(1).
     *
     * Inside a DB transaction, multiple writes coalesce into a single
     * Cache::forever() call flushed once after commit.
     */
    public static function bump(): void
    {
        $current = self::version();
        $level   = DB::transactionLevel();

        if ($level > 0) {
            if (! isset(self::$txVersionSnapshots[$level])) {
                self::$txVersionSnapshots[$level] = $current;
            }

            self::$requestVersion = $current + 1;
            self::$bumpPending = true;

            if (! self::$commitHookRegistered) {
                self::$commitHookRegistered = true;
                DB::afterCommit(function (): void {
                    if (! self::$bumpPending) {
                        return;
                    }

                    self::$bumpPending = false;
                    self::$commitHookRegistered = false;
                    self::$txVersionSnapshots = [];

                    if (self::$requestVersion !== null) {
                        Cache::forever(self::VERSION_KEY, self::$requestVersion);
                    }
                });
            }

            return;
        }

        self::$requestVersion = $current + 1;
        Cache::forever(self::VERSION_KEY, self::$requestVersion);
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

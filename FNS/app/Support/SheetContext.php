<?php

namespace App\Support;

use App\Models\Sheet;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SheetContext
{
    public const ACTIVE_SHEETS_CACHE_KEY = 'fns:sheets_active';

    private static ?int $forcedSheetId = null;

    /** @var array<string, Collection<int, Sheet>> */
    private static array $accessibleCache = [];

    /**
     * Temporarily force a sheet ID (useful in Artisan commands and tests).
     */
    public static function force(?int $sheetId): void
    {
        self::$forcedSheetId = $sheetId;
        self::reset();
    }

    /**
     * Clear the request-scoped cached sheet resolution (and optionally the persistent sheets cache).
     */
    public static function reset(bool $forgetPersistent = false, bool $resetRequestCache = true): void
    {
        self::$accessibleCache = [];
        app()->forgetInstance('fns.active_sheet');
        app()->forgetInstance('fns.active_sheet_id');
        app()->forgetInstance('fns.all_active_sheets');

        if ($resetRequestCache) {
            AppCache::resetRequestCache();
        }

        if ($forgetPersistent) {
            Cache::forget(self::ACTIVE_SHEETS_CACHE_KEY);
        }
    }

    /**
     * Switch the active sheet in session (validates user access).
     */
    public static function switchTo(Sheet $sheet, ?User $user = null): void
    {
        $user ??= auth()->user();
        if ($user && ! self::canAccess($user, $sheet)) {
            abort(403, 'You do not have access to this sheet.');
        }

        if ($sheet->status !== 'active') {
            abort(404);
        }

        if (session()->isStarted()) {
            session()->put('active_sheet_id', $sheet->id);
        }

        self::reset();
        app()->instance('fns.active_sheet_id', (int) $sheet->id);
        app()->instance('fns.active_sheet', $sheet);
    }

    /**
     * Active sheet ID for the current request / session / command.
     */
    public static function activeId(): int
    {
        if (self::$forcedSheetId !== null) {
            return self::$forcedSheetId;
        }

        if (app()->bound('fns.active_sheet_id')) {
            return (int) app()->make('fns.active_sheet_id');
        }

        $sheet = self::active();

        return (int) $sheet->id;
    }

    /**
     * Active Sheet model for the current request / session / command.
     */
    public static function active(): Sheet
    {
        if (self::$forcedSheetId !== null) {
            $forced = Sheet::find(self::$forcedSheetId);
            if ($forced) {
                return $forced;
            }
        }

        if (app()->bound('fns.active_sheet')) {
            return app()->make('fns.active_sheet');
        }

        $user = auth()->user();
        $accessible = self::accessibleFor($user);

        $requestedId = null;
        if (request()->is('api/*')) {
            $headerId = request()->header('X-Sheet-Id') ?? request()->query('sheet_id');
            if ($headerId && is_numeric($headerId)) {
                $requestedId = (int) $headerId;
            }
        } elseif (session()->isStarted() && session()->has('active_sheet_id')) {
            $requestedId = (int) session('active_sheet_id');
        }

        $picked = $requestedId ? $accessible->firstWhere('id', $requestedId) : null;

        if (! $picked) {
            $picked = $accessible->firstWhere('is_default', true) ?? $accessible->first();
        }

        if (! $picked) {
            $picked = self::ensureDefaultSheet();
        }

        if (session()->isStarted() && session('active_sheet_id') !== $picked->id) {
            session()->put('active_sheet_id', $picked->id);
        }

        app()->instance('fns.active_sheet_id', (int) $picked->id);
        app()->instance('fns.active_sheet', $picked);

        return $picked;
    }

    /**
     * All active sheets accessible to the given user (or all active sheets if unauthenticated/CLI).
     *
     * @return Collection<int, Sheet>
     */
    public static function accessibleFor(?User $user = null): Collection
    {
        $cacheKey = (string) ($user?->id ?? 'guest');
        if (isset(self::$accessibleCache[$cacheKey])) {
            return self::$accessibleCache[$cacheKey];
        }

        if (app()->bound('fns.all_active_sheets')) {
            $all = app()->make('fns.all_active_sheets');
        } else {
            $rows = Cache::rememberForever(self::ACTIVE_SHEETS_CACHE_KEY, function () {
                return Sheet::query()
                    ->where('status', 'active')
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->get()
                    ->map->getAttributes()
                    ->all();
            });

            $all = is_array($rows)
                ? Sheet::hydrate($rows)
                : collect();

            if ($all->isEmpty()) {
                Cache::forget(self::ACTIVE_SHEETS_CACHE_KEY);
                $all = collect([self::ensureDefaultSheet()]);
            }

            app()->instance('fns.all_active_sheets', $all);
        }

        if (! $user || $user->isSuperAdmin() || $user->isAdmin()) {
            return self::$accessibleCache[$cacheKey] = $all;
        }

        $assignedIds = $user->sheets()->pluck('sheets.id')->all();
        if (empty($assignedIds)) {
            return self::$accessibleCache[$cacheKey] = $all;
        }

        $filtered = $all->whereIn('id', $assignedIds)->values();

        return self::$accessibleCache[$cacheKey] = ($filtered->isNotEmpty() ? $filtered : $all->take(1));
    }

    public static function canAccess(User $user, Sheet $sheet): bool
    {
        if ($sheet->status !== 'active') {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return true;
        }

        $assignedIds = $user->sheets()->pluck('sheets.id')->all();
        if (empty($assignedIds)) {
            return true;
        }

        return in_array((int) $sheet->id, array_map('intval', $assignedIds), true);
    }

    /**
     * Ensure the default 'FNS' sheet exists (important for fresh test DBs or initial boot).
     */
    public static function ensureDefaultSheet(): Sheet
    {
        $sheet = Sheet::where('is_default', true)->first()
            ?? Sheet::where('status', 'active')->orderBy('id')->first();

        if ($sheet) {
            return $sheet;
        }

        return Sheet::create([
            'name'        => 'FNS',
            'code'        => 'FNS',
            'description' => 'Default FNS Sheet',
            'is_default'  => true,
            'status'      => 'active',
        ]);
    }

    /**
     * Generate the next sequential prefixed code inside the current active sheet
     * (e.g., CUST-00001, SUPP-00001, LED-000001, TXN-00000001).
     */
    public static function nextCode(string $modelClass, string $column, string $prefix, int $pad): string
    {
        $sheetId = self::activeId();
        $baseQuery = $modelClass::withoutGlobalScopes()->where('sheet_id', $sheetId);

        $maxCode = (clone $baseQuery)->max($column);
        $maxNum  = ($maxCode && preg_match('/(\d+)$/', (string) $maxCode, $m)) ? (int) $m[1] : 0;
        $seq     = $maxNum + 1;

        while (true) {
            $candidate = $prefix . str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);
            if (! (clone $baseQuery)->where($column, $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        }
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use App\Support\SheetContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Area extends Model
{
    use BelongsToSheet;

    public const CACHE_KEY = 'areas_ordered';

    protected $fillable = ['sheet_id', 'code', 'name', 'location', 'sort_order', 'pdf_import_id'];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function cacheKey(?int $sheetId = null): string
    {
        $sid = $sheetId ?? SheetContext::activeId();

        return self::CACHE_KEY . ':s' . $sid;
    }

    public static function clearCache(?int $sheetId = null): void
    {
        $key = self::cacheKey($sheetId);
        app()->forgetInstance($key);
        Cache::forget($key);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public static function ordered()
    {
        return static::orderBy('sort_order')->orderBy('code');
    }

    public static function allOrdered()
    {
        $key = self::cacheKey();

        if (app()->bound($key)) {
            return app()->make($key);
        }

        $rows = Cache::rememberForever(
            $key,
            fn () => static::ordered()->get()->map->getAttributes()->all()
        );

        if (is_array($rows)) {
            $collection = static::hydrate($rows);
            app()->instance($key, $collection);

            return $collection;
        }

        Cache::forget($key);
        $collection = static::ordered()->get();
        app()->instance($key, $collection);

        return $collection;
    }
}

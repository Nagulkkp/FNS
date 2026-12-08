<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Area extends Model
{
    public const CACHE_KEY = 'areas_ordered';

    protected $fillable = ['code', 'name', 'location', 'sort_order', 'pdf_import_id'];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function clearCache(): void
    {
        app()->forgetInstance(self::CACHE_KEY);
        Cache::forget(self::CACHE_KEY);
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
        if (app()->bound(self::CACHE_KEY)) {
            return app()->make(self::CACHE_KEY);
        }

        $rows = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::ordered()->get()->map->getAttributes()->all()
        );

        if (is_array($rows)) {
            $collection = static::hydrate($rows);
            app()->instance(self::CACHE_KEY, $collection);

            return $collection;
        }

        Cache::forget(self::CACHE_KEY);
        $collection = static::ordered()->get();
        app()->instance(self::CACHE_KEY, $collection);

        return $collection;
    }
}

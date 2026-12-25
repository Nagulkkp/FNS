<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'app_setting_current';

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
    protected $fillable = [
        'company_name',
        'display_name',
        'privacy_mode',
        'company_phone',
        'company_email',
        'company_address',
        'logo',
        'currency',
        'timezone',
        'mobile_layout',
        'google_maps_api_key',
        'theme_accent',
        'theme_sidebar_from',
        'theme_sidebar_to',
        'theme_sidebar_text',
        'theme_topbar_bg',
        'theme_topbar_text',
        'theme_font_family',
        'theme_font_size',
        'theme_body_color',
        'theme_page_bg',
    ];

    /**
     * Return the single settings row, creating defaults if missing.
     */
    public static function current(): self
    {
        if (app()->bound(self::CACHE_KEY)) {
            return app()->make(self::CACHE_KEY);
        }

        $attrs = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::firstOrCreate(['id' => 1])->getAttributes()
        );

        if (is_array($attrs)) {
            $instance = new static();
            $instance->setRawAttributes($attrs, true);
            $instance->exists = true;
            app()->instance(self::CACHE_KEY, $instance);

            return $instance;
        }

        Cache::forget(self::CACHE_KEY);
        $instance = static::firstOrCreate(['id' => 1]);
        app()->instance(self::CACHE_KEY, $instance);

        return $instance;
    }

    /** @var array<string, bool>|null */
    private static ?array $validTimezones = null;

    public static function applyTimezone(): void
    {
        try {
            $tz = static::current()->timezone ?: config('app.timezone', 'Asia/Kolkata');
            if (! $tz) {
                return;
            }
            if (self::$validTimezones === null) {
                self::$validTimezones = array_flip(timezone_identifiers_list());
            }
            if (isset(self::$validTimezones[$tz]) && config('app.timezone') !== $tz) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
        } catch (\Throwable) {
            // Safe fallback before migrations run.
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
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
        return static::firstOrCreate(['id' => 1]);
    }
}

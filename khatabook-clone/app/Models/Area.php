<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['code', 'name', 'location', 'sort_order', 'pdf_import_id'];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public static function ordered()
    {
        return static::orderBy('sort_order')->orderBy('code');
    }
}

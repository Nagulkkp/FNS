<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PdfImport extends Model
{
    use BelongsToSheet;

    protected $fillable = [
        'sheet_id',
        'user_id',
        'original_filename',
        'stored_path',
        'extracted_rows',
        'import_results',
    ];

    protected function casts(): array
    {
        return [
            'extracted_rows' => 'array',
            'import_results' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }
}

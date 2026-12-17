<?php

namespace App\Models\Concerns;

use App\Models\Sheet;
use App\Support\SheetContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSheet
{
    public static function bootBelongsToSheet(): void
    {
        static::addGlobalScope('sheet', function (Builder $builder) {
            $table = $builder->getModel()->getTable();
            $builder->where($table . '.sheet_id', SheetContext::activeId());
        });

        static::creating(function (Model $model) {
            if (empty($model->sheet_id)) {
                $model->sheet_id = SheetContext::activeId();
            }
        });
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(Sheet::class);
    }

    public function scopeAllSheets(Builder $query): Builder
    {
        return $query->withoutGlobalScope('sheet');
    }

    public function scopeForSheet(Builder $query, int $sheetId): Builder
    {
        return $query->withoutGlobalScope('sheet')
            ->where($this->getTable() . '.sheet_id', $sheetId);
    }
}

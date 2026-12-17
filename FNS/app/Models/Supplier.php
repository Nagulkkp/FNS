<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Supplier extends Model
{
    /** @use HasFactory<\Database\Factories\SupplierFactory> */
    use BelongsToSheet, HasFactory;

    protected $fillable = [
        'sheet_id',
        'supplier_code',
        'name',
        'phone',
        'email',
        'address',
        'opening_balance',
        'current_balance',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
        ];
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(Ledger::class);
    }

    public function transactions(): HasManyThrough
    {
        return $this->hasManyThrough(Transaction::class, Ledger::class);
    }

    /**
     * Live balance derived from the party's actual credit/payment transactions
     * (opening + credits - debits - payments). Use this for display so the
     * figure is always the real calculation, never a stale stored value.
     */
    public function calculatedBalance(): float
    {
        $totals = $this->transactions()
            ->where('transactions.is_active', true)
            ->selectRaw('transaction_type, COALESCE(SUM(amount), 0) as total')
            ->groupBy('transaction_type')
            ->pluck('total', 'transaction_type');

        $credits = (float) ($totals['credit'] ?? 0);
        $debits = (float) ($totals['debit'] ?? 0);
        $payments = (float) ($totals['payment'] ?? 0);

        return round((float) $this->opening_balance + $credits - $debits - $payments, 2);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function ($q) use ($term) {
            $q->whereLike('name', "%{$term}%")
                ->orWhereLike('phone', "%{$term}%")
                ->orWhereLike('supplier_code', "%{$term}%")
                ->orWhereLike('email', "%{$term}%");
        });
    }
}

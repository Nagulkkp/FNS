<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Notifications\Notifiable;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use BelongsToSheet, HasFactory, Notifiable;

    protected $fillable = [
        'sheet_id',
        'customer_code',
        'name',
        'phone',
        'email',
        'address',
        'opening_balance',
        'current_balance',
        'status',
        'area_id',
        'latitude',
        'longitude',
        'landmark',
        'has_missing_amount',
        'payment_flag',
        'is_hidden',
        'referred_by',
        'created_by',
        'pdf_import_id',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance'    => 'decimal:2',
            'current_balance'    => 'decimal:2',
            'latitude'           => 'decimal:8',
            'longitude'          => 'decimal:8',
            'has_missing_amount' => 'boolean',
            'is_hidden'          => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(Ledger::class);
    }

    public function referralsGivenLedgers(): HasMany
    {
        return $this->hasMany(Ledger::class, 'referral_customer_id');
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
            ->where('ledgers.status', '!=', 'inactive')
            ->selectRaw('transaction_type, COALESCE(SUM(amount), 0) as total')
            ->groupBy('transaction_type')
            ->pluck('total', 'transaction_type');

        $credits = (float) ($totals['credit'] ?? 0);
        $debits = (float) ($totals['debit'] ?? 0);
        $payments = (float) ($totals['payment'] ?? 0);

        return round((float) $this->opening_balance + $credits - $debits - $payments, 2);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function getNavigationUrlAttribute(): ?string
    {
        if (! $this->hasLocation()) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination=' . $this->latitude . ',' . $this->longitude;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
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
                ->orWhereLike('customer_code', "%{$term}%")
                ->orWhereLike('email', "%{$term}%");
        });
    }
}

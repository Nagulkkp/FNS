<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ledger extends Model
{
    /** @use HasFactory<\Database\Factories\LedgerFactory> */
    use BelongsToSheet, HasFactory;

    protected $fillable = [
        'sheet_id',
        'ledger_no',
        'customer_id',
        'supplier_id',
        'ledger_type',
        'is_loan',
        'total_amount',
        'principal_amount',
        'discount_amount',
        'referral_bonus',
        'referral_customer_id',
        'incentive_note',
        'collection_type',
        'period_days',
        'start_date',
        'due_date',
        'paid_amount',
        'balance_amount',
        'status',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_loan' => 'boolean',
            'total_amount' => 'decimal:2',
            'principal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'referral_bonus' => 'decimal:2',
            'period_days' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function referrerCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referral_customer_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function party(): ?Model
    {
        return $this->ledger_type === 'customer' ? $this->customer : $this->supplier;
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('ledger_type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | Loan API
    |--------------------------------------------------------------------------
    | A loan is a ledger flagged is_loan=true. It holds exactly one `credit`
    | (the disbursal) plus `payment`/`debit` collections, so the existing
    | amount columns already express the loan figures:
    |   loan_amount given = total_amount, collected = paid_amount,
    |   remaining = balance_amount.
    */

    public function scopeLoans($query)
    {
        return $query->where('is_loan', true)->where('ledger_type', 'customer');
    }

    public function scopeActiveLoans($query)
    {
        return $query->where('is_loan', true)
            ->where('ledger_type', 'customer')
            ->where('status', 'active');
    }

    /** The single disbursal (credit) transaction for this loan (eager-loadable). */
    public function disbursalTxn(): HasOne
    {
        return $this->hasOne(Transaction::class)
            ->where('transaction_type', 'credit')
            ->orderBy('transaction_date')
            ->orderBy('id');
    }

    public function disbursal(): ?Transaction
    {
        return $this->disbursalTxn()->first();
    }

    /** Amount given to the customer (the disbursed credit). */
    public function getLoanAmountAttribute(): float
    {
        return (float) $this->total_amount;
    }

    /** Total collected back (payments + debit adjustments). */
    public function getCollectedAttribute(): float
    {
        return (float) $this->paid_amount;
    }

    /** Outstanding balance still to be collected. */
    public function getRemainingAttribute(): float
    {
        return (float) $this->balance_amount;
    }

    /** A loan is overdue when it is active, past its due date (strictly before today), and still owing. */
    public function isOverdue(): bool
    {
        return $this->is_loan
            && $this->status === 'active'
            && $this->due_date
            && $this->due_date->copy()->startOfDay()->lt(today())
            && $this->remaining > 0.009;
    }

    /**
     * Next expected collection date: one collection cadence after the last
     * collection (or the start date when nothing has been collected yet).
     */
    public function nextDueDate(): ?Carbon
    {
        if (! $this->is_loan || $this->status !== 'active') {
            return null;
        }

        $step = match ($this->collection_type) {
            'weekly'  => 7,
            'monthly' => 30,
            default   => 1,
        };

        $lastCollection = $this->transactions()
            ->where('is_active', true)
            ->whereIn('transaction_type', ['payment', 'debit'])
            ->max('transaction_date');

        $base = $lastCollection
            ? Carbon::parse($lastCollection)
            : ($this->start_date ? $this->start_date->copy() : null);

        return $base?->copy()->addDays($step);
    }

    /** SQL expression for effective lent principal (actual principal or 80% of total). */
    public static function effectivePrincipalSql(string $prefix = ''): string
    {
        return "CASE WHEN {$prefix}principal_amount > 0 THEN {$prefix}principal_amount ELSE {$prefix}total_amount * 0.8 END";
    }

    /** SQL aggregate expression for net loan profit after principal, discount & referral bonus. */
    public static function netProfitSql(string $prefix = ''): string
    {
        return "SUM({$prefix}paid_amount) - SUM(" . self::effectivePrincipalSql($prefix) . ") - SUM(COALESCE({$prefix}discount_amount, 0)) - SUM(COALESCE({$prefix}referral_bonus, 0))";
    }

    /** Effective actual principal disbursed (explicit principal or 80% of collectible loan). */
    public function effectivePrincipal(): float
    {
        return (float) $this->principal_amount > 0
            ? round((float) $this->principal_amount, 2)
            : round((float) $this->total_amount * 0.8, 2);
    }

    /** Total actual cash given out for this loan (effective principal + discount + referral bonus). */
    public function totalCashOut(): float
    {
        return round(
            $this->effectivePrincipal() + (float) ($this->discount_amount ?? 0) + (float) ($this->referral_bonus ?? 0),
            2
        );
    }

    /**
     * Batch-compute next expected collection date (Y-m-d or null) for active loans.
     *
     * @param  \Illuminate\Support\Collection<int, self>  $loans
     * @return array<int, ?string>
     */
    public static function nextDueDatesFor($loans): array
    {
        $activeIds = $loans->where('status', 'active')->pluck('id')->all();
        if (empty($activeIds)) {
            return [];
        }

        $lastByLoan = Transaction::query()
            ->selectRaw('ledger_id, MAX(transaction_date) as last_date')
            ->where('is_active', true)
            ->whereIn('transaction_type', ['payment', 'debit'])
            ->whereIn('ledger_id', $activeIds)
            ->groupBy('ledger_id')
            ->pluck('last_date', 'ledger_id');

        $out = [];
        foreach ($loans as $loan) {
            if ($loan->status !== 'active') {
                $out[$loan->id] = null;
                continue;
            }
            $step = match ($loan->collection_type) {
                'weekly'  => 7,
                'monthly' => 30,
                default   => 1,
            };
            $last = $lastByLoan->get($loan->id);
            $base = $last ? Carbon::parse($last) : ($loan->start_date ? $loan->start_date->copy() : null);
            $out[$loan->id] = $base?->copy()->addDays($step)->toDateString();
        }

        return $out;
    }

    /**
     * Installment count for this loan:
     * - weekly:  10 installments
     * - daily:   100 installments (or customized period_days)
     * - monthly: maximum 6 installments
     */
    public function installmentCount(): int
    {
        return match ($this->collection_type) {
            'weekly'  => 10,
            'monthly' => min(6, max(1, (int) ceil(($this->period_days ?: 180) / 30))),
            default   => max(1, (int) ($this->period_days ?: 100)),
        };
    }

    /**
     * Standard single installment amount (total_amount / installmentCount).
     */
    public function installmentAmount(): float
    {
        if ((float) $this->total_amount <= 0) {
            return 0.0;
        }

        return round((float) $this->total_amount / $this->installmentCount(), 2);
    }

    /**
     * Suggested collection amount for today (capped at remaining balance).
     */
    public function suggestedCollectionAmount(): float
    {
        if ((float) $this->total_amount <= 0 || (float) $this->balance_amount <= 0) {
            return 0.0;
        }

        return round(min((float) $this->balance_amount, (float) $this->total_amount / $this->installmentCount()), 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'Completed',
            'inactive' => 'Inactive',
            default => $this->isOverdue() ? 'Overdue' : 'Active',
        };
    }
}

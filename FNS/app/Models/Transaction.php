<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSheet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Transaction extends Model
{
    /** @use HasFactory<\Database\Factories\TransactionFactory> */
    use BelongsToSheet, HasFactory;

    protected ?self $preloadedPreviousCollection = null;

    protected bool $hasPreloadedPrevious = false;

    protected $fillable = [
        'sheet_id',
        'transaction_no',
        'ledger_id',
        'transaction_type',
        'amount',
        'payment_method',
        'transaction_date',
        'collected_at',
        'collector_lat',
        'collector_lng',
        'note',
        'is_active',
        'created_by',
        'pdf_import_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if ($transaction->collected_at === null) {
                $transaction->collected_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'amount'           => 'decimal:2',
            'transaction_date' => 'date',
            'collected_at'     => 'datetime',
            'collector_lat'    => 'decimal:8',
            'collector_lng'    => 'decimal:8',
            'is_active'        => 'boolean',
        ];
    }

    public function ledger(): BelongsTo
    {
        return $this->belongsTo(Ledger::class);
    }

    public function pdfImport(): BelongsTo
    {
        return $this->belongsTo(PdfImport::class);
    }

    public function scopeActive($query)
    {
        return $query->where('transactions.is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('transactions.is_active', false);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('transaction_type', $type);
    }

    public function scopeBetween($query, $from, $to)
    {
        return $query->whereBetween('transaction_date', [$from, $to]);
    }

    /**
     * Exclude transactions whose customer is marked as hidden.
     */
    public function scopeExcludeHidden($query)
    {
        return $query->whereHas('ledger', function ($q) {
            $q->where(function ($q2) {
                $q2->whereNull('customer_id')
                   ->orWhereHas('customer', fn ($c) => $c->where('is_hidden', false));
            });
        });
    }

    public function effectiveCollectedAt(): Carbon
    {
        $ts = $this->collected_at ?? $this->created_at ?? now();

        return $ts instanceof Carbon ? $ts : Carbon::parse($ts);
    }

    public function hasCollectionLocation(): bool
    {
        return $this->collector_lat !== null && $this->collector_lng !== null;
    }

    public function getCollectionLocationUrlAttribute(): ?string
    {
        if (! $this->hasCollectionLocation()) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination=' . $this->collector_lat . ',' . $this->collector_lng;
    }

    public function getCollectionLocationCoordsAttribute(): ?string
    {
        if (! $this->hasCollectionLocation()) {
            return null;
        }

        return number_format((float) $this->collector_lat, 5) . ', ' . number_format((float) $this->collector_lng, 5);
    }

    public function setPreviousCollection(?self $previous): void
    {
        $this->preloadedPreviousCollection = $previous;
        $this->hasPreloadedPrevious = true;
    }

    /**
     * Find the customer's immediately preceding active payment transaction.
     */
    public function previousCustomerCollection(): ?self
    {
        if ($this->hasPreloadedPrevious) {
            return $this->preloadedPreviousCollection;
        }

        if ($this->transaction_type !== 'payment') {
            return null;
        }

        $customerId = $this->ledger?->customer_id;
        if (! $customerId) {
            return null;
        }

        $currentTs = $this->effectiveCollectedAt()->format('Y-m-d H:i:s');
        $currentId = (int) ($this->id ?? 0);

        return static::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->where('ledgers.customer_id', $customerId)
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'payment')
            ->where('transactions.id', '!=', $currentId)
            ->where(function ($q) use ($currentTs, $currentId) {
                $q->whereRaw('COALESCE(transactions.collected_at, transactions.created_at) < ?', [$currentTs])
                    ->orWhere(function ($q2) use ($currentTs, $currentId) {
                        $q2->whereRaw('COALESCE(transactions.collected_at, transactions.created_at) = ?', [$currentTs])
                            ->where('transactions.id', '<', $currentId);
                    });
            })
            ->orderByRaw('COALESCE(transactions.collected_at, transactions.created_at) DESC')
            ->orderByDesc('transactions.id')
            ->select('transactions.*')
            ->first();
    }

    /**
     * Compare this transaction's time-of-day (H:i) against a given previous collection.
     */
    public function comparePunctualityWith(?self $previous): array
    {
        $currentAt = $this->effectiveCollectedAt();

        if ($previous === null) {
            return [
                'status'        => 'first',
                'label'         => 'First visit',
                'badge_color'   => 'secondary',
                'badge_class'   => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'diff_minutes'  => null,
                'current_time'  => $currentAt->format('h:i A'),
                'previous_time' => null,
                'previous_date' => null,
            ];
        }

        $prevAt = $previous->effectiveCollectedAt();
        $currMinutes = ((int) $currentAt->format('H')) * 60 + (int) $currentAt->format('i');
        $prevMinutes = ((int) $prevAt->format('H')) * 60 + (int) $prevAt->format('i');
        $diffMinutes = $currMinutes - $prevMinutes;

        $prevDate = $previous->transaction_date
            ? ($previous->transaction_date instanceof Carbon ? $previous->transaction_date : Carbon::parse($previous->transaction_date))
            : $prevAt;

        if (abs($diffMinutes) <= 5) {
            return [
                'status'        => 'on_time',
                'label'         => 'On time',
                'badge_color'   => 'primary',
                'badge_class'   => 'bg-primary text-white',
                'diff_minutes'  => $diffMinutes,
                'current_time'  => $currentAt->format('h:i A'),
                'previous_time' => $prevAt->format('h:i A'),
                'previous_date' => $prevDate->format('d M Y'),
            ];
        }

        if ($diffMinutes < -5) {
            $earlyMins = abs($diffMinutes);

            return [
                'status'        => 'early',
                'label'         => "{$earlyMins} mins early",
                'badge_color'   => 'success',
                'badge_class'   => 'bg-success text-white',
                'diff_minutes'  => $diffMinutes,
                'current_time'  => $currentAt->format('h:i A'),
                'previous_time' => $prevAt->format('h:i A'),
                'previous_date' => $prevDate->format('d M Y'),
            ];
        }

        return [
            'status'        => 'late',
            'label'         => "{$diffMinutes} mins late",
            'badge_color'   => 'danger',
            'badge_class'   => 'bg-danger text-white',
            'diff_minutes'  => $diffMinutes,
            'current_time'  => $currentAt->format('h:i A'),
            'previous_time' => $prevAt->format('h:i A'),
            'previous_date' => $prevDate->format('d M Y'),
        ];
    }

    /**
     * Accessor: punctuality comparison against the customer's previous payment.
     */
    public function getPunctualityAttribute(): ?array
    {
        if ($this->transaction_type !== 'payment') {
            return null;
        }

        if (! $this->ledger?->customer_id) {
            return null;
        }

        return $this->comparePunctualityWith($this->previousCustomerCollection());
    }

    /**
     * Batch-preload previous collection relations for a collection of transactions
     * so accessing $txn->punctuality incurs 0 N+1 queries.
     *
     * @param  iterable<int, self>  $transactions
     */
    public static function preloadPunctuality(iterable $transactions): void
    {
        $items = $transactions instanceof Collection ? $transactions : collect($transactions);

        $customerIds = $items
            ->filter(fn ($t) => $t instanceof self && $t->transaction_type === 'payment' && $t->ledger?->customer_id)
            ->map(fn ($t) => (int) $t->ledger->customer_id)
            ->unique()
            ->values()
            ->all();

        if (empty($customerIds)) {
            return;
        }

        $historyByCustomer = static::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->whereIn('ledgers.customer_id', $customerIds)
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'payment')
            ->orderByRaw('COALESCE(transactions.collected_at, transactions.created_at) ASC')
            ->orderBy('transactions.id')
            ->select([
                'transactions.id',
                'transactions.ledger_id',
                'transactions.transaction_date',
                'transactions.collected_at',
                'transactions.created_at',
                'ledgers.customer_id as _cust_id',
            ])
            ->get()
            ->groupBy('_cust_id');

        foreach ($items as $txn) {
            if (! $txn instanceof self || $txn->transaction_type !== 'payment') {
                continue;
            }
            $cid = $txn->ledger?->customer_id;
            if (! $cid) {
                continue;
            }

            $list = $historyByCustomer->get($cid, collect());
            $currentTs = $txn->effectiveCollectedAt()->format('Y-m-d H:i:s');
            $currentId = (int) $txn->id;

            $prev = null;
            foreach ($list as $candidate) {
                if ((int) $candidate->id === $currentId) {
                    break;
                }
                $candTs = $candidate->effectiveCollectedAt()->format('Y-m-d H:i:s');
                if ($candTs < $currentTs || ($candTs === $currentTs && (int) $candidate->id < $currentId)) {
                    $prev = $candidate;
                } else {
                    break;
                }
            }

            $txn->setPreviousCollection($prev);
        }
    }
}

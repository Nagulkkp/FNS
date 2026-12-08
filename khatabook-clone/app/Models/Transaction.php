<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    /** @use HasFactory<\Database\Factories\TransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'transaction_no',
        'ledger_id',
        'transaction_type',
        'amount',
        'payment_method',
        'transaction_date',
        'note',
        'is_active',
        'created_by',
        'pdf_import_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'is_active' => 'boolean',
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
}

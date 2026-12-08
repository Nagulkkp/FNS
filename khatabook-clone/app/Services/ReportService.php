<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Carbon;

class ReportService
{
    /**
     * Resolve a [from, to] date range from a named period or custom dates.
     */
    public function resolveRange(?string $period, ?string $from, ?string $to): array
    {
        return match ($period) {
            'daily' => [today(), today()],
            'weekly' => [today()->startOfWeek(), today()->endOfWeek()],
            'monthly' => [today()->startOfMonth(), today()->endOfMonth()],
            'custom' => [
                $from ? Carbon::parse($from) : today()->startOfMonth(),
                $to ? Carbon::parse($to) : today(),
            ],
            default => [today()->startOfMonth(), today()->endOfMonth()],
        };
    }

    /**
     * Build a full report payload for the given range.
     */
    public function generate(?string $period, ?string $from, ?string $to, ?int $areaId = null): array
    {
        [$start, $end] = $this->resolveRange($period, $from, $to);

        $query = Transaction::with('ledger.customer.area', 'ledger.supplier')
            ->excludeHidden()
            ->active()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($areaId, fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $areaId)));

        $transactions = (clone $query)->orderBy('transaction_date')->orderBy('id')->get();

        $creditTotal = (float) (clone $query)->where('transaction_type', 'credit')->sum('amount');
        $debitTotal = (float) (clone $query)->where('transaction_type', 'debit')->sum('amount');
        $collectionTotal = (float) (clone $query)->where('transaction_type', 'payment')->sum('amount');
        $balanceTotal = $creditTotal - $debitTotal - $collectionTotal;

        return [
            'period' => $period ?? 'monthly',
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'transactions' => $transactions,
            'credit_total' => $creditTotal,
            'debit_total' => $debitTotal,
            'collection_total' => $collectionTotal,
            'balance_total' => $balanceTotal,
        ];
    }
}

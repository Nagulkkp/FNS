<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(private ?LedgerService $ledgerService = null)
    {
        $this->ledgerService ??= app(LedgerService::class);
    }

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

        $query = Transaction::with('ledger.customer', 'ledger.supplier')
            ->excludeHidden()
            ->active()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($areaId, fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $areaId)));

        $transactions = (clone $query)->orderBy('transaction_date')->orderBy('id')->get();

        $areasById = Area::allOrdered()->keyBy('id');
        foreach ($transactions as $txn) {
            $cust = $txn->ledger?->customer;
            if ($cust) {
                $cust->setRelation('area', $cust->area_id ? $areasById->get($cust->area_id) : null);
            }
        }

        $totals = (clone $query)
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END), 0) as credit_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END), 0) as debit_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END), 0) as collection_total")
            ->first();

        $creditTotal     = (float) ($totals->credit_total ?? 0);
        $debitTotal      = (float) ($totals->debit_total ?? 0);
        $collectionTotal = (float) ($totals->collection_total ?? 0);
        $balanceTotal    = $creditTotal - $debitTotal - $collectionTotal;
        $entryBalanceMap = $this->ledgerService->entryBalanceMap($transactions);

        return [
            'period' => $period ?? 'monthly',
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'transactions' => $transactions,
            'entry_balance_map' => $entryBalanceMap,
            'credit_total' => $creditTotal,
            'debit_total' => $debitTotal,
            'collection_total' => $collectionTotal,
            'balance_total' => $balanceTotal,
        ];
    }
}

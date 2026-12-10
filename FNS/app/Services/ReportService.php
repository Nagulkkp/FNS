<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Transaction;
use App\Support\AppCache;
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
     * Build a full report payload for the given range (cached with O(1) write invalidation).
     */
    public function generate(?string $period, ?string $from, ?string $to, ?int $areaId = null): array
    {
        [$start, $end] = $this->resolveRange($period, $from, $to);
        $fromStr    = $start->toDateString();
        $toStr      = $end->toDateString();
        $toNextStr  = $end->copy()->addDay()->toDateString();
        $pKey       = $period ?? 'monthly';

        $query = Transaction::with(['ledger.customer', 'ledger.supplier'])
            ->excludeHidden()
            ->active()
            ->where('transaction_date', '>=', $fromStr)
            ->where('transaction_date', '<', $toNextStr)
            ->when($areaId, fn ($q) => $q->whereHas('ledger.customer', fn ($c) => $c->where('area_id', $areaId)));

        $transactions = (clone $query)
            ->select([
                'transactions.id', 'transactions.ledger_id', 'transactions.transaction_no',
                'transactions.transaction_type', 'transactions.amount', 'transactions.payment_method',
                'transactions.transaction_date', 'transactions.collected_at', 'transactions.created_at',
                'transactions.note', 'transactions.is_active',
            ])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $areasById = Area::allOrdered()->keyBy('id');
        foreach ($transactions as $txn) {
            $cust = $txn->ledger?->customer;
            if ($cust) {
                $cust->setRelation('area', $cust->area_id ? $areasById->get($cust->area_id) : null);
            }
        }

        $totals = AppCache::remember("report:totals:{$pKey}:{$fromStr}:{$toStr}:" . ($areaId ?? 'all'), 120, function () use ($query) {
            $row = (clone $query)
                ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END), 0) as credit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END), 0) as debit_total")
                ->selectRaw("COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END), 0) as collection_total")
                ->first();

            return [
                'credit_total'     => (float) ($row->credit_total ?? 0),
                'debit_total'      => (float) ($row->debit_total ?? 0),
                'collection_total' => (float) ($row->collection_total ?? 0),
            ];
        });

        $creditTotal     = $totals['credit_total'];
        $debitTotal      = $totals['debit_total'];
        $collectionTotal = $totals['collection_total'];
        $balanceTotal    = $creditTotal - $debitTotal - $collectionTotal;
        $entryBalanceMap = $this->ledgerService->entryBalanceMap($transactions);

        return [
            'period' => $pKey,
            'from' => $fromStr,
            'to' => $toStr,
            'transactions' => $transactions,
            'entry_balance_map' => $entryBalanceMap,
            'credit_total' => $creditTotal,
            'debit_total' => $debitTotal,
            'collection_total' => $collectionTotal,
            'balance_total' => $balanceTotal,
        ];
    }
}

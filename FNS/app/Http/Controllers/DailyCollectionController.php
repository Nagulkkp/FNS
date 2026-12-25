<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\CustomerCollectabilityService;
use App\Services\CustomerRatingService;
use App\Services\LedgerService;
use App\Services\LegacyLoanMigrationService;
use App\Services\LoanService;
use App\Services\TransactionService;
use App\Support\AppCache;
use App\Support\SheetContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DailyCollectionController extends Controller
{
    public function __construct(
        private LoanService $loanService,
        private CustomerRatingService $ratingService,
        private CustomerCollectabilityService $collectabilityService,
        private TransactionService $transactionService,
        private LegacyLoanMigrationService $loanMigrationService,
        private LedgerService $ledgerService,
    ) {}

    public function index(Request $request)
    {
        // ── Multi-select filters ──────────────────────────────────────
        $selectedAreaIds  = array_values(array_filter(array_map('intval', (array) $request->input('area_ids', []))));
        $selectedStatuses = array_values(array_filter((array) $request->input('status', [])));
        $selectedTypes    = array_values(array_filter((array) $request->input('collection_type', [])));
        $selectedRatings  = array_values(array_filter((array) $request->input('rating', [])));

        // 'missing' is a pseudo-status: show loans for customers with has_missing_amount = true.
        $missingFilter    = in_array('missing', $selectedStatuses);
        $selectedStatuses = array_values(array_filter($selectedStatuses, fn ($s) => $s !== 'missing'));

        $hasNameSearch = $request->filled('customer')
            || $request->filled('mobile')
            || $request->filled('txn_no');

        // Default to active in-progress loans when no status parameter is sent
        // (including initial load or direct search without a status filter).
        // When the user explicitly selects a status (e.g. Active, Completed,
        // Inactive, Missing, or "All Statuses" which sends status[]=), respect
        // that selection even when searching.
        $defaultActive = false;

        if (! $request->has('status')) {
            $selectedStatuses = ['active'];
            $defaultActive    = ! $hasNameSearch;
        }

        $todayStr    = today()->toDateString();
        $tomorrowStr = today()->addDay()->toDateString();

        $query = Ledger::query()
            ->loans()
            ->with(['customer.area'])
            ->when(! empty($selectedStatuses), fn ($q) => $q->where(function ($w) use ($selectedStatuses, $defaultActive, $todayStr, $tomorrowStr) {
                $w->whereIn('status', $selectedStatuses);
                if ($defaultActive) {
                    $w->orWhereHas('transactions', fn ($t) => $t
                        ->where('is_active', true)
                        ->where('transaction_type', 'payment')
                        ->where('transaction_date', '>=', $todayStr)
                        ->where('transaction_date', '<', $tomorrowStr));
                }
            }))
            ->when($missingFilter, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('has_missing_amount', true)))
            ->when(! $missingFilter && ! $hasNameSearch, fn ($q) => $q->whereHas('customer', fn ($c) =>
                $c->where(fn ($q2) => $q2->where('has_missing_amount', false)->orWhereNull('has_missing_amount'))
            ))
            ->when(! empty($selectedTypes), fn ($q) => $q->whereIn('collection_type', $selectedTypes))
            ->when($request->filled('from'), fn ($q) => $q->where('start_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->where('start_date', '<', Carbon::parse($request->to)->addDay()->toDateString()))
            ->when($request->filled('due_date'), fn ($q) => $q->where('due_date', '>=', $request->due_date)->where('due_date', '<', Carbon::parse($request->due_date)->addDay()->toDateString()))
            ->when($request->filled('txn_no'), fn ($q) => $q->whereLike('ledger_no', '%' . trim($request->txn_no) . '%'))
            ->when($request->filled('loan_min'), fn ($q) => $q->where('total_amount', '>=', $request->loan_min))
            ->when($request->filled('loan_max'), fn ($q) => $q->where('total_amount', '<=', $request->loan_max))
            ->when($request->filled('remaining_min'), fn ($q) => $q->where('balance_amount', '>=', $request->remaining_min))
            ->when($request->filled('remaining_max'), fn ($q) => $q->where('balance_amount', '<=', $request->remaining_max))
            ->when(! empty($selectedAreaIds), fn ($q) => $q->whereHas('customer', fn ($c) => $c->whereIn('area_id', $selectedAreaIds)))
            ->when($request->filled('customer'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->whereLike('name', '%' . trim($request->customer) . '%')))
            ->when($request->filled('mobile'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->whereLike('phone', '%' . trim($request->mobile) . '%')))
            ->when($request->filled('collection_date'), fn ($q) => $q->whereHas('transactions', fn ($t) =>
                $t->where('is_active', true)->where('transaction_type', 'payment')
                    ->where('transaction_date', '>=', $request->collection_date)
                    ->where('transaction_date', '<', Carbon::parse($request->collection_date)->addDay()->toDateString())));

        $sort = (string) $request->input('sort', 'route');
        $loans = $query->get();

        $loans = match ($sort) {
            'recent'         => $loans->sortBy([
                fn ($a, $b) => strcmp((string) $b->start_date?->toDateString(), (string) $a->start_date?->toDateString()),
                fn ($a, $b) => $b->id <=> $a->id,
            ])->values(),
            'oldest'         => $loans->sortBy([
                fn ($a, $b) => strcmp((string) $a->start_date?->toDateString(), (string) $b->start_date?->toDateString()),
                fn ($a, $b) => $a->id <=> $b->id,
            ])->values(),
            'remaining_desc' => $loans->sortByDesc(fn ($l) => (float) $l->balance_amount)->values(),
            'remaining_asc'  => $loans->sortBy(fn ($l) => (float) $l->balance_amount)->values(),
            'name_asc'       => $loans->sortBy(fn ($a, $b) => strcasecmp($a->customer?->name ?? '', $b->customer?->name ?? ''))->values(),
            default          => $loans->sortBy([
                fn ($a, $b) => ($a->customer?->area?->sort_order ?? 9999) <=> ($b->customer?->area?->sort_order ?? 9999),
                fn ($a, $b) => strcasecmp($a->customer?->area?->code ?? '~', $b->customer?->area?->code ?? '~'),
                fn ($a, $b) => strcasecmp($a->customer?->name ?? '', $b->customer?->name ?? ''),
            ])->values(),
        };

        $ratings = $this->ratingService->byIds($loans->pluck('customer_id')->unique()->filter()->all());

        // Cached collectability/trust flags for inline popup editing on /collections.
        $uniqueCustomers = $loans->pluck('customer')->filter()->unique('id')->values();
        $sortedCustIds   = $uniqueCustomers->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $collectability  = empty($sortedCustIds)
            ? []
            : AppCache::remember(
                'collections:collectability:' . md5(implode(',', $sortedCustIds)),
                120,
                fn () => $this->collectabilityService->classifyMany($uniqueCustomers, $ratings)
            );

        // Rating-band filter (computed, so applied in PHP).
        if (! empty($selectedRatings)) {
            $loans = $loans->filter(fn ($l) => in_array($ratings[$l->customer_id]['label'] ?? null, $selectedRatings))->values();
        }

        // Today's collection + disbursal totals & disbursal txn IDs in minimal indexed queries.
        $todayCollections = [];
        $todayDisbursals  = [];
        $disbursalTxnIds  = [];
        $loansById = $loans->keyBy('id');
        $loanIds   = $loansById->keys()->all();
        if (! empty($loanIds)) {
            DB::table('transactions')
                ->selectRaw('ledger_id, transaction_type, COUNT(*) as entry_count, SUM(amount) as amt')
                ->where('is_active', true)
                ->whereIn('transaction_type', ['payment', 'credit'])
                ->where('transaction_date', '>=', $todayStr)
                ->where('transaction_date', '<', $tomorrowStr)
                ->whereIn('ledger_id', $loanIds)
                ->groupBy('ledger_id', 'transaction_type')
                ->get()
                ->each(function ($row) use (&$todayCollections, &$todayDisbursals, $loansById, $todayStr) {
                    if ($row->transaction_type === 'payment') {
                        $todayCollections[$row->ledger_id] = [
                            'count'  => (int) $row->entry_count,
                            'amount' => (float) $row->amt,
                        ];
                    } else {
                        $loanRow = $loansById->get((int) $row->ledger_id);
                        if ($loanRow && $loanRow->start_date && $loanRow->start_date->toDateString() === $todayStr) {
                            $todayDisbursals[$row->ledger_id] = (float) $row->amt;
                        }
                    }
                });

            $disbursalTxnIds = DB::table('transactions')
                ->selectRaw('ledger_id, MIN(id) as min_id')
                ->where('is_active', true)
                ->where('transaction_type', 'credit')
                ->whereIn('ledger_id', $loanIds)
                ->groupBy('ledger_id')
                ->pluck('min_id', 'ledger_id')
                ->all();
        }

        $nextDue = Ledger::nextDueDatesFor($loans);

        // Optional "Due Today / Overdue Only" filter (computed from nextDue).
        if ($request->boolean('due_today')) {
            $loans = $loans->filter(function ($l) use ($nextDue, $todayStr) {
                if ($l->status !== 'active') {
                    return false;
                }
                $due = $nextDue[$l->id] ?? null;

                return ($due && $due <= $todayStr) || $l->isOverdue();
            })->values();
        }

        $summary     = $this->summary($loans, $nextDue);
        $areas       = Area::allOrdered();
        $grandTotals = [
            'today_collected' => round((float) $loans->sum(fn ($l) => (float) ($todayCollections[$l->id]['amount'] ?? 0)), 2),
            'loan'            => (float) $loans->sum('total_amount'),
            'paid'            => (float) $loans->sum('paid_amount'),
            'remaining'       => (float) $loans->sum('balance_amount'),
            'count'           => $loans->count(),
        ];

        $areaOrderMeta = [];
        foreach ($loans as $l) {
            $area  = $l->customer?->area;
            $label = $area?->code
                ? $area->code . ($area->name ? ' — ' . $area->name : '')
                : 'No Area';
            if (! isset($areaOrderMeta[$label])) {
                $areaOrderMeta[$label] = [
                    'sort' => $area ? (int) ($area->sort_order ?? 9999) : 999999,
                    'code' => $area?->code ?? '~',
                ];
            }
        }

        $grouped = $loans->groupBy(fn ($l) => $l->customer?->area?->code
            ? $l->customer->area->code . ($l->customer->area->name ? ' — ' . $l->customer->area->name : '')
            : 'No Area')
            ->sortKeysUsing(function ($a, $b) use ($areaOrderMeta) {
                $ma = $areaOrderMeta[$a] ?? ['sort' => 999999, 'code' => '~'];
                $mb = $areaOrderMeta[$b] ?? ['sort' => 999999, 'code' => '~'];

                return ($ma['sort'] <=> $mb['sort']) ?: strcasecmp($ma['code'], $mb['code']);
            });

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'tbody'       => view('collections._tbody', compact('grouped', 'ratings', 'collectability', 'nextDue', 'todayCollections', 'todayDisbursals', 'disbursalTxnIds'))->render(),
                'grandTotals' => [
                    'today_collected' => money($grandTotals['today_collected']),
                    'paid'            => money($grandTotals['paid']),
                    'loan'            => money($grandTotals['loan']),
                    'remaining'       => money($grandTotals['remaining']),
                    'count'           => $grandTotals['count'] . ' loan(s)',
                ],
                'summary' => [
                    'total_given'         => money($summary['total_given']),
                    'total_collected'     => money($summary['total_collected']),
                    'total_outstanding'   => money($summary['total_outstanding']),
                    'todays_collection'   => money($summary['todays_collection']),
                    'todays_given'        => money($summary['todays_given']),
                    'todays_cash_given'   => money($summary['todays_cash_given']),
                    'todays_cash_in_hand' => money($summary['todays_cash_in_hand']),
                    'todays_remaining'    => money($summary['todays_remaining']),
                    'active_customers'    => $summary['active_customers'],
                    'active_loans'        => $summary['active_loans'],
                    'completed_loans'     => $summary['completed_loans'],
                ],
                'totalCount' => $loans->count(),
            ]);
        }

        $pendingLoanMigrationCount = AppCache::remember('collections:pending_mig', 120, fn () => $this->loanMigrationService->pendingCustomerCount());

        return view('collections.index', compact(
            'grouped', 'ratings', 'collectability', 'nextDue', 'summary', 'areas', 'grandTotals',
            'selectedAreaIds', 'selectedStatuses', 'selectedTypes', 'selectedRatings',
            'hasNameSearch', 'todayCollections', 'todayDisbursals', 'disbursalTxnIds',
            'missingFilter', 'pendingLoanMigrationCount'
        ));
    }

    /**
     * Record an inline collection. Returns JSON for AJAX, redirect otherwise.
     */
    public function collect(Request $request, Ledger $loan): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        abort_unless($loan->is_loan, 404);

        $data = $request->validate([
            'amount'           => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method'   => ['nullable', Rule::in(['cash', 'upi', 'bank', 'card', 'cheque'])],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
            'collector_lat'    => ['nullable', 'numeric', 'min:-90', 'max:90'],
            'collector_lng'    => ['nullable', 'numeric', 'min:-180', 'max:180'],
        ]);

        $txn = $this->loanService->recordCollection($loan, $data);
        $loan->refresh();

        $txnDate = $txn->transaction_date ? $txn->transaction_date->toDateString() : today()->toDateString();
        $isToday = $txnDate === today()->toDateString();

        $rating = $this->ratingService->for($loan->customer);

        $todayStr    = today()->toDateString();
        $tomorrowStr = today()->addDay()->toDateString();
        $todayAgg = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->where('transaction_date', '>=', $todayStr)
            ->where('transaction_date', '<', $tomorrowStr)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount), 0) as amt')
            ->first();
        $todayCount  = (int) ($todayAgg->cnt ?? 0);
        $todayAmount = (float) ($todayAgg->amt ?? 0);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'               => true,
                'amount'           => round((float) $data['amount'], 2),
                'transaction_date' => $txnDate,
                'date_label'       => Carbon::parse($txnDate)->format('d M Y'),
                'is_today'         => $isToday,
                'loan'             => [
                    'id'           => $loan->id,
                    'paid'         => (float) $loan->paid_amount,
                    'remaining'    => (float) $loan->balance_amount,
                    'status'       => $loan->status,
                    'status_label' => $loan->status_label,
                    'completed'    => $loan->status === 'completed',
                ],
                'rating' => [
                    'percent'           => $rating['percent'],
                    'label'             => $rating['label'],
                    'color'             => $rating['color'],
                    'stars'             => $rating['stars'],
                    'recommended_limit' => $rating['recommended_limit'],
                ],
                'today'  => [
                    'count'  => $todayCount,
                    'amount' => $todayAmount,
                ],
            ]);
        }

        return back()->with('success', 'Collection recorded. Balance updated.');
    }

    /**
     * List today's collection entries for a loan (for the inline edit/delete popover).
     */
    public function todayEntries(Ledger $loan): JsonResponse
    {
        abort_unless($loan->is_loan, 404);

        $todayStr    = today()->toDateString();
        $tomorrowStr = today()->addDay()->toDateString();
        $entries = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->where('transaction_date', '>=', $todayStr)
            ->where('transaction_date', '<', $tomorrowStr)
            ->orderBy('id')
            ->get(['id', 'amount', 'transaction_no', 'transaction_date', 'payment_method', 'collected_at', 'collector_lat', 'collector_lng', 'created_at']);

        return response()->json([
            'entries' => $entries->map(fn ($t) => [
                'id'           => $t->id,
                'amount'       => (float) $t->amount,
                'no'           => $t->transaction_no,
                'date'         => $t->transaction_date ? $t->transaction_date->toDateString() : today()->toDateString(),
                'method'       => $t->payment_method,
                'time'         => ($t->collected_at ?? $t->created_at)?->timezone(config('app.timezone'))->format('d M Y, h:i A') ?? '—',
                'has_location' => $t->hasCollectionLocation(),
                'location_url' => $t->collection_location_url,
                'lat'          => $t->collector_lat !== null ? (float) $t->collector_lat : null,
                'lng'          => $t->collector_lng !== null ? (float) $t->collector_lng : null,
                'edit_url'     => route('transactions.edit', [
                    'transaction' => $t->id,
                    'redirect_to' => route('collections.index'),
                ]),
            ])->all(),
        ]);
    }

    /**
     * Edit a single collection entry's amount inline (no page redirect) and return
     * the refreshed loan figures so the grid row + popover update in place.
     */
    public function updateEntry(Request $request, Transaction $transaction): JsonResponse
    {
        $loan = $transaction->ledger;
        abort_unless($loan && $loan->is_loan, 404);
        abort_unless($transaction->transaction_type === 'payment', 404);

        $data = $request->validate([
            'amount'           => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $txnDate = ! empty($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : $transaction->transaction_date->toDateString();

        $collectedAt = $txnDate === $transaction->transaction_date->toDateString()
            ? $transaction->collected_at
            : ($txnDate === today()->toDateString() ? now() : Carbon::parse($txnDate)->setTimeFrom($transaction->collected_at ?? now()));

        $this->transactionService->update($transaction, [
            'ledger_id'        => $transaction->ledger_id,
            'transaction_type' => 'payment',
            'amount'           => $data['amount'],
            'payment_method'   => $transaction->payment_method ?? 'cash',
            'transaction_date' => $txnDate,
            'collected_at'     => $collectedAt,
            'note'             => $transaction->note,
        ]);

        return $this->loanEntryPayload($loan->fresh(), round((float) $data['amount'], 2));
    }

    /**
     * Delete a single collection entry from the daily collection grid and return
     * the refreshed loan figures so the row can update in place.
     */
    public function deleteEntry(Transaction $transaction): JsonResponse
    {
        $loan = $transaction->ledger;
        abort_unless($loan && $loan->is_loan, 404);
        abort_unless($transaction->transaction_type === 'payment', 404);

        $this->transactionService->delete($transaction);

        return $this->loanEntryPayload($loan->fresh());
    }

    /**
     * Shared JSON payload describing a loan's current figures + today's totals,
     * used by the inline collection edit/delete actions.
     */
    private function loanEntryPayload(Ledger $loan, ?float $amount = null): JsonResponse
    {
        $rating = $this->ratingService->for($loan->customer);

        $todayStr    = today()->toDateString();
        $tomorrowStr = today()->addDay()->toDateString();
        $todayAgg = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->where('transaction_date', '>=', $todayStr)
            ->where('transaction_date', '<', $tomorrowStr)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount), 0) as amt')
            ->first();

        return response()->json([
            'ok'     => true,
            'amount' => $amount,
            'loan'   => [
                'id'           => $loan->id,
                'paid'         => (float) $loan->paid_amount,
                'remaining'    => (float) $loan->balance_amount,
                'status'       => $loan->status,
                'status_label' => $loan->status_label,
                'completed'    => $loan->status === 'completed',
                'active'       => $loan->status === 'active',
            ],
            'rating' => [
                'percent' => $rating['percent'],
                'label'   => $rating['label'],
                'color'   => $rating['color'],
                'stars'   => $rating['stars'],
            ],
            'today' => [
                'count'  => (int) ($todayAgg->cnt ?? 0),
                'amount' => (float) ($todayAgg->amt ?? 0),
            ],
        ]);
    }

    /**
     * Summary-card figures. The active/outstanding totals reflect the filtered
     * set; today's collection is global.
     */
    private function summary($loans, ?array $nextDue = null): array
    {
        $active = $loans->where('status', 'active');

        $todayTotals = AppCache::remember('collections:today_totals:' . today()->toDateString(), 60, function () {
            $todayStr    = today()->toDateString();
            $tomorrowStr = today()->addDay()->toDateString();

            $row = Transaction::query()
                ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                ->where('ledgers.is_loan', true)
                ->where('transactions.is_active', true)
                ->whereIn('transactions.transaction_type', ['payment', 'credit'])
                ->where('transactions.transaction_date', '>=', $todayStr)
                ->where('transactions.transaction_date', '<', $tomorrowStr)
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'payment' THEN transactions.amount ELSE 0 END), 0) as collected")
                ->selectRaw("COALESCE(SUM(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.amount ELSE 0 END), 0) as given")
                ->first();

            $principalSql = Ledger::effectivePrincipalSql('ledgers.');
            $cashOutRow = Ledger::query()
                ->join('customers', 'customers.id', '=', 'ledgers.customer_id')
                ->where('ledgers.is_loan', true)
                ->where('ledgers.ledger_type', 'customer')
                ->where('ledgers.status', '!=', 'inactive')
                ->where('ledgers.total_amount', '>', 0)
                ->where('customers.is_hidden', false)
                ->where('ledgers.start_date', '>=', $todayStr)
                ->where('ledgers.start_date', '<', $tomorrowStr)
                ->selectRaw("COALESCE(SUM({$principalSql}), 0) as principal_out")
                ->selectRaw('COALESCE(SUM(ledgers.discount_amount), 0) as discount_out')
                ->selectRaw('COALESCE(SUM(ledgers.referral_bonus), 0) as referral_out')
                ->first();

            $cashOut = round(
                (float) ($cashOutRow->principal_out ?? 0)
                + (float) ($cashOutRow->discount_out ?? 0)
                + (float) ($cashOutRow->referral_out ?? 0),
                2
            );

            return [
                'collected'  => (float) ($row->collected ?? 0),
                'given'      => (float) ($row->given ?? 0),
                'cash_given' => $cashOut,
            ];
        });

        $todaysCollection = (float) ($todayTotals['collected'] ?? 0);
        $todaysGiven      = (float) ($todayTotals['given'] ?? 0);
        $todaysCashGiven  = (float) ($todayTotals['cash_given'] ?? 0);
        $todaysCashInHand = round($todaysCollection - $todaysCashGiven, 2);

        // Expected today = per-loan installment for active loans due today/overdue.
        $nextDue ??= Ledger::nextDueDatesFor($loans);
        $todayCarbon = today();
        $todayStr = $todayCarbon->toDateString();
        $expectedToday = 0.0;
        foreach ($active as $loan) {
            $due = $nextDue[$loan->id] ?? null;
            if ($due && $due <= $todayStr && $loan->balance_amount > 0.009) {
                $expectedToday += $loan->suggestedCollectionAmount();
            }
        }

        $completedLoans = AppCache::remember('collections:completed_count', 120, fn () => Ledger::loans()->where('status', 'completed')->count());

        return [
            'total_given'       => (float) $loans->sum('total_amount'),
            'total_collected'   => (float) $loans->sum('paid_amount'),
            'total_outstanding' => (float) $active->sum('balance_amount'),
            'todays_collection'   => $todaysCollection,
            'todays_given'        => $todaysGiven,
            'todays_cash_given'   => $todaysCashGiven,
            'todays_cash_in_hand' => $todaysCashInHand,
            'todays_remaining'    => max(0, round($expectedToday - $todaysCollection, 2)),
            'active_customers'  => $active->pluck('customer_id')->unique()->count(),
            'active_loans'      => $active->count(),
            'completed_loans'   => $completedLoans,
        ];
    }

    /**
     * One-click backfill from Daily Collection: converts any remaining
     * non-loan imported/legacy customer credits into daily loan ledgers.
     */
    public function syncLoans(): \Illuminate\Http\RedirectResponse
    {
        set_time_limit(300);

        $stats = $this->loanMigrationService->migrate();

        if ($stats['migrated'] === 0) {
            return redirect()->route('collections.index')
                ->with('info', 'All imported customer credits are already synced as loan ledgers.');
        }

        return redirect()->route('collections.index')
            ->with('success', "Synced {$stats['migrated']} customer(s) into {$stats['loans']} daily loan(s).");
    }

    /**
     * Lightweight searchable customer list for the global Quick Collect modal / sheet.
     */
    public function quickCustomers(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        $customers = Customer::query()
            ->with(['area:id,code', 'ledgers' => fn ($lq) => $lq->where('is_loan', true)->where('status', 'active')->orderBy('id')])
            ->active()
            ->visible()
            ->when($q !== '', fn ($query) => $query->search($q))
            ->orderByDesc('current_balance')
            ->orderBy('name')
            ->limit(60)
            ->get(['id', 'customer_code', 'name', 'phone', 'area_id', 'current_balance', 'latitude', 'longitude']);

        return response()->json([
            'customers' => $customers->map(function (Customer $c) {
                $activeLoan = $c->ledgers->first();
                $suggested = null;
                if ($activeLoan && $activeLoan->total_amount > 0) {
                    $suggested = $activeLoan->suggestedCollectionAmount();
                } elseif ((float) $c->current_balance > 0) {
                    $suggested = round((float) $c->current_balance, 2);
                }

                return [
                    'id'               => $c->id,
                    'name'             => party_name($c),
                    'code'             => $c->customer_code,
                    'phone'            => $c->phone,
                    'area_code'        => $c->area?->code,
                    'balance'          => (float) $c->current_balance,
                    'balance_formatted'=> money($c->current_balance),
                    'suggested_amount' => $suggested,
                    'active_loan_no'   => $activeLoan?->ledger_no,
                    'has_location'     => $c->hasLocation(),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * Record a collection from the global Quick Collect bottom sheet / modal.
     */
    public function quickCollect(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id'      => ['required', Rule::exists('customers', 'id')->where('sheet_id', SheetContext::activeId())],
            'transaction_type' => ['nullable', Rule::in(['payment', 'credit'])],
            'amount'           => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method'   => ['nullable', Rule::in(['cash', 'upi', 'bank', 'card', 'cheque'])],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
            'note'             => ['nullable', 'string', 'max:500'],
            'collector_lat'    => ['nullable', 'numeric', 'min:-90', 'max:90'],
            'collector_lng'    => ['nullable', 'numeric', 'min:-180', 'max:180'],
        ]);

        $txnType  = $data['transaction_type'] ?? 'payment';
        $customer = Customer::findOrFail($data['customer_id']);
        $txnDate  = ! empty($data['transaction_date'])
            ? Carbon::parse($data['transaction_date'])->toDateString()
            : now()->toDateString();
        $collectedAt = $txnDate === now()->toDateString()
            ? now()
            : Carbon::parse($txnDate)->setTimeFrom(now());

        if ($txnType === 'credit') {
            $ledger = $this->ledgerService->primaryLedgerFor('customer', $customer->id);
            $txn = $this->transactionService->record([
                'ledger_id'        => $ledger->id,
                'transaction_type' => 'credit',
                'amount'           => $data['amount'],
                'payment_method'   => $data['payment_method'] ?? 'cash',
                'transaction_date' => $txnDate,
                'collected_at'     => $collectedAt,
                'collector_lat'    => $data['collector_lat'] ?? null,
                'collector_lng'    => $data['collector_lng'] ?? null,
                'note'             => $data['note'] ?? null,
            ]);
        } else {
            $activeLoan = $customer->ledgers()
                ->where('is_loan', true)
                ->where('status', 'active')
                ->orderBy('id')
                ->first();

            if ($activeLoan) {
                $txn = $this->loanService->recordCollection($activeLoan, [
                    'amount'           => $data['amount'],
                    'payment_method'   => $data['payment_method'] ?? 'cash',
                    'transaction_date' => $txnDate,
                    'collected_at'     => $collectedAt,
                    'note'             => $data['note'] ?? null,
                    'collector_lat'    => $data['collector_lat'] ?? null,
                    'collector_lng'    => $data['collector_lng'] ?? null,
                ]);
            } else {
                $ledger = $this->ledgerService->primaryLedgerFor('customer', $customer->id);
                $txn = $this->transactionService->record([
                    'ledger_id'        => $ledger->id,
                    'transaction_type' => 'payment',
                    'amount'           => $data['amount'],
                    'payment_method'   => $data['payment_method'] ?? 'cash',
                    'transaction_date' => $txnDate,
                    'collected_at'     => $collectedAt,
                    'collector_lat'    => $data['collector_lat'] ?? null,
                    'collector_lng'    => $data['collector_lng'] ?? null,
                    'note'             => $data['note'] ?? null,
                ]);
            }
        }

        $customer->refresh();
        $collectedAt = $txn->effectiveCollectedAt()->format('d M Y, h:i A');
        $rawPhone = preg_replace('/\D+/', '', (string) $customer->phone);
        $whatsappUrl = null;
        if ($rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7) {
            $waPhone = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
            $company = app_setting('company_name', 'FNS');
            $verb = $txn->transaction_type === 'credit' ? 'credit entry of' : 'payment of';
            $msg = "Hello {$customer->name}, {$verb} " . money($txn->amount) . " recorded on {$collectedAt} (Ref: {$txn->transaction_no}). Current balance: " . money($customer->current_balance) . ". Thank you — {$company}";
            $whatsappUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($msg);
        }

        return response()->json([
            'ok'                  => true,
            'transaction_type'    => $txn->transaction_type,
            'transaction_no'      => $txn->transaction_no,
            'customer_name'       => party_name($customer),
            'amount'              => (float) $txn->amount,
            'amount_formatted'    => money($txn->amount),
            'collected_at'        => $collectedAt,
            'remaining_balance'   => (float) $customer->current_balance,
            'remaining_formatted' => money($customer->current_balance),
            'whatsapp_url'        => $whatsappUrl,
        ]);
    }

    /**
     * Simplified Khatabook-style mobile Daily Collection UI.
     * Available only when Settings -> Mobile Layout is set to "app".
     */
    public function simple(Request $request)
    {
        if ((app_setting('mobile_layout', 'app') ?? 'app') !== 'app') {
            return redirect()->route('collections.index');
        }

        $todayStr    = today()->toDateString();
        $tomorrowStr = today()->addDay()->toDateString();
        $areas       = Area::allOrdered();

        // Load exact Daily Collection scope (active loans + loans collected today),
        // excluding hidden and inactive customers.
        $loans = Ledger::query()
            ->loans()
            ->with(['customer.area'])
            ->where(function ($w) use ($todayStr, $tomorrowStr) {
                $w->where('status', 'active')
                    ->orWhereHas('transactions', fn ($t) => $t
                        ->where('is_active', true)
                        ->where('transaction_type', 'payment')
                        ->where('transaction_date', '>=', $todayStr)
                        ->where('transaction_date', '<', $tomorrowStr));
            })
            ->whereHas('customer', fn ($c) => $c
                ->where('is_hidden', false)
                ->where('status', 'active'))
            ->get();

        // Exact same default route order as DailyCollectionController::index()
        $loans = $loans->sortBy([
            fn ($a, $b) => ($a->customer?->area?->sort_order ?? 9999) <=> ($b->customer?->area?->sort_order ?? 9999),
            fn ($a, $b) => strcasecmp($a->customer?->area?->code ?? '~', $b->customer?->area?->code ?? '~'),
            fn ($a, $b) => strcasecmp($a->customer?->name ?? '', $b->customer?->name ?? ''),
            fn ($a, $b) => $a->id <=> $b->id,
        ])->values();

        $loanIds = $loans->pluck('id')->all();

        // Batch query: today's collected & disbursed totals per loan
        $todayDisbursedMap = [];
        $todayMap = [];
        // Single merged batch query: latest payment/debit date per loan
        // (reused for BOTH "days ago" subtitle AND nextDue calculation — avoids 2 full scans!)
        $lastPayMap = [];
        $nextDueMap = [];

        if (! empty($loanIds)) {
            $todayRows = Transaction::query()
                ->whereIn('ledger_id', $loanIds)
                ->where('is_active', true)
                ->whereIn('transaction_type', ['payment', 'credit'])
                ->where('transaction_date', '>=', $todayStr)
                ->where('transaction_date', '<', $tomorrowStr)
                ->groupBy('ledger_id', 'transaction_type')
                ->selectRaw('ledger_id, transaction_type, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as amt')
                ->get();
            $loansById = $loans->keyBy('id');
            foreach ($todayRows as $r) {
                $lid = (int) $r->ledger_id;
                if ($r->transaction_type === 'payment') {
                    $todayMap[$lid] = [
                        'count'  => (int) $r->cnt,
                        'amount' => round((float) $r->amt, 2),
                    ];
                } else {
                    $loanRow = $loansById->get($lid);
                    if ($loanRow && $loanRow->start_date && $loanRow->start_date->toDateString() === $todayStr) {
                        $todayDisbursedMap[$lid] = round((float) $r->amt, 2);
                    }
                }
            }

            $lastPayRows = Transaction::query()
                ->whereIn('ledger_id', $loanIds)
                ->where('is_active', true)
                ->whereIn('transaction_type', ['payment', 'debit'])
                ->groupBy('ledger_id')
                ->selectRaw("ledger_id, MAX(CASE WHEN transaction_type = 'payment' THEN transaction_date ELSE NULL END) as last_pay, MAX(transaction_date) as last_any")
                ->get();
            $lastAnyByLoan = [];
            foreach ($lastPayRows as $r) {
                $lid = (int) $r->ledger_id;
                if ($r->last_pay) {
                    $lastPayMap[$lid] = (string) $r->last_pay;
                }
                if ($r->last_any) {
                    $lastAnyByLoan[$lid] = (string) $r->last_any;
                }
            }

            foreach ($loans as $loan) {
                if ($loan->status !== 'active') {
                    $nextDueMap[$loan->id] = null;
                    continue;
                }
                $step = match ($loan->collection_type) {
                    'weekly'  => 7,
                    'monthly' => 30,
                    default   => 1,
                };
                $last = $lastAnyByLoan[$loan->id] ?? null;
                $base = $last ? Carbon::parse($last) : ($loan->start_date ? $loan->start_date->copy() : null);
                $nextDueMap[$loan->id] = $base?->copy()->addDays($step)->toDateString();
            }
        }

        // Slim row payload: repeated URLs are built client-side from numeric IDs,
        // and full customer loan history is fetched lazily on modal tap.
        $rows = $loans->values()->map(function (Ledger $loan, int $idx) use ($todayMap, $todayDisbursedMap, $lastPayMap, $nextDueMap, $todayStr) {
            $cust      = $loan->customer;
            $areaId    = $cust?->area_id;
            $todayInfo = $todayMap[$loan->id] ?? ['count' => 0, 'amount' => 0.0];
            $todayDisb = $todayDisbursedMap[$loan->id] ?? 0.0;
            $nextDue   = $nextDueMap[$loan->id] ?? null;
            $lastDate  = $lastPayMap[$loan->id] ?? $loan->start_date?->toDateString();

            $isOverdue = $loan->status === 'active'
                && $loan->balance_amount > 0.009
                && $loan->due_date
                && $loan->due_date->toDateString() < $todayStr;
            $isDueToday = $loan->status === 'active'
                && $loan->balance_amount > 0.009
                && (($nextDue && $nextDue <= $todayStr) || $isOverdue);

            return [
                'id'              => (int) $loan->id,
                'route_idx'       => $idx,
                'ledger_no'       => (string) $loan->ledger_no,
                'customer_id'     => (int) ($cust?->id ?? 0),
                'name'            => party_name($cust),
                'phone'           => (string) ($cust?->phone && $cust->phone !== '0000000000' ? $cust->phone : ''),
                'area_id'         => $areaId ? (int) $areaId : null,
                'area_code'       => (string) ($cust?->area?->code ?? ''),
                'type'            => ucfirst((string) ($loan->collection_type ?? 'weekly')),
                'is_missing'      => (bool) ($cust?->has_missing_amount ?? false),
                'status'          => (string) $loan->status,
                'status_label'    => (string) $loan->status_label,
                'is_overdue'      => $isOverdue,
                'is_due_today'    => $isDueToday,
                'loan_amount'     => round((float) $loan->total_amount, 2),
                'paid_amount'     => round((float) $loan->paid_amount, 2),
                'remaining'       => round((float) $loan->balance_amount, 2),
                'installment'     => round((float) $loan->suggestedCollectionAmount(), 2),
                'last_date'       => $lastDate ? substr($lastDate, 0, 10) : '',
                'today_count'     => $todayInfo['count'],
                'today_amount'    => $todayInfo['amount'],
                'today_disbursed' => $todayDisb,
                'lat'             => $cust && $cust->latitude !== null ? round((float) $cust->latitude, 7) : null,
                'lng'             => $cust && $cust->longitude !== null ? round((float) $cust->longitude, 7) : null,
            ];
        })->values()->all();

        $currency = currency_symbol();
        $todayIso = $todayStr;
        $yesterdayIso = today()->subDay()->toDateString();

        return view('collections.simple', compact(
            'rows',
            'areas',
            'currency',
            'todayIso',
            'yesterdayIso'
        ));
    }

    /**
     * Lazy JSON endpoint: return all loans (active + completed) for one customer,
     * keeping the initial /collections/simple payload tiny.
     */
    public function customerLoans(Customer $customer): JsonResponse
    {
        $loans = Ledger::query()
            ->loans()
            ->where('customer_id', $customer->id)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'customer_id', 'ledger_no', 'is_loan', 'total_amount', 'paid_amount', 'balance_amount', 'status', 'start_date', 'due_date']);

        $returnTo = route('collections.simple');

        return response()->json([
            'loans' => $loans->map(fn (Ledger $cl) => [
                'id'           => (int) $cl->id,
                'ledger_no'    => (string) $cl->ledger_no,
                'loan_amount'  => round((float) $cl->total_amount, 2),
                'paid_amount'  => round((float) $cl->paid_amount, 2),
                'remaining'    => round((float) $cl->balance_amount, 2),
                'status'       => (string) $cl->status,
                'status_label' => (string) $cl->status_label,
                'start_date'   => $cl->start_date?->format('d M Y') ?? '—',
                'url'          => route('loans.show', ['loan' => $cl->id, 'return_to' => $returnTo]),
            ])->values()->all(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\CustomerRatingService;
use App\Services\LoanService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DailyCollectionController extends Controller
{
    public function __construct(
        private LoanService $loanService,
        private CustomerRatingService $ratingService,
        private TransactionService $transactionService,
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

        // When searching by name/mobile/txn_no, always show all loan statuses so the
        // customer is found regardless of whether their loans are active/completed/inactive.
        $hasNameSearch = $request->filled('customer')
            || $request->filled('mobile')
            || $request->filled('txn_no');

        // Unless the user explicitly picks a status (or searches by name), restrict
        // the grid to active in-progress loans. This keeps completed loans out of
        // the way — they only clutter the daily collection workflow. Loans that
        // received a collection *today* stay visible even if they just completed,
        // so the collector can still see/verify (or undo) today's entry.
        $explicitStatus = ! empty($selectedStatuses);
        $defaultActive  = false;

        if ($hasNameSearch) {
            $selectedStatuses = [];
        } elseif (! $explicitStatus) {
            $selectedStatuses = ['active'];
            $defaultActive    = true;
        }

        $query = Ledger::query()
            ->loans()
            ->with(['customer.area', 'disbursalTxn'])
            ->when(! empty($selectedStatuses), fn ($q) => $q->where(function ($w) use ($selectedStatuses, $defaultActive) {
                $w->whereIn('status', $selectedStatuses);
                if ($defaultActive) {
                    $w->orWhereHas('transactions', fn ($t) => $t
                        ->where('is_active', true)
                        ->where('transaction_type', 'payment')
                        ->whereDate('transaction_date', today()));
                }
            }))
            ->when($missingFilter, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('has_missing_amount', true)))
            ->when(! $missingFilter && ! $hasNameSearch, fn ($q) => $q->whereHas('customer', fn ($c) =>
                $c->where(fn ($q2) => $q2->where('has_missing_amount', false)->orWhereNull('has_missing_amount'))
            ))
            ->when(! empty($selectedTypes), fn ($q) => $q->whereIn('collection_type', $selectedTypes))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('start_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->to))
            ->when($request->filled('due_date'), fn ($q) => $q->whereDate('due_date', $request->due_date))
            ->when($request->filled('txn_no'), fn ($q) => $q->where('ledger_no', 'like', '%' . $request->txn_no . '%'))
            ->when($request->filled('loan_min'), fn ($q) => $q->where('total_amount', '>=', $request->loan_min))
            ->when($request->filled('loan_max'), fn ($q) => $q->where('total_amount', '<=', $request->loan_max))
            ->when($request->filled('remaining_min'), fn ($q) => $q->where('balance_amount', '>=', $request->remaining_min))
            ->when($request->filled('remaining_max'), fn ($q) => $q->where('balance_amount', '<=', $request->remaining_max))
            ->when(! empty($selectedAreaIds), fn ($q) => $q->whereHas('customer', fn ($c) => $c->whereIn('area_id', $selectedAreaIds)))
            ->when($request->filled('customer'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('name', 'like', '%' . $request->customer . '%')))
            ->when($request->filled('mobile'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('phone', 'like', '%' . $request->mobile . '%')))
            ->when($request->filled('collection_date'), fn ($q) => $q->whereHas('transactions', fn ($t) =>
                $t->where('is_active', true)->where('transaction_type', 'payment')->whereDate('transaction_date', $request->collection_date)));

        $loans = $query->get()
            ->sortBy([
                fn ($a, $b) => ($a->customer?->area?->sort_order ?? 9999) <=> ($b->customer?->area?->sort_order ?? 9999),
                fn ($a, $b) => strcasecmp($a->customer?->area?->code ?? '~', $b->customer?->area?->code ?? '~'),
                fn ($a, $b) => strcasecmp($a->customer?->name ?? '', $b->customer?->name ?? ''),
            ])
            ->values();

        $ratings = $this->ratingService->byIds($loans->pluck('customer_id')->unique()->filter()->all());

        // Rating-band filter (computed, so applied in PHP).
        if (! empty($selectedRatings)) {
            $loans = $loans->filter(fn ($l) => in_array($ratings[$l->customer_id]['label'] ?? null, $selectedRatings))->values();
        }

        // Today's collection count + amount per loan (for duplicate-entry indicators).
        $todayCollections = [];
        $loanIds = $loans->pluck('id')->all();
        if (! empty($loanIds)) {
            Transaction::query()
                ->selectRaw('ledger_id, COUNT(*) as entry_count, SUM(amount) as today_total')
                ->where('is_active', true)
                ->where('transaction_type', 'payment')
                ->whereDate('transaction_date', today())
                ->whereIn('ledger_id', $loanIds)
                ->groupBy('ledger_id')
                ->get()
                ->each(function ($row) use (&$todayCollections) {
                    $todayCollections[$row->ledger_id] = [
                        'count'  => (int) $row->entry_count,
                        'amount' => (float) $row->today_total,
                    ];
                });
        }

        // Loans disbursed (given) today — shown with a distinct badge so new loans
        // are not confused with collections.
        $todayDisbursals = [];
        if (! empty($loanIds)) {
            Transaction::query()
                ->selectRaw('ledger_id, SUM(amount) as today_given')
                ->where('is_active', true)
                ->where('transaction_type', 'credit')
                ->whereDate('transaction_date', today())
                ->whereIn('ledger_id', $loanIds)
                ->groupBy('ledger_id')
                ->get()
                ->each(function ($row) use (&$todayDisbursals) {
                    $todayDisbursals[$row->ledger_id] = (float) $row->today_given;
                });
        }

        $nextDue     = $this->nextDueDates($loans);
        $summary     = $this->summary($loans);
        $areas       = Area::ordered()->get();
        $grandTotals = [
            'loan'      => (float) $loans->sum('total_amount'),
            'paid'      => (float) $loans->sum('paid_amount'),
            'remaining' => (float) $loans->sum('balance_amount'),
            'count'     => $loans->count(),
        ];

        $grouped = $loans->groupBy(fn ($l) => $l->customer?->area?->code
            ? $l->customer->area->code . ($l->customer->area->name ? ' — ' . $l->customer->area->name : '')
            : 'No Area');

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'tbody'       => view('collections._tbody', compact('grouped', 'ratings', 'todayCollections', 'todayDisbursals'))->render(),
                'grandTotals' => [
                    'paid'      => money($grandTotals['paid']),
                    'loan'      => money($grandTotals['loan']),
                    'remaining' => money($grandTotals['remaining']),
                    'count'     => $grandTotals['count'] . ' loan(s)',
                ],
                'summary' => [
                    'total_given'       => money($summary['total_given']),
                    'total_collected'   => money($summary['total_collected']),
                    'total_outstanding' => money($summary['total_outstanding']),
                    'todays_collection' => money($summary['todays_collection']),
                    'todays_given'      => money($summary['todays_given']),
                    'todays_remaining'  => money($summary['todays_remaining']),
                    'active_customers'  => $summary['active_customers'],
                    'active_loans'      => $summary['active_loans'],
                ],
                'totalCount' => $loans->count(),
            ]);
        }

        return view('collections.index', compact(
            'grouped', 'ratings', 'nextDue', 'summary', 'areas', 'grandTotals',
            'selectedAreaIds', 'selectedStatuses', 'selectedTypes', 'selectedRatings',
            'hasNameSearch', 'todayCollections', 'todayDisbursals', 'missingFilter'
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
        ]);

        $this->loanService->recordCollection($loan, $data);
        $loan->refresh();

        $rating = $this->ratingService->for($loan->customer);

        $todayQuery = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->whereDate('transaction_date', today());
        $todayCount  = (int) (clone $todayQuery)->count();
        $todayAmount = (float) (clone $todayQuery)->sum('amount');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'     => true,
                'amount' => round((float) $data['amount'], 2),
                'loan'   => [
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

        $entries = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->whereDate('transaction_date', today())
            ->orderBy('id')
            ->get(['id', 'amount', 'transaction_no', 'payment_method', 'created_at']);

        return response()->json([
            'entries' => $entries->map(fn ($t) => [
                'id'       => $t->id,
                'amount'   => (float) $t->amount,
                'no'       => $t->transaction_no,
                'method'   => $t->payment_method,
                'time'     => $t->created_at->format('h:i A'),
                'edit_url' => route('transactions.edit', [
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
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
        ]);

        $this->transactionService->update($transaction, [
            'ledger_id'        => $transaction->ledger_id,
            'transaction_type' => 'payment',
            'amount'           => $data['amount'],
            'payment_method'   => $transaction->payment_method ?? 'cash',
            'transaction_date' => $transaction->transaction_date->toDateString(),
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

        $todayQuery = Transaction::where('ledger_id', $loan->id)
            ->where('is_active', true)
            ->where('transaction_type', 'payment')
            ->whereDate('transaction_date', today());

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
                'count'  => (int) (clone $todayQuery)->count(),
                'amount' => (float) (clone $todayQuery)->sum('amount'),
            ],
        ]);
    }

    /**
     * Per-loan next due date (batched last-collection lookup), keyed by loan id.
     *
     * @return array<int, ?string>
     */
    private function nextDueDates($loans): array
    {
        $ids = $loans->pluck('id')->all();
        if (empty($ids)) {
            return [];
        }

        $lastByLoan = Transaction::query()
            ->selectRaw('ledger_id, MAX(transaction_date) as last_date')
            ->where('is_active', true)
            ->whereIn('transaction_type', ['payment', 'debit'])
            ->whereIn('ledger_id', $ids)
            ->groupBy('ledger_id')
            ->pluck('last_date', 'ledger_id');

        $out = [];
        foreach ($loans as $loan) {
            if ($loan->status !== 'active') {
                $out[$loan->id] = null;
                continue;
            }
            $step = $loan->collection_type === 'weekly' ? 7 : 1;
            $last = $lastByLoan->get($loan->id);
            $base = $last ? Carbon::parse($last) : ($loan->start_date ? $loan->start_date->copy() : null);
            $out[$loan->id] = $base?->copy()->addDays($step)->toDateString();
        }

        return $out;
    }

    /**
     * Summary-card figures. The active/outstanding totals reflect the filtered
     * set; today's collection is global.
     */
    private function summary($loans): array
    {
        $active = $loans->where('status', 'active');

        $todaysCollection = (float) Transaction::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->where('ledgers.is_loan', true)
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'payment')
            ->whereDate('transactions.transaction_date', today())
            ->sum('transactions.amount');

        // Loan amount disbursed (given) today across all loans.
        $todaysGiven = (float) Transaction::query()
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->where('ledgers.is_loan', true)
            ->where('transactions.is_active', true)
            ->where('transactions.transaction_type', 'credit')
            ->whereDate('transactions.transaction_date', today())
            ->sum('transactions.amount');

        // Expected today = per-loan installment for active loans due today/overdue.
        $nextDue = $this->nextDueDates($loans);
        $expectedToday = 0.0;
        foreach ($active as $loan) {
            $due = $nextDue[$loan->id] ?? null;
            if ($due && Carbon::parse($due)->lte(today()) && $loan->balance_amount > 0.009) {
                $divisor = $loan->collection_type === 'weekly'
                    ? max(1, (int) ceil(($loan->period_days ?: 100) / 7))
                    : max(1, (int) ($loan->period_days ?: 100));
                $expectedToday += min((float) $loan->balance_amount, (float) $loan->total_amount / $divisor);
            }
        }

        return [
            'total_given'       => (float) $loans->sum('total_amount'),
            'total_collected'   => (float) $loans->sum('paid_amount'),
            'total_outstanding' => (float) $active->sum('balance_amount'),
            'todays_collection' => $todaysCollection,
            'todays_given'      => $todaysGiven,
            'todays_remaining'  => max(0, round($expectedToday - $todaysCollection, 2)),
            'active_customers'  => $active->pluck('customer_id')->unique()->count(),
            'active_loans'      => $active->count(),
            'completed_loans'   => Ledger::loans()->where('status', 'completed')->count(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\CustomerProfitExport;
use App\Http\Requests\CustomerRequest;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\CustomerCollectabilityService;
use App\Services\CustomerRatingService;
use App\Services\LedgerService;
use App\Services\TodayCollectionReportService;
use App\Support\AppCache;
use App\Support\SheetContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    public function __construct(
        private LedgerService $ledgerService,
        private CustomerRatingService $ratingService,
        private CustomerCollectabilityService $collectabilityService,
    ) {}

    public function index(Request $request)
    {
        $sortBy     = $request->input('sort_by', '');
        $sortDir    = $request->input('sort_dir', 'asc');
        $showHidden = $request->boolean('show_hidden');
        $hiddenOnly = $request->boolean('hidden_only');

        $driver = DB::connection()->getDriverName();
        $createdDateSql = $driver === 'pgsql'
            ? 'CAST(customers.created_at AS DATE)'
            : 'DATE(customers.created_at)';
        $firstTxnSql = '(SELECT MIN(t.transaction_date) FROM transactions t INNER JOIN ledgers l ON l.id = t.ledger_id WHERE l.customer_id = customers.id AND t.is_active = true)';
        $effectiveDateSql = "CASE WHEN customers.pdf_import_id IS NOT NULL THEN COALESCE({$firstTxnSql}, {$createdDateSql}) ELSE {$createdDateSql} END";

        $fromDate     = $request->filled('from') ? Carbon::parse($request->from)->toDateString() : null;
        $toDate       = $request->filled('to')   ? Carbon::parse($request->to)->toDateString()   : null;
        $unpaidFilter = $request->input('unpaid_filter', '');
        $unpaidSince  = $request->filled('unpaid_since') ? Carbon::parse($request->unpaid_since)->toDateString() : null;
        $trustFlag    = $request->input('trust_flag', '');

        $query = Customer::query()
            ->select('customers.*')
            ->selectRaw("{$firstTxnSql} as first_txn_date")
            ->addSelect([
                'last_txn_at' => Transaction::selectRaw('MAX(transactions.created_at)')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true),
            ])
            ->search($request->input('search'))
            ->when($hiddenOnly, fn ($q) => $q->where('is_hidden', true))
            ->when(! $hiddenOnly && ! $showHidden, fn ($q) => $q->visible())
            ->when($request->filled('status'), fn ($q) => $q->where('customers.status', $request->status))
            ->when(! $request->filled('status') && ! $request->boolean('show_inactive'),
                fn ($q) => $q->where('customers.status', 'active'))
            ->when($request->filled('area_id'), fn ($q) => $q->where('customers.area_id', $request->area_id))
            ->when($request->boolean('missing'), fn ($q) => $q->where('customers.has_missing_amount', true))
            ->when($fromDate, fn ($q) => $q->whereRaw("({$effectiveDateSql}) >= ?", [$fromDate]))
            ->when($toDate, fn ($q) => $q->whereRaw("({$effectiveDateSql}) <= ?", [$toDate]));

        CustomerCollectabilityService::applyUnpaidFilter($query, $unpaidFilter, $unpaidSince);

        // Balance filter
        match ($request->input('filter')) {
            'give'    => $query->where('current_balance', '<', 0),
            'get'     => $query->where('current_balance', '>', 0),
            'settled' => $query->whereRaw('ABS(current_balance) < 0.01'),
            'opening' => $query->whereRaw('ABS(opening_balance) >= 0.01'),
            default   => null,
        };

        $isUnfiltered = ! $hiddenOnly && ! $showHidden
            && ! $request->filled('status') && ! $request->boolean('show_inactive')
            && ! $request->filled('area_id') && ! $request->boolean('missing')
            && ! $request->filled('filter')
            && ! $request->filled('from') && ! $request->filled('to')
            && ! $unpaidFilter && ! $unpaidSince && ! $trustFlag
            && ! $request->filled('search');

        $eval = $isUnfiltered
            ? AppCache::remember('customers:default_collectability_eval', 120, fn () => $this->collectabilityService->evaluateForQuery($query, null))
            : $this->collectabilityService->evaluateForQuery($query, $trustFlag);

        if ($eval['matching_ids'] !== null) {
            $query->whereIn('customers.id', $eval['matching_ids'] ?: [0]);
        }

        $headerBreakdown = $eval['totals'];
        $youllGiveTotal  = $headerBreakdown['youll_give'];
        $youllGetTotal   = $headerBreakdown['youll_get'];

        $userLat = $request->filled('user_lat') && is_numeric($request->input('user_lat')) ? (float) $request->input('user_lat') : null;
        $userLng = $request->filled('user_lng') && is_numeric($request->input('user_lng')) ? (float) $request->input('user_lng') : null;
        $distanceMap = [];

        if ($sortBy === 'nearest' && $userLat !== null && $userLng !== null) {
            $perPageCount = per_page();
            $currentPage  = max(1, (int) $request->input('page', 1));
            $candidates   = (clone $query)->get(['customers.id', 'customers.latitude', 'customers.longitude']);

            $scored = $candidates->map(function ($row) use ($userLat, $userLng) {
                $hasLoc = $row->latitude !== null && $row->longitude !== null;
                $dist = $hasLoc
                    ? TodayCollectionReportService::haversineKm($userLat, $userLng, (float) $row->latitude, (float) $row->longitude)
                    : null;

                return [
                    'id'       => $row->id,
                    'has_loc'  => $hasLoc,
                    'distance' => $dist,
                    'sort_key' => $hasLoc ? $dist : 9999999.0,
                ];
            })->sortBy('sort_key')->values();

            $total = $scored->count();
            $slice = $scored->slice(($currentPage - 1) * $perPageCount, $perPageCount)->values();
            $pageIds = $slice->pluck('id')->all();
            foreach ($slice as $item) {
                if ($item['distance'] !== null) {
                    $distanceMap[$item['id']] = $item['distance'];
                }
            }

            $rowsById = empty($pageIds)
                ? collect()
                : Customer::whereIn('id', $pageIds)
                    ->select('customers.*')
                    ->selectRaw("{$firstTxnSql} as first_txn_date")
                    ->addSelect([
                        'last_txn_at' => Transaction::selectRaw('MAX(transactions.created_at)')
                            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                            ->whereColumn('ledgers.customer_id', 'customers.id')
                            ->where('transactions.is_active', true),
                    ])
                    ->get()
                    ->keyBy('id');

            $orderedItems = collect($pageIds)->map(function ($id) use ($rowsById, $distanceMap) {
                $c = $rowsById->get($id);
                if ($c && isset($distanceMap[$id])) {
                    $c->distance_km = $distanceMap[$id];
                }

                return $c;
            })->filter()->values();

            $customers = (new LengthAwarePaginator(
                $orderedItems,
                $total,
                $perPageCount,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            ));
        } else {
            // Sorting
            match ($sortBy) {
                'name'         => $query->orderBy('customers.name', $sortDir),
                'balance'      => $query->orderBy('current_balance', $sortDir),
                'balance_desc' => $query->orderByDesc('current_balance'),
                'balance_asc'  => $query->orderBy('current_balance'),
                'phone'        => $query->orderBy('customers.phone', $sortDir),
                'newest'       => $query->orderByRaw("({$effectiveDateSql}) DESC")->orderByDesc('customers.id'),
                'oldest'       => $query->orderByRaw("({$effectiveDateSql}) ASC")->orderBy('customers.id'),
                default        => ($fromDate || $toDate)
                    ? $query->orderByRaw("({$effectiveDateSql}) DESC")->orderByDesc('customers.id')
                    : $query->orderByRaw($this->recentLastTxnOrderSql()),
            };

            $customers = $query->paginate(per_page())->withQueryString();

            if ($userLat !== null && $userLng !== null) {
                foreach ($customers as $c) {
                    if ($c->latitude !== null && $c->longitude !== null) {
                        $c->distance_km = TodayCollectionReportService::haversineKm($userLat, $userLng, (float) $c->latitude, (float) $c->longitude);
                    }
                }
            }
        }

        $areas     = Area::allOrdered();
        $areasById = $areas->keyBy('id');
        foreach ($customers as $c) {
            $c->setRelation('area', $c->area_id ? $areasById->get($c->area_id) : null);
        }

        $customerIds = $customers->pluck('id')->all();
        $returnPercentages = $this->hydrateStatsAndReturnPercentages($customers, $customerIds);
        $ratings = $this->ratingService->byIds($customerIds);
        $collectability = $this->collectabilityService->classifyMany($customers->getCollection(), $ratings);

        // AJAX (filter / search / pagination) — return only the pieces that change.
        if ($request->ajax()) {
            return response()->json([
                'list'                  => view('customers._items', compact('customers', 'returnPercentages', 'ratings', 'collectability'))->render(),
                'pagination'            => \Illuminate\Support\Facades\Blade::render(
                    '<x-pagination :paginator="$paginator" label="customers" />',
                    ['paginator' => $customers]
                ),
                'youllGive'             => money($youllGiveTotal),
                'youllGet'              => money($youllGetTotal),
                'reliableTotal'         => money($headerBreakdown['reliable_amount']),
                'reliableCount'         => $headerBreakdown['reliable_count'],
                'chanceTotal'           => money($headerBreakdown['chance_amount']),
                'chanceCount'           => $headerBreakdown['chance_count'],
                'notPayableTotal'       => money($headerBreakdown['not_payable_amount']),
                'notPayableCount'       => $headerBreakdown['not_payable_count'],
                'activeCollectable'     => money($headerBreakdown['active_collectable_amount']),
                'total'                 => $customers->total(),
            ]);
        }

        return view('customers.index', compact('customers', 'areas', 'youllGiveTotal', 'youllGetTotal', 'headerBreakdown', 'returnPercentages', 'ratings', 'collectability', 'showHidden', 'hiddenOnly'));
    }

    /**
     * Batch-hydrate per-customer totals, return percentages, and latest
     * transaction metadata for the current page in just 2 queries.
     */
    private function hydrateStatsAndReturnPercentages($customers, array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $ranked = DB::table('transactions')
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->whereIn('ledgers.customer_id', $customerIds)
            ->where('transactions.is_active', true)
            ->select([
                'ledgers.customer_id',
                'transactions.transaction_no',
                'transactions.transaction_type',
                'transactions.payment_method',
                'transactions.amount',
            ])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY ledgers.customer_id ORDER BY transactions.created_at DESC, transactions.id DESC) as rn');

        $latest = DB::query()
            ->fromSub($ranked, 'ranked_txns')
            ->where('rn', 1)
            ->get()
            ->keyBy('customer_id');

        $txns = DB::table('transactions')
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->whereIn('ledgers.customer_id', $customerIds)
            ->where('transactions.is_active', true)
            ->whereIn('transactions.transaction_type', ['credit', 'payment'])
            ->select('ledgers.customer_id', 'transactions.transaction_type', 'transactions.transaction_date', 'transactions.amount')
            ->orderBy('transactions.transaction_date')
            ->orderBy('transactions.transaction_type') // 'credit' before 'payment' on same date
            ->get()
            ->groupBy('customer_id');

        $dayTsCache = [];
        $toDay = static function (mixed $date) use (&$dayTsCache): int {
            $key = substr((string) $date, 0, 10);

            return $dayTsCache[$key] ??= (int) (strtotime($key . ' UTC') / 86400);
        };

        $givenMap     = [];
        $collectedMap = [];
        $result       = [];

        foreach ($customerIds as $cid) {
            $customerTxns = $txns->get($cid);
            if (! $customerTxns || $customerTxns->isEmpty()) {
                $result[$cid] = null;
                continue;
            }

            $hasCredit     = false;
            $hasPayment    = false;
            $lastCreditDay = null;
            $totalDays     = 0;
            $count         = 0;
            $given         = 0.0;
            $collected     = 0.0;

            foreach ($customerTxns as $txn) {
                $day = $toDay($txn->transaction_date);
                if ($txn->transaction_type === 'credit') {
                    $hasCredit     = true;
                    $lastCreditDay = $day;
                    $given        += (float) $txn->amount;
                } else {
                    $hasPayment = true;
                    $collected += (float) $txn->amount;
                    if ($lastCreditDay !== null) {
                        $totalDays += $day - $lastCreditDay;
                        $count++;
                    }
                }
            }

            $givenMap[$cid]     = $given;
            $collectedMap[$cid] = $collected;

            if (! $hasCredit) {
                $result[$cid] = null;
            } elseif (! $hasPayment || $count === 0) {
                $result[$cid] = 0;
            } else {
                $avgDays      = $totalDays / $count;
                $pct          = $avgDays <= 100 ? 100 : (int) round(10000 / $avgDays);
                $result[$cid] = max(0, min(100, $pct));
            }
        }

        foreach ($customers as $c) {
            $l = $latest->get($c->id);
            $c->total_given         = $givenMap[$c->id] ?? 0;
            $c->total_collected     = $collectedMap[$c->id] ?? 0;
            $c->last_txn_no         = $l->transaction_no ?? null;
            $c->last_txn_type       = $l->transaction_type ?? null;
            $c->last_payment_method = $l->payment_method ?? null;
            $c->last_txn_amount     = $l->amount ?? null;
        }

        return $result;
    }

    public function create()
    {
        $areas = Area::allOrdered();
        return view('customers.create', compact('areas'));
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $opening = (float) ($data['opening_balance'] ?? 0);

        $customer = DB::transaction(function () use ($data, $opening, $request) {
            [$paymentFlag, $hasMissing] = $this->resolveFlagAndMissing($request, $data);
            $customer = Customer::create([
                ...$data,
                'customer_code'      => $this->generateCode(),
                'opening_balance'    => $opening,
                'current_balance'    => $opening,
                'has_missing_amount' => $hasMissing,
                'payment_flag'       => $paymentFlag,
                'created_by'         => auth()->id(),
            ]);

            // Always provision a primary ledger for the customer.
            $this->ledgerService->primaryLedgerFor('customer', $customer->id);

            return $customer;
        });

        AppCache::bump();

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->setRelation('area', $customer->area_id ? Area::allOrdered()->firstWhere('id', $customer->area_id) : null);

        $ledgers = $customer->ledgers()
            ->with('referrerCustomer')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $ledgerIds = $ledgers->pluck('id')->all();
        $ledgerMap = $ledgers->keyBy('id');

        $allTxns = empty($ledgerIds)
            ? collect()
            : Transaction::whereIn('ledger_id', $ledgerIds)
                ->latest('transaction_date')
                ->latest('id')
                ->get();

        $inactiveCount = $allTxns->where('is_active', false)->count();
        $transactions  = $allTxns->where('is_active', true)->values();
        Transaction::preloadPunctuality($transactions);

        // Derive live balance & per-loan last collection in memory (avoids 5 duplicate queries)
        $credits  = 0.0;
        $debits   = 0.0;
        $payments = 0.0;
        $lastCollection = [];

        foreach ($transactions as $txn) {
            $ledger = $ledgerMap->get($txn->ledger_id);
            $txn->setRelation('ledger', $ledger);
            $isInactiveLedger = $ledger && $ledger->status === 'inactive';
            $amt = (float) $txn->amount;
            if ($txn->transaction_type === 'credit') {
                if (! $isInactiveLedger) {
                    $credits += $amt;
                }
            } elseif ($txn->transaction_type === 'debit') {
                if (! $isInactiveLedger) {
                    $debits += $amt;
                }
                $dateStr = $txn->transaction_date?->toDateString() ?? (string) $txn->transaction_date;
                if (! isset($lastCollection[$txn->ledger_id]) || $dateStr > $lastCollection[$txn->ledger_id]) {
                    $lastCollection[$txn->ledger_id] = $dateStr;
                }
            } else {
                if (! $isInactiveLedger) {
                    $payments += $amt;
                }
                $dateStr = $txn->transaction_date?->toDateString() ?? (string) $txn->transaction_date;
                if (! isset($lastCollection[$txn->ledger_id]) || $dateStr > $lastCollection[$txn->ledger_id]) {
                    $lastCollection[$txn->ledger_id] = $dateStr;
                }
            }
        }

        $loans = $ledgers->where('is_loan', true)->values();
        $rating = $this->ratingService->fromLoans($loans, collect($lastCollection));

        $activeLoan     = $loans->first(fn ($l) => $l->status === 'active');
        $defaultLoanId  = $activeLoan?->id ?? $loans->first()?->id ?? 'all';
        $plMap          = collect($rating['per_loan'] ?? [])->keyBy('ledger_no');
        $currentBalance = round((float) $customer->opening_balance + $credits - $debits - $payments, 2);
        $refDays        = !empty($rating['per_loan']) ? max(array_column($rating['per_loan'], 'period_days')) : 100;

        // Compute chronological running balance after each active transaction:
        //  • $runningBalMap       — customer-wide (seeded with opening_balance) for "All History"
        //  • $ledgerRunningBalMap — per-ledger (seeded at 0) for individual loan tabs
        $running             = (float) $customer->opening_balance;
        $runningBalMap       = [];
        $ledgerRunning       = [];
        $ledgerRunningBalMap = [];
        foreach ($transactions->reverse() as $txn) {
            $ledger = $ledgerMap->get($txn->ledger_id);
            $amt    = (float) $txn->amount;
            $delta  = $txn->transaction_type === 'credit' ? $amt : -$amt;

            if (! ($ledger && $ledger->status === 'inactive')) {
                $running += $delta;
            }
            $runningBalMap[$txn->id] = round($running, 2);

            $ledgerRunning[$txn->ledger_id] = ($ledgerRunning[$txn->ledger_id] ?? 0.0) + $delta;
            $ledgerRunningBalMap[$txn->id] = round($ledgerRunning[$txn->ledger_id], 2);
        }

        $validLoans          = $loans->where('status', '!=', 'inactive')->filter(fn ($l) => (float) $l->total_amount > 0);
        $totalLent           = $validLoans->sum(fn ($l) => (float) ($l->principal_amount > 0 ? $l->principal_amount : $l->total_amount * 0.8));
        $totalCollected      = (float) $validLoans->sum('paid_amount');
        $totalOutstanding    = (float) $validLoans->sum('balance_amount');
        $totalDiscount       = (float) $validLoans->sum('discount_amount');
        $totalReferralPaid   = (float) $validLoans->sum('referral_bonus');
        $referralEarnedAgg   = $customer->referralsGivenLedgers()
            ->where('status', '!=', 'inactive')
            ->where('total_amount', '>', 0)
            ->where('referral_bonus', '>', 0)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(referral_bonus), 0) as total')
            ->first();

        $loanSummary = [
            'total_lent'            => $totalLent,
            'total_collected'       => $totalCollected,
            'total_outstanding'     => $totalOutstanding,
            'total_discount'        => $totalDiscount,
            'total_referral_paid'   => $totalReferralPaid,
            'referral_earned_count' => (int) ($referralEarnedAgg->cnt ?? 0),
            'referral_earned_total' => (float) ($referralEarnedAgg->total ?? 0),
            'profit'                => $totalCollected - $totalLent - $totalDiscount - $totalReferralPaid,
        ];

        $referralsGiven = $customer->referralsGivenLedgers()
            ->with('customer')
            ->where('status', '!=', 'inactive')
            ->where('total_amount', '>', 0)
            ->where('referral_bonus', '>', 0)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $collectabilityInfo = $this->collectabilityService->classifyMany(collect([$customer]), [$customer->id => $rating])[$customer->id];

        return view('customers.show', compact('customer', 'transactions', 'inactiveCount', 'rating', 'collectabilityInfo', 'loans', 'defaultLoanId', 'plMap', 'currentBalance', 'runningBalMap', 'ledgerRunningBalMap', 'refDays', 'loanSummary', 'referralsGiven'));
    }

    /**
     * List a customer's inactive (excluded) transactions.
     */
    public function inactiveTransactions(Customer $customer)
    {
        $transactions = $customer->transactions()
            ->where('transactions.is_active', false)
            ->with('ledger')
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(per_page())
            ->withQueryString();

        return view('customers.inactive_transactions', compact('customer', 'transactions'));
    }

    /**
     * Toggle a customer between active and inactive.
     */
    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $customer->status = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->save();

        $label = $customer->status === 'active' ? 'activated' : 'marked inactive';

        return back()->with('success', "{$customer->name} has been {$label}.");
    }

    public function edit(Customer $customer)
    {
        $areas = Area::allOrdered();
        return view('customers.edit', compact('customer', 'areas'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($customer, $data, $request) {
            $oldOpening = (float) $customer->opening_balance;
            $newOpening = (float) ($data['opening_balance'] ?? 0);

            [$paymentFlag, $hasMissing] = $this->resolveFlagAndMissing($request, $data);
            $customer->update([
                ...$data,
                'has_missing_amount' => $hasMissing,
                'payment_flag'       => $paymentFlag,
            ]);

            // Adjust current balance for any change in opening balance.
            $customer->current_balance = (float) $customer->current_balance + ($newOpening - $oldOpening);
            $customer->opening_balance = $newOpening;
            $customer->save();
        });

        AppCache::bump();

        $rawReturn = $request->input('return_to');
        $safeReturn = (is_string($rawReturn) && str_starts_with($rawReturn, '/') && ! str_starts_with($rawReturn, '//'))
            ? $rawReturn
            : null;
        $redirectParams = array_filter([
            'customer'  => $customer->id,
            'from'      => $request->input('from'),
            'return_to' => $safeReturn,
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()->route('customers.show', $redirectParams)
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    /**
     * Quick-update a customer's permanent GPS coordinates & landmark (AJAX or form).
     */
    public function updateLocation(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'latitude'  => ['required', 'numeric', 'min:-90', 'max:90'],
            'longitude' => ['required', 'numeric', 'min:-180', 'max:180'],
            'landmark'  => ['nullable', 'string', 'max:255'],
        ]);

        $customer->update([
            'latitude'  => round((float) $data['latitude'], 8),
            'longitude' => round((float) $data['longitude'], 8),
            'landmark'  => array_key_exists('landmark', $data) ? $data['landmark'] : $customer->landmark,
        ]);

        $customer->refresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'             => true,
                'customer_id'    => $customer->id,
                'customer_name'  => party_name($customer),
                'latitude'       => (float) $customer->latitude,
                'longitude'      => (float) $customer->longitude,
                'landmark'       => $customer->landmark,
                'navigation_url' => $customer->navigation_url,
            ]);
        }

        return back()->with('success', 'Customer location updated.');
    }

    /**
     * Quick-update a customer's assigned Area / Route (AJAX or form).
     */
    public function updateArea(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'area_id' => [
                'nullable',
                'integer',
                Rule::exists('areas', 'id')->where(fn ($q) => $q->where('sheet_id', SheetContext::activeId())),
            ],
        ]);

        $areaId = $data['area_id'] ?? null;
        $customer->update(['area_id' => $areaId]);

        $area = $areaId ? Area::allOrdered()->firstWhere('id', (int) $areaId) : null;

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'            => true,
                'customer_id'   => $customer->id,
                'customer_name' => party_name($customer),
                'area_id'       => $customer->area_id,
                'area_code'     => $area?->code,
                'area_name'     => $area?->name,
            ]);
        }

        return back()->with('success', 'Customer area updated.');
    }

    /**
     * Quick-update a customer's 3-tier Payment Reliability / Collectability flag (AJAX or form).
     */
    public function updateCollectability(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'payment_flag' => ['nullable', 'string', 'in:' . implode(',', CustomerCollectabilityService::FLAGS)],
        ]);

        $flag = $data['payment_flag'] ?: null;
        $hasMissing = $flag === CustomerCollectabilityService::FLAG_NOT_PAYABLE;

        $customer->update([
            'payment_flag'       => $flag,
            'has_missing_amount' => $hasMissing,
        ]);

        $classified = $this->collectabilityService->classifyMany(collect([$customer->fresh()]))[$customer->id];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'                 => true,
                'customer_id'        => $customer->id,
                'flag'               => $classified['flag'],
                'has_missing_amount' => (bool) $hasMissing,
                'is_manual'          => $classified['is_manual'],
                'meta'               => $classified['meta'],
            ]);
        }

        return back()->with('success', 'Customer payment flag updated.');
    }

    /**
     * Preview active customers with positive balance who have not paid for 6+ months.
     */
    public function previewUnpaidNill(Request $request): JsonResponse
    {
        $months = max(1, (int) $request->input('months', CustomerCollectabilityService::UNPAID_NILL_MONTHS));
        $preview = $this->collectabilityService->syncUnpaidAsNill(true, $months);

        return response()->json([
            'ok'                 => true,
            'months'             => $months,
            'matched_count'      => $preview['matched_count'],
            'updated_count'      => $preview['updated_count'],
            'names_appended'     => $preview['names_appended'],
            'already_named_nill' => $preview['already_named_nill'],
            'total_amount'       => $preview['total_amount'],
            'total_formatted'    => money($preview['total_amount']),
            'candidates'         => array_slice($preview['candidates'], 0, 50),
        ]);
    }

    /**
     * Append "nill" (if missing) and mark 6+ month unpaid customers as Missing / Won't Pay.
     */
    public function syncUnpaidNill(Request $request): JsonResponse|RedirectResponse
    {
        $months = max(1, (int) $request->input('months', CustomerCollectabilityService::UNPAID_NILL_MONTHS));
        $result = $this->collectabilityService->syncUnpaidAsNill(false, $months);

        $msg = $result['updated_count'] > 0
            ? "Marked {$result['updated_count']} customer(s) unpaid for {$months}+ months as Nill / Won't Pay ({$result['names_appended']} name(s) updated with 'nill')."
            : "All {$result['matched_count']} unpaid customer(s) ({$months}+ months) are already marked as Nill / Won't Pay.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'      => true,
                'message' => $msg,
                ...$result,
            ]);
        }

        return back()->with('success', $msg);
    }

    private function resolveFlagAndMissing(CustomerRequest $request, array $data): array
    {
        $flag = $data['payment_flag'] ?? null;
        if ($flag === '') {
            $flag = null;
        }

        if ($flag === CustomerCollectabilityService::FLAG_NOT_PAYABLE) {
            return [CustomerCollectabilityService::FLAG_NOT_PAYABLE, true];
        }
        if (in_array($flag, [CustomerCollectabilityService::FLAG_RELIABLE, CustomerCollectabilityService::FLAG_CHANCE], true)) {
            return [$flag, false];
        }

        $hasMissing = $request->boolean('has_missing_amount');

        return [$hasMissing ? CustomerCollectabilityService::FLAG_NOT_PAYABLE : null, $hasMissing];
    }

    public function transactionsPanel(Customer $customer)
    {
        $customer->setRelation('area', $customer->area_id ? Area::allOrdered()->firstWhere('id', $customer->area_id) : null);
        $collectabilityInfo = $this->collectabilityService->classifyMany(collect([$customer]))[$customer->id];

        // Load active transactions on non-inactive ledgers chronologically to compute running balance
        $allTxns = $customer->transactions()
            ->where('transactions.is_active', true)
            ->where('ledgers.status', '!=', 'inactive')
            ->select([
                'transactions.id',
                'transactions.ledger_id',
                'transactions.transaction_no',
                'transactions.transaction_type',
                'transactions.payment_method',
                'transactions.amount',
                'transactions.transaction_date',
                'transactions.collected_at',
                'transactions.collector_lat',
                'transactions.collector_lng',
                'transactions.note',
                'transactions.created_at',
            ])
            ->orderBy('transactions.transaction_date')
            ->orderBy('transactions.id')
            ->get();

        $ledgerIds = $allTxns->pluck('ledger_id')->unique()->all();
        $ledgerMap = empty($ledgerIds)
            ? collect()
            : $customer->ledgers()->whereIn('id', $ledgerIds)->get()->keyBy('id');
        foreach ($allTxns as $t) {
            $t->setRelation('ledger', $ledgerMap->get($t->ledger_id));
        }
        Transaction::preloadPunctuality($allTxns);

        $runningBalance = (float) $customer->opening_balance;
        $balanceMap     = [];
        foreach ($allTxns as $txn) {
            if ($txn->transaction_type === 'credit') {
                $runningBalance += (float) $txn->amount;
            } else {
                $runningBalance -= (float) $txn->amount;
            }
            $balanceMap[$txn->id] = round($runningBalance, 2);
        }

        // Totals across full history; display capped to latest 50 rows for fast mobile/split-view loads
        $panelEntryCount = $allTxns->count();
        $panelTotalGiven = (float) $allTxns->where('transaction_type', 'credit')->sum('amount');
        $panelTotalGot   = (float) $allTxns->whereIn('transaction_type', ['payment', 'debit'])->sum('amount');
        $transactions    = $allTxns->reverse()->take(50)->values();
        $activeLoans     = $customer->ledgers()
            ->loans()
            ->where('status', 'active')
            ->orderBy('start_date')
            ->get(['id', 'ledger_no', 'balance_amount', 'collection_type']);

        return view('customers.panel', compact(
            'customer',
            'transactions',
            'balanceMap',
            'activeLoans',
            'collectabilityInfo',
            'panelEntryCount',
            'panelTotalGiven',
            'panelTotalGot'
        ));
    }

    public function toggleHidden(Customer $customer): RedirectResponse
    {
        $customer->update(['is_hidden' => ! $customer->is_hidden]);

        $label = $customer->is_hidden ? 'hidden from all views' : 'visible in all views';

        return back()->with('success', "{$customer->name} is now {$label}.");
    }

    public function bulkToggleHidden(Request $request): RedirectResponse
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if (empty($ids)) {
            return back()->with('error', 'No customers selected.');
        }

        Customer::whereIn('id', $ids)->update(['is_hidden' => true]);

        return back()->with('success', count($ids) . ' customer(s) hidden successfully.');
    }

    public function report(Request $request)
    {
        $reportData = $this->reportQueryWithMeta($request);
        $query      = $reportData['query'];
        $headerBreakdown = $reportData['eval']['totals'];

        $filteredAgg = DB::query()
            ->fromSub((clone $query)->toBase(), 'cr_rows')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('COALESCE(SUM(total_lent), 0) as total_lent')
            ->selectRaw('COALESCE(SUM(total_collected), 0) as total_collected')
            ->selectRaw('COALESCE(SUM(total_discount), 0) as total_discount')
            ->selectRaw('COALESCE(SUM(total_referral_bonus), 0) as total_referral_bonus')
            ->selectRaw('COALESCE(SUM(referral_earned), 0) as total_referral_earned')
            ->selectRaw('COALESCE(SUM(loan_profit), 0) as total_net_profit')
            ->first();

        $loanTotals = Ledger::query()
            ->whereIn('customer_id', (clone $query)->toBase()->select('customers.id'))
            ->where('is_loan', true)
            ->where('ledger_type', 'customer')
            ->where('status', '!=', 'inactive')
            ->where('total_amount', '>', 0)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'active' AND balance_amount > 0 THEN balance_amount ELSE 0 END), 0) as active_outstanding")
            ->first();

        $columnTotals = [
            'count'                 => (int) ($filteredAgg->total_count ?? 0),
            'total_lent'            => round((float) ($filteredAgg->total_lent ?? 0), 2),
            'total_collected'       => round((float) ($filteredAgg->total_collected ?? 0), 2),
            'total_discount'        => round((float) ($filteredAgg->total_discount ?? 0), 2),
            'total_referral_bonus'  => round((float) ($filteredAgg->total_referral_bonus ?? 0), 2),
            'total_referral_earned' => round((float) ($filteredAgg->total_referral_earned ?? 0), 2),
            'total_net_profit'      => round((float) ($filteredAgg->total_net_profit ?? 0), 2),
            'total_outstanding'     => round((float) ($loanTotals->active_outstanding ?? 0), 2),
            'completed_loans'       => (int) ($loanTotals->completed_count ?? 0),
            'active_loans'          => (int) ($loanTotals->active_count ?? 0),
        ];

        $sort = (string) $request->input('sort', 'recent');
        match ($sort) {
            'oldest'       => $query->orderBy('customers.created_at')->orderBy('customers.id'),
            'name_asc'     => $query->orderBy('customers.name'),
            'name_desc'    => $query->orderByDesc('customers.name'),
            'balance_desc' => $query->orderByDesc('customers.current_balance')->orderByDesc('customers.id'),
            'balance_asc'  => $query->orderBy('customers.current_balance')->orderBy('customers.id'),
            'profit_desc'  => $query->orderByDesc('loan_profit')->orderByDesc('customers.id'),
            'profit_asc'   => $query->orderBy('loan_profit')->orderBy('customers.id'),
            default        => $query->orderByRaw($this->recentLastTxnOrderSql()),
        };

        $customers = $query->paginate(per_page())->withQueryString();

        $ratings        = $this->ratingService->byIds($customers->pluck('id')->all());
        $collectability = $this->collectabilityService->classifyMany($customers->getCollection(), $ratings);
        $unpaidPreview  = $this->collectabilityService->syncUnpaidAsNill(true, 6);

        $areas     = Area::allOrdered();
        $referrers = Customer::whereNotNull('referred_by')
                        ->distinct()->pluck('referred_by')->sort()->values();

        $netProfitExpr = Ledger::netProfitSql();
        $sheetId = SheetContext::activeId();
        $profitAgg = DB::query()
            ->fromSub(
                DB::table('ledgers')
                    ->selectRaw("customer_id, {$netProfitExpr} as net_profit")
                    ->where('sheet_id', $sheetId)
                    ->where('is_loan', true)
                    ->where('status', '!=', 'inactive')
                    ->where('total_amount', '>', 0)
                    ->groupBy('customer_id'),
                'lp'
            )
            ->selectRaw('SUM(CASE WHEN net_profit > 0 THEN 1 ELSE 0 END) as profitable_count')
            ->selectRaw('SUM(CASE WHEN net_profit <= 0 THEN 1 ELSE 0 END) as loss_count')
            ->first();

        $stats = [
            'nill'       => Customer::where('has_missing_amount', true)->count(),
            'profitable' => (int) ($profitAgg->profitable_count ?? 0),
            'loss'       => (int) ($profitAgg->loss_count ?? 0),
        ];

        return view('customers.report', compact(
            'customers',
            'areas',
            'referrers',
            'stats',
            'ratings',
            'collectability',
            'headerBreakdown',
            'columnTotals',
            'unpaidPreview'
        ));
    }

    /**
     * Stream matching customers as CSV with profit & collectability columns.
     */
    public function reportExport(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $reportData     = $this->reportQueryWithMeta($request);
        $customers      = $reportData['query']->orderBy('name')->get();
        $ratings        = $this->ratingService->byIds($customers->pluck('id')->all());
        $collectability = $this->collectabilityService->classifyMany($customers, $ratings);

        $filename = 'customer-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($customers, $ratings, $collectability) {
            $out = fopen('php://output', 'w');
            $csvSafe = static function (mixed $v): string {
                $s = (string) ($v ?? '');

                return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
            };
            fputcsv($out, [
                'Code', 'Name', 'Area', 'Phone', 'Permanent Address / Landmark', 'Permanent Location URL', 'Referred By',
                'Trust Flag', 'Last Payment Date', 'Days Unpaid',
                'Total Lent', 'Total Collected', 'Total Discount', 'Referral Bonus', 'Net Profit / Loss',
                'Rating %', 'Rating', 'Recommended Limit', 'Outstanding',
                'Avg Repayment (days)', 'Completed Loans', 'Active Loans',
            ]);
            foreach ($customers as $c) {
                $r = $ratings[$c->id] ?? [];
                $col = $collectability[$c->id] ?? [];
                fputcsv($out, [
                    $csvSafe($c->customer_code),
                    $csvSafe(party_name($c)),
                    $csvSafe($c->area?->code),
                    $csvSafe($c->phone),
                    $csvSafe(\App\Services\TodayCollectionReportService::formatLocationText($c->address, $c->landmark) ?? ''),
                    $csvSafe($c->hasLocation() ? $c->navigation_url : ''),
                    $csvSafe($c->referred_by),
                    $csvSafe($col['meta']['label'] ?? 'Will Pay'),
                    $csvSafe($col['last_payment_date'] ?? ''),
                    $col['days_unpaid'] ?? '',
                    round((float) $c->total_lent, 2),
                    round((float) $c->total_collected, 2),
                    round((float) ($c->total_discount ?? 0), 2),
                    round((float) ($c->total_referral_bonus ?? 0), 2),
                    round((float) $c->loan_profit, 2),
                    $r['percent'] ?? '',
                    $r['label'] ?? 'Unrated',
                    $r['recommended_limit'] ?? 0,
                    $r['outstanding'] ?? 0,
                    $r['avg_repayment_days'] ?? '',
                    $r['completed_loans'] ?? 0,
                    $r['active_loans'] ?? 0,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function reportPdfExport(Request $request)
    {
        $reportData      = $this->reportQueryWithMeta($request);
        $customers       = $reportData['query']->orderBy('name')->get();
        $ratings         = $this->ratingService->byIds($customers->pluck('id')->all());
        $collectability  = $this->collectabilityService->classifyMany($customers, $ratings);
        $headerBreakdown = $reportData['eval']['totals'];
        $filter          = $request->input('profit_filter', '');
        $trustFlag       = $request->input('trust_flag', '');
        $unpaidFilter    = $request->input('unpaid_filter', '');

        $html = view('customers.report-pdf', compact(
            'customers',
            'ratings',
            'collectability',
            'headerBreakdown',
            'filter',
            'trustFlag',
            'unpaidFilter'
        ))->render();
        $html = preg_replace('/>\s+</', '><', $html) ?? $html;

        $pdf = Pdf::loadHTML($html)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4', 'landscape');

        $label = $filter ? "-{$filter}" : '';
        return $pdf->stream('customer-profit-report' . $label . '-' . now()->format('Y-m-d') . '.pdf');
    }

    public function reportExcelExport(Request $request)
    {
        $reportData     = $this->reportQueryWithMeta($request);
        $customers      = $reportData['query']->orderBy('name')->get();
        $ratings        = $this->ratingService->byIds($customers->pluck('id')->all());
        $collectability = $this->collectabilityService->classifyMany($customers, $ratings);
        $filter         = $request->input('profit_filter', '');

        $label = $filter ? "-{$filter}" : '';
        return Excel::download(
            new CustomerProfitExport($customers, $ratings, $collectability),
            'customer-profit-report' . $label . '-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Shared query builder for the customer report (screen + export), returning query + collectability header breakdown.
     */
    private function reportQueryWithMeta(Request $request): array
    {
        $baseQuery = $this->reportQuery($request);
        $eval = $this->collectabilityService->evaluateForQuery(
            clone $baseQuery,
            $request->input('trust_flag', '')
        );

        if ($eval['matching_ids'] !== null) {
            $baseQuery->whereIn('customers.id', $eval['matching_ids'] ?: [0]);
        }

        return ['query' => $baseQuery, 'eval' => $eval];
    }

    /**
     * Shared query builder for the customer report (screen + export).
     */
    private function reportQuery(Request $request)
    {
        $principalExpr = Ledger::effectivePrincipalSql();
        $netProfitExpr = Ledger::netProfitSql();

        $query = Customer::with('area')->visible()
            ->addSelect([
                'customers.*',
                'total_lent' => Ledger::selectRaw("COALESCE(SUM({$principalExpr}), 0)")
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'total_collected' => Ledger::selectRaw('COALESCE(SUM(paid_amount), 0)')
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'total_discount' => Ledger::selectRaw('COALESCE(SUM(COALESCE(discount_amount, 0)), 0)')
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'total_referral_bonus' => Ledger::selectRaw('COALESCE(SUM(COALESCE(referral_bonus, 0)), 0)')
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'referral_earned' => Ledger::selectRaw('COALESCE(SUM(COALESCE(referral_bonus, 0)), 0)')
                    ->whereColumn('referral_customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'loan_profit' => Ledger::selectRaw("COALESCE({$netProfitExpr}, 0)")
                    ->whereColumn('customer_id', 'customers.id')->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0),
                'last_txn_at' => Transaction::selectRaw('MAX(transactions.created_at)')
                    ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->whereColumn('ledgers.customer_id', 'customers.id')
                    ->where('transactions.is_active', true),
            ]);

        if ($request->filled('name')) {
            $query->whereLike('name', '%' . trim($request->name) . '%');
        }
        if ($request->filled('mobile')) {
            $query->whereLike('phone', '%' . trim($request->mobile) . '%');
        }
        if ($request->filled('referred_by')) {
            $query->whereLike('referred_by', '%' . trim($request->referred_by) . '%');
        }
        $selectedAreaIds = array_values(array_unique(array_filter(array_map(
            'intval',
            array_merge(
                (array) $request->input('area_ids', []),
                $request->filled('area_id') ? explode(',', (string) $request->input('area_id')) : []
            )
        ))));

        if (! empty($selectedAreaIds)) {
            $query->whereIn('area_id', $selectedAreaIds);
        }
        if ($request->boolean('nill')) {
            $query->where('has_missing_amount', true);
        }

        // Unpaid duration / cutoff filter
        $unpaidFilter = $request->input('unpaid_filter', '');
        $unpaidSince  = $request->filled('unpaid_since') ? \Carbon\Carbon::parse($request->unpaid_since)->toDateString() : null;
        if ($unpaidFilter !== '' || $unpaidSince !== null) {
            CustomerCollectabilityService::applyUnpaidFilter($query, $unpaidFilter, $unpaidSince);
        }

        // Profit / Loss filter (Net Profit after principal, discount & referral bonus)
        $profitFilter = $request->input('profit_filter', '');
        if ($profitFilter === 'profitable') {
            $query->whereIn('customers.id', function ($sub) use ($netProfitExpr) {
                $sub->from('ledgers')->selectRaw('customer_id')
                    ->where('is_loan', true)
                    ->where('status', '!=', 'inactive')
                    ->where('total_amount', '>', 0)
                    ->groupBy('customer_id')
                    ->havingRaw("{$netProfitExpr} > 0");
            });
        } elseif ($profitFilter === 'loss') {
            $query->whereIn('customers.id', function ($sub) use ($netProfitExpr) {
                $sub->from('ledgers')->selectRaw('customer_id')
                    ->where('is_loan', true)
                    ->where('status', '!=', 'inactive')
                    ->where('total_amount', '>', 0)
                    ->groupBy('customer_id')
                    ->havingRaw("{$netProfitExpr} <= 0");
            });
        }

        // Discount / Referral Bonus filter
        $incentiveFilter = $request->input('incentive_filter', '');
        if ($incentiveFilter === 'discount') {
            $query->whereHas('ledgers', fn ($l) => $l->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0)->where('discount_amount', '>', 0));
        } elseif ($incentiveFilter === 'referral') {
            $query->where(function ($w) {
                $w->whereHas('ledgers', fn ($l) => $l->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0)->where('referral_bonus', '>', 0))
                    ->orWhereHas('referralsGivenLedgers', fn ($l) => $l->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0)->where('referral_bonus', '>', 0));
            });
        } elseif ($incentiveFilter === 'any') {
            $query->where(function ($w) {
                $w->whereHas('ledgers', fn ($l) => $l->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0)
                    ->where(fn ($q2) => $q2->where('discount_amount', '>', 0)->orWhere('referral_bonus', '>', 0)))
                    ->orWhereHas('referralsGivenLedgers', fn ($l) => $l->where('is_loan', true)->where('status', '!=', 'inactive')->where('total_amount', '>', 0)->where('referral_bonus', '>', 0));
            });
        }

        // Date-period filter (based on customer created_at)
        $period = $request->input('period', '');
        $from   = null;
        $to     = now()->endOfDay();

        match ($period) {
            'today'  => $from = now()->startOfDay(),
            'week'   => $from = now()->startOfWeek(),
            'month'  => $from = now()->startOfMonth(),
            'year'   => $from = now()->startOfYear(),
            'custom' => (function () use ($request, &$from, &$to) {
                if ($request->filled('from')) $from = \Carbon\Carbon::parse($request->from)->startOfDay();
                if ($request->filled('to'))   $to   = \Carbon\Carbon::parse($request->to)->endOfDay();
            })(),
            default  => null,
        };

        if ($from) {
            $query->whereBetween('customers.created_at', [$from, $to]);
        }

        return $query;
    }

    private function recentLastTxnOrderSql(): string
    {
        return match (DB::connection()->getDriverName()) {
            'pgsql', 'sqlite' => 'last_txn_at DESC NULLS LAST, customers.id DESC',
            default           => 'CASE WHEN last_txn_at IS NULL THEN 1 ELSE 0 END, last_txn_at DESC, customers.id DESC',
        };
    }

    private function generateCode(): string
    {
        return SheetContext::nextCode(Customer::class, 'customer_code', 'CUST-', 5);
    }
}

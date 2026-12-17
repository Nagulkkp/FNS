<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\AppCache;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Classifies customers into 3 recovery / trustworthiness tiers:
 *   1. reliable        ("Will Pay / Trusted")       — regular payer, strong reliability
 *   2. partial_chance  ("Chance to Pay / Irregular") — delayed / irregular / medium-low rating
 *   3. not_payable     ("Won't Pay / Missing")     — nill, 6+ months unpaid, or problem customer
 *
 * Also computes header-level recoverable vs at-risk vs unrecoverable totals and
 * executes the 6-month unpaid -> "nill" + Missing sync workflow.
 */
class CustomerCollectabilityService
{
    public const FLAG_RELIABLE    = 'reliable';
    public const FLAG_CHANCE      = 'partial_chance';
    public const FLAG_NOT_PAYABLE = 'not_payable';

    public const FLAGS = [
        self::FLAG_RELIABLE,
        self::FLAG_CHANCE,
        self::FLAG_NOT_PAYABLE,
    ];

    public const UNPAID_CHANCE_DAYS = 30;
    public const UNPAID_NILL_MONTHS = 6;

    public function __construct(
        private CustomerRatingService $ratingService,
    ) {}

    /**
     * Presentation metadata for a collectability flag.
     *
     * @return array{key:string,label:string,short:string,hint:string,badge_class:string,soft_class:string,color:string}
     */
    public static function meta(string $flag): array
    {
        return match ($flag) {
            self::FLAG_NOT_PAYABLE => [
                'key'         => self::FLAG_NOT_PAYABLE,
                'label'       => "Won't Pay / Missing",
                'short'       => "Won't Pay",
                'hint'        => 'Missing, Nill, 6+ months unpaid or problem customer',
                'badge_class' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
                'soft_class'  => 'badge-soft--danger',
                'color'       => '#dc2626',
            ],
            self::FLAG_CHANCE => [
                'key'         => self::FLAG_CHANCE,
                'label'       => 'Chance to Pay',
                'short'       => 'Chance',
                'hint'        => 'Irregular / delayed payer — partial recovery chance',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'soft_class'  => 'badge-soft--warning',
                'color'       => '#d97706',
            ],
            default => [
                'key'         => self::FLAG_RELIABLE,
                'label'       => 'Will Pay / Trusted',
                'short'       => 'Will Pay',
                'hint'        => 'Consistent payer, or net profit exceeds remaining balance',
                'badge_class' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
                'soft_class'  => 'badge-soft--success',
                'color'       => '#16a34a',
            ],
        };
    }

    /**
     * Driver-agnostic SQL helper to cast a column to DATE.
     */
    private static function dateExpr(string $col): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? "CAST({$col} AS DATE)"
            : "DATE({$col})";
    }

    /**
     * Driver-agnostic active transaction SQL condition.
     */
    private static function activeTxnCond(): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? 't.is_active = true'
            : 't.is_active = 1';
    }

    /**
     * Driver-agnostic SQL expression for customer's last payment/debit date.
     */
    public static function lastPaymentDateSql(): string
    {
        $dt = self::dateExpr('t.transaction_date');
        $act = self::activeTxnCond();

        return "(SELECT MAX({$dt}) FROM transactions t INNER JOIN ledgers l ON l.id = t.ledger_id WHERE l.customer_id = customers.id AND {$act} AND t.transaction_type IN ('payment', 'debit'))";
    }

    /**
     * Driver-agnostic SQL expression for earliest active credit date (for never-paid accounts).
     */
    public static function firstCreditDateSql(): string
    {
        $dt = self::dateExpr('t.transaction_date');
        $act = self::activeTxnCond();

        return "(SELECT MIN({$dt}) FROM transactions t INNER JOIN ledgers l ON l.id = t.ledger_id WHERE l.customer_id = customers.id AND {$act} AND t.transaction_type = 'credit')";
    }

    /**
     * Driver-agnostic SQL expression for created_at cast to DATE.
     */
    public static function createdDateSql(): string
    {
        return self::dateExpr('customers.created_at');
    }

    /**
     * Effective last activity date SQL expression (last payment if any, else first credit, else created date).
     */
    public static function effectiveActivityDateSql(): string
    {
        return 'COALESCE(' . self::lastPaymentDateSql() . ', ' . self::firstCreditDateSql() . ', ' . self::createdDateSql() . ')';
    }

    /**
     * Apply unpaid-duration or recent-payer filter cleanly onto a Customer Eloquent query.
     */
    public static function applyUnpaidFilter(Builder $query, ?string $unpaidFilter, ?string $unpaidSince = null): void
    {
        $activitySql    = self::effectiveActivityDateSql();
        $lastPaymentSql = self::lastPaymentDateSql();

        if ($unpaidSince) {
            $cutoff = Carbon::parse($unpaidSince)->toDateString();
            $query->where('customers.current_balance', '>', 0.009)
                ->whereRaw("({$activitySql}) <= ?", [$cutoff]);

            return;
        }

        match ($unpaidFilter) {
            'recent_30' => $query->whereRaw("({$lastPaymentSql}) >= ?", [now()->subDays(30)->toDateString()]),
            '30_plus'   => $query->where('customers.current_balance', '>', 0.009)
                ->whereRaw("({$activitySql}) < ?", [now()->subDays(30)->toDateString()]),
            '60_plus'   => $query->where('customers.current_balance', '>', 0.009)
                ->whereRaw("({$activitySql}) < ?", [now()->subDays(60)->toDateString()]),
            '90_plus'   => $query->where('customers.current_balance', '>', 0.009)
                ->whereRaw("({$activitySql}) < ?", [now()->subDays(90)->toDateString()]),
            '6_months'  => $query->where('customers.current_balance', '>', 0.009)
                ->whereRaw("({$activitySql}) <= ?", [now()->subMonths(self::UNPAID_NILL_MONTHS)->toDateString()]),
            default     => null,
        };
    }

    /**
     * Classify a collection of Customer models in minimal batched queries.
     *
     * @param  Collection<int, Customer>  $customers
     * @param  array<int, array>|null  $preloadedRatings
     * @return array<int, array{flag:string,is_manual:bool,meta:array,last_payment_date:?string,effective_date:?string,days_unpaid:?int,has_overdue:bool}>
     */
    public function classifyMany(Collection $customers, ?array $preloadedRatings = null): array
    {
        if ($customers->isEmpty()) {
            return [];
        }

        $ids = $customers->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $activityRows = DB::table('transactions')
            ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
            ->whereIn('ledgers.customer_id', $ids)
            ->where('transactions.is_active', true)
            ->groupBy('ledgers.customer_id')
            ->selectRaw('ledgers.customer_id as cid')
            ->selectRaw("MAX(CASE WHEN transactions.transaction_type IN ('payment', 'debit') THEN transactions.transaction_date ELSE NULL END) as last_payment")
            ->selectRaw("MIN(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.transaction_date ELSE NULL END) as first_credit")
            ->get()
            ->keyBy('cid');

        $todayStr = today()->toDateString();
        $overdueCustomerIds = DB::table('ledgers')
            ->whereIn('customer_id', $ids)
            ->where('is_loan', true)
            ->where('status', 'active')
            ->where('balance_amount', '>', 0.009)
            ->whereNotNull('due_date')
            ->where('due_date', '<', $todayStr)
            ->distinct()
            ->pluck('customer_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        $ratings = $preloadedRatings ?? $this->ratingService->byIds($ids);

        $netProfitExpr = \App\Models\Ledger::netProfitSql();
        $netProfitByCustomer = DB::table('ledgers')
            ->whereIn('customer_id', $ids)
            ->where('is_loan', true)
            ->where('ledger_type', 'customer')
            ->where('status', '!=', 'inactive')
            ->where('total_amount', '>', 0)
            ->groupBy('customer_id')
            ->selectRaw("customer_id, {$netProfitExpr} as net_profit")
            ->pluck('net_profit', 'customer_id')
            ->all();

        $sixMonthsCutoff = today()->subMonths(self::UNPAID_NILL_MONTHS);
        $todayCarbon     = today();
        $result          = [];

        foreach ($customers as $c) {
            $cid  = (int) $c->id;
            $act  = $activityRows->get($cid);
            $lastPaid   = $act?->last_payment ? Carbon::parse($act->last_payment)->toDateString() : null;
            $firstCredit = $act?->first_credit ? Carbon::parse($act->first_credit)->toDateString() : null;
            $createdStr = $c->created_at ? Carbon::parse($c->created_at)->toDateString() : null;
            $effectiveStr = $lastPaid ?? $firstCredit ?? $createdStr;

            $daysUnpaid = $effectiveStr
                ? max(0, (int) Carbon::parse($effectiveStr)->diffInDays($todayCarbon))
                : null;

            $hasOverdue = isset($overdueCustomerIds[$cid]);
            $rating     = $ratings[$cid] ?? [];
            $ratingPct  = $rating['percent'] ?? null;
            $ratingLbl  = $rating['label'] ?? 'Unrated';
            $bal        = (float) $c->current_balance;
            $netProfit  = round((float) ($netProfitByCustomer[$cid] ?? 0.0), 2);
            $profitCoversOutstanding = $bal > 0.009 && $netProfit > 0.009 && $bal < $netProfit;
            $manualFlag = $c->payment_flag;

            $isManual = false;
            if ($c->has_missing_amount || $manualFlag === self::FLAG_NOT_PAYABLE) {
                $flag     = self::FLAG_NOT_PAYABLE;
                $isManual = $manualFlag === self::FLAG_NOT_PAYABLE || (bool) $c->has_missing_amount;
            } elseif (in_array($manualFlag, [self::FLAG_RELIABLE, self::FLAG_CHANCE], true)) {
                $flag     = $manualFlag;
                $isManual = true;
            } else {
                // Auto-classify live:
                // 1) 6+ months unpaid -> Won't Pay / Nill
                // 2) Profitable with Net Profit > Outstanding -> Will Pay / Trusted (delays still reflected in Rating %)
                // 3) Outstanding >= Net Profit (or Net Profit <= 0) with delay / overdue / <70% rating -> Chance to Pay
                $isSixMonthsUnpaid = $bal > 0.009
                    && $effectiveStr !== null
                    && Carbon::parse($effectiveStr)->lte($sixMonthsCutoff);

                if ($isSixMonthsUnpaid) {
                    $flag = self::FLAG_NOT_PAYABLE;
                } elseif ($profitCoversOutstanding) {
                    $flag = self::FLAG_RELIABLE;
                } elseif (
                    $bal > 0.009
                    && (
                        ($daysUnpaid !== null && $daysUnpaid > self::UNPAID_CHANCE_DAYS)
                        || $hasOverdue
                        || ($ratingPct !== null && (float) $ratingPct < 70.0)
                        || in_array($ratingLbl, ['Average', 'Poor'], true)
                    )
                ) {
                    $flag = self::FLAG_CHANCE;
                } else {
                    $flag = self::FLAG_RELIABLE;
                }
            }

            $result[$cid] = [
                'flag'                      => $flag,
                'is_manual'                 => $isManual,
                'meta'                      => self::meta($flag),
                'last_payment_date'         => $lastPaid,
                'effective_date'            => $effectiveStr,
                'days_unpaid'               => $daysUnpaid,
                'has_overdue'               => $hasOverdue,
                'net_profit'                => $netProfit,
                'profit_covers_outstanding' => $profitCoversOutstanding,
            ];
        }

        return $result;
    }

    /**
     * Evaluate a base Customer query across all rows (before flag filtering & pagination)
     * to produce both filtered IDs for a requested `trust_flag` and exact header totals.
     *
     * @return array{matching_ids:?array<int>,totals:array<string,int|float>}
     */
    public function evaluateForQuery(Builder $baseQuery, ?string $requestedFlag = null): array
    {
        $rows = (clone $baseQuery)
            ->select(['customers.id', 'customers.current_balance', 'customers.has_missing_amount', 'customers.payment_flag', 'customers.created_at'])
            ->get();

        $classified = $this->classifyMany($rows);

        $totals = [
            'filtered_count'            => 0,
            'youll_get'                 => 0.0,
            'youll_give'                => 0.0,
            'reliable_count'            => 0,
            'reliable_amount'           => 0.0,
            'chance_count'              => 0,
            'chance_amount'             => 0.0,
            'not_payable_count'         => 0,
            'not_payable_amount'        => 0.0,
            'active_collectable_amount' => 0.0,
        ];

        $matchingIds = [];
        $filterByFlag = in_array($requestedFlag, self::FLAGS, true);

        foreach ($rows as $row) {
            $cid  = (int) $row->id;
            $info = $classified[$cid];
            $flag = $info['flag'];

            if ($filterByFlag && $flag !== $requestedFlag) {
                continue;
            }

            if ($filterByFlag) {
                $matchingIds[] = $cid;
            }

            $bal = (float) $row->current_balance;
            $totals['filtered_count']++;
            if ($bal > 0) {
                $totals['youll_get'] += $bal;
            } elseif ($bal < 0) {
                $totals['youll_give'] += abs($bal);
            }

            $due = max(0.0, $bal);
            if ($flag === self::FLAG_RELIABLE) {
                $totals['reliable_count']++;
                $totals['reliable_amount'] += $due;
                $totals['active_collectable_amount'] += $due;
            } elseif ($flag === self::FLAG_CHANCE) {
                $totals['chance_count']++;
                $totals['chance_amount'] += $due;
                $totals['active_collectable_amount'] += $due;
            } else {
                $totals['not_payable_count']++;
                $totals['not_payable_amount'] += $due;
            }
        }

        foreach (['youll_get', 'youll_give', 'reliable_amount', 'chance_amount', 'not_payable_amount', 'active_collectable_amount'] as $k) {
            $totals[$k] = round((float) $totals[$k], 2);
        }

        return [
            'matching_ids' => $filterByFlag ? $matchingIds : null,
            'totals'       => $totals,
        ];
    }

    /**
     * Find visible active customers with balance > 0 who have made no payment for $months+
     * and optionally mark them as 'not_payable' / Missing (has_missing_amount = true),
     * appending " nill" to their name if not already present.
     *
     * @return array{matched_count:int,updated_count:int,names_appended:int,already_named_nill:int,total_amount:float,candidates:array<int,array>}
     */
    public function syncUnpaidAsNill(bool $dryRun = false, int $months = self::UNPAID_NILL_MONTHS): array
    {
        $cutoff = today()->subMonths(max(1, $months))->toDateString();
        $activitySql = self::effectiveActivityDateSql();

        $candidates = Customer::query()
            ->visible()
            ->where('status', 'active')
            ->where('current_balance', '>', 0.009)
            ->whereRaw("({$activitySql}) <= ?", [$cutoff])
            ->orderBy('name')
            ->get();

        $classified = $this->classifyMany($candidates);

        $stats = [
            'matched_count'      => $candidates->count(),
            'updated_count'      => 0,
            'names_appended'     => 0,
            'already_named_nill' => 0,
            'total_amount'       => round((float) $candidates->sum('current_balance'), 2),
            'candidates'         => [],
        ];

        $toUpdate = [];
        foreach ($candidates as $c) {
            $hasNillWord = (bool) preg_match('/\bnill\b/i', (string) $c->name);
            $needsUpdate = ! $hasNillWord
                || ! $c->has_missing_amount
                || $c->payment_flag !== self::FLAG_NOT_PAYABLE;

            if ($hasNillWord) {
                $stats['already_named_nill']++;
            } elseif ($needsUpdate) {
                $stats['names_appended']++;
            }

            $info = $classified[$c->id] ?? null;
            $stats['candidates'][] = [
                'id'                => $c->id,
                'name'              => $c->name,
                'current_name'      => $c->name,
                'proposed_name'     => $hasNillWord ? $c->name : (trim((string) $c->name) . ' nill'),
                'needs_name_nill'   => ! $hasNillWord,
                'last_payment_date' => $info['last_payment_date'] ?? null,
                'balance'           => (float) $c->current_balance,
                'days_unpaid'       => $info['days_unpaid'] ?? null,
                'needs_update'      => $needsUpdate,
            ];

            if ($needsUpdate) {
                $toUpdate[] = [$c, $hasNillWord];
            }
        }

        if (! $dryRun && ! empty($toUpdate)) {
            DB::transaction(function () use ($toUpdate, &$stats) {
                foreach ($toUpdate as [$c, $hasNillWord]) {
                    $newName = $hasNillWord ? $c->name : (trim((string) $c->name) . ' nill');
                    $c->update([
                        'name'               => $newName,
                        'has_missing_amount' => true,
                        'payment_flag'       => self::FLAG_NOT_PAYABLE,
                    ]);
                    $stats['updated_count']++;
                }
            });
            AppCache::bump();
        } else {
            $stats['updated_count'] = count($toUpdate);
        }

        return $stats;
    }
}

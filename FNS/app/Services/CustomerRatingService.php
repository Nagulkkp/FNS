<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\AppCache;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Derives a customer's repayment rating, breakdown and recommended loan limit
 * purely from their loan-ledgers (no stored state), so every figure is always
 * current. A "loan" is a ledger with is_loan = true.
 */
class CustomerRatingService
{
    // Composite score weights (must sum to 1.0). Components with no data are
    // dropped and the remaining weights renormalised.
    private const W_SPEED = 0.30;       // repayment speed vs the loan period
    private const W_ONTIME = 0.30;      // collections / loans on schedule
    private const W_COMPLETION = 0.20;  // share of loans seen through to completion
    private const W_OUTSTANDING = 0.20; // outstanding vs total ever lent

    // Recommended-limit tier multipliers, keyed by rating label.
    private const TIERS = [
        'Excellent' => 1.5,
        'Good'      => 1.0,
        'Average'   => 0.75,
        'Poor'      => 0.5,
        'Unrated'   => 1.0,
    ];

    private const STARTER_LIMIT = 5000; // for customers with no loan history

    /**
     * Full rating breakdown for a single customer.
     */
    public function for(Customer $customer): array
    {
        return $this->byIds([$customer->id])[$customer->id];
    }

    /**
     * Compute rating from already-loaded loans and last-collection map (avoids extra queries).
     *
     * @param  Collection<int, Ledger>  $loans
     * @param  Collection<int, string>  $lastCollection  ledger_id => last collection date
     */
    public function fromLoans(Collection $loans, Collection $lastCollection): array
    {
        return $this->compute($loans, $lastCollection);
    }

    /**
     * Batch ratings keyed by customer id (avoids N+1 across grids).
     *
     * @param  array<int>  $customerIds
     * @return array<int, array>
     */
    public function byIds(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        $sorted = array_values(array_unique(array_map('intval', $customerIds)));
        sort($sorted);

        return AppCache::remember('ratings:v2:' . md5(implode(',', $sorted)), 120, function () use ($sorted) {
            $loansByCustomer = Ledger::query()
                ->loans()
                ->where('status', '!=', 'inactive')
                ->where('total_amount', '>', 0)
                ->whereIn('customer_id', $sorted)
                ->get()
                ->groupBy('customer_id');

            $loanIds = $loansByCustomer->flatten()->pluck('id')->all();

            // Last collection date per loan, in one query.
            $lastCollection = empty($loanIds)
                ? collect()
                : Transaction::query()
                    ->selectRaw('ledger_id, MAX(transaction_date) as last_date')
                    ->where('is_active', true)
                    ->whereIn('transaction_type', ['payment', 'debit'])
                    ->whereIn('ledger_id', $loanIds)
                    ->groupBy('ledger_id')
                    ->pluck('last_date', 'ledger_id');

            $result = [];
            foreach ($sorted as $cid) {
                $result[$cid] = $this->compute($loansByCustomer->get($cid, collect()), $lastCollection);
            }

            return $result;
        });
    }

    /**
     * @param  Collection<int, Ledger>  $loans
     * @param  Collection<int, string>  $lastCollection  ledger_id => last collection date
     */
    private function compute(Collection $loans, Collection $lastCollection): array
    {
        $completed = $loans->where('status', 'completed');
        $active    = $loans->where('status', 'active');

        $completedCount = $completed->count();
        $activeCount    = $active->count();
        $totalLoans     = $completedCount + $activeCount; // excludes inactive/written-off

        $outstanding   = (float) $active->sum('balance_amount');
        $totalEverLent = (float) $loans->whereIn('status', ['active', 'completed'])->sum('total_amount');

        if ($totalLoans === 0) {
            return $this->unrated($loans);
        }

        // --- Average repayment period (completed loans: disbursal -> last collection)
        // Per-loan breakdown is also built here for diagnostic display.
        $durations = [];
        $perLoan   = [];
        foreach ($completed as $loan) {
            $last       = $lastCollection->get($loan->id);
            $lastCarbon = $last ? Carbon::parse($last)->startOfDay() : null;
            $startDay   = $loan->start_date ? $loan->start_date->copy()->startOfDay() : null;
            $dueDay     = $loan->due_date ? $loan->due_date->copy()->startOfDay() : null;

            $days = null;
            if ($startDay && $lastCarbon) {
                // Clamp advance/FIFO-prepaid loans (last payment before start_date) to 0 days
                // instead of abs() which inflated negative diffs into fake late durations.
                $days        = max(0, (int) round($startDay->diffInDays($lastCarbon, false)));
                $durations[] = $days;
            }
            $onTimeLoan = ($dueDay && $lastCarbon) ? $lastCarbon->lte($dueDay) : true;
            $lateDays   = ($dueDay && $lastCarbon && ! $onTimeLoan)
                ? max(0, (int) round($dueDay->diffInDays($lastCarbon, false)))
                : 0;
            $perLoan[] = [
                'ledger_no'    => $loan->ledger_no,
                'start'        => $loan->start_date?->format('d M Y'),
                'due'          => $loan->due_date?->format('d M Y'),
                'last_payment' => $lastCarbon?->format('d M Y'),
                'days'         => $days,
                'late_days'    => $lateDays,
                'period_days'  => (int) ($loan->period_days ?: 100),
                'on_time'      => $onTimeLoan,
            ];
        }
        $avgRepaymentDays = ! empty($durations)
            ? (int) round(array_sum($durations) / count($durations))
            : null;

        // --- On-time vs delayed (per loan with a verdict)
        $onTime = 0;
        $delayed = 0;
        foreach ($completed as $loan) {
            $last = $lastCollection->get($loan->id);
            if ($loan->due_date && $last) {
                Carbon::parse($last)->startOfDay()->lte($loan->due_date->copy()->startOfDay()) ? $onTime++ : $delayed++;
            } else {
                $onTime++; // completed without a due date set -> treat as fine
            }
        }
        foreach ($active as $loan) {
            $loan->isOverdue() ? $delayed++ : $onTime++;
        }
        $evaluated  = $onTime + $delayed;
        $onTimePct  = $evaluated > 0 ? (int) round(100 * $onTime / $evaluated) : null;

        // --- Component scores (null = no data, excluded from the weighting)
        $refDays    = (int) ($loans->max('period_days') ?: 100);
        $speedScore = $avgRepaymentDays === null
            ? null
            : ($avgRepaymentDays <= $refDays ? 100 : (int) round(100 * $refDays / max($avgRepaymentDays, 1)));

        $ontimeScore = $onTimePct; // already 0-100 or null

        $completionScore = $completedCount === 0
            ? null
            : (int) round(100 * $completedCount / max($totalLoans, 1));

        $outstandingScore = $totalEverLent > 0
            ? (int) round(max(0, min(100, 100 * (1 - $outstanding / $totalEverLent))))
            : 100;

        $score = $this->weighted([
            [self::W_SPEED, $speedScore],
            [self::W_ONTIME, $ontimeScore],
            [self::W_COMPLETION, $completionScore],
            [self::W_OUTSTANDING, $outstandingScore],
        ]);

        [$label, $color] = $this->band($score);
        $stars = round(($score / 20) * 2) / 2; // nearest half-star

        $recommendedLimit = $this->recommendedLimit($loans, $completed, $label, $outstanding);

        return [
            'rated'             => true,
            'score'             => $score,
            'percent'           => $score,
            'stars'             => $stars,
            'label'             => $label,
            'color'             => $color,
            'completed_loans'   => $completedCount,
            'active_loans'      => $activeCount,
            'total_loans'       => $totalLoans,
            'avg_repayment_days'=> $avgRepaymentDays,
            'on_time_pct'       => $onTimePct,
            'delayed_count'     => $delayed,
            'outstanding'       => round($outstanding, 2),
            'recommended_limit' => $recommendedLimit,
            'reasons'           => $this->reasons($completedCount, $activeCount, $avgRepaymentDays, $refDays, $onTimePct, $delayed, $outstanding, $label),
            'per_loan'          => $perLoan,
        ];
    }

    private function unrated(Collection $loans): array
    {
        return [
            'rated'             => false,
            'score'             => null,
            'percent'           => null,
            'stars'             => 0,
            'label'             => 'Unrated',
            'color'             => 'muted',
            'completed_loans'   => 0,
            'active_loans'      => 0,
            'total_loans'       => 0,
            'avg_repayment_days'=> null,
            'on_time_pct'       => null,
            'delayed_count'     => 0,
            'outstanding'       => 0.0,
            'recommended_limit' => self::STARTER_LIMIT,
            'reasons'           => ['No loan history yet — starter limit applied.'],
            'per_loan'          => [],
        ];
    }

    /**
     * Weighted average of [weight, score] pairs, dropping null scores and
     * renormalising the surviving weights.
     */
    private function weighted(array $pairs): int
    {
        $sum = 0.0;
        $weight = 0.0;
        foreach ($pairs as [$w, $s]) {
            if ($s === null) {
                continue;
            }
            $sum += $w * $s;
            $weight += $w;
        }

        return $weight > 0 ? (int) round($sum / $weight) : 0;
    }

    private function band(int $score): array
    {
        return match (true) {
            $score >= 85 => ['Excellent', 'success'],
            $score >= 70 => ['Good', 'blue'],
            $score >= 50 => ['Average', 'warning'],
            default      => ['Poor', 'danger'],
        };
    }

    private function recommendedLimit(Collection $loans, Collection $completed, string $label, float $outstanding): int
    {
        $base = (float) ($completed->max('total_amount')
            ?: $loans->whereIn('status', ['active', 'completed'])->max('total_amount')
            ?: 0);

        if ($base <= 0) {
            return self::STARTER_LIMIT;
        }

        $tier  = self::TIERS[$label] ?? 1.0;
        $limit = max(0, $base * $tier - $outstanding);

        return (int) (round($limit / 500) * 500);
    }

    private function reasons(int $completed, int $active, ?int $avgDays, int $refDays, ?int $onTimePct, int $delayed, float $outstanding, string $label): array
    {
        $reasons = [];

        $reasons[] = $completed > 0
            ? "{$completed} loan(s) fully repaid"
            : 'No loans completed yet';

        if ($avgDays !== null) {
            $reasons[] = $avgDays <= $refDays
                ? "Avg repayment in {$avgDays} days (within the {$refDays}-day target)"
                : "Avg repayment in {$avgDays} days (over the {$refDays}-day target)";
        }

        if ($onTimePct !== null) {
            $reasons[] = "{$onTimePct}% of loans on schedule";
        }

        if ($delayed > 0) {
            $reasons[] = "{$delayed} delayed / overdue loan(s)";
        }

        if ($outstanding > 0.009) {
            $reasons[] = money($outstanding) . " outstanding across {$active} active loan(s)";
        }

        $reasons[] = "Overall standing: {$label}";

        return $reasons;
    }
}

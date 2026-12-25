# FNS Accounting Engine, Loans, Incentives, Ratings, Collectability & GPS

## 1. Core Accounting Formulas
- **Ledger (`LedgerService::recalculate`)**:
  - `total_amount = SUM(transactions.amount WHERE is_active = true AND transaction_type = 'credit')`
  - `paid_amount = SUM(transactions.amount WHERE is_active = true AND transaction_type IN ('debit','payment'))`
  - `balance_amount = total_amount - paid_amount`
  - If `is_loan && status !== 'inactive'`: `status = balance_amount <= 0.009 ? 'completed' : 'active'`.
- **Party (`LedgerService::recalculateParty`)**:
  - `current_balance = opening_balance + SUM(ledgers.balance_amount WHERE status != 'inactive')`.
  - Uses `withoutGlobalScope('sheet')` on recalculation so cross-context updates remain consistent.
  - Positive = **"You'll Get"**; Negative = **"You'll Give"**.
- **Running Balance Map (`LedgerService::entryBalanceMap`)**:
  - Seeds non-loan primary ledger (lowest `id`) with `$party->opening_balance`; loan ledgers seed at `0.0`.
  - `credit` adds, `debit`/`payment` subtracts.
- **Bulk Recalculation (`LedgerService::recalculateMany`)**:
  - Chunked (250) bulk SQL `CASE` updates + `recalculatePartiesBulk()`.

## 2. Loan-as-Ledger, Installments & Incentives
- **Installment Count (`Ledger::installmentCount()`)**:
  - `weekly`: **10** (default `period_days = 70`; legacy migrated = `100`). Next-due step `+7 days`.
  - `daily`: `max(1, period_days ?: 100)`. Next-due step `+1 day`.
  - `monthly`: `min(6, max(1, ceil((period_days ?: 180) / 30)))` (capped at 6; default `period_days = 180`). Next-due step `+30 days`.
- **Due Date**: `start_date + period_days`.
- **Suggested Installment**: `round(min(balance_amount, total_amount / installmentCount()), 2)`.
- **Effective Principal (`Ledger::effectivePrincipalSql()`)**:
  - `principal_amount` if `> 0`, else `total_amount * 0.8`.
- **Total Cash Out**: `effectivePrincipal() + discount_amount + referral_bonus`.
- **Net Profit (`Ledger::netProfitSql()`)**:
  - `SUM(paid_amount) - SUM(effectivePrincipal) - SUM(COALESCE(discount_amount,0)) - SUM(COALESCE(referral_bonus,0))`.
- **Cash in Hand**: `collection_total - actual_cash_given_total`.
- **Non-Loan Incentive Rule**: `discount_amount` and `referral_bonus` NEVER increase borrower's `total_amount` / `balance_amount`. `referral_customer_id` is required when `referral_bonus > 0` and cannot equal `customer_id`.

## 3. Credit Ratings (`CustomerRatingService`)
- Scope: `Ledger::loans()->where('status','!=','inactive')->where('total_amount','>',0)`.
- Cache: `AppCache::remember('ratings:' . md5(implode(',', $sorted)), 120, ...)`.
- Weights (nulls dropped & remaining renormalized):
  - `Speed`: **30%** — `avgDays <= refDays ? 100 : round(100 * refDays / max(avgDays, 1))`
  - `On-Time`: **30%** — % of completed loans paid `<= due_date` + active non-overdue loans
  - `Completion`: **20%** — `round(100 * completed / totalLoans)`
  - `Outstanding`: **20%** — `round(clamp(0..100, 100 * (1 - outstanding / totalEverLent)))`
- Tiers & Limit Multiplier: `Excellent >= 85 (1.5x)`, `Good >= 70 (1.0x)`, `Average >= 50 (0.75x)`, `Poor < 50 (0.5x)`, `Unrated (1.0x)`. Starter limit: `₹5,000`. Rounded to nearest ₹500.

## 4. 3-Tier Collectability Flags (`CustomerCollectabilityService`)
1. `has_missing_amount || payment_flag === 'not_payable'` → `not_payable` (manual)
2. Explicit `payment_flag in ['reliable','partial_chance']` → manual
3. Auto (`bal > 0.009`):
   - `COALESCE(last_payment, first_credit, created_at) <= today - 6 months` → `not_payable`
   - `net_profit > 0.009` → `reliable` (`profitable_trusted = true`, "Extra Collected")
   - `daysUnpaid > 30 || hasOverdue || ratingPct < 70 || ratingLabel in ['Average','Poor']` → `partial_chance`
   - Else → `reliable`
- `syncUnpaidAsNill($dryRun, $months=6)`: marks visible active customers with `bal > 0.009` and effective activity `<= today - $months` as `has_missing_amount = true`, `payment_flag = 'not_payable'`, appends `" nill"` if absent.

## 5. Legacy Loan Migration (`LegacyLoanMigrationService`)
- Batches 150 customers per DB transaction.
- Converts active `credit` txns on non-loan customer ledgers into loan ledgers (`weekly`, `period_days = 100`).
- Allocates active `payment`/`debit` reductions FIFO; splits reuse original row for piece #1 and create `-S2`, `-S3`... rows.
- Integrity check: throws `RuntimeException` and rolls back if any customer's `current_balance` changes by `> 0.01`.

## 6. Punctuality & GPS Tracking
- **Punctuality (`Transaction::preloadPunctuality`)**: compares `H:i` time-of-day vs previous active customer payment (`abs <= 5m` = `on_time`, `< -5m` = `early`, `> 5m` = `late`, none = `first`).
- **Auto-Fill GPS Once**: `TransactionService::record()` writes `collector_lat/lng` into `customers.latitude/longitude` only if null.
- **Route Map GPS Priority**: `transactions.collector_lat/lng` (`entry`) first, fallback to `customers.latitude/longitude` (`customer`).
- **Route Ordering**: `TodayCollectionReportService` groups by Area Master (`sort_order`, `code`), uses nearest-neighbor Haversine for mapped stops, and natural-sorts unmapped stops. OSRM renders road polylines (chunks of 25 waypoints) with direction arrows.

---
name: fns-ledgers-loans
description: >-
  Complete reference for the FNS Ledgers & Loans modules (`LedgerController`,
  `LoanController`, `Ledger`, `LedgerService`, `LoanService`,
  `LegacyLoanMigrationService`, all `ledgers/*` and `loans/*` views),
  including Loan-as-Ledger, daily/weekly/monthly installments, discounts,
  referral bonuses, and lifecycle actions.
---

# FNS — Ledgers & Loans Module Skill

## Scope & Purpose
Manages both **general ledgers** (`is_loan = false`, for customers or suppliers) and **loan ledgers** (`is_loan = true`, customer-only loan accounts with installment schedules, non-loan discounts, and referral bonuses).

## Files
- Controllers: `LedgerController.php`, `LoanController.php`
- Request: `LedgerRequest.php`
- Model: `FNS/app/Models/Ledger.php`
- Services: `LedgerService.php`, `LoanService.php`, `LegacyLoanMigrationService.php`
- Views:
  - `FNS/resources/views/ledgers/`: `index.blade.php`, `create.blade.php`, `show.blade.php`
  - `FNS/resources/views/loans/`: `create.blade.php`, `edit.blade.php`, `show.blade.php`

## Routes & Access
- **Ledgers** (`auth`, `active`, `can:manage-ledgers`):
  - `GET /ledgers` (`ledgers.index`)
  - `GET/POST /ledgers/create`, `/ledgers` (`ledgers.create`, `ledgers.store`)
  - `GET /ledgers/{ledger}` (`ledgers.show`)
  - `DELETE /ledgers/{ledger}` (`ledgers.destroy`)
  - API mirror: `apiResource('ledgers')->only(['index','store','show','destroy'])`.
- **Loans** (`auth`, `active`, `can:manage-transactions` — **no separate `manage-loans` gate**; all `{loan}` routes `abort_unless($loan->is_loan, 404)`):
  - `GET/POST /loans/create`, `/loans` (`loans.create`, `loans.store`)
  - `GET /loans/{loan}` (`loans.show`)
  - `GET/PUT /loans/{loan}/edit`, `/loans/{loan}` (`loans.edit`, `loans.update`)
  - `DELETE /loans/{loan}` (`loans.destroy`)
  - `POST /loans/{loan}/complete` (`loans.complete`)
  - `POST /loans/{loan}/inactivate` (`loans.inactivate`)
  - `POST /loans/{loan}/reactivate` (`loans.reactivate`)

## Database Schema (`ledgers`, sheet-scoped)
`sheet_id`, `ledger_no` (unique per sheet, `LED-000001`), `customer_id`, `supplier_id`, `ledger_type` (`customer|supplier`), `is_loan` (bool), `total_amount`, `principal_amount` (nullable), `discount_amount` (default 0), `referral_bonus` (default 0), `referral_customer_id` (nullable FK→`customers`), `incentive_note`, `collection_type` (`daily|weekly|monthly`, default `weekly`), `period_days` (default 100), `start_date`, `due_date`, `paid_amount`, `balance_amount`, `status` (`active|completed|inactive`), `remarks`, `created_by`.

## Core Loan & Accounting Invariants
1. **Collection Types & Installments**:
   - `weekly`: default `period_days = 70`, **fixed 10 installments**, next-due step `+7 days`.
   - `daily`: default `period_days = 100`, `max(1, period_days ?: 100)` installments, next-due step `+1 day`.
   - `monthly`: default `period_days = 180`, `min(6, max(1, ceil((period_days ?: 180) / 30)))` (capped at **6**), next-due step `+30 days`.
   - `due_date = start_date + period_days`.
   - `suggestedCollectionAmount() = round(min(balance_amount, total_amount / installmentCount()), 2)`.
2. **Principal, Cash Out & Net Profit Formulas**:
   - `effectivePrincipal()`: explicit `principal_amount > 0`, else `round(total_amount * 0.8, 2)`.
   - `totalCashOut() = round(effectivePrincipal() + discount_amount + referral_bonus, 2)`.
   - `netProfitSql() = SUM(paid_amount) - SUM(effectivePrincipal) - SUM(COALESCE(discount_amount,0)) - SUM(COALESCE(referral_bonus,0))`.
3. **Discounts & Referral Bonuses**:
   - Stored on `ledgers` ONLY — **NEVER added to `total_amount` / `balance_amount`** (borrower only repays loan amount).
   - `referral_customer_id` is **required** when `referral_bonus > 0` and cannot equal `customer_id`.
   - Zero/inactive loans are excluded from profit, status, and ratings.
4. **Atomic Recalculation (`LedgerService`)**:
   - `total_amount = SUM(active credits)`, `paid_amount = SUM(active debits + payments)`, `balance_amount = credits - debits - payments`.
   - Auto-status (if `is_loan && status !== 'inactive'`): `balance_amount <= 0.009 ? 'completed' : 'active'`.
   - `recalculateMany(array $ledgerIds)`: chunked (250) bulk SQL `CASE` updates + `recalculatePartiesBulk()`.
5. **Lifecycle Rules**:
   - `complete`: sets `status = 'completed'` directly (does NOT recalculate or zero balance!).
   - `inactivate`: sets `status = 'inactive'` + `recalculateParty()` (excluded from balance & ratings).
   - `reactivate`: sets `status = 'active'` + `recalculate()` (auto-completes if balance `<= 0.009`).
   - `delete` (`LoanService::delete`): hard-deletes all loan txns + loan ledger (cascading discount/referral cleanup) + `recalculateParty()`.
   - Deleting a loan's last txn deletes the loan; deleting a loan's only `credit` resets incentive fields and marks it `inactive`.
6. **Legacy Loan Migration (`LegacyLoanMigrationService`)**:
   - Converts active `credit` txns on non-loan customer ledgers into individual loans (`weekly`, `period_days=100`), allocates `payment`/`debit` FIFO, checks customer `current_balance` delta `<= 0.01` else rolls back!

## Page Details & Web vs Mobile
- **`ledgers/index`**: Responsive card grid (`col-md-6 col-xl-4`). Filters: `search`, `type`, `kind` (`loan`/`general`), `status`, `sort`, preset pills (`All`, `Active Loans`, `Completed`, `General`).
- **`ledgers/create`**: Party-type switcher toggles `#customerWrap` / `#supplierWrap`; creates general ledger.
- **`ledgers/show`**: Running statement seeded at `0.0`, `show_inactive`, `order=asc|desc`, Print (`@media print`), Delete, WhatsApp reminder. Mobile card view gated by `mobile_layout === 'app'`.
- **`loans/create`**: Live `#loanInsightBox` (rating, recommended limit, active/completed, outstanding, est. installment), auto-adjusts `period_days` (`70`/`100`/`180`), amber Discount & Referral section with `#cashOutPreviewBar`, `start_date` has `max=today`.
- **`loans/edit`**: Read-only 4-tile summary, updates loan + incentive fields + adjusts disbursal `credit` txn atomically. Separate Delete Loan form at bottom.
- **`loans/show`**: Smart back (`return_to`), links to Customer / Statement / Edit / New Loan / WhatsApp / Print, progress bar, incentive details (with referrer link), lifecycle buttons, inline **Quick Collect Payment** card (`POST collections.collect` with `Full` button, only when `active`), active txn history.

## Known Gotchas
1. `LoanController::edit/update` does **not** enforce `before_or_equal:today` on `start_date` (unlike `store`).
2. `LoanService::markCompleted` sets status directly without checking/recalculating `balance_amount`.
3. `LegacyLoanMigrationService` defaults migrated weekly loans to `period_days = 100` (whereas `LoanService::create` uses `70`; `installmentCount()` uses `10` for both).
4. `LedgerResource` (API) omits loan fields (`is_loan`, `principal_amount`, `discount_amount`, `referral_bonus`).

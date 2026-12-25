---
name: fns-transactions
description: >-
  Complete reference for the FNS Transactions module (`TransactionController`,
  `TransactionRequest`, `TransactionService`, all `transactions/*` views),
  including day-header grouping, Customer Given vs Supplier Return separation,
  incentive loans card, running balance map, punctuality, loan disbursal edits,
  and web vs mobile behavior.
---

# FNS — Transactions Module Skill

## Scope & Purpose
Central audit log and entry editor for every financial movement (`credit`, `debit`, `payment`) across Customers and Suppliers. Explicitly separates **Customer Given** from **Supplier Return**, shows historical running balances and punctuality, surfaces Discounts & Referral Bonuses, and allows editing loan disbursal details directly from the disbursal transaction edit page.

## Files
- Controller: `FNS/app/Http/Controllers/TransactionController.php`
- Request: `FNS/app/Http/Requests/TransactionRequest.php`
- Service: `FNS/app/Services/TransactionService.php`
- Views (`FNS/resources/views/transactions/`):
  - `index.blade.php`, `_day-header.blade.php`, `_row.blade.php`, `_row-actions.blade.php`
  - `create.blade.php`, `edit.blade.php`

## Routes & Access (`auth`, `active`, `can:manage-transactions`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/transactions` | `transactions.index` | Day-grouped audit log |
| GET/POST | `/transactions/create`, `/transactions` | `transactions.create`, `transactions.store` | Presets: `ledger_id`, `customer_id`, `supplier_id`, `type`, `redirect_to` |
| GET/PUT | `/transactions/{transaction}/edit`, `/transactions/{transaction}` | `transactions.edit`, `transactions.update` | Also edits loan principal/discount/referral if disbursal |
| PATCH | `/transactions/{transaction}/toggle-active` | `transactions.toggle-active` | Soft exclude/reactivate (`is_active`) |
| DELETE | `/transactions/{transaction}` | `transactions.destroy` | Hard delete + atomic recalc (cleans empty loans) |

API mirror: `apiResource('transactions')` (`auth:sanctum`, `active`, `can:manage-transactions`).

## Database Columns (`transactions`, sheet-scoped)
`sheet_id`, `transaction_no` (unique per sheet, `TXN-00000001`), `ledger_id`, `transaction_type` (`credit|debit|payment`), `amount`, `payment_method` (`cash|upi|bank|card|cheque`), `transaction_date`, `collected_at` (auto-set), `collector_lat` (10,8), `collector_lng` (11,8), `note`, `is_active` (bool), `created_by`, `pdf_import_id`.

## Core Invariants
1. **Sign Convention**:
   - `credit`: Money **given** / loan disbursed (or **Supplier Return** on supplier ledgers). Increases `total_amount`, `balance_amount`, `current_balance`.
   - `debit` / `payment`: Collection / reduction. Increases `paid_amount`, decreases `balance_amount`, `current_balance`.
2. **Atomic Recalculation (`TransactionService`)**: `record`, `update`, `setActive`, `delete` MUST run inside `DB::transaction()` and call `LedgerService::recalculate()` → `recalculateParty()`.
3. **GPS Auto-Fill Once**: `record()` copies `collector_lat/lng` into `customers.latitude/longitude` ONLY if customer has no saved coordinates yet.
4. **Loan Disbursal Link**:
   - Editing a loan's `credit` disbursal (`$isLoanDisbursal`) sends hidden `loan_fields_present=1` to update `principal_amount`, `discount_amount`, `referral_bonus`, `referral_customer_id`, `incentive_note` atomically.
   - Deleting a loan's last txn deletes the loan ledger; deleting a loan's only `credit` zeroes incentives and sets `status = 'inactive'`.
5. **Punctuality (`Transaction::preloadPunctuality()`)**: Compares time-of-day (`H:i`) against previous active customer payment: `abs(diff) <= 5 min` → `on_time`, `< -5` → `early`, `> 5` → `late`, null → `first`.
6. **Historical Balance (`LedgerService::entryBalanceMap()`)**: Shows balance *as of* each transaction (non-loan primary ledger seeded with `opening_balance`, loans seeded at `0.0`).
7. **Open-Redirect Protection**: `safeRedirectUrl()` accepts only relative (`/` not `//`) or same-origin URLs for `redirect_to`.

## Separation of Customer Given vs Supplier Return
- **5 Summary tiles**: `customer_given` (hint shows combined), `supplier_given` (`Supplier Return`, violet `#6d28d9`), `total_collected`, `customer_net`, `total_count` (Cash & UPI hint).
- **Day header (`_day-header.blade.php`)**: Shows `Cust:` (red) and `Supp:` (violet) separately under Given; `dayNet = dayCustCredit - dayPayment - dayDebit`.
- **Row (`_row.blade.php`)**: Supplier credit labeled `Supplier` badge + `Supp Return`.
- **Incentive card (`$incentiveLoans`, max 25)**: Shown when `!show_inactive` and `type` is `''` or `'credit'`.

## Web vs Mobile Behavior
- **Desktop (`>= md`)**: Inline filter bar (`x-bind:disabled="isMobile"` avoids duplicate params), quick presets (Today, Collected, Given, UPI), active filter chips, fixed 9-col sticky table with `_day-header`, `_row`, `_row-actions` (Edit, Toggle Active, Delete).
- **Mobile (`< md`)**: Compact search + Alpine bottom-sheet filter panel (`x-bind:disabled="!isMobile"`), day-header dividers (`Cust ↑` / `Supp ↩` / `↓`), card rows with Edit, WhatsApp Receipt (customers with phone), Delete.

## Known Gotchas
1. **`customer_net` calculation**: Subtracts combined `total_collected` (customer + supplier payments/debits) from `customer_given`, even though `customer_collected` is already computed in the controller.
2. **Mobile card missing toggle**: `transactions/index.blade.php` mobile cards do not render the Toggle Active/Inactive button (only Edit, WhatsApp, Delete).
3. **API parity**: `Api\TransactionController::index()` does not call `excludeHidden()` / `active()`, and `TransactionResource` omits `is_active`.
4. **Preserve `AppCache::bump()`** transaction-rollback safety (`TransactionRolledBack`).

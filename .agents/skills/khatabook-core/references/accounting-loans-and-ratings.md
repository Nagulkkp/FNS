# Accounting Engine, Loans, Daily Collection & Ratings

## 1. Ledger & Transaction Accounting (`LedgerService` & `TransactionService`)

### Number Generation
- Ledgers: `LED-000001` (`(Ledger::max('id') ?? 0) + 1`, zero-padded 6 digits).
- Transactions: `TXN-00000001` (`(Transaction::max('id') ?? 0) + 1`, zero-padded 8 digits).
- Customers: `CUST-00001` (5 digits); Suppliers: `SUPP-00001` (5 digits).

### Primary Ledger Provisioning
- Creating a `Customer` or `Supplier` (via Web or API) calls `LedgerService::primaryLedgerFor($type, $partyId)` inside a DB transaction.
- `TransactionService::record()` resolves either an explicit `ledger_id` or falls back to `primaryLedgerFor($ledger_type, $partyId)`.

### Balance Recalculation (`LedgerService::recalculate`)
Only transactions with `is_active = true` contribute:
- `$credits = SUM(amount where transaction_type = 'credit')`
- `$debits = SUM(amount where transaction_type = 'debit')`
- `$payments = SUM(amount where transaction_type = 'payment')`
- `ledger.total_amount = $credits`
- `ledger.paid_amount = $debits + $payments`
- `ledger.balance_amount = $credits - $debits - $payments`
- If `$ledger->is_loan && $ledger->status !== 'inactive'`:
  - `status = $ledger->balance_amount <= 0.009 ? 'completed' : 'active'`
  - Editing/deleting a collection that reopens a balance automatically flips a `completed` loan back to `active`.
- Calls `recalculateParty($ledger)`:
  - `$ledgerBalance = SUM(ledgers.balance_amount where status != 'inactive')`
  - `party.current_balance = party.opening_balance + $ledgerBalance`

### Opening Balance Edits (`CustomerController::update`, `SupplierController::update`)
- Adjusts `current_balance` by the delta: `current_balance += ($newOpening - $oldOpening)`.

### Soft Activation / Deactivation (`TransactionService::setActive`)
- Toggles `transactions.is_active` inside `DB::transaction()` and calls `recalculate()`.
- Inactive customer transactions remain visible under `customers/{customer}/inactive-transactions` and `transactions?show_inactive=1`.

### Running Balances
- `LedgerController::show`: chronological (`transaction_date`, `id`) accumulation (`+amount` for `credit`, `-amount` for `debit`/`payment`).
- `CustomerController::transactionsPanel`: starts from `opening_balance`, accumulates across all active transactions chronologically, reverses for newest-first display.
- `TransactionController::loanBalanceMap`: computes per-entry historical balance on loan ledgers over all active transactions of those loans.

---

## 2. Loan Lifecycle (`LoanService` & `LoanController`)

- `LoanService::create(Customer $customer, array $data)`:
  - Creates a `Ledger` with `is_loan = true`, `ledger_type = 'customer'`, `principal_amount`, `collection_type` (`daily` | `weekly`), `period_days` (1..1000, default 100), `start_date`, `due_date = start_date + period_days`, `status = 'active'`.
  - Records the disbursal as a single `credit` transaction of `$data['amount']` on `start_date`.
- `LoanService::recordCollection(Ledger $loan, array $data)`:
  - Records a `payment` transaction on `$loan->id` (auto-completes loan if remaining `<= 0.009`).
- Status actions:
  - `markCompleted($loan)`: sets `status = 'completed'`.
  - `markInactive($loan)`: sets `status = 'inactive'` and calls `recalculateParty($loan)` (removes loan from `current_balance`).
  - `reactivate($loan)`: sets `status = 'active'` and calls `recalculate($loan)` (re-evaluates `active` vs `completed` from balance).
- **Legacy Backfill Command (`php artisan loans:migrate-legacy`)**:
  - Idempotent per customer (skips customers that already have any `is_loan = true` ledger).
  - Splits non-loan customer ledgers into one `is_loan = true` daily 100-day loan per historical `credit`, allocates historical `payment`/`debit` reductions FIFO across loans (cloning `-S2`, `-S3` split rows if one payment spans multiple loans), and verifies `current_balance` is preserved within `0.01`. Supports `--dry-run` and `--customer=`.

---

## 3. Daily Collection Grid (`DailyCollectionController`)

### Default & Filter Rules (`index`)
- **Default view** (no explicit `status[]` and no name/mobile/`txn_no` search): shows `active` loans **plus** any loan with a `payment` transaction dated `today()` (so today's newly completed loans remain visible for verification/undo).
- **Missing ("nill") customers:** Excluded by default unless `status[]=missing` is selected or `customer`/`mobile`/`txn_no` search is active.
- **Name/Mobile/Txn search:** Clears status filter so active, completed, and inactive loans are all searchable.
- **Multi-select filters:** `area_ids[]`, `status[]` (`active`, `completed`, `inactive`, `missing`), `collection_type[]` (`daily`, `weekly`), `rating[]` (`Excellent`, `Good`, `Average`, `Poor`, `Unrated`), `from`/`to` (`start_date`), `due_date`, `collection_date`, `loan_min`/`loan_max`, `remaining_min`/`remaining_max`.
- **Sorting & Grouping:** Sorted by `area.sort_order`, `area.code`, `customer.name`, then grouped by Area label (or `No Area`).

### Expected Today & Next Due Date
- `Ledger::nextDueDate()` / `DailyCollectionController::nextDueDates()`:
  - `$step = collection_type === 'weekly' ? 7 : 1`
  - `$base = max(active payment/debit transaction_date) ?? start_date`
  - `nextDueDate = $base + $step days`
- `expectedToday` in `summary()`:
  - Sums per active loan where `nextDue <= today()` and `balance_amount > 0.009`:
    - `divisor = weekly ? max(1, ceil(period_days / 7)) : max(1, period_days ?: 100)`
    - `installment = min(balance_amount, total_amount / divisor)`
  - `todays_remaining = max(0, round(expectedToday - todaysCollection, 2))`

### Inline AJAX Operations
- `POST collections/{loan}/collect`: records collection, returns updated loan figures, updated customer rating, and today's entry count/sum.
- `GET collections/{loan}/today-entries`: returns today's active `payment` entries for inline popover.
- `PATCH collections/entries/{transaction}` & `DELETE collections/entries/{transaction}`: updates/deletes a single collection entry and returns recalculated loan + rating + today totals JSON.

---

## 4. Customer Rating & Profit Analytics

### `CustomerRatingService` (Derived On-The-Fly, Batched via `byIds()`)
Considers `active` + `completed` loans only (`inactive` excluded). If `totalLoans === 0`, returns `Unrated` with `STARTER_LIMIT = 5000`.

- **4 Weighted Components** (if any component is `null`, it is dropped and remaining weights are renormalized):
  1. **Speed (`0.30`)**: Average `abs(start_date->diffInDays(last_collection_date))` across completed loans. `refDays = max(period_days) ?: 100`. Score = `avg <= refDays ? 100 : round(100 * refDays / avg)`.
  2. **On-Time (`0.30`)**: Percentage of evaluated loans on schedule (completed: `last_collection <= due_date`, or true if no `due_date`; active: `!isOverdue()`).
  3. **Completion (`0.20`)**: `completedLoans === 0 ? null : round(100 * completedLoans / totalLoans)`.
  4. **Outstanding (`0.20`)**: `totalEverLent > 0 ? round(clamp(100 * (1 - outstanding / totalEverLent), 0, 100)) : 100`.
- **Bands & Tier Multipliers:**
  - `>= 85`: `Excellent` (`success`), tier `1.5`
  - `>= 70`: `Good` (`blue`), tier `1.0`
  - `>= 50`: `Average` (`warning`), tier `0.75`
  - `< 50`: `Poor` (`danger`), tier `0.5`
  - `Unrated`: tier `1.0`
- **Stars:** `round((score / 20) * 2) / 2` (nearest 0.5).
- **Recommended Limit:**
  - `base = max(completed.total_amount) ?: max(active_or_completed.total_amount) ?: 0`
  - `limit = max(0, base * tier - outstanding)`, rounded to nearest `500` (`round($limit / 500) * 500`).

### Profit Calculation (`CustomerController::show`, `report`, `reportQuery`, `CustomerProfitExport`)
- Effective lent principal per loan: `principal_amount > 0 ? principal_amount : total_amount * 0.8`.
- `loan_profit = SUM(paid_amount) - SUM(effective_principal)` (`> 0` = Profitable, `<= 0` = Loss).

### Customer List Return % (`CustomerController::computeReturnPercentages`)
- Separate metric shown on `customers.index`: compares each `payment` date to the most recent prior `credit` date, averages gap in days, and scores `avgDays <= 100 ? 100 : round(10000 / avgDays)` clamped `0..100`.

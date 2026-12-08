# Code Review Findings & Optimization Status

Observed during full codebase review (`c:\xampp\htdocs\MFNS\khatabook-clone`). Items marked `[DONE]` have been implemented and verified; remaining items are future enhancement candidates.

## 1. Accounting & Balance Consistency

1. **[DONE] `Supplier::calculatedBalance()` `is_active` filter** (`app/Models/Supplier.php`): Now filters `->where('transactions.is_active', true)` matching `Customer::calculatedBalance()`.
2. **[DONE] `LedgerController::show()` running balance** (`app/Http/Controllers/LedgerController.php`): Now filters `->where('is_active', true)` so running balance matches `Ledger::balance_amount`.
3. **[DONE] API `CustomerController::update()` & `SupplierController::update()` opening balance delta** (`app/Http/Controllers/Api/CustomerController.php`, `Api/SupplierController.php`): Now adjust `current_balance` inside `DB::transaction()` on `opening_balance` updates, and `Api\CustomerController::index()` scopes `->visible()`.
4. **[DONE] `LedgerController::destroy()` party balance sync**: Now calls `LedgerService::recalculateParty($ledger)` after deletion.
5. **[OPEN] Sequential Code/Number Generation**: `LedgerService::generateLedgerNo`, `TransactionService::generateTransactionNo`, `CustomerController::generateCode`, `SupplierController::generateCode` still use `(max('id') ?? 0) + 1`. Under high concurrency, consider DB sequences or pessimistic locking.

## 2. Performance & Query Optimization

1. **[DONE] Database Composite Indexes** (`database/migrations/2026_12_08_000001_add_performance_indexes.php`): Added composite indexes on `customers`, `ledgers`, `transactions`, `reminders`, and `areas`.
2. **[DONE] `CustomerController::index()` & `computeReturnPercentages()`**: Reduced 7 correlated subqueries to 1 (`last_txn_at`), hydrated page-only stats via `ROW_NUMBER()` + `DB::table` over the 50 paginated rows, consolidated `youllGive`/`youllGet` into 1 query, and rewrote `computeReturnPercentages()` from `O(P*C)` nested `Carbon::parse` to an `O(N)` single pass.
3. **[DONE] `DashboardService` & `ReportService` query consolidation**: Consolidated `stats()` and `report` totals into single `SUM(CASE WHEN ...)` queries; made `monthlyChart()` SQLite/MySQL-compatible with `excludeHidden()`.
4. **[DONE] `KhatabookPdfImporter` batch recalculation**: Inserts rows with local `$txnSeq` and calls `LedgerService::recalculate()` once per touched ledger at the end of `DB::transaction()`.
5. **[DONE] Cached `Setting::current()` & `Area::allOrdered()`**: Array-backed `Cache::rememberForever` + container memoization, auto-invalidated on `saved`/`deleted` and bulk area updates.
6. **[DONE] Shared `Ledger::effectivePrincipalSql()` & `Ledger::nextDueDatesFor()`**: Eliminated duplicated principal fallback SQL and duplicate `nextDueDates` computation in `DailyCollectionController`.
7. **[OPEN] `DailyCollectionController::index()`**: Still fetches filtered loans before PHP sorting and rating-band filtering; could paginate or push area sorting into SQL if loan count grows very large.

## 3. Security & Feature Parity

1. **[DONE] `EnsureUserIsActive` & `SecurityHeaders` middleware** (`bootstrap/app.php`): Blocks deactivated users mid-session/API and sets `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`.
2. **[DONE] Auth Rate Limiting & Open Redirect / CSV Injection Fixes**: Added `throttle` on web/API auth endpoints, same-origin `safeRedirectUrl()` in `TransactionController`, and CSV formula prefixing in `CustomerController::reportExport()`.
3. **[DONE] `ReportController::exportPdf()` / `exportExcel()`**: Now pass `area_id` filter consistently, and `CustomerProfitExport` uses `currency_symbol()`.
4. **[DONE] `ImportKhatabook` CLI command**: Safely defaults `$results['duplicates_skipped'] ?? 0`.
5. **[OPEN] Web vs API parity**: API (`routes/api.php`) does not yet expose `loans`, `collections`, `areas`, `reminders`, `ratings`, or `import`.

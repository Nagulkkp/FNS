# Code Review Findings & Optimization Opportunities

Observed directly during full codebase review (`c:\xampp\htdocs\MFNS\khatabook-clone`). Use this checklist when optimizing or refactoring so behavioral parity is preserved while fixing subtle bugs, N+1/scaling bottlenecks, and code duplication.

## 1. Accounting & Balance Consistency Bugs / Gaps

1. **`Supplier::calculatedBalance()` ignores `is_active`** (`app/Models/Supplier.php:51-63`):
   - `Customer::calculatedBalance()` filters `->where('transactions.is_active', true)`, whereas `Supplier::calculatedBalance()` sums all transactions regardless of `is_active`. If a supplier transaction is inactivated, `LedgerService::recalculate()` excludes it from `current_balance`, creating a mismatch with `Supplier::calculatedBalance()`.
2. **`LedgerController::show()` running balance includes inactive transactions** (`app/Http/Controllers/LedgerController.php:58-72`):
   - Computes `$running` over all `$ledger->transactions()` without filtering `where('is_active', true)`, so its final `$running` can diverge from `$ledger->balance_amount` if inactive transactions exist on that ledger.
3. **API `CustomerController::update()` & `SupplierController::update()` skip `opening_balance` delta** (`app/Http/Controllers/Api/CustomerController.php:52-57`, `Api/SupplierController.php:52-57`):
   - Web controllers adjust `current_balance += ($newOpening - $oldOpening)` inside a transaction; API `update()` calls `$model->update($request->validated())` directly, leaving `current_balance` stale when `opening_balance` changes via API.
4. **Sequential Code/Number Generation Race & Delete Reuse** (`LedgerService::generateLedgerNo`, `TransactionService::generateTransactionNo`, `CustomerController::generateCode`, `SupplierController::generateCode`):
   - All use `(Model::max('id') ?? 0) + 1` outside locks/sequences. Concurrent requests can collide on unique indexes (`ledger_no`, `transaction_no`, `customer_code`, `supplier_code`).

## 2. Performance & Query Optimization Hotspots

1. **`CustomerController::index()` heavy correlated subqueries** (`app/Http/Controllers/CustomerController.php:37-77`):
   - Runs 7 correlated subqueries per customer row (5 separate `ORDER BY created_at DESC LIMIT 1` subqueries for `last_txn_*` + 2 `SUM` subqueries), then also runs `computeReturnPercentages()` (loading all `credit`/`payment` transactions for those customers into PHP memory) AND `CustomerRatingService::byIds()`.
   - Can be optimized via a single lateral/grouped subquery or window function / eager aggregation, and `computeReturnPercentages()` could be consolidated or retired if superseded by `CustomerRatingService`.
2. **`DailyCollectionController::index()` loads all matching loans before PHP filtering/grouping** (`app/Http/Controllers/DailyCollectionController.php:88-101`):
   - Fetches all loans via `$query->get()`, sorts in PHP, runs `ratingService->byIds()`, then filters `rating[]` in PHP. Also `summary()` calls `nextDueDates($loans)` a second time after `index()` already called `$this->nextDueDates($loans)` on line 140.
3. **Duplicated `nextDueDate` logic**:
   - `Ledger::nextDueDate()` (`app/Models/Ledger.php:147-165`) and `DailyCollectionController::nextDueDates()` (`app/Http/Controllers/DailyCollectionController.php:351-379`) implement the same algorithm in two places.
4. **`DashboardService::monthlyChart()` uses MySQL-specific `DATE_FORMAT`** (`app/Services/DashboardService.php:52`):
   - Works on MySQL, but incompatible with SQLite (`phpunit.xml` uses `:memory:` SQLite, which would fail if a test hits `DashboardController::index()` directly). Also `monthlyChart()` does not apply `excludeHidden()`.

## 3. Feature Parity & Controller/Service Duplication

1. **`ReportController::exportPdf()` / `exportExcel()` omit `area_id`** (`app/Http/Controllers/ReportController.php:34-62`):
   - `ReportController::index()` forwards `$request->area_id` to `ReportService::generate()`, whereas `exportPdf()` and `exportExcel()` do not pass `area_id`.
2. **Duplicated `principal_amount` fallback expression (`total_amount * 0.8`)**:
   - Repeated in `CustomerController::show()` (line 262), `CustomerController::report()` (line 404), and `CustomerController::reportQuery()` (line 498). Should be centralized (e.g., on `Ledger` or a `ProfitService`).
3. **Duplicated Loan Profit / Rating logic between `CustomerController::report()` and `reportExport()` / `reportPdfExport()` / `reportExcelExport()`**:
   - `report()` computes `stats` separately from `reportQuery()`, and `CustomerProfitExport` hardcodes `(₹)` in headings instead of `currency_symbol()`.
4. **`KhatabookPdfImporter` & `ImportKhatabook` mismatch**:
   - `ImportKhatabook` console command (`app/Console/Commands/ImportKhatabook.php:42`) reads `$results['duplicates_skipped']`, which `KhatabookPdfImporter::$results` does not define (only `customers_created`, `transactions_imported`, `parse_errors`, `errors`, `extracted_rows`).
5. **Web vs API parity**:
   - API (`routes/api.php`) exposes basic CRUD for `customers`, `suppliers`, `ledgers`, `transactions`, and `reports`, but does not yet expose `loans`, `collections`, `areas`, `reminders`, `ratings`, or `import`.
   - `Api\CustomerController::index` does not filter `visible()` (`is_hidden = false`), unlike Web `CustomerController::index` and `ReportService`.
6. **Direct-deletion cascades**:
   - `CustomerController::destroy()`, `SupplierController::destroy()`, and `LedgerController::destroy()` rely on DB cascades; deleting a `Ledger` directly via `LedgerController::destroy()` does NOT call `recalculateParty()` on the owning customer/supplier, leaving stored `current_balance` stale until the next transaction!
7. **Dual `appSetting` loading**:
   - `app_setting()` uses `once(fn () => Setting::current())` while `AppServiceProvider::boot()` also registers `View::composer('*', ...)` with a `static $appSetting` variable (in PHP worker/long-running processes or tests, a `static` local inside the closure can go stale across Setting updates or test resets).
8. **Duplicate `khatabook-clone` directory in XAMPP**:
   - Both `C:\xampp\htdocs\khatabook-clone` and `C:\xampp\htdocs\MFNS\khatabook-clone` exist on disk; confirm active workspace is `C:\xampp\htdocs\MFNS\khatabook-clone`.

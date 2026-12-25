# FNS Verified Bugs, Discrepancies & Gotchas

Recorded verbatim from full read-only audit before V2 changes. Do **not** blindly alter these while implementing unrelated V2 features — fix intentionally when scheduled, and preserve awareness so nothing regresses.

## High-Priority Bugs & Data Integrity Notes
1. **`SettingRequest::rules()` omits `display_name`**: `SettingController::update()` uses `$request->safe()->except('logo')`, so saving Custom Label (`display_name`) on `/settings` silently drops the field.
2. **`customers/show.blade.php` desktop table (`all-opening` row)**: Renders 7 `<td>` cells instead of 8 (missing `Location` cell), shifting the opening balance column left by 1 cell.
3. **`CustomerController::updateArea` missing sheet scope**: Validates `exists:areas,id` without `where('sheet_id', SheetContext::activeId())` (unlike `CustomerRequest`).
4. **`suppliers/_form.blade.php` helper text contradiction**: Says `"Positive = you owe the supplier."`, contradicting `SupplierController`, `suppliers/index`, `suppliers/show`, and `DashboardService` (all treat `> 0` as `"You'll Get"` and `< 0` as `"You'll Give"`).
5. **`Supplier::calculatedBalance()` vs `Customer::calculatedBalance()`**: Customer excludes `ledgers.status = 'inactive'`; Supplier does NOT.
6. **`TransactionController::index` `customer_net`**: Subtracts combined `total_collected` (customer + supplier payments/debits) from `customer_given`, even though `customer_collected` is already computed.
7. **`LoanService::markCompleted`**: Sets `status = 'completed'` directly without checking/recalculating `balance_amount`.
8. **`LoanController::edit/update` date validation**: Does not enforce `before_or_equal:today` on `start_date` (unlike `LoanController::store`).

## Cross-Page Consistency & GPS Notes
9. **Dashboard vs Route Map GPS distance**: `DashboardService::todaysTravelDistanceKm()` uses permanent `customers.latitude/longitude`; `TodayCollectionReportService` prefers `transactions.collector_lat/lng` with fallback to customer coords.
10. **Reports day-header net math**: `reports/_day-header.blade.php` excludes supplier credits from `$dayNet` without excluding supplier payments/debits.
11. **Reports date basis**: `transactions` filter by `transaction_date`, while `incentive_loans` filter by `start_date`.
12. **Daily Collection summary scope**: `todays_collection`, `todays_given`, `todays_cash_given`, `todays_cash_in_hand`, `completed_loans` are global cached values; `total_given`, `total_collected`, `total_outstanding`, `active_customers`, `active_loans` reflect the filtered set.
13. **Daily Collection inline method**: Hardcoded to `payment_method = 'cash'`.
14. **Legacy migration period_days**: `LegacyLoanMigrationService` sets migrated weekly loans to `period_days = 100` (vs `LoanService::create` default `70`; `installmentCount()` uses `10` for both).
15. **Khatabook PDF hardcoded phone**: Still inserts `'0000000000'` for new customers even though `customers.phone` is nullable since `2026_12_20_000001`.
16. **CustomerToSupplierService code gen**: Uses `Supplier::count() + 1` loop instead of `SheetContext::nextCode()`.
17. **Dashboard Recent Transactions**: Supplier names render as plain text (no `suppliers.show` link).

## Mobile & UX Gaps
18. **`reports/index.blade.php` mobile cards**: Omit individual `Supplier` / `Supp Return` badge and omit `redirect_to` on `toggle-active`.
19. **`transactions/index.blade.php` mobile cards**: Omit the Toggle Active/Inactive button (only Edit, WhatsApp, Delete).
20. **`users/index.blade.php` mobile cards**: Omit assigned `Sheets` label for staff and show Edit/Delete buttons on `super_admin` rows to regular admins (backend enforces 403).
21. **`areas/index.blade.php` mobile**: Uses HTML5 drag-and-drop without touch polyfill and has no mobile card view.
22. **`mobile_layout` setting inconsistency**: `customers/index`, `customers/show`, `reports/index`, and `transactions/index` use unconditional responsive classes (`d-md-none`/`d-lg-none`), whereas `suppliers/show`, `ledgers/show`, `customers/report`, and `users/index` check `$appSetting->mobile_layout === 'app'`.
23. **`SheetController::store()` redirect**: Always redirects to `dashboard` even when submitted from `/sheets`.
24. **`ImportController::index()` history scope**: Filters `where('user_id', auth()->id())`, hiding other admins' imports.
25. **`reminders/create` / `send()` privacy**: Uses raw customer name instead of `party_name()`. (`customer-actions-bar` WhatsApp text also uses raw name, intentional for recipient messages.)

## Security, RBAC & API Notes
26. **`staff` default sheet access**: A `staff` user with zero rows in `sheet_user` can access **all** active sheets.
27. **`demo:clear` scope**: Deletes via Eloquent models with `BelongsToSheet`, so it clears only the default/active sheet.
28. **API parity**: `Api\TransactionController::index()` and `Api\LedgerController::index()` lack `excludeHidden()` / `active()`; API resources omit loan fields, flags, `area_id`, `is_hidden`, `is_active`; `Api\ReportController` omits Customer/Supplier credit splits and cash-out/incentive metrics.
29. **Render Free Tier cache**: `CACHE_STORE=file` and `SESSION_DRIVER=cookie` — `AppCache` version key `fns:data_v` is container-local (fine for single instance; switch to Redis/DB cache before multi-replica scaling).

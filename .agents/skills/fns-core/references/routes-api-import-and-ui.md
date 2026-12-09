# Routes, RBAC, PDF Import/Export, Settings, Reminders & PJAX UI

## 1. Web Routes (`routes/web.php`) & RBAC

### Authentication & Registration
- `/` redirects to `dashboard`.
- Guest routes: `login`, `register`, `forgot-password`, `reset-password/{token}`.
- `RegisterController`: first user (`User::count() === 0`) becomes `admin`; all others become `staff`.
- `LoginController`: rejects inactive users (`! Auth::user()->isActive()`) with validation error and regenerates session on login.

### Gates & Middleware (`AppServiceProvider` + `RoleMiddleware`)
- `Gate::before`: `admin` returns `true` for all abilities.
- Shared abilities (`admin` or active `staff`): `manage-customers`, `manage-suppliers`, `manage-ledgers`, `manage-transactions`, `manage-reminders`, `view-reports`.
- Policies (`CustomerPolicy`, `SupplierPolicy`, `TransactionPolicy`): mirror active `admin`/`staff` check.
- Admin-only (`middleware('role:admin')` + `manage-settings`/`manage-users` gates):
  - `settings` (`GET/PUT`)
  - `users` (`resource` except `show`; prevents deleting self)
  - `areas` (`resource` except `show`, plus `POST areas/reorder`)
  - `import` (`index`, `store`, `export`, `clearData`, `verify`, `destroyImport`)

### Authenticated Feature Routes
- `dashboard` (`DashboardService`: stats, 12-month Chart.js dataset, 8 recent transactions, 5 upcoming & 5 overdue reminders)
- `profile` (`edit`, `update`, `changePassword`)
- `customers`:
  - `customers/report`, `customers/report/export` (CSV), `customers/report/export/pdf` (DomPDF A4 landscape), `customers/report/export/excel` (`CustomerProfitExport`)
  - `PATCH customers/bulk-hide`, `PATCH customers/{customer}/toggle-hidden`, `PATCH customers/{customer}/toggle-status`
  - `GET customers/{customer}/panel` (full running-balance statement panel), `GET customers/{customer}/inactive-transactions`
  - `resource customers`
- `suppliers`: `resource suppliers`
- `ledgers`: `index`, `create`, `store`, `show`, `destroy`
- `transactions`: `PATCH transactions/{transaction}/toggle-active`, `resource transactions` (except `show`)
- `collections` & `loans`:
  - `GET collections`, `POST collections/{loan}/collect`, `GET collections/{loan}/today-entries`, `PATCH collections/entries/{transaction}`, `DELETE collections/entries/{transaction}`
  - `loans`: `create`, `store`, `show`, `edit`, `update`, `complete`, `inactivate`, `reactivate`
- `reminders`: `index`, `create`, `store`, `POST reminders/{reminder}/send`, `destroy`
- `reports`: `index`, `reports/export/pdf` (`reports.pdf`), `reports/export/excel` (`ReportExport`)

---

## 2. REST API (`routes/api.php` & `bootstrap/app.php`)
- `bootstrap/app.php` configures `$exceptions->shouldRenderJsonWhen(fn ($r) => $r->is('api/*'))`.
- `POST /api/login`: validates `email`, `password`, optional `device_name`; blocks inactive users; issues Sanctum personal access token.
- Protected by `auth:sanctum`:
  - `GET /api/me`, `POST /api/logout` (deletes current token)
  - `apiResource customers` (`can:manage-customers`) -> `CustomerResource`
  - `apiResource suppliers` (`can:manage-suppliers`) -> `SupplierResource`
  - `apiResource ledgers` (`index, store, show, destroy`, `can:manage-ledgers`) -> `LedgerResource`
  - `apiResource transactions` (`can:manage-transactions`) -> `TransactionResource`
  - `GET /api/reports` (`can:view-reports` checked in controller)

---

## 3. Khatabook PDF Importer & Data Management

### `KhatabookPdfImporter` (`app/Services/KhatabookPdfImporter.php`)
Parses Khatabook "Customer All Transactions Report" PDFs via `smalot/pdfparser`:
1. **Row Stitching (`stitchRows`)**: Reconstructs logical rows when long `Details` notes (e.g., URLs) or trailing `Debit`/`Credit` columns wrap across physical PDF lines; strips noise headers/footers (`Debit`, `Credit`, `Account Statement`, `Grand Total`, `Total Debit`, `Total Credit`, `Net Balance`, `Opening Balance`).
2. **Row Regex**: `^(\d{1,2}\s+[A-Za-z]{3}\s+\d{4})\s+(.+?)\s+([\d,]+)\s+([\d,]+)\s*$`.
3. **Middle-Column Splitting (`splitMiddle`)**: Splits `[Name block]` from `[Note]` via:
   - Tab delimiter (`\t`, treating `-` / `—` as null note)
   - Explicit `" - "` or trailing `" -"`
   - Pass-1 `knownRawNames` prefix match (for merged columns)
   - Known area code + optional `(fns|nill)` boundary
4. **Compound Name Parsing (`parseCompoundName`)**:
   - Format: `[CustomerName] [ReferredBy] [AreaCode] [fns] [nill]`.
   - Matches known area codes longest-first (skipping `OTHERS`), or detects new `ALLCAPS` area code while ignoring `NON_AREA_WORDS = ['fns', 'nill']`; falls back to `OTHERS`.
   - If `before` has `>= 2` words, last word is `referred_by`.
   - Presence of `nill` sets `has_missing_amount = true`.
5. **Transaction Mapping**:
   - PDF `Debit(-)` -> app `credit`; PDF `Credit(+)` -> app `payment` (`cash`, tagged with `pdf_import_id`).
   - All rows execute inside one `DB::transaction()`.

### `ImportController` & CLI Commands
- `POST /import`: stores PDF on `local` disk (`imports/`), creates `PdfImport` row (`extracted_rows`, `import_results`), runs `KhatabookPdfImporter`.
- `GET /import/verify/{pdfImport}`: reconciles each extracted row against DB (`matched`, `amount_mismatch`, `not_found`, `error`) and computes `totalDebit`, `totalCredit`, `netTotal`.
- `DELETE /import/{pdfImport}` (`destroyImport`): inside `DB::transaction()`, deletes tagged `transactions` and `customers`, recalculates surviving `ledgers` that lost transactions, removes empty `areas` tagged with `pdf_import_id`, and deletes the stored file.
- `GET /import/export`: multi-sheet Excel (`BackupExport`) or landscape PDF (`import.backup_pdf`) covering selected `customers`, `transactions`, `ledgers`, `reminders`.
- `DELETE /import` (`clearData`): requires `confirm === 'DELETE'` and deletes selected tables (`customers`, `ledgers`, `transactions`, `reminders`, `areas`).
- CLI Commands:
  - `php artisan import:khatabook {file} {--user=}`
  - `php artisan loans:migrate-legacy {--dry-run} {--customer=}`
  - `php artisan demo:clear {--force}`

---

## 4. Dashboard, Reports, Reminders & Helpers

- **Dashboard (`DashboardService`)**:
  - `stats()`: visible customers, suppliers, active non-hidden `credit`/`debit`/`payment` sums, `outstanding_balance`, `youll_give`, `youll_get`, `active_loans`, `completed_loans`, `loan_outstanding`, `todays_collection` (loan payments today).
  - `monthlyChart()`: last 12 months grouped by `DATE_FORMAT(transaction_date, '%Y-%m')` (MySQL syntax).
  - `recentTransactions(8)`: latest active non-hidden transactions.
- **Reports (`ReportService`)**:
  - Periods: `daily`, `weekly`, `monthly`, `custom` (`from`/`to`), optional `area_id`; excludes hidden customers and inactive transactions.
  - Exports: DomPDF (`reports.pdf`) and Excel (`ReportExport`).
- **Reminders (`ReminderController` & `PaymentReminderNotification`)**:
  - `send()`: if `$reminder->customer->email` exists, sends `PaymentReminderNotification` via `mail` channel with outstanding balance; marks status `sent`.
- **Global Helpers (`app/Helpers/helpers.php`) & `AppServiceProvider` View Composer**:
  - `app_setting($key, $default)` (memoized via `once()`; View Composer also shares `$appSetting` to all views).
  - `currency_symbol()` (`INR`=`₹`, `USD`=`$`, `EUR`=`€`, `GBP`=`£`, `AED`=`د.إ`).
  - `money($amount)` (`currency_symbol() . number_format((float)$amount, 2)`).
  - `party_name($party, $fallback)`: returns `privacy_dummy_name($party)` if `privacy_mode` is on, else `display_name` override if non-empty, else `$party->name`.
  - `per_page(50, [50, 100, 200])`: supports `all` -> `100000`.

---

## 5. Frontend PJAX & UI Layer (`resources/views/layouts/`)

- `layouts/partials/pjax.blade.php` provides SPA-like navigation without full reloads:
  - Intercepts same-origin `<a>` clicks and `<form>` submissions (unless `data-no-pjax`, `target`, `download`, `rel="external"`, or `e.defaultPrevented` is set by inline AJAX scripts).
  - Sends `X-PJAX: true` (deliberately omitting `X-Requested-With` / `Accept: application/json` so Laravel preserves redirect-with-flash/errors flows).
  - Swaps `#app-content`, updates `.page-title` and `document.title`, re-executes scripts inside `#app-page-scripts`, updates sidebar/bottom-nav active states, and runs `App.initPage()`.
  - `App.initPage()` initializes Bootstrap tooltips, `.rating-pop` popovers, and `table[data-sortable]` client-side column sorting.
  - `bindPartyHoverCard()` binds hover/click summary popovers on `.party-avatar-pop` elements using `#partyHoverCard`.
- Responsive navigation: collapsible desktop sidebar (`localStorage.sidebarCollapsed`), mobile drawer, and mobile bottom navigation (`bottom-nav.blade.php`, controlled by `settings.mobile_layout`).

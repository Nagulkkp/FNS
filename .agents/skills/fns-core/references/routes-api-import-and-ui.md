# FNS Routes, RBAC, Exports, PJAX UI, Modals & Deployment

## 1. Middleware & RBAC
- Global Web/API: `SecurityHeaders`, `PjaxHeaders` (`Vary: X-PJAX` on GET), `ResolveActiveSheet`.
- Route aliases: `active` (`EnsureUserIsActive`), `role` (`RoleMiddleware` — `super_admin` bypasses all role checks).
- Gates (`AppServiceProvider`):
  - `Gate::before`: `isAdmin()` (`super_admin` or `admin`) bypasses all Gates.
  - Active `staff`: `manage-customers`, `manage-suppliers`, `manage-ledgers`, `manage-transactions`, `manage-reminders`, `view-reports`.
  - Admin-only: `manage-settings`, `manage-users`, `manage-sheets`.
- Sheet access: `admin`/`super_admin` see all active sheets; `staff` with zero `sheet_user` rows see all active sheets; `staff` with rows see only assigned sheets.

## 2. Complete Web Routes Summary (`FNS/routes/web.php`)
- **Guest**: `login`, `register`, `forgot-password`, `reset-password/{token}`, `password.update` (throttled).
- **Auth + Active**: `logout`, `dashboard`, `dashboard.secondary`, `sheets.switch`, `profile.{edit,update,password}`.
- **Customers (`can:manage-customers`)**: `customers.report`, `customers.report.export`, `.pdf`, `.excel`, `customers.sync-nill.preview`, `customers.sync-nill`, `customers.bulk-hide`, `toggle-hidden`, `toggle-status`, `update-location`, `update-area`, `update-collectability`, `panel`, `inactive-transactions`, plus `resource('customers')`.
- **Suppliers (`can:manage-suppliers`)**: `resource('suppliers')`.
- **Ledgers (`can:manage-ledgers`)**: `ledgers.{index,create,store,show,destroy}`.
- **Transactions (`can:manage-transactions`)**: `transactions.toggle-active`, plus `resource('transactions')->except('show')`.
- **Daily Collection & Loans (`can:manage-transactions`)**: `collections.{index,quick-customers,quick-collect,sync-loans,collect,today-entries,update-entry,delete-entry}`, `loans.{create,store,show,edit,update,destroy,complete,inactivate,reactivate}`.
- **Reminders (`can:manage-reminders`)**: `reminders.{index,create,store,send,destroy}`.
- **Reports (`can:view-reports`)**: `reports.{index,pdf,excel,today-collections,today-collections.pdf,today-collections.excel}`.
- **Admin (`role:admin`)**: `settings.{edit,update}`, `resource('users')->except('show')`, `import.{index,store,export,clear,verify,destroy}`, `sheets.{index,store,update,destroy}`, `resource('areas')->except('show')`, `areas.reorder`.

## 3. Complete API Routes (`FNS/routes/api.php`)
- Public: `POST /api/login` (`throttle:15,1`).
- Protected (`auth:sanctum`, `active`, sheet via `X-Sheet-Id` or `?sheet_id=`):
  - `GET /api/me`, `POST /api/logout`
  - `apiResource`: `customers`, `suppliers`, `ledgers` (`index,store,show,destroy`), `transactions`
  - `GET /api/reports`

## 4. Exports (`FNS/app/Exports/`)
- `BackupExport`: multi-sheet `.xlsx` (`customers`, `transactions`, `ledgers`, `reminders`).
- `CustomerProfitExport`: 23-col `.xlsx`, clickable Google Maps hyperlink col `F`.
- `ReportExport`: `.xlsx` separating `Customer Given` vs `Supplier Return`, appends `Discount (Non-Loan)` and `Referral Bonus`, clickable hyperlink col `J`.
- `RouteReportExport`: `.xlsx` (`customer` `A:K`, `collection` `A:L`), autofilter, frozen row `A2`, phone `TYPE_STRING` col `D`, clickable hyperlink col `G`.
- PDFs via DomPDF (`isRemoteEnabled=false`, chunked 25 rows/page with `page-break` to avoid OOM).

## 5. PJAX, Modals & Responsive Shell
- `layouts/app.blade.php` returns partial fragment when `X-PJAX: true` (`page-title`, `#app-content`, `#app-page-scripts`).
- `layouts/partials/pjax.blade.php` maintains 40-entry `fns:navStack` & per-URL `fns:pageState:*` scroll/highlight state; adds `return_to` & `from=collections`. Always put `data-no-pjax` on uploads, downloads, and sheet switches.
- Global modals: `quick-collect-modal`, `pin-location-modal`, `change-area-modal`, `change-collectability-modal`, `sheet-modal`.
- Mobile (`< 1024px`): bottom-nav (Home, Customers, center FAB, Route Map, Menu), topbar shows Menu only on dashboard and Back on inner pages, bottom-sheet modals, 44px tap targets, 16px inputs.

## 6. Deployment (`render.yaml`, `Dockerfile`, `docker/entrypoint.sh`)
- Render Docker web service `fns` (Singapore, free plan, `/up` healthcheck).
- Stage 1: Node 22 Vite build. Stage 2: `php:8.4-apache` (`pdo_pgsql`, `pdo_mysql`, `pdo_sqlite`, OPcache+JIT, `MaxRequestWorkers 15`, `memory_limit=256M`, `upload_max_filesize=32M`).
- `entrypoint.sh`: binds `$PORT`, ensures 32-byte `APP_KEY`, runs `storage:link`, `config:cache`, `route:cache`, `migrate --force`, `apache2-foreground`.
- Env: `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, `DB_PERSISTENT=true`, `SESSION_DRIVER=cookie`, `CACHE_STORE=file`, `QUEUE_CONNECTION=database`, `LOG_CHANNEL=stderr`.

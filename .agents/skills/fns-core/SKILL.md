---
name: fns-core
description: >-
  Master combined architectural, domain, page-linking, workflow, and operational
  skill for the MFNS / FNS Laravel 13 micro-lending & khatabook application
  (Web + Mobile PWA + Sanctum API). Use whenever planning, reviewing, debugging,
  testing, optimizing, or building V2 features in FNS so no existing accounting
  invariant, sheet isolation, loan/incentive logic, GPS route, RBAC rule, or UI
  behavior is broken.
---

# FNS (`c:\xampp\htdocs\MFNS\FNS`) — Master Combined Skill

## 1. Application Scope & Purpose
**FNS** (formerly `khatabook-clone`) is a **micro-lending, daily/weekly/monthly collection, and party-ledger management platform** built for Web (desktop) and Mobile (responsive PWA with bottom navigation, card layouts, and live GPS tracking).

- **Stack**: Laravel 13 (`^13.8`), PHP `>= 8.4.1`, MySQL local (`fns_db`), Neon Postgres live (`pgsql` via Render Docker), Sanctum API (`^4.0`), DomPDF (`^3.1`), Maatwebsite Excel (`^3.1`), Smalot PdfParser (`^2.12`).
- **Frontend**: Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Alpine.js 3.14.8, Chart.js 4.4.3 (lazy), Leaflet 1.9.4 + OSM/Google/Esri + OSRM routing, inline Blade CSS & PJAX SPA navigation (`layouts/partials/pjax.blade.php`), custom Lucide SVG component.
- **Deployment**: GitHub `main` → Render (`render.yaml`, Docker `./FNS/Dockerfile`, Singapore, free plan, `/up` healthcheck) → Neon Postgres (`production`, snapshot `v1-stable-backup`).
- **Versioning**: `v1` branch & `v1.0.0` tag hold V1; active V2 development happens on `v2` branch. **CRITICAL V2 RULE**: V1 rollback MUST keep accessing the exact same Live DB — all V2 database migrations MUST be **additive & backward-compatible** (no drop/rename/breaking type changes on existing columns).

## 2. Full Application Page-Linking Architecture

```mermaid
flowchart LR
    Auth["Auth (Login/Register/Reset)"] --> Sheet["SheetContext (Active Sheet)"]
    Sheet --> Dash["Dashboard (/dashboard)"]
    Dash --> Coll["Daily Collection (/collections)"]
    Dash --> Cust["Customers (/customers)"]
    Dash --> Supp["Suppliers (/suppliers)"]
    Dash --> Txn["Transactions (/transactions)"]
    Dash --> Route["Route Map & GPS (/reports/today-collections)"]
    Dash --> Rep["Reports (/reports)"]
    Dash --> Rem["Reminders (/reminders)"]
    Cust --> CustShow["Customer Profile (/customers/{id})"]
    Cust --> CustRep["Customer Report (/customers/report)"]
    CustShow --> Loan["Loans (/loans/{id})"]
    CustShow --> Ledger["Ledgers (/ledgers/{id})"]
    Supp --> SuppShow["Supplier Profile (/suppliers/{id})"]
    Coll --> Loan
    Coll --> Route
    Route --> Pin["Pin Location Modal (GPS)"]
    Areas["Areas Master (/areas)"] --> Coll
    Areas --> Route
    Areas --> Cust
    Import["Import / Export (/import)"] --> Cust
    Import --> Txn
    Import --> Areas
    Users["Users & RBAC (/users)"] --> Sheet
    Settings["Settings & Theme (/settings)"] --> Dash
```

## 3. Non-Negotiable Core Invariants
1. **Transaction Sign Convention**:
   - `credit`: Money **given** / loan disbursed (or **Supplier Return** on supplier ledgers). Increases `total_amount`, `balance_amount`, `current_balance`.
   - `debit` / `payment`: Collection / reduction. Increases `paid_amount`, decreases `balance_amount`, `current_balance`.
   - Khatabook PDF mapping: PDF `Debit(-)` → `credit`; PDF `Credit(+)` → `payment`.
2. **Balance Formulas**:
   - Ledger: `total_amount = SUM(active credits)`, `paid_amount = SUM(active debits + active payments)`, `balance_amount = credits - debits - payments`.
   - Customer: `current_balance = opening_balance + SUM(balance_amount of ledgers where status != 'inactive')`.
   - Positive `current_balance` = **"You'll Get"** (`> 0`); Negative = **"You'll Give"** (`< 0`).
3. **Atomic Recalculation & Cache Bump**:
   - All transaction mutations (`TransactionService::record`, `update`, `setActive`, `delete`) MUST execute inside `DB::transaction()` and call `LedgerService::recalculate()` → `recalculateParty()`.
   - Model `saved`/`deleted` events call `AppCache::bump()` (transaction-aware: rolls back on `TransactionRolledBack`).
4. **Loan-as-Ledger & Non-Loan Incentives**:
   - Loan = `Ledger` row with `is_loan = true`. Auto-status (if `status !== 'inactive'`): `balance_amount <= 0.009 ? 'completed' : 'active'`.
   - `discount_amount` and `referral_bonus` live on `ledgers`, **NEVER** enter `total_amount`/`balance_amount`, and always deduct from `netProfitSql()`.
   - `referral_customer_id` required when `referral_bonus > 0` and cannot equal borrower.
   - Installments: `weekly` = 10 (`period_days` default 70), `daily` = `period_days` (default 100), `monthly` = capped at 6 (default 180).
5. **Multi-Sheet Isolation (`BelongsToSheet`)**:
   - Scoped: `areas`, `customers`, `suppliers`, `ledgers`, `transactions`, `reminders`, `pdf_imports`.
   - Global: `settings`, `users`, `sheets`, `sheet_user`.
   - Unique codes scoped per `sheet_id`. Always generate via `SheetContext::nextCode()`.
6. **Soft Exclusion, Visibility & Privacy**:
   - `transactions.is_active = false`: excluded from balances, dashboard, reports, ratings.
   - `customers.is_hidden = true`: excluded via `Customer::visible()` / `Transaction::excludeHidden()`.
   - `customers.has_missing_amount = true` ("nill"): excluded from default Daily Collection & dashboard target unless searched or `missing` filter active.
   - `party_name($party)` checks `privacy_mode` FIRST, then `display_name`, then raw `$party->name`.
7. **GPS Tracking Rules**:
   - `TransactionService::record()` auto-fills `customers.latitude/longitude` ONCE when missing; never overwrites saved permanent coordinates automatically.
   - Explicit edits use `pin-location-modal` → `PATCH /customers/{id}/location`.
8. **3-Role RBAC & Active Status**:
   - First registered user becomes `admin`; subsequent public signups become `staff`.
   - Roles: `super_admin` (bypasses all role middleware & guards), `admin` (bypasses all Gates), `staff` (active staff get operational Gates; sheet access restricted ONLY when `sheet_user` rows exist).
   - `EnsureUserIsActive` enforces `status === 'active'` on Web, API, and Gates.

## 4. Complete Index of Module Skills & Workflows

Load the specific module skill when working on a single page/module:

| Module | Skill (`SKILL.md`) | Workflow (`.agents/workflows/`) |
|---|---|---|
| **Master End-to-End** | `fns-core` (this file) | [fns-master-workflow.md](../../workflows/fns-master-workflow.md) |
| **Dashboard** | [fns-dashboard](../fns-dashboard/SKILL.md) | [fns-dashboard.md](../../workflows/fns-dashboard.md) |
| **Customers & Report** | [fns-customers](../fns-customers/SKILL.md) | [fns-customers.md](../../workflows/fns-customers.md) |
| **Suppliers** | [fns-suppliers](../fns-suppliers/SKILL.md) | [fns-suppliers.md](../../workflows/fns-suppliers.md) |
| **Ledgers & Loans** | [fns-ledgers-loans](../fns-ledgers-loans/SKILL.md) | [fns-ledgers-loans.md](../../workflows/fns-ledgers-loans.md) |
| **Daily Collection** | [fns-collections](../fns-collections/SKILL.md) | [fns-collections.md](../../workflows/fns-collections.md) |
| **Transactions** | [fns-transactions](../fns-transactions/SKILL.md) | [fns-transactions.md](../../workflows/fns-transactions.md) |
| **Route Map & GPS** | [fns-route-map](../fns-route-map/SKILL.md) | [fns-route-map.md](../../workflows/fns-route-map.md) |
| **General Reports** | [fns-reports](../fns-reports/SKILL.md) | [fns-reports.md](../../workflows/fns-reports.md) |
| **Reminders** | [fns-reminders](../fns-reminders/SKILL.md) | [fns-reminders.md](../../workflows/fns-reminders.md) |
| **Multi-Sheet Scoping** | [fns-sheets](../fns-sheets/SKILL.md) | [fns-sheets.md](../../workflows/fns-sheets.md) |
| **Areas Master** | [fns-areas](../fns-areas/SKILL.md) | [fns-areas.md](../../workflows/fns-areas.md) |
| **Import / Export / Clear** | [fns-import-export](../fns-import-export/SKILL.md) | [fns-import-export.md](../../workflows/fns-import-export.md) |
| **Users, Profile & Auth** | [fns-users-auth](../fns-users-auth/SKILL.md) | [fns-users-auth.md](../../workflows/fns-users-auth.md) |
| **Settings & Theme** | [fns-settings](../fns-settings/SKILL.md) | [fns-settings.md](../../workflows/fns-settings.md) |
| **Shared UI Shell, PJAX & API** | [fns-ui-shell](../fns-ui-shell/SKILL.md) | [fns-ui-shell.md](../../workflows/fns-ui-shell.md) |
| **Git, `v2 → main` Merge & Render Deploy** | [fns-deploy](../fns-deploy/SKILL.md) | — |

## 5. Deep-Dive Reference Docs
- **Database Schema (all 33 migrations), Models & Support:** [references/database-and-models.md](./references/database-and-models.md)
- **Accounting Engine, Loans, Incentives, Ratings, Collectability & GPS:** [references/accounting-loans-and-ratings.md](./references/accounting-loans-and-ratings.md)
- **All Web/API Routes, RBAC, Exports, PJAX, Modals & Deployment:** [references/routes-api-import-and-ui.md](./references/routes-api-import-and-ui.md)
- **Verified Bugs, Discrepancies & Optimization Notes:** [references/known-issues-and-gotchas.md](./references/known-issues-and-gotchas.md)

## 6. Runtime, Testing & V2 Verification Checklist
- **Local PHP 8.4 Binary**: `C:\Users\nagulprem\.config\herd\bin\php84\php.exe` (XAMPP's `C:\xampp\php\php.exe` is 8.2.12 and fails Composer's `>= 8.4.1` platform check).
- **Local DB**: MySQL `127.0.0.1:3306`, active DB **`fns_db`** (18 tables; `khatabook_clone` kept as backup copy; backup dump at `FNS/storage/khatabook_clone_v1_backup.sql`).
- **PHPUnit**: Uses in-memory SQLite (`phpunit.xml`). **16 Feature tests + 2 Unit tests** (including `MultiSheetTest`, `LoanDiscountAndReferralTest`, `CustomerCollectabilityTest`, `LocationAndRouteReportTest`, `OptimizationAndSecurityTest`, `RoleAccessTest`, `ApiTest`, `DailyCollectionTest`, `ReportTest`, `TransactionTest`, etc.).
- **After every V2 change, verify**:
  1. PHPUnit test suite passes cleanly.
  2. Migrations are strictly backward-compatible with V1 on Live Neon Postgres.
  3. Balances invariant across create/edit/toggle-active/delete & loan completion/reactivation.
  4. Customer Given vs Supplier Return stays separated across Transactions, Reports, PDF, Excel, Dashboard.
  5. Sheet isolation (`BelongsToSheet` + `AppCache` + `SheetContext::nextCode()`) holds for every new query.
  6. Both **Web (desktop)** and **Mobile (`< 768px` / `< 1024px`)** views render cleanly without overflow or lost actions.
  7. PJAX navigation (`X-PJAX: true`), `data-no-pjax` forms, back/scroll state, and AJAX JSON endpoints remain intact.

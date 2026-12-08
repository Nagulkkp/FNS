---
name: khatabook-core
description: >-
  Complete architectural, business-logic, and operational reference for the MFNS
  khatabook-clone Laravel application. Use whenever reviewing, optimizing,
  refactoring, debugging, testing, or adding features to khatabook-clone so no
  existing accounting invariants, loan workflows, ratings, imports, RBAC, or UI
  behaviors are broken.
---

# Khatabook Clone (`khatabook-clone`) Core Logic & Architecture

This skill captures the full domain model, accounting invariants, service contracts, routes, UI mechanics, and known optimization hotspots of `c:\xampp\htdocs\MFNS\khatabook-clone` (Laravel 13, PHP 8.4+, MySQL `khatabook_clone`).

## Non-Negotiable Core Invariants

Before modifying or optimizing any code, preserve these rules across Web, API, Imports, and Console Commands:

1. **Transaction Sign Convention**
   - `credit`: Money **given** to a party / loan **disbursed**. Increases ledger `total_amount` and `balance_amount`, and increases party `current_balance`.
   - `debit`: Debit adjustment / reduction. Increases ledger `paid_amount`, decreases `balance_amount` and `current_balance`.
   - `payment`: Collection / payment received. Increases ledger `paid_amount`, decreases `balance_amount` and `current_balance`.
   - Note the Khatabook PDF mapping in `KhatabookPdfImporter`: PDF `Debit(-)` (you gave) maps to `credit`; PDF `Credit(+)` (you received) maps to `payment`.
2. **Balance Formulas**
   - Ledger: `total_amount = SUM(active credits)`, `paid_amount = SUM(active debits + active payments)`, `balance_amount = credits - debits - payments`.
   - Party (`Customer` / `Supplier`): `current_balance = opening_balance + SUM(balance_amount of ledgers where status != 'inactive')`.
   - Positive `current_balance` = **"You'll Get"** (`> 0`); Negative `current_balance` = **"You'll Give"** (`< 0`).
3. **Atomic Recalculation**
   - All transaction writes (`TransactionService::record`, `update`, `setActive`, `delete`) MUST run inside `DB::transaction()` and call `LedgerService::recalculate()` -> `LedgerService::recalculateParty()`.
4. **Loan-as-Ledger Model (`is_loan = true`)**
   - A loan is a `Ledger` row with `is_loan = true`, holding one `credit` disbursal and zero or more `payment`/`debit` collections.
   - Auto-status in `LedgerService::recalculate()`: if `is_loan && status !== 'inactive'`, `status = balance_amount <= 0.009 ? 'completed' : 'active'`.
   - Manually `inactive` loans are excluded from party `current_balance` and ratings.
5. **Soft Exclusion & Visibility Flags**
   - `transactions.is_active = false`: kept in history/inactive views, excluded from all balance calculations, dashboard stats, reports, and ratings.
   - `customers.is_hidden = true`: hidden from default lists, dashboard stats (`Customer::visible()`, `Transaction::excludeHidden()`), and reports.
   - `customers.has_missing_amount = true` ("nill"): excluded from the default Daily Collection grid unless the `missing` pseudo-status filter or name/mobile/txn search is active.
   - `settings.privacy_mode = true` & `settings.display_name`: mask party names in UI/exports via `party_name($party)` (`app/Helpers/helpers.php`).
6. **Authorization Boundaries**
   - First registered user becomes `admin`; subsequent public registrations become `staff`.
   - `User::isActive()` (`status === 'active'`) is enforced on Web login, API login, and all Staff Gates.
   - `admin` bypasses all Gates (`Gate::before`); `role:admin` guards Users, Areas, Import/Export/Clear, and Settings.

## Deep-Dive References

Load only the reference file(s) relevant to the task at hand:

- **Database Schema, Migrations, Models & Scopes:**
  [references/database-and-models.md](./references/database-and-models.md)
- **Accounting Engine, Loans, Daily Collection & Credit Ratings:**
  [references/accounting-loans-and-ratings.md](./references/accounting-loans-and-ratings.md)
- **Web/API Routes, RBAC, PDF Import/Export, Settings, Reminders & PJAX UI:**
  [references/routes-api-import-and-ui.md](./references/routes-api-import-and-ui.md)
- **Code Review Findings & Optimization Opportunities:**
  [references/optimization-opportunities.md](./references/optimization-opportunities.md)

## Runtime, Database & Test Environment Notes

- **PHP Version Requirement:** `composer.json` / `vendor/composer/platform_check.php` requires **PHP `>= 8.4.1`**. XAMPP's `C:\xampp\php\php.exe` (8.2.12) will fail platform check.
- **Available PHP 8.4 Binary:** `C:\Users\nagulprem\.config\herd\bin\php84\php.exe` (PHP 8.4.16). Note that its adjacent `php.ini` references uninstalled Herd paths (`C:\Program Files\Herd\...`); pass `-c <clean_php.ini>` when running CLI commands, PHPUnit (`vendor\phpunit\phpunit\phpunit`), or `php -S` from `khatabook-clone\public` using `..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php`.
- **Database:** MySQL on `127.0.0.1:3306`, database `khatabook_clone`. PHPUnit uses in-memory SQLite configured in `phpunit.xml` so running tests does not touch MySQL data.
- **Frontend Assets:** Uses CDN Bootstrap 5.3.3, Bootstrap Icons 1.11.3, and Chart.js + inline Blade styles/PJAX (`resources/views/layouts/partials/pjax.blade.php`). No Vite build step is required in the current setup.
- **Validation Checklist After Changes:**
  1. Run PHPUnit (`vendor/phpunit/phpunit/phpunit`) and verify all tests pass.
  2. Verify ledger/customer balances remain invariant across create/edit/toggle-active/delete and loan completion/reactivation.
  3. Verify PJAX navigation (`X-PJAX: true`) and JSON AJAX endpoints (e.g. `collections.index`, `collections.collect`, `customers.index`) still return expected HTML/JSON shapes.

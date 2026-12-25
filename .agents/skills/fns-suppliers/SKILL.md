---
name: fns-suppliers
description: >-
  Complete reference for the FNS Suppliers module (`SupplierController`,
  `SupplierRequest`, `Supplier` model, all `suppliers/*` views, inline entry
  form, balance sign convention discrepancy, and web vs mobile behavior).
---

# FNS — Suppliers Module Skill

## Scope & Purpose
Tracks suppliers/creditors/payees (distinct from borrowing customers). Supports CRUD, opening/live balances, inline ledger entry posting, active/inactive transaction filtering, and separation of Supplier Return from Customer Given in Transactions, Reports, and Dashboard.

## Files
- Controller: `FNS/app/Http/Controllers/SupplierController.php`
- Request: `FNS/app/Http/Requests/SupplierRequest.php`
- Model: `FNS/app/Models/Supplier.php`
- Service: `FNS/app/Services/CustomerToSupplierService.php` (CLI: `fns:customer-to-supplier`)
- Views (`FNS/resources/views/suppliers/`):
  - `index.blade.php`, `show.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`

## Routes & Access (`auth`, `active`, `can:manage-suppliers`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/suppliers` | `suppliers.index` | Search, status, sort, pagination |
| GET/POST | `/suppliers/create`, `/suppliers` | `suppliers.create`, `suppliers.store` | Generates `SUPP-00001` via `SheetContext::nextCode()` + primary ledger |
| GET | `/suppliers/{supplier}` | `suppliers.show` | Profile, inline Add Entry form, paginated ledger history |
| GET/PUT | `/suppliers/{supplier}/edit`, `/suppliers/{supplier}` | `suppliers.edit`, `suppliers.update` | Adjusts `current_balance += newOpening - oldOpening` |
| DELETE | `/suppliers/{supplier}` | `suppliers.destroy` | Deletes supplier & cascades ledgers/txns |

API mirror: `apiResource('suppliers')` (`auth:sanctum`, `active`, `can:manage-suppliers`).

## Database Columns (`suppliers`, sheet-scoped)
`sheet_id`, `supplier_code` (unique per sheet), `name`, `phone` (**NOT NULL — required**, unlike Customer), `email`, `address`, `opening_balance`, `current_balance`, `status` (`active|inactive`), `created_by`.

## Core Behavior & Cross-Page Linking
- **Index**: Filters `search`, `status`, `sort`, preset pills (`All`, `Active`, `Inactive`), `per_page()`. `<x-money-summary>` displays `youllGiveTotal` (`ABS(balance < 0)`), `youllGetTotal` (`balance > 0`), net.
- **Show**:
  - Left card: contact details, opening balance, `$supplier->calculatedBalance()`, `You Gave / Paid Back ₹` (`transactions.create?type=credit&supplier_id=`), `You Got / Received ₹` (`transactions.create?type=payment&supplier_id=`), Edit Profile.
  - Right column: inline **Add Entry** form (`@can('manage-transactions')` → `POST transactions.store` with `ledger_type=supplier`, `supplier_id`, `redirect_to`).
  - Ledger history: `show_inactive` toggle with count, `transactions._row-actions`, server-side pagination `per_page(15, [15, 50, 100])`.
- **Supplier Return tracking**: `credit` transactions on `ledger_type = 'supplier'` are shown separately as **Supplier Return** (`#6d28d9`) across Transactions, Reports, PDF, Excel, and Dashboard.
- **PDF Import routing**: `KhatabookPdfImporter` checks existing suppliers in active sheet by normalized name and routes matching rows to the supplier's primary ledger instead of creating a customer.
- **No GPS / Area / Ratings / Bulk Hide / AJAX** on Suppliers.

## Web vs Mobile Behavior
- `suppliers/index`: `< md` cards linking to `suppliers.show`; `>= md` fixed table.
- `suppliers/show`: respects `$appSetting->mobile_layout === 'app'` (`d-lg-none` cards vs `d-none d-lg-block` table).

## Known Gotchas
1. **Helper text contradiction**: `suppliers/_form.blade.php` line 20 reads `"Positive = you owe the supplier."`, whereas `SupplierController`, `suppliers/index`, `suppliers/show`, and `DashboardService` all treat `current_balance > 0` as **"You'll Get"** and `< 0` as **"You'll Give"**.
2. **`calculatedBalance()` difference**: `Supplier::calculatedBalance()` does **not** filter `ledgers.status != 'inactive'` (unlike `Customer::calculatedBalance()`).
3. **`CustomerToSupplierService` code gen**: Uses `Supplier::count() + 1` loop instead of `SheetContext::nextCode()`.
4. **Always included in totals**: Suppliers have no `is_hidden` column, so all suppliers are included in Dashboard & Report balance overviews.

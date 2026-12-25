---
name: fns-sheets
description: >-
  Complete reference for the FNS Multi-Sheet Scoping module (`SheetController`,
  `SheetContext`, `BelongsToSheet`, `Sheet` model, `sheets/index.blade.php`,
  `sheet-modal.blade.php`), covering isolated books/ledgers, 3-role access
  rules, per-sheet code generation, switching, and API `X-Sheet-Id`.
---

# FNS — Multi-Sheet Scoping Skill

## Scope & Purpose
Provides complete multi-book / multi-sheet data isolation inside a single FNS installation. Every operational record (`areas`, `customers`, `suppliers`, `ledgers`, `transactions`, `reminders`, `pdf_imports`) belongs to a `sheet_id`, while `settings`, `users`, and `sheets` are global.

## Files
- Controller: `FNS/app/Http/Controllers/SheetController.php`
- Support: `FNS/app/Support/SheetContext.php`
- Trait: `FNS/app/Models/Concerns/BelongsToSheet.php`
- Model: `FNS/app/Models/Sheet.php`
- Middleware: `FNS/app/Http/Middleware/ResolveActiveSheet.php`
- Views: `FNS/resources/views/sheets/index.blade.php`, `FNS/resources/views/layouts/partials/sheet-modal.blade.php`

## Routes & Access
| Method | URI | Name | Middleware | Notes |
|---|---|---|---|---|
| POST | `/sheets/{sheet}/switch` | `sheets.switch` | `auth`, `active` | Aborts 403 if staff not assigned, 404 if not `active` |
| GET | `/sheets` | `sheets.index` | `auth`, `active`, `role:admin` | Card grid with cross-sheet counts |
| POST | `/sheets` | `sheets.store` | `auth`, `active`, `role:admin` | Creates sheet (optional `switch_after`) |
| PUT | `/sheets/{sheet}` | `sheets.update` | `auth`, `active`, `role:admin` | Rename, code, archive/activate |
| DELETE | `/sheets/{sheet}` | `sheets.destroy` | `auth`, `active`, `role:admin` | Protected for default / last active sheet |

## Database Schema
- `sheets`: `id`, `name`, `code`, `description`, `is_default` (bool), `status` (`active|archived`), `created_by`.
- `sheet_user`: `sheet_id`, `user_id` UNIQUE (`sheet_id`, `user_id`).
- Unique codes (`areas.code`, `customers.customer_code`, `suppliers.supplier_code`, `ledgers.ledger_no`, `transactions.transaction_no`) are scoped **per `sheet_id`**.

## Resolution, Access & Code Generation Rules
1. **Resolution (`SheetContext::active()`)**:
   - Forced ID (CLI/tests) → container binding → API (`X-Sheet-Id` header or `?sheet_id=` query) / Web (`session('active_sheet_id')`) → validated against `accessibleFor($user)` → fallback `is_default` → first accessible → `ensureDefaultSheet()` (`'FNS'`).
2. **Access Rules (`accessibleFor`)**:
   - `super_admin` / `admin` / CLI: ALL active sheets.
   - `staff` with **zero** `sheet_user` rows: ALL active sheets.
   - `staff` WITH `sheet_user` rows: **only assigned** active sheets.
3. **Global Scope (`BelongsToSheet`)**:
   - Automatically adds `WHERE {table}.sheet_id = SheetContext::activeId()` and populates `sheet_id` on `creating`.
   - Escape hatches: `allSheets()` / `forSheet($id)` / `withoutGlobalScope('sheet')`.
4. **Per-Sheet Codes (`SheetContext::nextCode()`)**:
   - Queries `withoutGlobalScopes()->where('sheet_id', $sheetId)->max($column)`, increments trailing digits, loops until unique.
5. **Cache Isolation**:
   - `AppCache` prefixes every key with `fns:v{version}:s{sheetId}:`.
   - `Area` caches under `areas_ordered:s{sheetId}`.
   - `Sheet::saved/deleted` resets `SheetContext(true, false)` and bumps `AppCache`.

## UI Controls (`sheets/index` & `sheet-modal`)
- All switch/create/update/delete forms carry **`data-no-pjax`** for full reload (ensures caches, sidebar, and page state reset cleanly to the new sheet).
- `#sheetSwitcherModal` (mobile topbar pill) + `#createSheetModal` (admin-only).
- Sidebar dropdown (desktop) shows accessible sheets + admin Create/Manage links.
- Guards: default sheet cannot be archived or deleted; at least 1 active sheet must remain; deleting/archiving the currently active sheet switches session to default first.

## Known Gotchas
1. `SheetController::store()` always redirects to `route('dashboard')` even when submitted from `/sheets`.
2. `staff` with zero `sheet_user` rows sees **all** sheets (important security detail to remember before adding restricted staff!).
3. `ClearDemoData` (`demo:clear`) respects `BelongsToSheet`, so it clears only the default/active sheet.
4. `CustomerController::updateArea` validates `exists:areas,id` without explicit `sheet_id` scoping.

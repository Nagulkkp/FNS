---
name: fns-import-export
description: >-
  Complete reference for the FNS Import, Export & Clear Data module
  (`ImportController`, `KhatabookPdfImporter`, `BackupExport`, all `import/*`
  views), covering Khatabook PDF parsing, auto loan migration, reconciliation
  verify, import rollback, Excel/PDF backups, and destructive clear safeguards.
---

# FNS — Import, Export & Clear Data Skill

## Scope & Purpose
Admin-only data onboarding, reconciliation, backup export, and selective wipe console. Imports Khatabook PDF statements into the active sheet (automatically creating areas, customers, ledgers, transactions, and migrating credits into loans), verifies extracted totals row-by-row, supports atomic rollback per import, exports multi-sheet Excel/PDF backups, and clears selected data safely.

## Files
- Controller: `FNS/app/Http/Controllers/ImportController.php`
- Service: `FNS/app/Services/KhatabookPdfImporter.php`, `LegacyLoanMigrationService.php`
- Model: `FNS/app/Models/PdfImport.php` (uses `BelongsToSheet`)
- Export: `FNS/app/Exports/BackupExport.php`
- CLI: `php artisan import:khatabook {file} {--user=}`
- Views (`FNS/resources/views/import/`): `index.blade.php`, `verify.blade.php`, `backup_pdf.blade.php`

## Routes & Access (`auth`, `active`, `role:admin`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/import` | `import.index` | Upload form, history (last 10 by current user), Export & Clear Data |
| POST | `/import` | `import.store` | `data-no-pjax`, `set_time_limit(300)`, max 20 MB `.pdf` |
| GET | `/import/verify/{pdfImport}` | `import.verify` | Reconciliation against DB (`matched`, `not_found`, `amount_mismatch`, `error`) |
| DELETE | `/import/{pdfImport}` | `import.destroy` | Full rollback of tagged rows + recalc surviving ledgers |
| GET | `/import/export` | `import.export` | `data-no-pjax`; Excel (`BackupExport`) or landscape PDF (`backup_pdf`) |
| DELETE | `/import` | `import.clear` | Requires `confirm === 'DELETE'` |

## Khatabook PDF Parsing Rules (`KhatabookPdfImporter`)
- Uses `Smalot\PdfParser\Parser` with line-stitching for wrapped rows (`DD Mon YYYY  Middle  Debit  Credit`).
- **Sign Mapping**: PDF `Debit(-)` (you gave) → `credit`; PDF `Credit(+)` (you received) → `payment`.
- `NON_AREA_WORDS = ['fns', 'nill']`; missing area code defaults to `'OTHERS'`.
- Matches existing **Suppliers** in active sheet first (by normalized lowercase name) and routes rows to supplier primary ledger instead of creating a customer.
- Bulk inserts areas, customers, primary ledgers, transactions (chunks of 500), tags `pdf_import_id`, clears area cache, calls `LedgerService::recalculateMany()`.
- `ImportController::store()` auto-runs `LegacyLoanMigrationService::migrate()` right after import to convert imported customer credits into loan ledgers.

## Verify, Rollback, Export & Clear Guards
- **`verify()`**: Reconciles Debit/Credit/Net totals with `<x-money-summary>` and client-side filter chips.
- **`destroyImport()`**: Inside `DB::transaction`, deletes tagged `Transaction` & `Customer` rows, recalculates surviving ledgers, deletes empty tagged `Area` rows, clears area cache, removes stored PDF file & `PdfImport` row, bumps `AppCache`.
- **`export()`**: Multi-select `customers`, `transactions`, `ledgers`, `reminders` (excludes `suppliers`, `areas`, `users`). Uses raw names intentionally for backups.
- **`clearData()`**: Targets `areas`, `customers`, `ledgers`, `transactions`, `reminders` (never touches `suppliers`, `settings`, `users`, `sheets`). JS auto-checks dependents when `Customers` or `Ledgers` are checked.

## Known Gotchas
1. **Hardcoded phone**: `KhatabookPdfImporter` still inserts `phone => '0000000000'` for new customers despite `customers.phone` being nullable since `2026_12_20_000001`.
2. **Import history scope**: `ImportController::index()` filters `where('user_id', auth()->id())`, hiding imports uploaded by another admin.
3. **Always `data-no-pjax`** on upload & file download forms.

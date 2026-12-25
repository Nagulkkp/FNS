# Workflow — Import, Export & Clear Data (`fns-import-export`)

## Trigger
Admin imports Khatabook PDF statements, reconciles an import, rolls it back, exports Excel/PDF backups, or clears selected data at `/import`.

## Step-by-Step Flows
1. **Import Khatabook PDF (`POST /import`, `data-no-pjax`)**:
   - Upload `.pdf` (max 20 MB). Creates `PdfImport` tracking row first.
   - `KhatabookPdfImporter` parses `DD Mon YYYY` rows (PDF `Debit(-)` → `credit`, `Credit(+)` → `payment`), routes matching suppliers to Supplier ledgers, creates missing areas (`OTHERS` default) & customers, tags `pdf_import_id`, recalculates ledgers.
   - Automatically triggers `LegacyLoanMigrationService::migrate()` to convert customer credits into loan ledgers.
   - On failure: removes stored file + `PdfImport` row + bumps `AppCache`.
2. **Verify Reconciliation (`GET /import/verify/{pdfImport}`)**:
   - Matches extracted rows against Suppliers → Customers → Transactions (`matched`, `not_found`, `amount_mismatch`, `error`). Compare totals in `<x-money-summary>`.
3. **Rollback Import (`DELETE /import/{pdfImport}`)**:
   - Inside `DB::transaction`, deletes tagged `Transaction` & `Customer` rows, recalculates surviving ledgers, removes empty tagged `Area` rows, clears area cache, deletes PDF & `PdfImport`, bumps `AppCache`.
4. **Backup Export (`GET /import/export`, `data-no-pjax`)**:
   - Choose tables (`customers`, `transactions`, `ledgers`, `reminders`) and format (`.xlsx` multi-sheet or landscape PDF).
5. **Clear Data (`DELETE /import`)**:
   - Check targets (`areas`, `customers`, `ledgers`, `transactions`, `reminders`; never touches `suppliers`, `settings`, `users`, `sheets`), type `DELETE` verbatim to confirm.

## V2 Change Verification Checklist
- Keep `data-no-pjax` on upload and export forms.
- Preserve PDF `Debit(-)` → `credit` / `Credit(+)` → `payment` sign mapping.
- Preserve atomic rollback & `LegacyLoanMigrationService` balance-delta check.

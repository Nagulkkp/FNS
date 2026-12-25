---
name: fns-collections
description: >-
  Complete reference for the FNS Daily Collection & Route Collection page
  (`DailyCollectionController`, `collections/index.blade.php`,
  `collections/_tbody.blade.php`, global `quick-collect-modal`), including
  area-grouped ordering, inline collect & today-entries edit/delete popover,
  live GPS capture, collapse/scroll persistence, sync-loans, and mobile cards.
---

# FNS — Daily Collection & Route Collection Skill

## Scope & Purpose
High-speed daily field-collection console. Groups loans by **Area Master route order** (`sort_order`, `code`), lets collectors enter/edit/delete today's collections inline without page reloads, captures live GPS coordinates per collection, syncs legacy/imported loans, and transforms into native stacked cards on mobile.

## Files
- Controller: `FNS/app/Http/Controllers/DailyCollectionController.php`
- Views:
  - `FNS/resources/views/collections/index.blade.php`
  - `FNS/resources/views/collections/_tbody.blade.php`
  - Global modal: `FNS/resources/views/layouts/partials/quick-collect-modal.blade.php`
  - Linked inline popups: `change-area-modal.blade.php`, `change-collectability-modal.blade.php`

## Routes & Access (`auth`, `active`, `can:manage-transactions`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/collections` | `collections.index` | HTML or AJAX JSON (`tbody`, `grandTotals`, `summary`, `totalCount`) |
| GET | `/collections/quick-customers` | `collections.quick-customers` | JSON top 60 active visible customers |
| POST | `/collections/quick-collect` | `collections.quick-collect` | JSON global quick collect (`payment` or `credit`) + WhatsApp receipt URL |
| POST | `/collections/sync-loans` | `collections.sync-loans` | `set_time_limit(300)`, runs `LegacyLoanMigrationService` |
| POST | `/collections/{loan}/collect` | `collections.collect` | Inline payment (JSON or back; `is_loan` required) |
| GET | `/collections/{loan}/today-entries` | `collections.today-entries` | JSON list of today's payments on loan |
| PATCH | `/collections/entries/{transaction}` | `collections.update-entry` | Inline edit amount/date (loan `payment` only) |
| DELETE | `/collections/entries/{transaction}` | `collections.delete-entry` | Inline delete (loan `payment` only; can reopen completed loan) |

Inline `[data-change-area]` and `[data-change-flag]` triggers in `_tbody.blade.php` are guarded by `@can('manage-customers')`.

## Filtering, Ordering & Nill Rule
- **Filters**: `area_ids[]`, `status[]` (default `['active']`; pseudo-status `missing` shows `has_missing_amount = true`; default active without search also includes loans collected today via `orWhereHas`), `collection_type[]`, `rating[]`, `from`/`to` (`start_date`), `due_date`, `txn_no`, `loan_min`/`loan_max`, `remaining_min`/`remaining_max`, `customer`, `mobile`, `collection_date`, `due_today`.
- **Nill Exclusion**: `has_missing_amount = true` customers are excluded by default unless `missing` pseudo-status OR `customer`/`mobile`/`txn_no` search is active.
- **Default Route Order**: Always grouped by area sorted by `(area.sort_order, area.code)` (`No Area` last). Sort options: `route` (default), `recent`, `oldest`, `remaining_desc`, `remaining_asc`, `name_asc`.

## Key UI Mechanics & Persistence
1. **Live GPS Capture (`#gpsTrackBtn`)**: Checks `navigator.permissions.query({name:'geolocation'})` silently; caches `collectorCoords` and sends `collector_lat`/`collector_lng` with inline collects. States: `Enable GPS`, `GPS Ready`, `GPS Blocked`.
2. **Global Entry Date (`#dcGlobalEntryDate`)**: `Today` / `Yesterday` presets, highlights amber when backdated (`.is-backdated`), syncs row date inputs unless `dataset.manualDate === '1'`.
3. **Inline Collect Form**: Active loan rows show amount input (placeholder = suggested installment), `Inst: ₹...` quick-fill pill (`.quick-inst-btn`), per-row date, save button (submits `payment_method='cash'`). Updates row, totals, summary tiles, progress bar, and today badge in place (swaps to `—` if loan auto-completes). Non-active rows show `+ Extra` (`transactions.create`).
4. **Row Color States**: Green left border (`has-today-entry`), Amber (`has-multiple-entries`), Blue (`has-new-loan`, overridden by green when collected today).
5. **Today-Entries Popover (`.coll-entries-pop`)**: Clicking `[data-today-badge]` fetches `today-entries`, supports inline edit/delete; re-inserts `.collect-form` if edit/delete reopens a completed loan.
6. **Shared Floating Action Menu (`#collSharedActionMenu`)**: Add New Loan, Edit Loan Details, Edit Disbursal Txn, Ledger Statement, Transaction History, Collection History (`#collections`), Mark Completed, Mark Inactive/Reactivate, Delete Loan.
7. **Inline Area & Flag Popups**: `[data-change-area]` & `[data-change-flag]` open global modals and update badges in-place (preserving collapse & scroll state).
8. **State Persistence**:
   - Collapsed area groups: `localStorage` key `fns:collCollapsed:s{sheetId}:{today}` (ignored during text search).
   - Scroll & highlighted row: `sessionStorage` key `fns:collState:{path+search}` (restored **after** collapsed areas apply; `.coll-row-highlight`).
9. **Sync Legacy Loans Banner**: Shown when `$pendingLoanMigrationCount > 0` → `POST collections.sync-loans` (`data-no-pjax`).
10. **Global Quick Collect Modal (`#quickCollectModal`)**: Segmented pills (`Collected IN` / `Given OUT`), live customer search, suggested amount, Today/Yesterday, `cash`/`upi`/`bank`, auto-GPS, instant WhatsApp receipt link on success.

## Web vs Mobile Behavior
- **Desktop (`>= md`)**: Compact KPI strip always visible, sticky 2-row `thead` (labels + grand total; JS sets exact second-row `top` offset), sticky first `Customer` column (`.col-sticky`).
- **Mobile (`< md`)**: Summary strip collapses into `#dcSummaryCollapse` (shows Today & Active), `thead` labels hide, grand total + area headers + loan rows become stacked CSS Grid cards (Customer+Actions, Status+Rating, 3 chips Paid/Loan/Remaining, full-width Collect input + date). Container sets `max-height: none; overflow: visible`.

## Known Gotchas
1. **Mixed summary scope**: `todays_collection`, `todays_given`, `todays_cash_given`, `todays_cash_in_hand`, `completed_loans` are global cached values, while `total_given`, `total_collected`, `total_outstanding`, `active_customers`, `active_loans` reflect the filtered loan set.
2. **Hardcoded method**: Inline collect form always sends `payment_method = 'cash'`; use Quick Collect modal or Transactions page for UPI/Bank/Card/Cheque.
3. **Scroll restore order**: Always apply `localStorage` collapsed areas **before** restoring `sessionStorage` scroll position.
4. **Prevent `pagehide` listener leaks** during PJAX reloads when editing `#app-page-scripts`.

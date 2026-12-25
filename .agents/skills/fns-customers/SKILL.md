---
name: fns-customers
description: >-
  Complete reference for the FNS Customers module (`CustomerController`,
  `CustomerRequest`, `CustomerCollectabilityService`, `CustomerRatingService`,
  all `customers/*` views, Customer Report PDF/Excel/CSV, 3-tier trust flags,
  6m+ nill sync, GPS pin-drop, bulk hide, split-view panel, and mobile layout).
---

# FNS — Customers Module Skill

## Scope & Purpose
Manages borrower/customer master records, opening/live balances, permanent GPS coordinates, area assignment, 3-tier collectability/trust flags, credit ratings & recommended limits, hidden/nill flags, referral attribution, inactive transaction history, and the Customer Collectability & Profit Report (CSV/Excel/PDF).

## Files
- Controller: `FNS/app/Http/Controllers/CustomerController.php`
- Request: `FNS/app/Http/Requests/CustomerRequest.php`
- Services: `CustomerCollectabilityService.php`, `CustomerRatingService.php`, `LedgerService.php`
- Export: `FNS/app/Exports/CustomerProfitExport.php`
- Views (`FNS/resources/views/customers/`):
  - `index.blade.php`, `_items.blade.php`, `panel.blade.php`
  - `show.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`
  - `inactive_transactions.blade.php`
  - `report.blade.php`, `_report-table-head.blade.php`, `report-pdf.blade.php`

## Routes & Access (`auth`, `active`, `can:manage-customers`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/customers` | `customers.index` | HTML or AJAX JSON (`list`, `pagination`, header totals) |
| GET/POST | `/customers/create`, `/customers` | `customers.create`, `customers.store` | Creates customer + primary ledger |
| GET | `/customers/{customer}` | `customers.show` | Full profile, loans, referral earned, ledger history |
| GET/PUT | `/customers/{customer}/edit`, `/customers/{customer}` | `customers.edit`, `customers.update` | Preserves `from` / safe `return_to` |
| DELETE | `/customers/{customer}` | `customers.destroy` | Cascades ledgers/txns/reminders |
| GET | `/customers/{customer}/panel` | `customers.panel` | AJAX HTML partial for desktop split-view |
| GET | `/customers/{customer}/inactive-transactions` | `customers.inactive-transactions` | Paginated `is_active = false` entries |
| PATCH | `/customers/{customer}/toggle-hidden` | `customers.toggle-hidden` | Toggles `is_hidden` |
| PATCH | `/customers/bulk-hide` | `customers.bulk-hide` | Bulk toggle `is_hidden` (`ids[]`) |
| PATCH | `/customers/{customer}/toggle-status` | `customers.toggle-status` | Toggles `active`/`inactive` |
| PATCH | `/customers/{customer}/location` | `customers.update-location` | Saves permanent `lat`/`lng`/`landmark` (JSON/back) |
| PATCH | `/customers/{customer}/area` | `customers.update-area` | Updates `area_id` (JSON/back) |
| PATCH | `/customers/{customer}/collectability` | `customers.update-collectability` | Sets `payment_flag` (`reliable`/`partial_chance`/`not_payable`/null=auto) |
| GET | `/customers/report` | `customers.report` | Collectability & Profit report |
| GET | `/customers/report/export` | `customers.report.export` | Streamed CSV (formula-injection escaped) |
| GET | `/customers/report/export/excel` | `customers.report.export.excel` | `CustomerProfitExport` (`.xlsx`, 23 cols) |
| GET | `/customers/report/export/pdf` | `customers.report.export.pdf` | DomPDF landscape A4 (25 rows/page) |
| GET | `/customers/sync-unpaid-nill/preview` | `customers.sync-nill.preview` | Preview 6m+ unpaid candidates (JSON) |
| POST | `/customers/sync-unpaid-nill` | `customers.sync-nill` | Mark 6m+ unpaid as `nill` + `not_payable` |

API mirror: `apiResource('customers')` (`auth:sanctum`, `active`, `can:manage-customers`).

## Database Columns (`customers`, sheet-scoped)
`sheet_id`, `customer_code` (unique per sheet), `name`, `phone` (**nullable** since `2026_12_20_000001`), `email`, `address`, `opening_balance`, `current_balance`, `status` (`active|inactive`), `area_id`, `latitude` (10,8), `longitude` (11,8), `landmark`, `has_missing_amount` (bool), `payment_flag` (`reliable|partial_chance|not_payable|null`), `is_hidden` (bool), `referred_by`, `created_by`, `pdf_import_id`.

## Core Business Logic & Invariants
1. **Balance**: `current_balance = opening_balance + SUM(balance_amount of ledgers where status != 'inactive')`. Positive = "You'll Get", Negative = "You'll Give".
2. **3-Tier Collectability Precedence (`CustomerCollectabilityService`)**:
   - Manual override: `has_missing_amount || payment_flag === 'not_payable'` → `not_payable`; explicit `reliable`/`partial_chance` respected.
   - Auto (`bal > 0.009`):
     1. Effective activity (`COALESCE(last_payment, first_credit, created_at)`) `<= today - 6 months` → `not_payable`.
     2. `net_profit > 0.009` (`Ledger::netProfitSql()`) → `reliable` (`profitable_trusted=true`, badge shows `Extra Collected`).
     3. `daysUnpaid > 30 || hasOverdue || ratingPct < 70 || ratingLabel in ['Average','Poor']` → `partial_chance`.
     4. Else → `reliable`.
3. **Sync Flag ↔ Nill (`resolveFlagAndMissing`)**: `not_payable` ↔ `has_missing_amount = true`; `reliable`/`partial_chance` → `has_missing_amount = false`.
4. **Credit Rating (`CustomerRatingService`)**:
   - Weights: Speed `30%`, On-time `30%`, Completion `20%`, Outstanding `20%` (null weights renormalized).
   - Tiers: `Excellent >= 85 (1.5x)`, `Good >= 70 (1.0x)`, `Average >= 50 (0.75x)`, `Poor < 50 (0.5x)`, `Unrated (1.0x)`. Starter limit `₹5,000`.
   - Excludes `status='inactive'` and `total_amount <= 0` loans. Cached 120s.
5. **Sync 6m+ Unpaid as Nill**: Also available via CLI `php artisan customers:sync-unpaid-nill --months=6 --dry-run`. Appends `" nill"` if `\bnill\b` missing.
6. **Permanent GPS Rule**: Auto-populated once from `collector_lat/lng` on `TransactionService::record()` if customer has no coords yet; explicit pin changes go through `pin-location-modal` → `PATCH /customers/{id}/location`.
7. **Privacy**: Use `party_name($customer)` in UI; `privacy_mode` overrides `display_name`.

## Key UI & AJAX Features
- **Index**: Live debounced search (400ms), Added From/To + Today toggle, Nearest First GPS sort, Alpine filter popover/bottom-sheet, bulk hide bar (`#khataBulkBar`), inline `[data-change-area]`, `[data-change-flag]`, `[data-pin-customer]` triggers, desktop avatar hover card (`#custHoverCard`), `sessionStorage` state (`fns:custState:{path+search}`).
- **Default header eval cache**: `customers:default_collectability_eval` (120s).
- **Split-view panel (`panel.blade.php`)**: Shows running balance, active loan pills, edit/inactivate/delete actions, `You Gave ₹` / `You Got ₹` / `New Loan` footer.
- **Profile (`show.blade.php`)**: Sticky profile card, `<x-rating-stars>`, `<x-customer-actions-bar>`, WhatsApp last-5-txn receipt, Loans summary (with Discount & Referral Earned table), client-side loan filter tabs (defaults to active loan, `LIMIT = 15` Show More/Less).
- **Create/Edit form (`_form.blade.php`)**: Syncs `#paymentFlagSelect` ↔ `#hasMissingAmount`; free Leaflet 1.9.4 + OSM/Google Hybrid/Esri Satellite map picker + Nominatim search + live blue GPS dot.
- **Report (`report.blade.php`)**: Multi-area pill toggles (`area_ids[]`), 8 summary tiles, pinned Grand Total row inside `_report-table-head.blade.php`, `#syncUnpaidNillModal`, Share (Web Share API / WhatsApp / Copy Link), Exports (CSV/Excel/PDF).

## Web vs Mobile Behavior
- `customers/index`: Desktop (`>= lg`) two-panel split view (`.khata-split-view`) with 8-col grid; Mobile (`< lg`) single-col cards with `<x-customer-actions-bar compact />` opening full `customers.show`.
- `customers/show`: Desktop (`>= md`) sortable table; Mobile (`< md`) `.passbook-timeline` cards with `<x-location-cell compact />`.
- `customers/report`: Respects `$appSetting->mobile_layout === 'app'` (`< lg` cards vs `>= lg` 12-col table; `web` always table).

## Known Gotchas
1. **`customers/show.blade.php` desktop table bug**: `all-opening` row renders 7 `<td>` cells instead of 8 (missing `Location` cell).
2. **`CustomerController::updateArea`**: Validates `'exists:areas,id'` without `where('sheet_id', SheetContext::activeId())` (unlike `CustomerRequest`).
3. **API parity**: `CustomerResource` omits `area_id`, `is_hidden`, `has_missing_amount`, `payment_flag`.
4. **Raw name in WhatsApp**: `customer-actions-bar.blade.php` uses raw `$customer->name` for outgoing WhatsApp text (intentional, do not mask outgoing recipient messages unless explicitly asked).
5. **Unconditional responsive classes**: `customers/index` and `customers/show` do not check `mobile_layout`.

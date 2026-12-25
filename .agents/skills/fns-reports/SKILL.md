---
name: fns-reports
description: >-
  Complete reference for the FNS General Reports module (`ReportController`,
  `ReportService`, `ReportExport`, `reports/index.blade.php`, `_day-header`,
  `_row`, `pdf.blade.php`), covering periods, Customer Given vs Supplier Return
  separation, cash-in-hand/incentive tiles, balances overview, and exports.
---

# FNS — General Reports Module Skill

## Scope & Purpose
Produces period-filtered financial summaries, day-grouped transaction statements, cash-out & incentive breakdowns (principal, discount, referral bonus, cash in hand), payment-method/top-area/top-party insights, and downloadable PDF & Excel reports.

## Files
- Controller: `FNS/app/Http/Controllers/ReportController.php`
- Service: `FNS/app/Services/ReportService.php`
- Export: `FNS/app/Exports/ReportExport.php`
- Views (`FNS/resources/views/reports/`):
  - `index.blade.php`, `_day-header.blade.php`, `_row.blade.php`, `pdf.blade.php`
  - *(Route map views documented separately in `fns-route-map`.)*

## Routes & Access (`auth`, `active`, `can:view-reports`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/reports` | `reports.index` | HTML report dashboard & statement |
| GET | `/reports/export/pdf` | `reports.pdf` | A4 portrait DomPDF (`isRemoteEnabled=false`) |
| GET | `/reports/export/excel` | `reports.excel` | `ReportExport` (`.xlsx` with hyperlink col `J`) |

API mirror: `GET /api/reports` (`auth:sanctum`, `active`, checks `view-reports` inside controller).

## Filters, Formulas & Caching (`ReportService`)
- **Periods**: `daily`, `weekly`, `monthly` (default), `custom` (`from`/`to`).
- **Filters**: `area_id`, `incentive_type` (`all`, `discount`, `referral`, `any`), `customer_id`, `sort_dir` (`desc` Recent First / `asc` Oldest First).
- **Caches**: `report:totals:v3:{suffix}` (120s), `report:loancash:v1:{suffix}` (120s), `reports:balances:v2` (120s).
- **Customer Given vs Supplier Return**:
  - `customer_credit_total` (`ledger_type = 'customer'`)
  - `supplier_credit_total` (`ledger_type = 'supplier'`)
  - `credit_total = customer_credit_total + supplier_credit_total`
  - `balance_total = credit_total - debit_total - collection_total`
- **Cash-Out & Incentives** (`incentive_loans` scoped by `start_date`, transactions scoped by `transaction_date`; `customer_id` filter matches `customer_id OR referral_customer_id`):
  - `actual_cash_given_total = actual_principal_total + discount_total + referral_total`
  - `cash_in_hand_total = collection_total - actual_cash_given_total`
- **Balances Overview (`<x-money-summary>`)**: Combines visible Customers + ALL Suppliers with split hints.
- **Insights strip**: Stacked Cash/UPI/Bank-Other/Cust Given/Supp Return bar + Top 3 Areas & Top 3 Parties by `payment` sum.
- **Exports**:
  - `ReportExport`: `Transaction No | Date | Party Type | Party | Type | Method | Amount | Note | Location Type | Collection Location URL`; appends `Discount (Non-Loan)` and `Referral Bonus` rows; col `J` clickable hyperlinks.
  - `pdf.blade.php`: Separates `Customer Given (Loans)`, `Supplier Return`, combined totals, cash-out/incentive summary, optional incentive loans table, clickable GPS URLs.

## Web vs Mobile Behavior
- Unconditional dual layout (`d-md-none` cards vs `d-none d-md-block` sticky table) — does not check `mobile_layout`.
- Desktop has quick preset pills (`Today`, `This Week`, `This Month`, `Last Month`); mobile uses Alpine bottom-sheet filter panel.

## Known Gotchas
1. **Mobile row badge missing**: Mobile cards in `reports/index.blade.php` omit the `Supplier` / `Supp Return` badge on individual rows (shown on desktop `_row.blade.php` and mobile day headers).
2. **Mobile toggle-active missing `redirect_to`**: Mobile form relies on `back()`.
3. **Day-header net math**: `_day-header.blade.php` excludes supplier credits from `$dayNet` without excluding supplier payments/debits.
4. **Date basis difference**: `transactions` filter by `transaction_date`, while `incentive_loans` filter by `start_date`.
5. **API parity**: `Api\ReportController` omits `area_id`, `incentive_type`, `customer_id`, `sort_dir`, `customer_credit_total`, `supplier_credit_total`, and cash-out/incentive totals.

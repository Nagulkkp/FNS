---
name: fns-dashboard
description: >-
  Complete reference for the FNS Dashboard page (`DashboardController`,
  `DashboardService`, `dashboard.blade.php`, `dashboard/_reminders.blade.php`),
  including KPIs, deferred Chart.js & reminders loading, cash-in-hand/incentive
  tiles, due loans, recent transactions, and web vs mobile behavior.
---

# FNS — Dashboard Module Skill

## Scope & Purpose
Primary landing screen after login (`/` redirects to `/dashboard`). Gives owners and staff an instant snapshot of daily collections, net outstanding position, travel distance, cash-in-hand, incentives, due/overdue loans, recent activity, reminders, and a 12-month financial chart — scoped to the active `Sheet` (`BelongsToSheet`).

## Files
- Controller: `FNS/app/Http/Controllers/DashboardController.php`
- Service: `FNS/app/Services/DashboardService.php`
- Views:
  - `FNS/resources/views/dashboard.blade.php`
  - `FNS/resources/views/dashboard/_reminders.blade.php`

## Routes & Access
| Method | URI | Name | Middleware | Action |
|---|---|---|---|---|
| GET | `/` | — | — | Redirect → `dashboard` |
| GET | `/dashboard` | `dashboard` | `auth`, `active` | Initial HTML paint |
| GET | `/dashboard/secondary` | `dashboard.secondary` | `auth`, `active` | Deferred AJAX JSON (`chart`, `reminders_html`) |

No extra role gate: active `super_admin`, `admin`, and `staff` can access (scoped to accessible active sheet).

## Exact Data & Formulas
1. **`DashboardService::stats()`** — cached 120s at `AppCache::remember("dashboard:stats:v2:{$todayDate}", 120, ...)`:
   - `customers` (`Customer::visible()`): `total_customers`, `customer_youll_give` (`< 0`), `customer_youll_get` (`> 0`).
   - `suppliers` (`Supplier::query()` — all suppliers): `total_suppliers`, `supplier_youll_give`, `supplier_youll_get`.
   - Combined: `youll_give`, `youll_get`, `outstanding_balance = youll_get - youll_give`.
   - Transactions (`Transaction::excludeHidden()->active()` joined to `ledgers`): `total_credit`, `customer_total_credit`, `supplier_total_credit`, `total_debit`, `total_collection`.
   - Loans (`Ledger::loans()`): `active_loans`, `completed_loans`, `loan_outstanding`.
   - Daily payments (active `payment` txns on `is_loan=true` for today & yesterday): `todays_collection`, `yesterdays_collection`, `today_visited_customers`.
   - `today_target_customers`: `max(distinct active loan customers with balance > 0.009, not hidden, not has_missing_amount; today_visited_customers)`.
   - `today_cash_given = today_principal_given + today_discount_given + today_referral_bonus` (non-inactive customer loans with `start_date` today, `total_amount > 0`, customer visible).
   - `today_cash_in_hand = todays_collection - today_cash_given`.
   - All-time incentives: `total_discount_given`, `total_referral_bonus`, `discount_loans_count`, `referral_loans_count`.
   - `today_distance_km`: Haversine across today's active `payment` txns ordered by `COALESCE(collected_at, created_at), id` (skips consecutive duplicate `customer_id`).
2. **Deferred Load (`/dashboard/secondary`)**:
   - Triggered after first paint via `requestAnimationFrame` + `setTimeout(30)`.
   - `monthlyChart()`: 12-month bar series (`credit`, `debit`, `collection`), driver-aware SQL (`strftime`/`TO_CHAR`/`DATE_FORMAT`), cached 300s (`dashboard:chart:{Y-m}`). Lazy-loads Chart.js 4.4.3 CDN (`#fns-chartjs-cdn`) and replaces `#chartSkeleton` with `#monthlyChart`.
   - `reminders_html`: renders `dashboard._reminders` (cached 120s at `dashboard:reminders:{today}`), top 5 overdue (`< today`) and top 5 upcoming (`>= today`) pending reminders.
3. **`recentTransactions(8)`**: active, `excludeHidden()`, eager-loaded party + cached `area`.
4. **`dueLoans(6)`**: active loans with `balance_amount > 0.009`, visible non-nill customer, where `nextDueDate <= today || isOverdue()`, sorted overdue-first then earliest `next_due_date`.

## UI Controls & Cross-Page Links
- Header actions: `Daily Collection` → `collections.index`, `New Loan` → `loans.create`, `Add Customer` → `customers.create` (`d-none d-md-inline-flex`).
- 4 Hero KPI tiles: Today's Collection (`collections.index?collection_date={today}`), Net Outstanding (`customers.report`), Active Customers (`customers.index`), Today's Distance (`reports.today-collections`).
- Collection Progress bar (`visited / target`) → `collections.index`.
- 5 Secondary Summary tiles: Total Credit (`transactions.index?type=credit`, Cust/Supp hint), Total Collected (`transactions.index?type=payment`), Loan Outstanding (`collections.index`), Completed Loans (`collections.index?status[]=completed`), Suppliers (`suppliers.index`).
- 4 Cash-in-Hand & Incentive tiles → `reports.index` (`period=daily` or `period=monthly&incentive_type=discount|referral`).
- Due Today & Overdue Loans card: Collect All (`collections.index?due_today=1`), customer (`customers.show`), Collect (`loans.show`), Call (`tel:`), Navigate (Google Maps).
- Recent Transactions card: View All (`transactions.index`), customer links (`customers.show`), labels `Supp Return` vs `Cust Given` vs `ucfirst(type)`, punctuality badge or `Loan`.
- Reminders card: View all (`reminders.index`), customer links (`customers.show`).
- Balances Overview (`<x-money-summary>`): combined Customers + Suppliers You'll Give / You'll Get / Net Position.

## Web vs Mobile Behavior
- `Add Customer` button hides below `md` (`d-none d-md-inline-flex`).
- Topbar shows hamburger Menu **only** on dashboard on mobile (`< 1024px`); inner pages show smart Back.
- Recent transactions hide ledger number and middle metadata on `< sm`, showing compact inline method badge + relative time.
- Hero/summary grids reflow via Bootstrap grid & compact mobile spacing.

## Known Gotchas & Invariants to Preserve
1. **GPS distance mismatch**: `DashboardService::todaysTravelDistanceKm()` reads **permanent** `customers.latitude/longitude`, whereas `TodayCollectionReportService` prefers `transactions.collector_lat/lng` with fallback to customer coordinates.
2. **Recent Transactions supplier link**: Supplier names render as plain text instead of linking to `suppliers.show`.
3. **Cache safety**: All dashboard caches use `AppCache` version prefix; never bypass `AppCache::bump()` on writes.
4. **Hidden/Nill exclusions**: Never include `customers.is_hidden = true` in stats or `has_missing_amount = true` in `today_target_customers` or `dueLoans`.
5. **PJAX**: `/dashboard/secondary` must keep working after PJAX navigation back to `/dashboard` (guarded inside `#app-page-scripts`).

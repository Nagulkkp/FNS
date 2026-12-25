# Workflow — Dashboard (`fns-dashboard`)

## Trigger
User opens `/` or `/dashboard`, or switches active Sheet (redirects to `/dashboard`).

## Step-by-Step Flow
1. **Resolve context**: `ResolveActiveSheet` sets active sheet, applies timezone (`Asia/Kolkata`).
2. **Initial paint (`DashboardController@index`)**:
   - Read `DashboardService::stats()` (cached 120s per sheet & date).
   - Fetch `recentTransactions(8)` (active, non-hidden) and `dueLoans(6)` (overdue first).
   - Render 4 Hero KPIs, Collection Progress bar, 5 Secondary Summary tiles, 4 Cash-in-Hand & Incentive tiles, Due Loans card, Recent Transactions card, Reminders skeleton, Chart skeleton, Balances Overview (`<x-money-summary>`).
3. **Deferred load (`GET /dashboard/secondary`)**:
   - After first paint (`requestAnimationFrame` + `setTimeout(30)`), fetch JSON `{ chart, reminders_html }`.
   - Lazy-load Chart.js 4.4.3 and render 12-month bar chart (`credit`, `debit`, `collection`).
   - Inject top 5 Overdue + top 5 Upcoming reminders into `#dashRemindersBody`.
4. **User navigation actions**:
   - Click Today's Collection → `/collections?collection_date={today}`
   - Click Net Outstanding → `/customers/report`
   - Click Today's Distance → `/reports/today-collections`
   - Click Total Credit / Collected → `/transactions?type=credit|payment`
   - Click Cash-in-Hand / Discounts / Referral → `/reports?period=...&incentive_type=...`
   - Click Due Loan Collect → `/loans/{id}` | Call (`tel:`) | Navigate (Google Maps)
5. **Mobile behavior (`< 1024px`)**:
   - Topbar shows hamburger Menu (only on dashboard).
   - `Add Customer` header button hides below `md`.
   - Recent txns switch to compact metadata layout.

## V2 Change Verification Checklist
- Never include hidden customers (`is_hidden=true`) or nill customers (`has_missing_amount=true`) in target/due loans.
- Keep `Customer Given` vs `Supplier Return` separated in Total Credit hint & Recent Txns.
- Verify deferred `/dashboard/secondary` still fires after PJAX navigation back to `/dashboard`.
- Any write on `Customer`, `Supplier`, `Ledger`, `Transaction`, `Area`, `Reminder`, `Setting` bumps `AppCache`.

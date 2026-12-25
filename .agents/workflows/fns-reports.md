# Workflow — General Reports (`fns-reports`)

## Trigger
Reviewing financial totals, cash-in-hand, loan incentives, top areas/parties, or exporting period statements via `/reports`.

## Step-by-Step Flow
1. **Select Period & Filters**:
   - Period: `daily`, `weekly`, `monthly` (default), `custom` (`from`/`to`). Quick preset pills on desktop (`Today`, `This Week`, `This Month`, `Last Month`).
   - Narrow by `area_id`, `incentive_type` (`all`, `discount`, `referral`, `any`), `customer_id`, `sort_dir` (`desc`/`asc`).
2. **Analyze Summary**:
   - 4 primary tiles: Credit Total (`Cust` vs `Supp` hint), Debit, Collection (Cash/UPI hint), Balance (% collected bar).
   - 5 cash-out/incentive tiles: Actual Principal Out, Discounts, Referral Bonuses, Total Cash Given Out, Cash in Hand.
   - Balances Overview (`<x-money-summary>`): visible Customers + ALL Suppliers.
   - Insights strip: stacked payment bar + Top 3 Areas & Top 3 Parties.
   - Optional Discounts & Referral Bonuses table (loans scoped by `start_date`).
3. **Audit Transactions**:
   - Day-grouped statement separating `Cust:` (red) and `Supp:` (violet `#6d28d9`), row actions (Edit, Toggle Active, Delete).
4. **Export**:
   - PDF (`reports.pdf`, A4 portrait, `data-no-pjax`, `target="_blank"`) with clickable GPS URLs.
   - Excel (`reports.excel`, `ReportExport`) separating `Customer Given` vs `Supplier Return`, appending `Discount (Non-Loan)` and `Referral Bonus`, hyperlink col `J`.

## V2 Change Verification Checklist
- Keep `Customer Given` vs `Supplier Return` separated across HTML, PDF, and Excel.
- Preserve `AppCache` keys (`report:totals:v3:*`, `report:loancash:v1:*`, `reports:balances:v2`).
- Keep DomPDF `isRemoteEnabled=false`.
- Verify mobile cards (`d-md-none`) and desktop table (`d-none d-md-block`).

# Workflow — Customers & Customer Report (`fns-customers`)

## Trigger
Managing borrowers, tracking balances/GPS/areas/flags/ratings, or auditing collectability & profit via `/customers` and `/customers/report`.

## Step-by-Step Flows

### A. Create / Edit Customer
1. Open `/customers/create` (or `/customers/{id}/edit`).
2. Enter `name`, optional `phone`, `area_id`, `opening_balance`, `referred_by`, `payment_flag` / `has_missing_amount` (synced JS).
3. Optional GPS pin via Leaflet map (OSM / Google Hybrid / Esri Satellite) + Nominatim search + auto-GPS on create.
4. Submit → `DB::transaction()`: `resolveFlagAndMissing()`, generate `CUST-00001` via `SheetContext::nextCode()`, create primary non-loan ledger (on store) or adjust `current_balance` delta (on update), bump `AppCache`.

### B. Browse, Filter & Split-View Panel (`/customers`)
1. Filter by search (400ms debounce), status, area, nill, added date (`from`/`to`/Today), unpaid range, trust flag, balance filter, or `Nearest First` GPS sort.
2. Desktop (`>= lg`): click row → AJAX `GET /customers/{id}/panel` opens right panel with running balance, loans, actions (`You Gave`, `You Got`, `New Loan`). Scroll/selection saved in `sessionStorage`.
3. Mobile (`< lg`): tap card → full `/customers/{id}` with `<x-customer-actions-bar compact />`.
4. Inline popups: `[data-change-area]` → `PATCH /customers/{id}/area`; `[data-change-flag]` → `PATCH /customers/{id}/collectability`; `[data-pin-customer]` → `PATCH /customers/{id}/location`.
5. Bulk hide: select desktop checkboxes → `#khataBulkBar` → `PATCH /customers/bulk-hide`.

### C. Customer Profile (`/customers/{id}`)
1. View sticky profile, `<x-rating-stars>` + recommended limit, `<x-customer-actions-bar>`, WhatsApp last-5-txn receipt.
2. Review Loans summary (`total_lent`, `total_collected`, `outstanding`, `net_profit`, discounts, referral bonuses earned).
3. Switch Ledger History tabs (defaults to active loan; `LIMIT = 15` Show More/Less).
4. Actions: Add Credit, Record Payment, New Loan, Send Reminder, Inactive Transactions, Toggle Status, Toggle Hidden, Edit, Delete.

### D. Customer Collectability Report (`/customers/report`)
1. Filter by period, name, mobile, referrer, sort, `trust_flag` pills, `unpaid_filter`/`unpaid_since`, `profit_filter`, `incentive_filter`, `nill`, multi-area pills (`area_ids[]`).
2. Review 8 summary tiles + pinned Grand Total row inside table header.
3. Optional: open `#syncUnpaidNillModal` → preview (`GET /customers/sync-unpaid-nill/preview`) → confirm (`POST /customers/sync-unpaid-nill`) to mark 6m+ unpaid as `nill` + `not_payable`.
4. Export CSV / Excel (`.xlsx`, 23 cols) / PDF (landscape A4, 25/page) or Share via Web Share API / WhatsApp / Copy Link.

## V2 Change Verification Checklist
- Keep `customers.phone` nullable.
- Keep `CustomerCollectabilityService` precedence (manual → 6m+ unpaid → profitable trusted → 30d/overdue/rating → reliable).
- Verify `customers/index`, `customers/show`, and `customers/report` on both Desktop and Mobile.
- Scope any new `area_id` or `customer_id` lookups to active `sheet_id`.

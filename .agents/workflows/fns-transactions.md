# Workflow — Transactions (`fns-transactions`)

## Trigger
Auditing daily money movements, recording non-loan/manual entries, editing loan disbursals, or soft-deactivating/deleting entries via `/transactions`.

## Step-by-Step Flow
1. **Browse & Filter (`/transactions`)**:
   - Filter by `search`, `type` (`credit`/`debit`/`payment`), `method` (`cash`/`upi`/`bank`/`card`/`cheque`), `from`/`to`, `area_id`, `show_inactive`, `sort`.
   - Check 5 summary tiles separating **Customer Given** vs **Supplier Return** (`#6d28d9`), Collected, Customer Net, Count.
   - Review Discounts & Referral Bonuses card (up to 25 loans) when `!show_inactive` and type is `''` or `'credit'`.
   - Inspect day-grouped rows (`_day-header` + `_row`): historical balance (`entryBalanceMap`), punctuality badge, `<x-location-cell>`, `Supp Return` label, Prin/Disc/Ref chips.
2. **Create Transaction (`/transactions/create`)**:
   - Choose Customer or Supplier (auto-populated if preset via query).
   - Pick type pill (`Collected IN`, `Given OUT`, `Adj.`), ledger (auto-selects active loan for payments), amount, method, date, note.
   - Optional GPS capture (`#captureCollectorGpsBtn`, silent if permitted).
   - Submit → `TransactionService::record()` inside `DB::transaction()` → recalculates ledger & party → auto-fills customer GPS once if empty → redirects to safe `redirect_to`.
3. **Edit Transaction (`/transactions/{id}/edit`)**:
   - Edit type, amount, method, date, note, `is_active`.
   - If editing a **loan disbursal credit**, amber card (`loan_fields_present=1`) also updates `principal_amount`, `discount_amount`, `referral_bonus`, `referral_customer_id`, `incentive_note` atomically.
4. **Toggle Active / Delete**:
   - `PATCH /transactions/{id}/toggle-active`: excludes/restores entry in balances, reports, ratings.
   - `DELETE /transactions/{id}`: deletes entry; if loan's last txn, deletes loan; if loan's only credit, resets incentives & sets loan `inactive`.

## V2 Change Verification Checklist
- Keep `Customer Given` vs `Supplier Return` separated on tiles, day headers, and rows.
- Preserve `safeRedirectUrl()` open-redirect validation.
- Keep `x-bind:disabled` separating desktop vs mobile filter inputs to avoid duplicate query params.
- Verify mobile cards (`< md`) and desktop sticky table (`>= md`).

# Workflow — Suppliers (`fns-suppliers`)

## Trigger
Tracking suppliers/creditors/payees via `/suppliers` and `/suppliers/{id}`.

## Step-by-Step Flow
1. **Create / Edit** (`/suppliers/create`, `/suppliers/{id}/edit`):
   - `name` + **required `phone`**, optional `email`, `address`, `opening_balance`, `status`.
   - `store` generates `SUPP-00001` via `SheetContext::nextCode()` and creates primary non-loan ledger.
   - `update` adjusts `current_balance += newOpening - oldOpening`.
2. **List** (`/suppliers`):
   - Filter by search, status, sort, preset pills (`All`, `Active`, `Inactive`).
   - Review `<x-money-summary>` (`You'll Give`, `You'll Get`, Net).
   - Mobile (`< md`) renders cards; Desktop (`>= md`) renders fixed table.
3. **Profile & Inline Entry** (`/suppliers/{id}`):
   - Use quick buttons (`You Gave / Paid Back ₹` = `credit`, `You Got / Received ₹` = `payment`) OR inline **Add Entry** form (`POST transactions.store` with `ledger_type=supplier`).
   - Toggle `show_inactive` to audit deactivated entries.
   - Use `_row-actions` to Edit, Toggle Active, or Delete entries.
4. **Cross-page effect**:
   - Supplier `credit` entries appear separately as **Supplier Return** (`#6d28d9`) in Transactions, Reports, PDF, Excel, and Dashboard.
   - All suppliers (no `is_hidden` flag) contribute to Dashboard & Report Balances Overview.

## V2 Change Verification Checklist
- Keep `Supplier Return` clearly separated from `Customer Given`.
- Note existing `suppliers/_form.blade.php` sign helper discrepancy before modifying supplier balance labels.
- Verify both `suppliers/index` and `suppliers/show` (when `mobile_layout = 'app'`) on mobile.

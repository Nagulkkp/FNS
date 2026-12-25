# Workflow — Ledgers & Loans (`fns-ledgers-loans`)

## Trigger
Creating/managing general ledgers (`/ledgers`) or issuing/editing/closing customer loans (`/loans`).

## Step-by-Step Flows

### A. Issue New Loan (`/loans/create`)
1. Select Customer → live `#loanInsightBox` loads rating, recommended limit, active/completed counts, outstanding, estimated installment.
2. Choose `collection_type`: `weekly` (default `period_days=70`, **10 installments**), `daily` (`100`), or `monthly` (`180`, capped at **6 installments**).
3. Enter `amount` (collectible loan amount) and optional actual `principal_amount` (defaults to `80%` if omitted).
4. Optional amber **Discount & Referral Bonus** section:
   - Enter `discount_amount`, `referral_bonus`, `referral_customer_id` (**required** if `referral_bonus > 0`, cannot equal borrower), `incentive_note`.
   - Live `#cashOutPreviewBar` previews `Effective Principal + Discount + Referral = Total Cash Out Today`.
   - **Rule**: Discount & Referral NEVER increase borrower's collectible `total_amount` / `balance_amount`.
5. Submit → `DB::transaction()` creates `Ledger` (`is_loan=true`) + single disbursal `credit` txn via `TransactionService::record()` → recalculates ledger & customer balance → bumps `AppCache`.

### B. Manage Loan (`/loans/{loan}`)
1. Quick Collect Payment card (only when `active`) → `POST collections.collect` (with `Full` button).
2. Edit Loan (`/loans/{loan}/edit`): updates terms, incentives, and syncs disbursal `credit` txn atomically.
3. Lifecycle:
   - **Complete**: `POST loans/{loan}/complete` (`status='completed'`).
   - **Inactivate**: `POST loans/{loan}/inactivate` (excluded from customer `current_balance` & ratings).
   - **Reactivate**: `POST loans/{loan}/reactivate` (recalculates; auto-completes if balance `<= 0.009`).
   - **Delete**: `DELETE loans/{loan}` (hard-deletes all loan txns + loan ledger + recalculates customer).

### C. General Ledgers (`/ledgers`, `/ledgers/create`, `/ledgers/{ledger}`)
1. Filter by `search`, `type`, `kind` (`loan`/`general`), `status`, `sort`, preset pills.
2. Create general ledger for a customer or supplier (`LED-000001`).
3. View statement seeded at `0.0`, toggle `show_inactive`, sort `asc`/`desc`, Print, Delete, or jump to Loan Details.

## V2 Change Verification Checklist
- Verify `balance_amount <= 0.009` auto-completion and reopening on payment edit/delete.
- Confirm `discount_amount` & `referral_bonus` deduct from `netProfitSql()` and never alter borrower `balance_amount`.
- Verify `LegacyLoanMigrationService` balance-delta check (`<= 0.01`).
- Keep `ledger_type`, `is_loan`, `status` indexes intact for fast Dashboard/Collection queries.

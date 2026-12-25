# Master Combined Workflow — FNS (End-to-End Application & V2 Safe Change Guide)

This master workflow unifies **every page, module, DB link, Web/Mobile flow, and V2 deployment/rollback rule** for `c:\xampp\htdocs\MFNS\FNS`. Use it as the single blueprint before adding V2 features so **zero existing functionality breaks**.

---

## Part 1: End-to-End Business Lifecycle (All Pages Connected)

### 1. Boot, Auth & Context Resolution
1. Guest hits `/` → redirects to `/dashboard` → unauthenticated redirected to `/login` (see [fns-users-auth.md](./fns-users-auth.md)).
2. User logs in (first registered user is `admin`; others `staff`). `EnsureUserIsActive` enforces `status === 'active'` on Web, API, and Gates.
3. `ResolveActiveSheet` resolves active `Sheet` (`session('active_sheet_id')` on Web, `X-Sheet-Id`/`?sheet_id=` on API), applies global `BelongsToSheet` scope, and applies `settings.timezone` (`Asia/Kolkata`). (See [fns-sheets.md](./fns-sheets.md), [fns-settings.md](./fns-settings.md).)

### 2. Master Setup (Admin)
1. **Settings** (`/settings`): Configure company details, currency, timezone, `privacy_mode`, `mobile_layout` (`app`/`web`), theme colors/fonts, Google Maps key.
2. **Areas Master** (`/areas`): Create area codes (unique per sheet) and drag-and-drop `sort_order` — this immediately sets the route sequence for Daily Collection & Route Map (see [fns-areas.md](./fns-areas.md)).
3. **Users & RBAC** (`/users`): Create `super_admin` / `admin` / `staff`, assign `sheet_ids[]` for restricted staff.
4. **Optional Onboarding — Import** (`/import`): Upload Khatabook PDF → auto-creates areas, customers, primary ledgers, transactions (routing matching suppliers to supplier ledgers), auto-migrates credits into loans → reconcile via `/import/verify/{id}` (see [fns-import-export.md](./fns-import-export.md)).

### 3. Party & Account Creation
1. **Customers** (`/customers/create`): Name, optional phone, area, opening balance, referrer, 3-tier trust flag / nill, Leaflet GPS pin → creates primary non-loan ledger + `CUST-00001` (see [fns-customers.md](./fns-customers.md)).
2. **Suppliers** (`/suppliers/create`): Name, required phone, opening balance → creates primary non-loan ledger + `SUPP-00001` (see [fns-suppliers.md](./fns-suppliers.md)).
3. **General Ledgers** (`/ledgers/create`) & **Loans** (`/loans/create`):
   - Loan = `Ledger` with `is_loan=true`, `collection_type` (`weekly` 10 inst / `daily` `period_days` / `monthly` max 6 inst), optional `principal_amount` (else 80%), non-loan `discount_amount` & `referral_bonus` (`referral_customer_id` required & ≠ borrower).
   - Creates single disbursal `credit` txn atomically → recalculates ledger & customer balance (see [fns-ledgers-loans.md](./fns-ledgers-loans.md)).

### 4. Daily Operations (Field & Office)
1. **Dashboard** (`/dashboard`): Reviews KPIs, progress bar, cash-in-hand, due/overdue loans, recent txns, deferred Chart.js & reminders (see [fns-dashboard.md](./fns-dashboard.md)).
2. **Daily Collection** (`/collections`): Area-grouped route table (desktop) / stacked cards (mobile), live GPS toggle, global entry date, inline cash collect + today-entries edit/delete popover, inline area/flag modals, collapse & scroll persistence, global Quick Collect FAB/modal (see [fns-collections.md](./fns-collections.md)).
3. **Route Map & GPS Tracking** (`/reports/today-collections`):
   - `collection_date` mode: visited stops (entry GPS preferred, customer pin fallback) + optional nearest-neighbor pending pins.
   - `customer` mode: ALL visible customers grouped by Area Master with nearest-neighbor ordering.
   - OSRM road polylines with direction arrows, live GPS blue dot, guided navigator, inline `#pinLocationModal`, PDF/Excel/Share/WhatsApp exports (see [fns-route-map.md](./fns-route-map.md)).
4. **Transactions** (`/transactions`): Day-grouped audit log separating **Customer Given** vs **Supplier Return**, historical running balance, punctuality badges, incentives card, loan disbursal editing, soft toggle-active & hard delete (see [fns-transactions.md](./fns-transactions.md)).
5. **Reminders** (`/reminders`): Overdue vs Upcoming queues, email send (`PaymentReminderNotification`), WhatsApp `wa.me` links (see [fns-reminders.md](./fns-reminders.md)).

### 5. Analytics, Reporting & Backups
1. **Customer Report** (`/customers/report`): 3-tier collectability flags, 6m+ unpaid Nill sync modal, multi-area pills, pinned Grand Total, CSV/Excel/PDF exports & Share.
2. **General Reports** (`/reports`): Period filters, `Customer Given` vs `Supplier Return`, cash-out/incentives/cash-in-hand, Balances Overview, Top 3 Areas/Parties, PDF & Excel exports (see [fns-reports.md](./fns-reports.md)).
3. **Backup Export** (`/import/export`): Multi-sheet `.xlsx` or landscape PDF backup.

---

## Part 2: Cross-Module Data & Invariant Flow

Every write MUST preserve this exact chain:

```text
User Action (Web / PJAX / AJAX / Modal / API / Import)
  → Auth + Active User + Role/Gate Check
  → SheetContext Active Sheet Scope (BelongsToSheet)
  → DB::transaction()
      → TransactionService / LoanService / Customer/Supplier Service
      → LedgerService::recalculate() → LedgerService::recalculateParty()
          (excludes status='inactive' ledgers and is_active=false txns)
      → Auto-status for loans (balance <= 0.009 → completed, else active)
      → GPS auto-fill ONCE on customer (only if lat/lng currently null)
      → Model saved/deleted hook → AppCache::bump() (afterCommit; rollback-safe)
  → UI Update (In-place JSON / PJAX fragment / Full reload on data-no-pjax)
  → Both Desktop (>=768px / >=1024px) & Mobile (<768px / <1024px) remain consistent
```

---

## Part 3: V2 Safe Feature-Development & Rollback Workflow

Because V1 (`v1` branch / `v1.0.0` tag) and V2 (`v2` branch) **MUST both be able to run against the exact same Live Neon Postgres DB**:

1. **Develop only on `v2` branch** (`main` & `v1` stay untouched until V2 is tested and approved).
2. **Check the relevant module Skill & Workflow** before editing any page (indexed in `.agents/skills/fns-core/SKILL.md`).
3. **Additive-Only DB Migrations**:
   - ✅ Add new tables, nullable columns, default-valued columns, indexes.
   - ❌ Never drop/rename columns or tables or break existing types/nullability.
   - Write migrations compatible with **both `pgsql` (Neon) and `mysql` (local `fns_db`) + `sqlite` (PHPUnit)**.
4. **Verify before merging V2 → `main`**:
   - Run PHPUnit with PHP 8.4 (`C:\Users\nagulprem\.config\herd\bin\php84\php.exe`).
   - Verify accounting invariants (credit/debit/payment, loan completion/reopen, discount/referral excluded from balance).
   - Verify `Customer Given` vs `Supplier Return` separation across Transactions, Reports, PDF, Excel, Dashboard.
   - Verify `BelongsToSheet`, `AppCache`, `SheetContext::nextCode()`, and PJAX (`X-PJAX: true` / `data-no-pjax`).
   - Verify **Web & Mobile** layouts (no hidden actions, no overflow, clean bottom sheet/card layout).
5. **Deploy & Instant Rollback**:
   - Merge `v2` → `main`, tag `v2.0.0`, push → Render deploys automatically from `main`.
   - **If any issue occurs in V2**: Render Dashboard → `fns` → **Deploys** → **Rollback** to previous V1 deploy (or switch branch to `v1` / `v1.0.0`). V1 immediately resumes on the **same Live DB with all latest data** intact.
   - `v1-stable-backup` Neon snapshot (`snap-spring-lab-bieihrh3`) remains reserved strictly for catastrophic data recovery.

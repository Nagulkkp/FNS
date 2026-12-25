# Workflow — Daily Collection & Route Collection (`fns-collections`)

## Trigger
Field collector or owner opens `/collections` to record, edit, or audit today's loan collections in Area Master route order, or opens the global Quick Collect modal from anywhere.

## Step-by-Step Flow
1. **Load & Restore State**:
   - Filter by `area_ids[]`, `status[]` (default `active` + today's collected loans; `missing` shows nill), `collection_type[]`, `rating[]`, dates, `due_today`, or text search (`customer`/`mobile`/`txn_no`).
   - Rows always group by Area Master `(sort_order, code)` (`No Area` last).
   - Apply collapsed areas from `localStorage` (`fns:collCollapsed:s{sheetId}:{today}`) **first**, then restore scroll & row highlight from `sessionStorage` (`fns:collState:{path+search}`).
2. **Enable Live GPS (optional)**:
   - Click `#gpsTrackBtn` (`Enable GPS` → `GPS Ready` / `GPS Blocked`). Cached coordinates attach as `collector_lat`/`collector_lng` to every inline submit.
3. **Select Entry Date**:
   - `#dcGlobalEntryDate` (`Today` / `Yesterday`; turns amber if backdated). Syncs all rows without manual override.
4. **Record Inline Collection**:
   - Tap `Inst: ₹...` pill or enter amount → click green Save → AJAX `POST /collections/{loan}/collect` (`payment_method='cash'`).
   - In-place DOM update: Paid, Remaining, Status, Rating%, Summary tiles, Grand Totals, Progress bar, Today badge (green = 1 entry, amber = multiple). Swaps form to `—` if loan auto-completes.
5. **Edit / Delete Today's Entries**:
   - Click `[data-today-badge]` → popover fetches `GET /collections/{loan}/today-entries`.
   - Inline Edit (`PATCH collections/entries/{txn}`) or Delete (`DELETE collections/entries/{txn}`). Re-inserts `.collect-form` if loan reopens.
6. **Inline Actions**:
   - Click area/flag badges (`[data-change-area]`, `[data-change-flag]`) to update without leaving page.
   - Open `...` floating menu (`#collSharedActionMenu`) for New Loan, Edit Loan, Edit Disbursal Txn, Statement, History, Complete, Inactivate/Reactivate, Delete.
7. **Sync Legacy Loans (if banner visible)**:
   - Click Sync → `POST collections.sync-loans` (`data-no-pjax`).
8. **Global Quick Collect Modal**:
   - Open from topbar (desktop) or center FAB (mobile) → pick `Collected IN` or `Given OUT`, search customer, pick method (`cash`/`upi`/`bank`), auto-GPS, submit → WhatsApp receipt link.

## V2 Change Verification Checklist
- Keep nill exclusion rule intact (hidden unless `missing` filter or text search).
- Keep collapse-before-scroll restoration order intact.
- Guard `pagehide` / document listeners inside `#app-page-scripts` against PJAX leaks.
- Verify mobile stacked CSS Grid card layout (`< md`) and desktop sticky 2-row header (`>= md`).

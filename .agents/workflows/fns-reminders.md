# Workflow — Reminders (`fns-reminders`)

## Trigger
Scheduling, reviewing, or sending customer payment reminders via `/reminders` or Dashboard's Reminders preview.

## Step-by-Step Flow
1. Open `/reminders` → view side-by-side **Overdue** (`< today`) and **Upcoming** (`>= today`) queues with separate paginators (`overdue` & `upcoming`).
2. To add: click New Reminder (or from Customer Profile `?customer_id=`) → pick active customer in current sheet, `reminder_date`, and message → `POST /reminders` (`status='pending'`).
3. Send:
   - Click WhatsApp icon (`wa.me`, auto-prefixes `91` for 10-digit phones, hidden for `0000000000`).
   - Or click Send (`POST /reminders/{id}/send`) → emails `PaymentReminderNotification` if customer has email; always sets `status='sent'`.
4. Delete: click Delete (`DELETE /reminders/{id}`) with confirm prompt.
5. `AppCache::bump()` updates Dashboard's top-5 reminder preview automatically.

## V2 Change Verification Checklist
- Keep `ReminderRequest` customer validation scoped to active `sheet_id`.
- Preserve independent `overdue` and `upcoming` paginator parameter names.

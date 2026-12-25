---
name: fns-reminders
description: >-
  Complete reference for the FNS Reminders module (`ReminderController`,
  `ReminderRequest`, `Reminder` model, `PaymentReminderNotification`, all
  `reminders/*` views), covering overdue/upcoming split, email send, WhatsApp
  links, and privacy notes.
---

# FNS — Reminders Module Skill

## Scope & Purpose
Schedules and dispatches payment reminders for customers via email (`PaymentReminderNotification`) and pre-filled WhatsApp links (`wa.me`). Splits pending reminders into Overdue and Upcoming queues, with top 5 previews surfaced on the Dashboard.

## Files
- Controller: `FNS/app/Http/Controllers/ReminderController.php`
- Request: `FNS/app/Http/Requests/ReminderRequest.php`
- Model: `FNS/app/Models/Reminder.php` (uses `BelongsToSheet`)
- Views (`FNS/resources/views/reminders/`): `index.blade.php`, `create.blade.php`, `_actions.blade.php`

## Routes & Access (`auth`, `active`, `can:manage-reminders`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/reminders` | `reminders.index` | Overdue & Upcoming split with separate paginators |
| GET/POST | `/reminders/create`, `/reminders` | `reminders.create`, `reminders.store` | Preset via `?customer_id=`; `safe_return_url` |
| POST | `/reminders/{reminder}/send` | `reminders.send` | Sends email if email present; always sets `status='sent'` |
| DELETE | `/reminders/{reminder}` | `reminders.destroy` | Hard delete with `confirm()` |

## Database Columns (`reminders`, sheet-scoped)
`sheet_id`, `customer_id` (FK cascadeOnDelete), `message`, `reminder_date` (date), `status` (`pending|sent|cancelled`, default `pending`), `created_by`.

## UI, Actions & Web vs Mobile
- `reminders/index`: Side-by-side `Overdue` (`< today`) and `Upcoming` (`>= today`) cards, independent paginators (`overdue` & `upcoming`), `sort_dir` (`desc`/`asc`), links to `customers.show` and `reminders.create`, uses `party_name()`.
- `_actions.blade.php`: WhatsApp `wa.me` link (auto-prefixes `91` for 10-digit phones, hides for `0000000000` or `< 7` digits), Send button, Delete button.
- `reminders/create`: Active customers dropdown scoped to active sheet (`ReminderRequest` validates `sheet_id`), `reminder_date` defaults today, pre-filled reminder message.
- **Mobile note**: Table-only layout inside responsive containers (no separate card layout yet).

## Known Gotchas
1. **Privacy inconsistency**: `reminders/create.blade.php` dropdown, `ReminderController::send()` flash message, and WhatsApp outgoing text use raw customer names instead of `party_name()`.
2. **Send status**: `reminders.send` marks `status = 'sent'` even when `$customer->email` is empty (no email dispatched).
3. **Cache**: Reminder save/delete triggers `AppCache::bump()`, refreshing Dashboard's `dashboard:reminders:{today}` cache.

# Workflow — Multi-Sheet Scoping (`fns-sheets`)

## Trigger
Switching active business books/sheets or managing sheets as an admin via `/sheets`, sidebar switcher, or mobile `#sheetSwitcherModal`.

## Step-by-Step Flow
1. **Switch Active Sheet**:
   - Web: submit `POST /sheets/{sheet}/switch` (`data-no-pjax` for full reload). `SheetContext` verifies staff assignment (403 if disallowed) and `active` status (404 if archived), sets `session('active_sheet_id')`.
   - API: pass `X-Sheet-Id` header or `?sheet_id=` query parameter.
2. **Create Sheet (Admin)**:
   - Open `#createSheetModal` or `/sheets` → enter `name`, optional `code`, `description`, `switch_after` → `POST /sheets` (`data-no-pjax`).
3. **Update / Archive / Delete Sheet (Admin)**:
   - Edit inline on `/sheets` (`PUT /sheets/{sheet}`).
   - Default sheet cannot be archived or deleted; at least 1 active sheet must always remain.
   - Deleting/archiving the currently active sheet automatically switches session to the default sheet first.

## V2 Change Verification Checklist
- Every new domain model MUST use `BelongsToSheet` unless intentionally global.
- Always generate sequential codes via `SheetContext::nextCode()`.
- Scope `Rule::exists(...)` checks in FormRequests to `SheetContext::activeId()`.
- Keep `data-no-pjax` on all sheet switch/create/update/delete forms.

# Workflow — Areas Master (`fns-areas`)

## Trigger
Admin creates, edits, deletes, or reorders collection areas at `/areas` to control field route sequencing.

## Step-by-Step Flow
1. Open `/areas` (admin only) → view areas ordered by `sort_order ASC, code ASC` with customer counts (linking to `customers.index?area_id={id}`).
2. Create/Edit (`/areas/create`, `/areas/{id}/edit`): enter `code` (auto-uppercased, unique per `sheet_id`), `name`, `location`.
3. Reorder: drag `.drag-handle` rows (desktop) → `POST /areas/reorder` `{ order: [ids] }` → updates `sort_order = position + 1` → clears `areas_ordered:s{sheetId}` cache & bumps `AppCache`.
4. Delete: blocked with error flash if any customer belongs to that area.
5. Cross-page propagation: new area sequence immediately reflects in **Daily Collection**, **Route Map**, and area filter dropdowns/pills.

## V2 Change Verification Checklist
- Preserve `Area::clearCache()` on save/delete/reorder.
- Keep `areas.code` unique constraint scoped to `(sheet_id, code)`.

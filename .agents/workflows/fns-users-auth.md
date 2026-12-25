# Workflow — Users, Profile & Auth (`fns-users-auth`)

## Trigger
Registering, signing in, resetting password, updating own profile, or managing users/roles/sheet assignments as an admin.

## Step-by-Step Flows
1. **Authentication**:
   - Login (`POST /login`, throttled `15,1`): verifies credentials + `isActive()`, regenerates session.
   - Register (`POST /register`, throttled `15,1`): first user becomes `admin`; subsequent public signups become `staff`.
   - Password Reset: email link → `Password::min(8)->letters()->numbers()`, rotates `remember_token`.
   - API Auth: `POST /api/login` returns Sanctum token; `GET /api/me`; `POST /api/logout`.
2. **Self-Service Profile (`/profile`)**:
   - Update `name`, `email`, `phone` or change password (`current_password` verified).
3. **Admin User Management (`/users`, `role:admin`)**:
   - Create/Edit user (`super_admin`, `admin`, `staff`, `status`). Non-`super_admin` admins cannot assign or edit/delete `super_admin` (403); cannot self-delete.
   - Assign `sheet_ids[]` checkboxes (only synced when `role === 'staff'`; cleared for `admin`/`super_admin`).
   - Setting `status = 'inactive'` immediately blocks login and invalidates active Web/API requests via `EnsureUserIsActive`.

## V2 Change Verification Checklist
- Keep `EnsureUserIsActive` and `RoleMiddleware` enforced on every route group.
- Never allow non-`super_admin` admins to escalate privileges or mutate `super_admin`.
- Remember: `staff` with zero `sheet_user` rows gets access to ALL active sheets.

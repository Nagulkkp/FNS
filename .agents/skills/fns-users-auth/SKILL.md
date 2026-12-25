---
name: fns-users-auth
description: >-
  Complete reference for FNS Authentication, Profile, User Management & 3-role
  RBAC (`super_admin`, `admin`, `staff`), covering login, first-admin
  registration, password reset, active-status enforcement, sheet assignment,
  and web vs mobile views.
---

# FNS — Users, Profile & Auth Skill

## Scope & Purpose
Manages user authentication (Web session + Sanctum API token), password resets, self-service profile edits, admin user CRUD, 3-role RBAC (`super_admin`, `admin`, `staff`), active/inactive gating, and per-staff sheet assignment.

## Files
- Controllers: `Auth/LoginController.php`, `Auth/RegisterController.php`, `Auth/PasswordResetController.php`, `ProfileController.php`, `UserController.php`, `Api/AuthController.php`
- Request: `FNS/app/Http/Requests/UserRequest.php`
- Middleware: `EnsureUserIsActive.php` (`active`), `RoleMiddleware.php` (`role`)
- Views: `resources/views/auth/*`, `resources/views/profile/edit.blade.php`, `resources/views/users/{index,create,edit,_form}.blade.php`

## Routes & Access
- **Guest**: `GET/POST /login` (throttle `15,1`), `GET/POST /register` (throttle `15,1`), `GET/POST /forgot-password` (throttle `10,1`), `GET /reset-password/{token}`, `POST /reset-password` (throttle `10,1`).
- **Auth + active**: `POST /logout`, `GET /profile`, `PUT /profile`, `PUT /profile/password`.
- **Admin (`role:admin`)**: `resource('users')->except('show')`.
- **API**: `POST /api/login` (throttle `15,1`), `GET /api/me`, `POST /api/logout`.

## 3-Role RBAC & Security Invariants
- Roles in DB: `super_admin`, `admin`, `staff` (`users.status`: `active|inactive`).
- **First registered user (`User::count() === 0`) becomes `admin`**; subsequent public signups become `staff` (`status='active'`).
- **`EnsureUserIsActive`**: Inactive users get `403` on API/JSON; on Web they are logged out, session invalidated, token regenerated, redirected to `login`.
- **`Gate::before`**: `isAdmin()` (`admin` OR `super_admin`) bypasses all Gates.
- **RoleMiddleware**: `super_admin` bypasses all role checks.
- **Staff Gates** (require `isActive()`): `manage-customers`, `manage-suppliers`, `manage-ledgers`, `manage-transactions`, `manage-reminders`, `view-reports`.
- **Admin-only Gates**: `manage-settings`, `manage-users`, `manage-sheets`.
- **Super Admin protection**: Non-`super_admin` admins cannot assign `super_admin` or edit/delete a `super_admin` user (403); users cannot self-delete.
- **Sheet assignments (`sheet_user`)**: Synced only when `role === 'staff'` (cleared for `admin`/`super_admin`).
- **Password Reset**: `Password::min(8)->letters()->numbers()`, rotates `remember_token`.

## Web vs Mobile Behavior
- `auth/*`: Centered gradient card layout (`layouts/guest.blade.php`).
- `users/index`: Respects `$appSetting->mobile_layout === 'app'` (`< lg` cards, `>= lg` table; `web` always table).

## Known Gotchas
1. Mobile cards in `users/index.blade.php` omit assigned `Sheets: ...` label (shown on desktop table).
2. Edit/Delete icons still render on `super_admin` rows for regular admins (backend enforces 403).
3. `staff` with zero `sheet_user` rows can access **all** active sheets.

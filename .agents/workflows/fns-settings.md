# Workflow — Settings, Theme & Mobile Layout (`fns-settings`)

## Trigger
Admin updates global branding, currency, timezone, privacy masking, Google Maps API key, mobile layout mode, or theme styling at `/settings`.

## Step-by-Step Flow
1. Open `/settings` (`role:admin`).
2. Configure:
   - Privacy toggle (`privacy_mode`) & Custom Label (`display_name` — **note**: currently dropped because missing in `SettingRequest::rules()`!).
   - Company info, `currency`, `timezone` (default `Asia/Kolkata`), `logo` upload (max 2 MB, deletes previous logo from `public` disk).
   - `google_maps_api_key`.
   - `mobile_layout` (`app` card mode vs `web` table mode).
   - Theme preset (`teal`, `blue`, `violet`, `green`, `orange`, `dark`), 8 color pickers, font family & size.
3. Submit `PUT /settings` → `Setting::saved` clears `app_setting_current` cache, reapplies timezone, bumps `AppCache`, and injects new CSS variables immediately via `styles.blade.php`.

## V2 Change Verification Checklist
- Add `display_name` to `SettingRequest::rules()` when touching settings in V2.
- Verify `party_name()` masks names when `privacy_mode = true`.
- Verify both `app` and `web` mobile layouts render cleanly.

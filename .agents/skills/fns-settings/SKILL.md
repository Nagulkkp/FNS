---
name: fns-settings
description: >-
  Complete reference for the FNS Global Settings, Theme, Privacy & Mobile
  Layout module (`SettingController`, `SettingRequest`, `Setting` model,
  `settings/edit.blade.php`), including theme presets, color tokens, fonts,
  timezone, currency, privacy_mode, display_name bug note, and mobile_layout.
---

# FNS — Settings, Theme & Mobile Layout Skill

## Scope & Purpose
Global singleton (`settings.id = 1`, NOT sheet-scoped) controlling company branding, currency, timezone (`Asia/Kolkata` default), privacy masking, mobile layout mode (`app` vs `web`), Google Maps API key, and live theme/typography customization injected via `styles.blade.php`.

## Files
- Controller: `FNS/app/Http/Controllers/SettingController.php`
- Request: `FNS/app/Http/Requests/SettingRequest.php`
- Model: `FNS/app/Models/Setting.php` (global, cached forever at `app_setting_current`)
- View: `FNS/resources/views/settings/edit.blade.php`

## Routes & Access (`auth`, `active`, `role:admin`)
| Method | URI | Name |
|---|---|---|
| GET | `/settings` | `settings.edit` |
| PUT | `/settings` | `settings.update` |

## Database Columns (`settings`, global singleton)
- **Privacy & Display**: `privacy_mode` (bool), `display_name` (string 100, nullable)
- **Company Info**: `company_name` (default `'FNS'`), `company_phone`, `company_email`, `company_address`, `logo` (max 2 MB `png/jpg/jpeg/webp`, deletes old file from `public` disk), `currency` (`INR|USD|EUR|GBP|AED`), `timezone` (default `'Asia/Kolkata'`)
- **Integrations**: `google_maps_api_key`
- **Mobile Layout**: `mobile_layout` (`app` | `web`, default `'app'`)
- **Theme (6 presets: `teal`, `blue`, `violet`, `green`, `orange`, `dark`)**:
  `theme_accent`, `theme_sidebar_from`, `theme_sidebar_to`, `theme_sidebar_text`, `theme_topbar_bg`, `theme_topbar_text`, `theme_font_family` (`system|inter|poppins|nunito|roboto|lato`), `theme_font_size` (`sm|md|lg`), `theme_body_color`, `theme_page_bg`.

## Runtime Effects & Invariants
- `AppServiceProvider` shares `$appSetting` with `*` views and calls `Setting::applyTimezone()` (also in `ResolveActiveSheet`).
- `Setting::saved` clears `app_setting_current`, reapplies timezone, and calls `AppCache::bump()`.
- `party_name($party)` (`helpers.php`): checks `privacy_mode` FIRST (deterministic fake name by ID), THEN `display_name`, THEN `$party->name`.

## Critical Bug Found
- **`display_name` is missing from `SettingRequest::rules()`!** Because `SettingController::update()` uses `$request->safe()->except('logo')`, submitting the Custom Label (`display_name`) field in `settings/edit.blade.php` is **silently discarded** and never saved (even though `display_name` is in `Setting::$fillable` and read by `party_name()`). Fix this when updating settings in V2!

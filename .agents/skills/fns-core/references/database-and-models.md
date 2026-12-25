# FNS Database Schema (All 33 Migrations), Models & Support

Driver compatibility: **PostgreSQL (`pgsql` — Live Neon)**, **MySQL/MariaDB (`mysql` — Local XAMPP `fns_db`)**, **SQLite (`sqlite` — PHPUnit)**.

## 1. Global Tables (NOT sheet-scoped)

### `users`
`id` PK, `name`, `email` UNIQUE, `phone`(20) nullable, `email_verified_at` nullable, `password`, `role` (`super_admin|admin|staff`, pgsql CHECK / mysql ENUM, default `staff`), `status` (`active|inactive`, default `active`), `remember_token`, `timestamps`.

### `settings` (singleton `id=1`)
`company_name` (default `'FNS'`), `display_name`(100) nullable, `privacy_mode` bool (false), `company_phone`(20) nullable, `company_email` nullable, `company_address` text nullable, `logo` nullable, `currency`(10, `'INR'`), `timezone`(64, `'Asia/Kolkata'`), `mobile_layout`(10, `'app'`), `google_maps_api_key` nullable, `theme_accent` (`'#0f766e'`), `theme_sidebar_from` (`'#0b4f49'`), `theme_sidebar_to` (`'#0f766e'`), `theme_sidebar_text` (`'#ffffff'`), `theme_topbar_bg` (`'#ffffff'`), `theme_topbar_text` (`'#1f2937'`), `theme_font_family` (`'system'`), `theme_font_size` (`'md'`), `theme_body_color` (`'#1f2937'`), `theme_page_bg` (`'#f3f5f7'`), `timestamps`.

### `sheets` & `sheet_user`
- `sheets`: `id`, `name`(100), `code`(30) nullable, `description`(255) nullable, `is_default` bool (false), `status` (`active|archived`, default `active`), `created_by` FK→`users` nullOnDelete, `timestamps`.
- `sheet_user`: `id`, `sheet_id` FK→`sheets` cascade, `user_id` FK→`users` cascade, `timestamps`, UNIQUE(`sheet_id`, `user_id`).

### Framework Tables
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens` (Sanctum).

## 2. Sheet-Scoped Tables (`BelongsToSheet` trait)

Every table below carries `sheet_id` FK→`sheets.id` nullable `cascadeOnDelete` + index `*_sheet_id_idx`. Unique codes are scoped per `sheet_id`.

### `areas`
`id`, `sheet_id`, `code`(20) UNIQUE(`sheet_id`,`code`), `name`(100) nullable, `location`(255) nullable, `sort_order` unsignedSmallInt (0), `pdf_import_id` FK→`pdf_imports` nullOnDelete, `timestamps`. Index: (`sort_order`,`code`).

### `pdf_imports`
`id`, `sheet_id`, `user_id` FK→`users` cascade, `original_filename`, `stored_path` nullable, `extracted_rows` json, `import_results` json, `timestamps`.

### `customers`
`id`, `sheet_id`, `customer_code` UNIQUE(`sheet_id`,`customer_code`), `name` INDEX, `phone`(20) **nullable** INDEX, `email` nullable, `address` text nullable, `opening_balance` decimal(15,2) (0), `current_balance` decimal(15,2) (0), `status` (`active|inactive`), `area_id` FK→`areas` nullOnDelete, `latitude` decimal(10,8) nullable, `longitude` decimal(11,8) nullable, `landmark`(255) nullable, `has_missing_amount` bool (false) INDEX, `payment_flag`(24) nullable INDEX (`reliable|partial_chance|not_payable`), `is_hidden` bool (false), `referred_by`(100) nullable, `created_by` FK→`users` nullOnDelete, `pdf_import_id` FK→`pdf_imports` nullOnDelete, `timestamps`.
Composite indexes: (`is_hidden`,`status`,`current_balance`), (`status`,`name`), (`area_id`,`status`,`is_hidden`).

### `suppliers`
`id`, `sheet_id`, `supplier_code` UNIQUE(`sheet_id`,`supplier_code`), `name` INDEX, `phone`(20) **NOT NULL** INDEX, `email` nullable, `address` text nullable, `opening_balance` decimal(15,2) (0), `current_balance` decimal(15,2) (0), `status` (`active|inactive`), `created_by` FK→`users` nullOnDelete, `timestamps`.

### `ledgers`
`id`, `sheet_id`, `ledger_no` UNIQUE(`sheet_id`,`ledger_no`), `customer_id` FK→`customers` nullable cascade, `supplier_id` FK→`suppliers` nullable cascade, `ledger_type` (`customer|supplier`) INDEX, `is_loan` bool (false) INDEX, `total_amount` decimal(15,2) (0), `principal_amount` decimal(15,2) nullable, `discount_amount` decimal(15,2) (0), `referral_bonus` decimal(15,2) (0), `referral_customer_id` FK→`customers` nullable nullOnDelete, `incentive_note`(255) nullable, `collection_type` (`daily|weekly|monthly` nullable, default `'weekly'`), `period_days` unsignedSmallInt (100), `start_date` date nullable, `due_date` date nullable, `paid_amount` decimal(15,2) (0), `balance_amount` decimal(15,2) (0), `status` (`active|completed|inactive`) INDEX, `remarks` text nullable, `created_by` FK→`users` nullOnDelete, `timestamps`.
Composite indexes: (`customer_id`,`is_loan`,`status`), (`is_loan`,`status`,`balance_amount`), (`ledger_type`,`customer_id`,`supplier_id`), (`is_loan`,`status`,`id`), (`is_loan`,`status`,`start_date`).

### `transactions`
`id`, `sheet_id`, `transaction_no` UNIQUE(`sheet_id`,`transaction_no`), `ledger_id` FK→`ledgers` cascade, `transaction_type` (`credit|debit|payment`) INDEX, `amount` decimal(15,2), `payment_method` (`cash|upi|bank|card|cheque`, default `'cash'`), `transaction_date` date INDEX, `collected_at` timestamp nullable INDEX, `collector_lat` decimal(10,8) nullable, `collector_lng` decimal(11,8) nullable, `note` text nullable, `is_active` bool (true) INDEX, `created_by` FK→`users` nullOnDelete, `pdf_import_id` FK→`pdf_imports` nullOnDelete, `timestamps`.
Composite indexes: (`ledger_id`,`is_active`,`transaction_type`,`transaction_date`,`id`), (`is_active`,`transaction_date`,`id`), (`is_active`,`transaction_type`,`transaction_date`), (`is_active`,`payment_method`,`transaction_date`).

### `reminders`
`id`, `sheet_id`, `customer_id` FK→`customers` cascade, `message` text, `reminder_date` date INDEX, `status` (`pending|sent|cancelled`, default `'pending'`) INDEX, `created_by` FK→`users` nullOnDelete, `timestamps`.
Composite index: (`status`,`reminder_date`).

## 3. Support Classes & Helpers
- **`App\Support\AppCache`**: Versioned cache `fns:v{data_v}:s{sheetId}:{key}`. `bump()` coalesces inside DB transactions (`afterCommit`); `rollbackPendingBump()` restores on `TransactionRolledBack`.
- **`App\Support\SheetContext`**: Active sheet resolver (forced → container → API `X-Sheet-Id`/`?sheet_id=` → session `active_sheet_id` → default → `ensureDefaultSheet()`). `nextCode()` generates per-sheet sequential codes.
- **`App\Models\Concerns\BelongsToSheet`**: Adds global scope `'sheet'` + auto-fills `sheet_id` on `creating`; provides `scopeAllSheets()` and `scopeForSheet($id)`.
- **`app/Helpers/helpers.php`**: `app_setting()`, `currency_symbol()`, `privacy_dummy_name()`, `party_name()`, `per_page()`, `money()`, `active_sheet()`, `active_sheet_id()`, `safe_return_url()`.
- **Console Commands**: `demo:clear`, `import:khatabook`, `fns:customer-to-supplier`, `loans:migrate-legacy`, `customers:sync-unpaid-nill`.

## 4. V2 Migration Rule (Live DB Shared With V1)
Because rolling back to V1 **must keep accessing the same Live Neon Postgres DB**:
- ONLY add new nullable columns (or columns with defaults), new tables, and new indexes.
- NEVER drop/rename columns/tables or change types/nullability in a breaking way while V1 rollback is active.
- Keep migrations driver-safe for **both** `pgsql` and `mysql`/`sqlite`.

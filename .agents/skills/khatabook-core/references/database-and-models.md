# Database Schema & Eloquent Models

## Core Tables & Columns

### `users`
- `id`, `name`, `email` (unique), `phone` (nullable, 20), `email_verified_at`, `password` (cast `hashed`), `role` enum(`admin`, `staff`, default `staff`), `status` enum(`active`, `inactive`, default `active`), `remember_token`, `timestamps`.
- Helpers: `isAdmin()`, `isStaff()`, `isActive()`.
- Relations: `customers()` (`created_by`), `suppliers()` (`created_by`), `transactions()` (`created_by`).

### `areas`
- `id`, `code` (string 20, unique), `name` (nullable, 100), `location` (nullable, 255), `sort_order` (unsignedSmallInteger, default 0), `pdf_import_id` (nullable FK -> `pdf_imports.id`, `nullOnDelete`), `timestamps`.
- Relations: `customers()`.
- Helper: `Area::ordered()` -> `orderBy('sort_order')->orderBy('code')`.
- Deletion rule (`AreaController::destroy`): Blocked if `$area->customers()->exists()`.

### `customers`
- `id`, `customer_code` (unique, `CUST-00001`), `name` (indexed), `phone` (20, indexed), `email` (nullable), `address` (nullable), `opening_balance` (decimal 15,2 default 0), `current_balance` (decimal 15,2 default 0), `status` enum(`active`, `inactive`, default `active`), `area_id` (nullable FK -> `areas.id`, `nullOnDelete`), `latitude` (decimal 10,7 nullable), `longitude` (decimal 10,7 nullable), `has_missing_amount` (boolean default false), `is_hidden` (boolean default false), `referred_by` (string 100 nullable), `created_by` (nullable FK -> `users.id`, `nullOnDelete`), `pdf_import_id` (nullable FK -> `pdf_imports.id`, `nullOnDelete`), `timestamps`.
- Relations: `area()`, `ledgers()`, `transactions()` (`hasManyThrough` `Ledger`), `reminders()`, `creator()`.
- Scopes: `active()`, `visible()` (`is_hidden = false`), `search($term)` (matches `name`, `phone`, `customer_code`, `email`).
- Live calculation: `calculatedBalance()` computes `opening_balance + active credits - active debits - active payments`.

### `suppliers`
- `id`, `supplier_code` (unique, `SUPP-00001`), `name` (indexed), `phone` (20, indexed), `email` (nullable), `address` (nullable), `opening_balance` (decimal 15,2 default 0), `current_balance` (decimal 15,2 default 0), `status` enum(`active`, `inactive`, default `active`), `created_by` (nullable FK -> `users.id`, `nullOnDelete`), `timestamps`.
- Relations: `ledgers()`, `transactions()` (`hasManyThrough` `Ledger`), `creator()`.
- Scopes: `active()`, `search($term)`.
- `calculatedBalance()` computes `opening_balance + credits - debits - payments`.

### `ledgers`
- `id`, `ledger_no` (unique, `LED-000001`), `customer_id` (nullable FK -> `customers.id`, `cascadeOnDelete`), `supplier_id` (nullable FK -> `suppliers.id`, `cascadeOnDelete`), `ledger_type` enum(`customer`, `supplier`, indexed), `is_loan` (boolean default false, indexed), `total_amount` (decimal 15,2 default 0), `principal_amount` (decimal 15,2 nullable), `collection_type` enum(`daily`, `weekly`, nullable, default `daily`), `period_days` (unsignedSmallInteger default 100), `start_date` (date nullable), `due_date` (date nullable), `paid_amount` (decimal 15,2 default 0), `balance_amount` (decimal 15,2 default 0), `status` enum(`active`, `completed`, `inactive`, default `active`, indexed), `remarks` (text nullable), `created_by` (nullable FK -> `users.id`, `nullOnDelete`), `timestamps`.
- Relations: `customer()`, `supplier()`, `transactions()`, `creator()`, `disbursalTxn()` (`hasOne` oldest `credit` transaction), `party()`.
- Scopes: `ofType($type)`, `loans()`, `activeLoans()`.
- Loan Accessors/Helpers: `loan_amount` (`total_amount`), `collected` (`paid_amount`), `remaining` (`balance_amount`), `isOverdue()`, `nextDueDate()`, `status_label` (`Completed` / `Inactive` / `Overdue` / `Active`).

### `transactions`
- `id`, `transaction_no` (unique, `TXN-00000001`), `ledger_id` (FK -> `ledgers.id`, `cascadeOnDelete`), `transaction_type` enum(`credit`, `debit`, `payment`, indexed), `amount` (decimal 15,2), `payment_method` enum(`cash`, `upi`, `bank`, `card`, `cheque`, default `cash`), `transaction_date` (date, indexed), `note` (text nullable), `is_active` (boolean default true, indexed), `created_by` (nullable FK -> `users.id`, `nullOnDelete`), `pdf_import_id` (nullable FK -> `pdf_imports.id`, `nullOnDelete`), `timestamps`.
- Relations: `ledger()`, `pdfImport()`, `creator()`.
- Scopes: `active()`, `inactive()`, `ofType($type)`, `between($from, $to)`, `excludeHidden()` (excludes transactions linked to customers where `is_hidden = true`).

### `reminders`
- `id`, `customer_id` (FK -> `customers.id`, `cascadeOnDelete`), `message` (text), `reminder_date` (date, indexed), `status` enum(`pending`, `sent`, `cancelled`, default `pending`, indexed), `created_by` (nullable FK -> `users.id`, `nullOnDelete`), `timestamps`.
- Scopes: `upcoming()` (`status = pending` & `reminder_date >= today()`), `overdue()` (`status = pending` & `reminder_date < today()`).

### `pdf_imports`
- `id`, `user_id` (FK -> `users.id`, `cascadeOnDelete`), `original_filename`, `stored_path` (nullable), `extracted_rows` (json/array), `import_results` (json/array), `timestamps`.
- Relations: `user()`, `transactions()`, `customers()`, `areas()`.

### `settings`
- Singleton row (`Setting::current()` -> `firstOrCreate(['id' => 1])`).
- Business & Display: `company_name`, `display_name`, `privacy_mode` (boolean), `company_phone`, `company_email`, `company_address`, `logo`, `currency` (default `INR`), `timezone` (default `Asia/Kolkata`), `mobile_layout` (`app` | `web`), `google_maps_api_key`.
- Theme: `theme_accent`, `theme_sidebar_from`, `theme_sidebar_to`, `theme_sidebar_text`, `theme_topbar_bg`, `theme_topbar_text`, `theme_font_family` (`system|inter|poppins|nunito|roboto|lato`), `theme_font_size` (`sm|md|lg`), `theme_body_color`, `theme_page_bg`.

### Supporting Laravel Tables
- `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens` (Sanctum).

# Khatabook Clone

A complete, production-ready **digital ledger (Khatabook) application** built with **Laravel**, **MySQL**, **Bootstrap 5** and **Blade**. Manage customers and suppliers, record credit/debit/payment entries, maintain running ledgers, generate reports, export to PDF/Excel, send payment reminders, and consume everything through a token-secured REST API.

> **Framework note:** The master spec targeted Laravel 12. This project was scaffolded against the current stable release (**Laravel 13.x**, PHP 8.3+/8.4), which is API-compatible for everything used here. All requirements are met on the current LTS-grade release.

---

## Table of Contents
1. [Features](#features)
2. [Tech Stack](#tech-stack)
3. [Screens / Modules](#screens--modules)
4. [Requirements](#requirements)
5. [Installation](#installation)
6. [Environment Setup](#environment-setup)
7. [Database Setup](#database-setup)
8. [Migrations & Seeders](#migrations--seeders)
9. [Running the App](#running-the-app)
10. [Login Credentials](#login-credentials)
11. [REST API](#rest-api)
12. [Testing](#testing)
13. [Folder Structure](#folder-structure)
14. [How Balances Work](#how-balances-work)
15. [Deployment Guide](#deployment-guide)

---

## Features

- **Authentication** – Register, Login (with *Remember Me*), Forgot/Reset Password, Change Password, Profile Update.
- **Role-Based Access Control** – `admin` (full access) and `staff` (customers, suppliers, entries, reports — no settings/users).
- **Customers & Suppliers** – Full CRUD, profile pages, ledger history, search, status filter, pagination.
- **Ledgers** – Customer & supplier ledgers, running balance statement, auto-provisioned primary ledger per party.
- **Transactions** – Credit / Debit / Payment with `cash, upi, bank, card, cheque` methods. Add / Edit / Delete with **atomic balance updates** via MySQL transactions.
- **Dashboard** – Stat cards (customers, suppliers, credit, debit, collection, outstanding) + **Chart.js** monthly chart + reminders + recent activity.
- **Reports** – Daily / Weekly / Monthly / Custom date range with credit, debit, collection and balance totals.
- **Exports** – **PDF** (`barryvdh/laravel-dompdf`) and **Excel** (`maatwebsite/excel`).
- **Reminders** – Upcoming & overdue payment reminders with email notification (logged in local).
- **Settings** – Company name, logo upload, phone, email, address, currency, timezone.
- **REST API** – Sanctum-secured endpoints for login, customers, suppliers, ledgers, transactions, reports.
- **Security** – CSRF, XSS escaping (Blade), authorization gates + policies, role middleware, Eloquent (SQL-injection safe), mass-assignment protection.
- **Responsive Mobile-First UI** – Collapsible sidebar, mobile drawer + bottom navigation, cards & responsive tables.

## Tech Stack

| Layer | Technology |
|-------|------------|
| Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL / MariaDB |
| Frontend | Bootstrap 5, Bootstrap Icons, Chart.js (CDN), Blade |
| Auth (API) | Laravel Sanctum |
| PDF | barryvdh/laravel-dompdf |
| Excel | maatwebsite/excel |
| Testing | PHPUnit |

## Screens / Modules

Login · Register · Dashboard · Customers · Suppliers · Ledgers · Transactions · Reminders · Reports · Settings · Users · Profile.

## Requirements

- PHP **8.3+** (8.4 supported) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd`/`zip` (for Excel).
- Composer 2.x
- MySQL 5.7+ / MariaDB 10.4+ (XAMPP works out of the box)
- (Optional) Node.js — only if you want to use Vite; this project uses CDN assets and needs **no build step**.

## Installation

```bash
# From the project root (e.g. c:\xampp\htdocs\MFNS)
composer create-project laravel/laravel khatabook-clone   # (already done)
cd khatabook-clone

composer install
```

If you cloned this repository instead, just run `composer install`.

## Environment Setup

```bash
# Copy the example env (already present as .env)
copy .env.example .env      # Windows
# cp .env.example .env      # macOS/Linux

php artisan key:generate
```

Edit `.env` and configure the database:

```dotenv
APP_NAME="Khatabook Clone"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=khatabook_clone
DB_USERNAME=root
DB_PASSWORD=
```

> Mail is set to the `log` driver by default, so password-reset links and reminder emails are written to `storage/logs/laravel.log`.

## Database Setup

Start MySQL in XAMPP, then create the database:

```sql
CREATE DATABASE khatabook_clone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Migrations & Seeders

```bash
php artisan migrate          # create all tables
php artisan db:seed          # seed admin/staff, settings, sample customers, suppliers, transactions, reminders

# or do both at once, dropping any existing tables:
php artisan migrate:fresh --seed
```

Then link the public storage (for uploaded logos):

```bash
php artisan storage:link
```

## Running the App

```bash
php artisan serve
# Visit http://127.0.0.1:8000
```

Using XAMPP/Apache directly? Point your browser to `http://localhost/MFNS/khatabook-clone/public`.

## Login Credentials

After seeding:

| Role  | Email                   | Password   |
|-------|-------------------------|------------|
| Admin | `admin@khatabook.test`  | `password` |
| Staff | `staff@khatabook.test`  | `password` |

> The **first** user created through public registration is automatically promoted to `admin`.

## REST API

All API routes are prefixed with `/api`. Authenticate with **Sanctum** bearer tokens.

```bash
# 1. Login -> returns a token
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@khatabook.test","password":"password"}'

# 2. Use the token
curl http://127.0.0.1:8000/api/customers \
  -H "Authorization: Bearer <TOKEN>" -H "Accept: application/json"
```

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/login` | Authenticate, returns token |
| GET | `/api/me` | Current user |
| POST | `/api/logout` | Revoke current token |
| GET/POST | `/api/customers` | List / create customers |
| GET/PUT/DELETE | `/api/customers/{id}` | Show / update / delete |
| GET/POST | `/api/suppliers` | List / create suppliers |
| GET/PUT/DELETE | `/api/suppliers/{id}` | Show / update / delete |
| GET/POST | `/api/ledgers` | List / create ledgers |
| GET/DELETE | `/api/ledgers/{id}` | Show / delete |
| GET/POST | `/api/transactions` | List / create transactions |
| GET/PUT/DELETE | `/api/transactions/{id}` | Show / update / delete |
| GET | `/api/reports?period=monthly` | Report summary + transactions |

## Testing

The suite uses an in-memory SQLite database (configured in `phpunit.xml`) and does not touch your MySQL data.

```bash
php artisan test
```

Covered: authentication, role-based access, customer & supplier CRUD, transactions + balance recalculation (unit + feature), reports & PDF export, and the REST API.

```
Tests:  36 passed (94 assertions)
```

## Folder Structure

```
app/
├── Exports/                 # ReportExport (Excel)
├── Helpers/helpers.php      # money(), currency_symbol(), app_setting()
├── Http/
│   ├── Controllers/         # Web controllers + Auth/ + Api/
│   ├── Middleware/          # RoleMiddleware
│   ├── Requests/            # Form Request validation
│   └── Resources/           # API JSON resources
├── Models/                  # User, Customer, Supplier, Ledger, Transaction, Reminder, Setting
├── Notifications/           # PaymentReminderNotification
├── Policies/                # Customer/Supplier/Transaction policies
├── Providers/               # AppServiceProvider (gates, pagination)
└── Services/                # LedgerService, TransactionService, ReportService, DashboardService
database/
├── factories/  ├── migrations/  └── seeders/
resources/views/
├── layouts/ (app, guest, partials)  ├── components/
├── auth/  dashboard.blade.php  customers/  suppliers/  ledgers/
├── transactions/  reminders/  reports/  settings/  users/  profile/
routes/  web.php  api.php
tests/  Unit/  Feature/
```

## How Balances Work

Each transaction recalculates its ledger and the owning party's balance **inside a database transaction** (`DB::transaction`):

- `total_amount`   = Σ credits
- `paid_amount`    = Σ debits + Σ payments
- `balance_amount` = credits − debits − payments
- party `current_balance` = `opening_balance` + Σ ledger balances

This keeps balances correct even after editing or deleting transactions.

## Deployment Guide

1. Set `APP_ENV=production`, `APP_DEBUG=false`, and a strong `APP_KEY` (`php artisan key:generate`).
2. Configure the production MySQL database in `.env`.
3. Install optimized dependencies:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
4. Cache framework files:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Run migrations: `php artisan migrate --force`
6. `php artisan storage:link`
7. Point your web server's document root to the **`public/`** directory and ensure `storage/` and `bootstrap/cache/` are writable.
8. Configure a real mail driver (SMTP) in `.env` for password resets and reminders.

---

**License:** MIT

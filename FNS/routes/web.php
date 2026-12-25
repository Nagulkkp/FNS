<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailyCollectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SheetController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:15,1');

    Route::get('register', [RegisterController::class, 'show'])->name('register');
    Route::post('register', [RegisterController::class, 'register'])->middleware('throttle:15,1');

    Route::get('forgot-password', [PasswordResetController::class, 'showLinkRequest'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:10,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/secondary', [DashboardController::class, 'secondary'])->name('dashboard.secondary');

    // Sheet switching (all active roles; Staff restricted to assigned sheets if set)
    Route::post('sheets/{sheet}/switch', [SheetController::class, 'switch'])->name('sheets.switch');

    // Profile & password
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

    // Customers & Suppliers (admin + staff)
    Route::get('customers/report', [CustomerController::class, 'report'])->name('customers.report')->middleware('can:manage-customers');
    Route::get('customers/report/export', [CustomerController::class, 'reportExport'])->name('customers.report.export')->middleware('can:manage-customers');
    Route::get('customers/report/export/pdf', [CustomerController::class, 'reportPdfExport'])->name('customers.report.export.pdf')->middleware('can:manage-customers');
    Route::get('customers/report/export/excel', [CustomerController::class, 'reportExcelExport'])->name('customers.report.export.excel')->middleware('can:manage-customers');
    Route::get('customers/sync-unpaid-nill/preview', [CustomerController::class, 'previewUnpaidNill'])->name('customers.sync-nill.preview')->middleware('can:manage-customers');
    Route::post('customers/sync-unpaid-nill', [CustomerController::class, 'syncUnpaidNill'])->name('customers.sync-nill')->middleware('can:manage-customers');
    Route::patch('customers/bulk-hide', [CustomerController::class, 'bulkToggleHidden'])->name('customers.bulk-hide')->middleware('can:manage-customers');
    Route::patch('customers/{customer}/toggle-hidden', [CustomerController::class, 'toggleHidden'])->name('customers.toggle-hidden')->middleware('can:manage-customers');
    Route::patch('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status')->middleware('can:manage-customers');
    Route::patch('customers/{customer}/location', [CustomerController::class, 'updateLocation'])->name('customers.update-location')->middleware('can:manage-customers');
    Route::patch('customers/{customer}/area', [CustomerController::class, 'updateArea'])->name('customers.update-area')->middleware('can:manage-customers');
    Route::patch('customers/{customer}/collectability', [CustomerController::class, 'updateCollectability'])->name('customers.update-collectability')->middleware('can:manage-customers');
    Route::get('customers/{customer}/panel', [CustomerController::class, 'transactionsPanel'])->name('customers.panel')->middleware('can:manage-customers');
    Route::get('customers/{customer}/inactive-transactions', [CustomerController::class, 'inactiveTransactions'])->name('customers.inactive-transactions')->middleware('can:manage-customers');
    Route::resource('customers', CustomerController::class)->middleware('can:manage-customers');
    Route::resource('suppliers', SupplierController::class)->middleware('can:manage-suppliers');

    // Ledgers
    Route::middleware('can:manage-ledgers')->group(function () {
        Route::get('ledgers', [LedgerController::class, 'index'])->name('ledgers.index');
        Route::get('ledgers/create', [LedgerController::class, 'create'])->name('ledgers.create');
        Route::post('ledgers', [LedgerController::class, 'store'])->name('ledgers.store');
        Route::get('ledgers/{ledger}', [LedgerController::class, 'show'])->name('ledgers.show');
        Route::delete('ledgers/{ledger}', [LedgerController::class, 'destroy'])->name('ledgers.destroy');
    });

    // Transactions
    Route::patch('transactions/{transaction}/toggle-active', [TransactionController::class, 'toggleActive'])->name('transactions.toggle-active')->middleware('can:manage-transactions');
    Route::resource('transactions', TransactionController::class)->except('show')->middleware('can:manage-transactions');

    // Daily Collection & Loans
    Route::middleware('can:manage-transactions')->group(function () {
        Route::get('collections', [DailyCollectionController::class, 'index'])->name('collections.index');
        Route::get('collections/simple', [DailyCollectionController::class, 'simple'])->name('collections.simple');
        Route::get('collections/customers/{customer}/loans', [DailyCollectionController::class, 'customerLoans'])->name('collections.customer-loans');
        Route::get('collections/quick-customers', [DailyCollectionController::class, 'quickCustomers'])->name('collections.quick-customers');
        Route::post('collections/quick-collect', [DailyCollectionController::class, 'quickCollect'])->name('collections.quick-collect');
        Route::post('collections/sync-loans', [DailyCollectionController::class, 'syncLoans'])->name('collections.sync-loans');
        Route::post('collections/{loan}/collect', [DailyCollectionController::class, 'collect'])->name('collections.collect');
        Route::get('collections/{loan}/today-entries', [DailyCollectionController::class, 'todayEntries'])->name('collections.today-entries');
        Route::patch('collections/entries/{transaction}', [DailyCollectionController::class, 'updateEntry'])->name('collections.update-entry');
        Route::delete('collections/entries/{transaction}', [DailyCollectionController::class, 'deleteEntry'])->name('collections.delete-entry');

        Route::get('loans/create', [LoanController::class, 'create'])->name('loans.create');
        Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
        Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
        Route::get('loans/{loan}/edit', [LoanController::class, 'edit'])->name('loans.edit');
        Route::put('loans/{loan}', [LoanController::class, 'update'])->name('loans.update');
        Route::delete('loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
        Route::post('loans/{loan}/complete', [LoanController::class, 'complete'])->name('loans.complete');
        Route::post('loans/{loan}/inactivate', [LoanController::class, 'inactivate'])->name('loans.inactivate');
        Route::post('loans/{loan}/reactivate', [LoanController::class, 'reactivate'])->name('loans.reactivate');
    });

    // Reminders
    Route::middleware('can:manage-reminders')->group(function () {
        Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
        Route::get('reminders/create', [ReminderController::class, 'create'])->name('reminders.create');
        Route::post('reminders', [ReminderController::class, 'store'])->name('reminders.store');
        Route::post('reminders/{reminder}/send', [ReminderController::class, 'send'])->name('reminders.send');
        Route::delete('reminders/{reminder}', [ReminderController::class, 'destroy'])->name('reminders.destroy');
    });

    // Reports
    Route::middleware('can:view-reports')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/today-collections', [ReportController::class, 'todayCollections'])->name('reports.today-collections');
        Route::get('reports/today-collections/export/pdf', [ReportController::class, 'exportTodayCollectionsPdf'])->name('reports.today-collections.pdf');
        Route::get('reports/today-collections/export/excel', [ReportController::class, 'exportTodayCollectionsExcel'])->name('reports.today-collections.excel');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    });

    // Settings, user management & import (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::resource('users', UserController::class)->except('show');

        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::post('import', [ImportController::class, 'store'])->name('import.store');
        Route::get('import/export', [ImportController::class, 'export'])->name('import.export');
        Route::delete('import', [ImportController::class, 'clearData'])->name('import.clear');
        Route::get('import/verify/{pdfImport}', [ImportController::class, 'verify'])->name('import.verify');
        Route::delete('import/{pdfImport}', [ImportController::class, 'destroyImport'])->name('import.destroy');

        Route::get('sheets', [SheetController::class, 'index'])->name('sheets.index');
        Route::post('sheets', [SheetController::class, 'store'])->name('sheets.store');
        Route::put('sheets/{sheet}', [SheetController::class, 'update'])->name('sheets.update');
        Route::delete('sheets/{sheet}', [SheetController::class, 'destroy'])->name('sheets.destroy');

        Route::resource('areas', AreaController::class)->except('show');
        Route::post('areas/reorder', [AreaController::class, 'reorder'])->name('areas.reorder');
    });
});

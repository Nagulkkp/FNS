<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('api.login');

Route::middleware(['auth:sanctum', 'active'])->name('api.')->group(function () {
    Route::get('me', [AuthController::class, 'me'])->name('me');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::apiResource('customers', CustomerController::class)->middleware('can:manage-customers');
    Route::apiResource('suppliers', SupplierController::class)->middleware('can:manage-suppliers');
    Route::apiResource('ledgers', LedgerController::class)->only(['index', 'store', 'show', 'destroy'])->middleware('can:manage-ledgers');
    Route::apiResource('transactions', TransactionController::class)->middleware('can:manage-transactions');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
});

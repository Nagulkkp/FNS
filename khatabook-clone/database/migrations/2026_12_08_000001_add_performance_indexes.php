<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes for hot query paths (customers, loans,
     * transactions, dashboard stats, reports, reminders, and areas).
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['is_hidden', 'status', 'current_balance'], 'customers_hidden_status_balance_idx');
            $table->index(['status', 'name'], 'customers_status_name_idx');
            $table->index('has_missing_amount', 'customers_missing_amount_idx');
        });

        Schema::table('ledgers', function (Blueprint $table) {
            $table->index(['customer_id', 'is_loan', 'status'], 'ledgers_customer_loan_status_idx');
            $table->index(['is_loan', 'status', 'balance_amount'], 'ledgers_loan_status_balance_idx');
            $table->index(['ledger_type', 'customer_id', 'supplier_id'], 'ledgers_type_parties_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(
                ['ledger_id', 'is_active', 'transaction_type', 'transaction_date', 'id'],
                'txns_ledger_active_type_date_id_idx'
            );
            $table->index(['is_active', 'transaction_date', 'id'], 'txns_active_date_id_idx');
            $table->index(['is_active', 'transaction_type', 'transaction_date'], 'txns_active_type_date_idx');
        });

        Schema::table('reminders', function (Blueprint $table) {
            $table->index(['status', 'reminder_date'], 'reminders_status_date_idx');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->index(['sort_order', 'code'], 'areas_sort_code_idx');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_hidden_status_balance_idx');
            $table->dropIndex('customers_status_name_idx');
            $table->dropIndex('customers_missing_amount_idx');
        });

        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropIndex('ledgers_customer_loan_status_idx');
            $table->dropIndex('ledgers_loan_status_balance_idx');
            $table->dropIndex('ledgers_type_parties_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('txns_ledger_active_type_date_id_idx');
            $table->dropIndex('txns_active_date_id_idx');
            $table->dropIndex('txns_active_type_date_idx');
        });

        Schema::table('reminders', function (Blueprint $table) {
            $table->dropIndex('reminders_status_date_idx');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropIndex('areas_sort_code_idx');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->index(['is_loan', 'status', 'id'], 'ledgers_loan_status_id_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['is_active', 'payment_method', 'transaction_date'], 'txns_active_method_date_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index(['area_id', 'status', 'is_hidden'], 'customers_area_status_hidden_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropIndex('ledgers_loan_status_id_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('txns_active_method_date_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_area_status_hidden_idx');
        });
    }
};

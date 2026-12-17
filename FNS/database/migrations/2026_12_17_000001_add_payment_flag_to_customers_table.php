<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('payment_flag', 24)->nullable()->after('has_missing_amount');
            $table->index('payment_flag', 'customers_payment_flag_idx');
        });

        // Backfill existing Missing / Nill customers to explicit 'not_payable' flag.
        DB::table('customers')
            ->where('has_missing_amount', true)
            ->update(['payment_flag' => 'not_payable']);
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_payment_flag_idx');
            $table->dropColumn('payment_flag');
        });
    }
};

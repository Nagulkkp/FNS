<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->decimal('discount_amount', 15, 2)->default(0)->after('principal_amount');
            $table->decimal('referral_bonus', 15, 2)->default(0)->after('discount_amount');
            $table->foreignId('referral_customer_id')
                ->nullable()
                ->after('referral_bonus')
                ->constrained('customers')
                ->nullOnDelete();
            $table->string('incentive_note', 255)->nullable()->after('referral_customer_id');

            $table->index(['is_loan', 'status', 'start_date'], 'ledgers_loan_status_start_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropIndex('ledgers_loan_status_start_idx');
            $table->dropConstrainedForeignId('referral_customer_id');
            $table->dropColumn(['discount_amount', 'referral_bonus', 'incentive_note']);
        });
    }
};

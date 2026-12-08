<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->boolean('is_loan')->default(false)->after('ledger_type');
            $table->decimal('principal_amount', 15, 2)->nullable()->after('total_amount');
            $table->enum('collection_type', ['daily', 'weekly'])->nullable()->default('daily')->after('principal_amount');
            $table->unsignedSmallInteger('period_days')->default(100)->after('collection_type');
            $table->date('start_date')->nullable()->after('period_days');
            $table->date('due_date')->nullable()->after('start_date');
            $table->enum('status', ['active', 'completed', 'inactive'])->default('active')->after('balance_amount');

            $table->index('is_loan');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropIndex(['is_loan']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'is_loan',
                'principal_amount',
                'collection_type',
                'period_days',
                'start_date',
                'due_date',
                'status',
            ]);
        });
    }
};

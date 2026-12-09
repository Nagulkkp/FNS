<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'collected_at')) {
                $table->timestamp('collected_at')->nullable()->after('transaction_date');
                $table->index('collected_at');
            }

            if (! Schema::hasColumn('transactions', 'collector_lat')) {
                $table->decimal('collector_lat', 10, 8)->nullable()->after('collected_at');
            }

            if (! Schema::hasColumn('transactions', 'collector_lng')) {
                $table->decimal('collector_lng', 11, 8)->nullable()->after('collector_lat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'collected_at')) {
                $table->dropIndex(['collected_at']);
                $table->dropColumn('collected_at');
            }
            if (Schema::hasColumn('transactions', 'collector_lat')) {
                $table->dropColumn('collector_lat');
            }
            if (Schema::hasColumn('transactions', 'collector_lng')) {
                $table->dropColumn('collector_lng');
            }
        });
    }
};

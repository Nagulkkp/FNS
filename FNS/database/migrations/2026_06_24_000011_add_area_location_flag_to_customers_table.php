<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete()->after('status');
            $table->decimal('latitude', 10, 7)->nullable()->after('area_id');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->boolean('has_missing_amount')->default(false)->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropColumn(['latitude', 'longitude', 'has_missing_amount']);
        });
    }
};

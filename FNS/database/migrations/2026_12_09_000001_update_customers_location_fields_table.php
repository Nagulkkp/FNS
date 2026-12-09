<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->change();
            } else {
                $table->decimal('latitude', 10, 8)->nullable()->after('area_id');
            }

            if (Schema::hasColumn('customers', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->change();
            } else {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }

            if (! Schema::hasColumn('customers', 'landmark')) {
                $table->string('landmark', 255)->nullable()->after('longitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'landmark')) {
                $table->dropColumn('landmark');
            }
            if (Schema::hasColumn('customers', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->change();
            }
            if (Schema::hasColumn('customers', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->change();
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE ledgers DROP CONSTRAINT IF EXISTS ledgers_collection_type_check');
            DB::statement("ALTER TABLE ledgers ALTER COLUMN collection_type TYPE VARCHAR(20)");
            DB::statement("ALTER TABLE ledgers ALTER COLUMN collection_type SET DEFAULT 'weekly'");
            DB::statement("ALTER TABLE ledgers ADD CONSTRAINT ledgers_collection_type_check CHECK (collection_type IS NULL OR collection_type IN ('daily', 'weekly', 'monthly'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE ledgers MODIFY collection_type ENUM('daily', 'weekly', 'monthly') NULL DEFAULT 'weekly'");
        } else {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->enum('collection_type', ['daily', 'weekly', 'monthly'])->nullable()->default('weekly')->change();
            });
        }

        // Existing imported/migrated loans defaulted to 'daily' (period_days=100),
        // whereas actual collections follow weekly 10-installment schedules.
        DB::table('ledgers')
            ->where('is_loan', true)
            ->where('collection_type', 'daily')
            ->where('period_days', 100)
            ->update(['collection_type' => 'weekly']);
    }

    public function down(): void
    {
        DB::table('ledgers')
            ->where('is_loan', true)
            ->where('collection_type', 'monthly')
            ->update(['collection_type' => 'weekly']);

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE ledgers DROP CONSTRAINT IF EXISTS ledgers_collection_type_check');
            DB::statement("ALTER TABLE ledgers ALTER COLUMN collection_type SET DEFAULT 'daily'");
            DB::statement("ALTER TABLE ledgers ADD CONSTRAINT ledgers_collection_type_check CHECK (collection_type IS NULL OR collection_type IN ('daily', 'weekly'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE ledgers MODIFY collection_type ENUM('daily', 'weekly') NULL DEFAULT 'daily'");
        } else {
            Schema::table('ledgers', function (Blueprint $table) {
                $table->enum('collection_type', ['daily', 'weekly'])->nullable()->default('daily')->change();
            });
        }
    }
};

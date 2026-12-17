<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expand users.role to support super_admin, admin, staff across drivers
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(24)');
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'staff'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('super_admin', 'admin', 'staff'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin', 'admin', 'staff') NOT NULL DEFAULT 'staff'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['super_admin', 'admin', 'staff'])->default('staff')->change();
            });
        }

        // 2. Create sheets table (Khatabook-style books/sheets)
        Schema::create('sheets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 30)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Optional per-user sheet assignment pivot (used to restrict staff/admin to specific sheets)
        Schema::create('sheet_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_id')->constrained('sheets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['sheet_id', 'user_id']);
        });

        // 4. Create the default 'FNS' sheet so all existing data belongs to FNS
        $now = now()->toDateTimeString();
        $defaultSheetId = DB::table('sheets')->insertGetId([
            'name'        => 'FNS',
            'code'        => 'FNS',
            'description' => 'Default FNS Sheet',
            'is_default'  => true,
            'status'      => 'active',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        // 5. Add sheet_id to every domain table and backfill existing rows to FNS
        $tables = ['areas', 'customers', 'suppliers', 'ledgers', 'transactions', 'reminders', 'pdf_imports'];
        foreach ($tables as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                $table->foreignId('sheet_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('sheets')
                    ->cascadeOnDelete();
                $table->index('sheet_id', "{$tbl}_sheet_id_idx");
            });

            DB::table($tbl)->whereNull('sheet_id')->update(['sheet_id' => $defaultSheetId]);
        }

        // 6. Scope unique codes per sheet so new sheets start fresh from CUST-00001 / LED-000001 / TXN-00000001
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->unique(['sheet_id', 'code'], 'areas_sheet_code_unique');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['customer_code']);
            $table->unique(['sheet_id', 'customer_code'], 'customers_sheet_code_unique');
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['supplier_code']);
            $table->unique(['sheet_id', 'supplier_code'], 'suppliers_sheet_code_unique');
        });
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropUnique(['ledger_no']);
            $table->unique(['sheet_id', 'ledger_no'], 'ledgers_sheet_no_unique');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['transaction_no']);
            $table->unique(['sheet_id', 'transaction_no'], 'transactions_sheet_no_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_sheet_no_unique');
            $table->unique('transaction_no');
        });
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropUnique('ledgers_sheet_no_unique');
            $table->unique('ledger_no');
        });
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique('suppliers_sheet_code_unique');
            $table->unique('supplier_code');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_sheet_code_unique');
            $table->unique('customer_code');
        });
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique('areas_sheet_code_unique');
            $table->unique('code');
        });

        foreach (['pdf_imports', 'reminders', 'transactions', 'ledgers', 'suppliers', 'customers', 'areas'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                $table->dropIndex("{$tbl}_sheet_id_idx");
                $table->dropConstrainedForeignId('sheet_id');
            });
        }

        Schema::dropIfExists('sheet_user');
        Schema::dropIfExists('sheets');
    }
};

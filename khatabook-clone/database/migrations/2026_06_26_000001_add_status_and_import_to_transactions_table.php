<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('note');
            $table->foreignId('pdf_import_id')->nullable()->after('created_by')
                ->constrained('pdf_imports')->nullOnDelete();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pdf_import_id');
            $table->dropIndex(['is_active']);
            $table->dropColumn('is_active');
        });
    }
};

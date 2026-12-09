<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no')->unique();
            $table->foreignId('ledger_id')->constrained('ledgers')->cascadeOnDelete();
            $table->enum('transaction_type', ['credit', 'debit', 'payment']);
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['cash', 'upi', 'bank', 'card', 'cheque'])->default('cash');
            $table->date('transaction_date');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('transaction_type');
            $table->index('transaction_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

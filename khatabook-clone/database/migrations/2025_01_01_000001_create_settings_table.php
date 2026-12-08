<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('Khatabook Clone');
            $table->string('company_phone', 20)->nullable();
            $table->string('company_email')->nullable();
            $table->text('company_address')->nullable();
            $table->string('logo')->nullable();
            $table->string('currency', 10)->default('INR');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

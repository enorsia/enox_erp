<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_code', 30)->unique();
            $table->string('account_name', 150);
            $table->foreignId('parent_id')->nullable()->constrained('acc_accounts')->restrictOnDelete();
            $table->string('account_type', 20);
            $table->string('normal_balance', 10);
            $table->unsignedTinyInteger('level')->default(1);
            $table->boolean('is_group')->default(true);
            $table->string('cash_bank_type', 10)->nullable();
            $table->foreignId('office_id')->nullable()->constrained('acc_offices')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->string('system_key', 80)->nullable()->unique();
            $table->timestamps();

            $table->index(['account_type', 'is_group']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_accounts');
    }
};
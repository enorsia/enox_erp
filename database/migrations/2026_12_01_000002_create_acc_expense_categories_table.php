<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('acc_expense_categories');
            $table->foreignId('acc_office_id')->constrained('acc_offices');
            $table->string('name');
            $table->string('code', 6)->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->enum('type', ['opex', 'capex', 'deposit', 'tax', 'transfer', 'advance'])->default('opex');
            $table->enum('default_settlement', ['cash_out', 'netted_from_payout'])->default('cash_out');
            $table->boolean('is_recurring')->default(false);
            $table->decimal('recurring_amount', 14, 2)->nullable();
            $table->char('recurring_currency', 3)->nullable();
            $table->boolean('is_system_fed')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unsignedBigInteger('parent_key')->storedAs('IFNULL(parent_id, 0)');
            $table->unique(['acc_office_id', 'parent_key', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_expense_categories');
    }
};
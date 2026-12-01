<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('acc_expense_categories');
            $table->date('expense_date');
            $table->date('period_month');
            $table->decimal('original_amount', 14, 2);
            $table->char('currency', 3);
            $table->decimal('fx_rate', 14, 6);
            $table->decimal('amount_gbp', 14, 4);
            $table->decimal('amount_bdt', 14, 4);
            $table->enum('settlement', ['cash_out', 'netted_from_payout'])->default('cash_out');
            $table->string('payment_method', 30)->nullable();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->enum('source', ['manual', 'import', 'system'])->default('manual');
            $table->string('source_ref')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['period_month', 'category_id']);
            $table->index('expense_date');
        });

        Schema::create('acc_expense_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acc_expense_id')->constrained('acc_expenses')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->unsignedInteger('size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_expense_attachments');
        Schema::dropIfExists('acc_expenses');
    }
};
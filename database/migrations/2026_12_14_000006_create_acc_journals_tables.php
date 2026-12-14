<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_journals', function (Blueprint $table) {
            $table->id();
            $table->string('journal_number', 40);
            $table->foreignId('office_id')->constrained('acc_offices')->restrictOnDelete();
            $table->foreignId('financial_year_id')->constrained('acc_financial_years')->restrictOnDelete();
            $table->foreignId('fiscal_period_id')->constrained('acc_fiscal_periods')->restrictOnDelete();
            $table->date('journal_date');
            $table->char('currency_code', 3);
            $table->decimal('exchange_rate_to_gbp', 18, 10);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id');
            $table->text('narration')->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->foreignId('reverses_journal_id')->nullable()->constrained('acc_journals')->restrictOnDelete();
            $table->foreignId('posted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('posted_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['office_id', 'journal_number']);
            $table->unique(['source_type', 'source_id', 'office_id']);
            $table->unique('reverses_journal_id');
            $table->index('journal_date');
            $table->index(['office_id', 'financial_year_id']);
        });

        Schema::create('acc_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('acc_journals')->restrictOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->foreignId('account_id')->constrained('acc_accounts')->restrictOnDelete();
            $table->foreignId('office_id')->constrained('acc_offices')->restrictOnDelete();
            $table->date('journal_date');
            $table->string('description', 255)->nullable();
            $table->decimal('debit_amount', 20, 4)->default(0);
            $table->decimal('credit_amount', 20, 4)->default(0);
            $table->decimal('debit_base_amount', 20, 4)->default(0);
            $table->decimal('credit_base_amount', 20, 4)->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['journal_id', 'line_number']);
            $table->index(['account_id', 'journal_date']);
            $table->index(['office_id', 'account_id', 'journal_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_journal_lines');
        Schema::dropIfExists('acc_journals');
    }
};
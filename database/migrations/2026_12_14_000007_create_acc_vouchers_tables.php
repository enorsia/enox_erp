<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_type_id')->constrained('acc_voucher_types')->restrictOnDelete();
            $table->foreignId('office_id')->constrained('acc_offices')->restrictOnDelete();
            $table->foreignId('financial_year_id')->constrained('acc_financial_years')->restrictOnDelete();
            $table->foreignId('fiscal_period_id')->constrained('acc_fiscal_periods')->restrictOnDelete();
            $table->string('voucher_number', 40)->nullable();
            $table->date('voucher_date');
            $table->char('currency_code', 3);
            $table->decimal('exchange_rate_to_gbp', 18, 10);
            $table->foreignId('cash_bank_account_id')->nullable()->constrained('acc_accounts')->restrictOnDelete();
            $table->foreignId('to_cash_bank_account_id')->nullable()->constrained('acc_accounts')->restrictOnDelete();
            $table->text('narration')->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('reverses_voucher_id')->nullable()->constrained('acc_vouchers')->restrictOnDelete();
            $table->foreignId('journal_id')->nullable()->constrained('acc_journals')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['office_id', 'voucher_number']);
            $table->unique('reverses_voucher_id');
            $table->unique('journal_id');
            $table->index(['status', 'voucher_date']);
            $table->index(['office_id', 'financial_year_id']);
        });

        Schema::create('acc_voucher_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('acc_vouchers')->restrictOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->foreignId('account_id')->constrained('acc_accounts')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->decimal('debit_amount', 20, 4)->default(0);
            $table->decimal('credit_amount', 20, 4)->default(0);
            $table->decimal('debit_base_amount', 20, 4)->default(0);
            $table->decimal('credit_base_amount', 20, 4)->default(0);
            $table->boolean('is_system_generated')->default(false);
            $table->timestamps();

            $table->unique(['voucher_id', 'line_number']);
            $table->index('account_id');
        });

        Schema::create('acc_voucher_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->constrained('acc_offices')->restrictOnDelete();
            $table->foreignId('financial_year_id')->constrained('acc_financial_years')->restrictOnDelete();
            $table->foreignId('voucher_type_id')->constrained('acc_voucher_types')->restrictOnDelete();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['office_id', 'financial_year_id', 'voucher_type_id'], 'uq_acc_voucher_sequences');
        });

        Schema::create('acc_voucher_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('acc_vouchers')->restrictOnDelete();
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_voucher_attachments');
        Schema::dropIfExists('acc_voucher_sequences');
        Schema::dropIfExists('acc_voucher_lines');
        Schema::dropIfExists('acc_vouchers');
    }
};
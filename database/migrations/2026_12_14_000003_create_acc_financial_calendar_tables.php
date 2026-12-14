<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_financial_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->string('year_label', 10)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('open');
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('acc_fiscal_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained('acc_financial_years')->restrictOnDelete();
            $table->unsignedTinyInteger('period_number');
            $table->string('name', 30);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('open');
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['financial_year_id', 'period_number']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_fiscal_periods');
        Schema::dropIfExists('acc_financial_years');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->char('currency_code', 3);
            $table->foreignId('fiscal_period_id')->constrained('acc_fiscal_periods')->restrictOnDelete();
            $table->decimal('rate_to_gbp', 18, 10);
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['currency_code', 'fiscal_period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_exchange_rates');
    }
};
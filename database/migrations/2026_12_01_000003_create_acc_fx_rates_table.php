<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_fx_rates', function (Blueprint $table) {
            $table->id();
            $table->char('currency', 3);
            $table->date('period_month');
            $table->decimal('units_per_gbp', 14, 6);
            $table->string('source', 50)->nullable();
            $table->timestamps();

            $table->unique(['currency', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_fx_rates');
    }
};
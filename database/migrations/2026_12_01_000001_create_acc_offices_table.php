<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_offices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('code', 6)->unique();
            $table->char('currency', 3)->default('GBP');
            $table->char('country_code', 4);
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('acc_offices');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_offices');
    }
};
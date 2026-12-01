<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->string('payout_channel', 40)->nullable()->after('related_expense_id');
            $table->date('payout_period')->nullable()->after('payout_channel');
            $table->string('payout_reference', 255)->nullable()->after('payout_period');
        });
    }

    public function down(): void
    {
        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->dropColumn(['payout_channel', 'payout_period', 'payout_reference']);
        });
    }
};
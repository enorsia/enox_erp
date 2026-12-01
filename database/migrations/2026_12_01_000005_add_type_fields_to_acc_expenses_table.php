<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->date('tax_period')->nullable()->after('period_month');
            $table->string('po_number', 100)->nullable()->after('reference');
            $table->string('asset_reference', 100)->nullable()->after('po_number');
            $table->string('counterparty', 255)->nullable()->after('asset_reference');
            $table->foreignId('transfer_from_office_id')->nullable()->after('counterparty')->constrained('acc_offices');
            $table->foreignId('transfer_to_office_id')->nullable()->after('transfer_from_office_id')->constrained('acc_offices');
            $table->foreignId('related_expense_id')->nullable()->after('transfer_to_office_id')->constrained('acc_expenses');
        });
    }

    public function down(): void
    {
        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('related_expense_id');
            $table->dropConstrainedForeignId('transfer_to_office_id');
            $table->dropConstrainedForeignId('transfer_from_office_id');
            $table->dropColumn([
                'tax_period',
                'po_number',
                'asset_reference',
                'counterparty',
            ]);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acc_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_expense_id')->unique()->constrained('acc_expenses');
            $table->foreignId('acc_office_id')->constrained('acc_offices');
            $table->string('name');
            $table->decimal('capitalized_amount_gbp', 14, 4);
            $table->decimal('capitalized_amount_bdt', 14, 4);
            $table->decimal('residual_value_gbp', 14, 4)->default(0);
            $table->unsignedSmallInteger('useful_life_months');
            $table->date('depreciation_start');
            $table->decimal('monthly_amount_gbp', 14, 4);
            $table->decimal('monthly_amount_bdt', 14, 4);
            $table->decimal('accumulated_depreciation_gbp', 14, 4)->default(0);
            $table->decimal('accumulated_depreciation_bdt', 14, 4)->default(0);
            $table->decimal('nbv_gbp', 14, 4);
            $table->decimal('nbv_bdt', 14, 4);
            $table->enum('status', ['active', 'fully_depreciated', 'disposed'])->default('active');
            $table->timestamps();
        });

        Schema::create('acc_asset_depreciation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acc_asset_id')->constrained('acc_assets')->cascadeOnDelete();
            $table->date('period_month');
            $table->decimal('amount_gbp', 14, 4);
            $table->decimal('amount_bdt', 14, 4);
            $table->foreignId('acc_expense_id')->nullable()->constrained('acc_expenses');
            $table->enum('status', ['pending', 'posted', 'skipped'])->default('pending');
            $table->timestamps();

            $table->unique(['acc_asset_id', 'period_month']);
        });

        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->boolean('is_capitalized')->default(false)->after('source_ref');
            $table->foreignId('acc_asset_id')->nullable()->after('is_capitalized')->constrained('acc_assets');
        });
    }

    public function down(): void
    {
        Schema::table('acc_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('acc_asset_id');
            $table->dropColumn('is_capitalized');
        });
        Schema::dropIfExists('acc_asset_depreciation_lines');
        Schema::dropIfExists('acc_assets');
    }
};
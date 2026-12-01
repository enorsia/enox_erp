<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parent: PFD Enorsia UK LTD (company). Children: UK Office, BD Office.
        // Categories attach to a CHILD office (UK/BD), never to the parent company.
        Schema::create('acc_offices', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50);
            $t->string('code', 6)->unique();              // string keeps leading zeros
            $t->char('currency', 3)->default('GBP');      // default entry currency: BDT for BD, GBP for UK
            $t->foreignId('parent_id')->nullable()->constrained('acc_offices');
            $t->timestamps();
        });

        // Tree: Category > (sub-group) > Item. Only leaf rows take expenses.
        Schema::create('acc_expense_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('acc_expense_categories');
            $t->foreignId('acc_office_id')->constrained('acc_offices');   // required, set on every node
            $t->string('name');
            $t->string('code', 6)->unique();
            $t->unsignedSmallInteger('sort')->default(0);

            // Item settings. Copy the parent's values into a new child when it is created.
            $t->enum('type', ['opex','capex','deposit','tax','transfer','advance'])->default('opex');
            $t->enum('default_settlement', ['cash_out','netted_from_payout'])->default('cash_out');
            $t->boolean('is_recurring')->default(false);
            $t->decimal('recurring_amount', 14, 2)->nullable();
            $t->char('recurring_currency', 3)->nullable();
            $t->boolean('is_system_fed')->default(false);  // Google/Meta ads fed from EnoxSuite, hidden in the entry form
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            // MySQL treats NULL as distinct in unique keys, so root rows (parent_id NULL) could be
            // duplicated. This generated column turns NULL into 0 so the unique key works for roots too.
            $t->unsignedBigInteger('parent_key')->storedAs('IFNULL(parent_id, 0)');
            $t->unique(['acc_office_id', 'parent_key', 'name']);
        });

        Schema::create('acc_fx_rates', function (Blueprint $t) {
            $t->id();
            $t->char('currency', 3);                  // BDT (GBP is implicit 1)
            $t->date('period_month');                 // first day of month
            $t->decimal('units_per_gbp', 14, 6);      // 166.000000 = BDT per 1 GBP
            $t->string('source', 50)->nullable();
            $t->timestamps();
            $t->unique(['currency', 'period_month']);
        });

        Schema::create('acc_expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('acc_expense_categories'); // the ITEM (leaf) row
            $t->date('expense_date');
            $t->date('period_month');                 // first day of reporting month
            $t->decimal('original_amount', 14, 2);    // negative allowed (refunds/credits)
            $t->char('currency', 3);                  // BDT / GBP / ...
            $t->decimal('fx_rate', 14, 6);            // units_per_gbp used (1 for GBP)
            $t->decimal('amount_gbp', 14, 4);         // original / fx_rate, 4dp so totals reconcile
            $t->decimal('amount_bdt', 14, 4);         // needs the month's BDT rate, even for GBP entries; block save if missing
            $t->enum('settlement', ['cash_out','netted_from_payout'])->default('cash_out');
            $t->string('payment_method', 30)->nullable();   // bank, card, cash, bkash...
            $t->string('reference')->nullable();            // invoice / voucher / PO no.
            $t->text('notes')->nullable();
            $t->enum('source', ['manual','import','system'])->default('manual');
            $t->string('source_ref')->nullable()->unique(); // "Expenses 26-27!D87" -> idempotent import
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();

            $t->index(['period_month', 'category_id']);
            $t->index('expense_date');
        });

        Schema::create('acc_expense_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('acc_expense_id')->constrained('acc_expenses')->cascadeOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->unsignedInteger('size')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_expense_attachments');
        Schema::dropIfExists('acc_expenses');
        Schema::dropIfExists('acc_fx_rates');
        Schema::dropIfExists('acc_expense_categories');
        Schema::dropIfExists('acc_offices');
    }
};

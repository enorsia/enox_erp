<?php

namespace App\Console\Commands;

use App\Models\Accounting\AccAsset;
use App\Models\Accounting\AccAssetDepreciationLine;
use App\Models\Accounting\AccExpense;
use App\Models\Accounting\AccExpenseAttachment;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccFxRate;
use App\Models\Accounting\AccOffice;
use Database\Seeders\AccExpenseCategorySeeder;
use Database\Seeders\AccOfficeSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetAccountingModule extends Command
{
    protected $signature = 'accounting:reset
                            {--force : Skip confirmation}';

    protected $description = 'Delete all accounting module data and re-seed offices and expense categories';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This permanently deletes ALL expenses, assets, FX rates, and categories. Continue?')) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        $this->info('Resetting accounting module…');

        DB::transaction(function (): void {
            $this->purgeTransactionalData();
            $this->purgeReferenceData();
        });

        $this->info('Re-seeding offices and expense categories…');
        $this->call(AccOfficeSeeder::class);
        $this->call(AccExpenseCategorySeeder::class);

        $this->newLine();
        $this->table(
            ['Entity', 'Count'],
            [
                ['Offices', (string) AccOffice::query()->count()],
                ['Expense categories', (string) AccExpenseCategory::query()->count()],
                ['Expenses', (string) AccExpense::withTrashed()->count()],
                ['Assets', (string) AccAsset::query()->count()],
                ['FX rates', (string) AccFxRate::query()->count()],
            ]
        );

        $this->info('Accounting module reset complete. You can test from a clean slate.');

        return self::SUCCESS;
    }

    private function purgeTransactionalData(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            AccExpense::query()->withTrashed()->update([
                'related_expense_id' => null,
                'acc_asset_id' => null,
            ]);

            AccAssetDepreciationLine::query()->delete();
            AccExpenseAttachment::query()->delete();
            AccAsset::query()->delete();
            AccExpense::query()->withTrashed()->forceDelete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function purgeReferenceData(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            AccFxRate::query()->delete();
            AccExpenseCategory::query()->delete();
            AccOffice::query()->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
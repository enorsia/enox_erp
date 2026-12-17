<?php

namespace App\Console\Commands;

use App\Support\AccountingDatabase;
use Database\Seeders\AccChartOfAccountsSeeder;
use Database\Seeders\AccExchangeRateSeeder;
use Database\Seeders\AccFinancialCalendarSeeder;
use Database\Seeders\AccOfficeSeeder;
use Database\Seeders\AccVoucherTypeSeeder;
use Illuminate\Console\Command;

class ReseedAccountingCommand extends Command
{
    protected $signature = 'accounting:reseed
                            {--force : Confirm emptying all acc_* tables and re-seeding}';

    protected $description = 'Truncate all acc_* tables, then seed offices, chart (from Excel), calendar, exchange rates, and voucher types';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('This deletes all accounting data (vouchers, journals, accounts, offices, etc.).');
            $this->line('Re-run with --force to continue.');

            return self::FAILURE;
        }

        $this->info('Truncating acc_* tables…');
        AccountingDatabase::truncateAll();

        $this->info('Seeding accounting modules…');
        $this->call('db:seed', [
            '--class' => AccOfficeSeeder::class,
            '--force' => true,
        ]);
        $this->call('db:seed', [
            '--class' => AccChartOfAccountsSeeder::class,
            '--force' => true,
        ]);
        $this->call('db:seed', [
            '--class' => AccFinancialCalendarSeeder::class,
            '--force' => true,
        ]);
        $this->call('db:seed', [
            '--class' => AccExchangeRateSeeder::class,
            '--force' => true,
        ]);
        $this->call('db:seed', [
            '--class' => AccVoucherTypeSeeder::class,
            '--force' => true,
        ]);

        $this->info('Accounting reseed complete.');

        return self::SUCCESS;
    }
}
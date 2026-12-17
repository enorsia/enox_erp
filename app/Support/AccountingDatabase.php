<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingDatabase
{
    /**
     * Child tables first. All `acc_*` application tables.
     *
     * @var list<string>
     */
    public const TABLES = [
        'acc_voucher_status_logs',
        'acc_voucher_attachments',
        'acc_voucher_lines',
        'acc_vouchers',
        'acc_journal_lines',
        'acc_journals',
        'acc_voucher_sequences',
        'acc_voucher_types',
        'acc_exchange_rates',
        'acc_fiscal_periods',
        'acc_financial_years',
        'acc_accounts',
        'acc_offices',
    ];

    public static function truncateAll(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
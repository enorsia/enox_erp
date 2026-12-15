<?php

namespace Database\Seeders;

use App\Models\Accounting\AccVoucherType;
use Illuminate\Database\Seeder;

class AccVoucherTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'cash_payment', 'name' => 'Cash Payment', 'group_code' => 'cash', 'prefix' => 'CPV', 'sort_order' => 1, 'is_active' => false],
            ['code' => 'cash_receipt', 'name' => 'Cash Receipt', 'group_code' => 'cash', 'prefix' => 'CRV', 'sort_order' => 2, 'is_active' => false],
            ['code' => 'bank_payment', 'name' => 'Bank Payment', 'group_code' => 'bank', 'prefix' => 'BPV', 'sort_order' => 3, 'is_active' => true],
            ['code' => 'bank_receipt', 'name' => 'Bank Receipt', 'group_code' => 'bank', 'prefix' => 'BRV', 'sort_order' => 4, 'is_active' => true],
            ['code' => 'journal_income', 'name' => 'Journal Income', 'group_code' => 'journal', 'prefix' => 'JIV', 'sort_order' => 5, 'is_active' => true],
            ['code' => 'journal_receivable', 'name' => 'Journal Receivables', 'group_code' => 'journal', 'prefix' => 'JRV', 'sort_order' => 6, 'is_active' => true],
            ['code' => 'journal_payable', 'name' => 'Journal Payables', 'group_code' => 'journal', 'prefix' => 'JPV', 'sort_order' => 7, 'is_active' => true],
            ['code' => 'journal_adjustment', 'name' => 'Journal Adjustments', 'group_code' => 'journal', 'prefix' => 'JAV', 'sort_order' => 8, 'is_active' => true],
            ['code' => 'contra_cash_to_bank', 'name' => 'Cash to Bank', 'group_code' => 'contra', 'prefix' => 'CCBV', 'sort_order' => 9, 'is_active' => false],
            ['code' => 'contra_bank_to_cash', 'name' => 'Bank to Cash', 'group_code' => 'contra', 'prefix' => 'CBCV', 'sort_order' => 10, 'is_active' => false],
            ['code' => 'contra_bank_to_bank', 'name' => 'Bank to Bank', 'group_code' => 'contra', 'prefix' => 'CBBV', 'sort_order' => 11, 'is_active' => true],
            ['code' => 'contra_cash_to_cash', 'name' => 'Cash to Cash', 'group_code' => 'contra', 'prefix' => 'CCCV', 'sort_order' => 12, 'is_active' => false],
        ];

        foreach ($types as $type) {
            AccVoucherType::query()->updateOrCreate(
                ['code' => $type['code']],
                array_merge($type, ['is_system' => true])
            );
        }

        $this->command?->info('Seeded 12 acc_voucher_types (cash-dependent types inactive until a cash account exists).');
    }
}
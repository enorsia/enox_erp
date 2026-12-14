<?php

namespace Database\Seeders;

use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccFinancialCalendarSeeder extends Seeder
{
    /** @var array<int, string> start calendar year => 1 October start date */
    private array $years = [
        2022 => '2022-10-01',
        2023 => '2023-10-01',
        2024 => '2024-10-01',
        2025 => '2025-10-01',
        2026 => '2026-10-01',
    ];

    public function run(): void
    {
        if ($this->calendarInSync()) {
            $this->command?->info('Financial calendar already has FY 2022–2026 with periods.');

            return;
        }

        if ($this->hasVoucherData()) {
            $this->command?->error('Calendar seed skipped: vouchers already use financial years. Add missing years manually.');

            return;
        }

        DB::transaction(function () {
            AccFiscalPeriod::query()->delete();
            AccFinancialYear::query()->delete();

            foreach ($this->years as $startDate) {
                AccFinancialYear::createWithPeriods($startDate);
            }
        });

        $this->command?->info('Seeded financial years FY 2022–2027 (labels 2022–2026), 12 periods each.');
    }

    private function calendarInSync(): bool
    {
        foreach (array_keys($this->years) as $label) {
            if (! AccFinancialYear::query()->where('year_label', (string) $label)->exists()) {
                return false;
            }
        }

        return AccFinancialYear::query()->count() === count($this->years)
            && AccFiscalPeriod::query()->count() === count($this->years) * 12;
    }

    private function hasVoucherData(): bool
    {
        if (! Schema::hasTable('acc_vouchers')) {
            return false;
        }

        return DB::table('acc_vouchers')->exists();
    }
}
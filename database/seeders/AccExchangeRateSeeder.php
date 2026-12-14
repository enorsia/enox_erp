<?php

namespace Database\Seeders;

use App\Models\Accounting\AccExchangeRate;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\User;
use Illuminate\Database\Seeder;

class AccExchangeRateSeeder extends Seeder
{
    private const BDT_PER_GBP = 166.66;

    public function run(): void
    {
        $user = User::query()->orderBy('id')->first();

        if (! $user) {
            $this->command?->error('Exchange rate seed skipped: no user found for created_by.');

            return;
        }

        $periods = AccFiscalPeriod::query()->orderBy('start_date')->get();

        if ($periods->isEmpty()) {
            $this->command?->warn('Exchange rate seed skipped: run AccFinancialCalendarSeeder first.');

            return;
        }

        $created = 0;
        $note = 'Seeded default: BDT ' . self::BDT_PER_GBP . ' per £1';

        foreach ($periods as $period) {
            $exists = AccExchangeRate::query()
                ->where('currency_code', AccExchangeRate::CURRENCY_BDT)
                ->where('fiscal_period_id', $period->id)
                ->exists();

            if ($exists) {
                continue;
            }

            AccExchangeRate::createBdtRate(
                $period->id,
                self::BDT_PER_GBP,
                $note,
                (int) $user->id,
                true
            );

            $created++;
        }

        $this->command?->info("Exchange rates: {$created} created, " . ($periods->count() - $created) . ' already existed.');
    }
}
<?php

namespace Database\Seeders;

use App\Models\AccAccount;
use App\Models\AccExpense;
use Illuminate\Database\Seeder;

class ChartExpenseSeeder extends Seeder
{
    public function run(): void
    {
        $accountIds = AccAccount::query()
            ->where('is_posting', true)
            ->pluck('id');

        if ($accountIds->isEmpty()) {
            $this->command?->error('No posting accounts found. Run ChartAccountSeeder first.');

            return;
        }

        $now = now();
        $rows = [];

        foreach ($accountIds as $accountId) {
            for ($month = 1; $month <= 12; $month++) {
                $daysInMonth = (int) date('t', strtotime(sprintf('2026-%02d-01', $month)));
                $days = range(1, $daysInMonth);
                shuffle($days);
                $days = array_slice($days, 0, random_int(10, min(20, $daysInMonth)));

                foreach ($days as $day) {
                    $rows[] = [
                        'account_id' => $accountId,
                        'expense_date' => sprintf('2026-%02d-%02d', $month, $day),
                        'amount' => random_int(1000, 250000) / 100,
                        'note' => null,
                        'is_published' => random_int(0, 1),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            AccExpense::query()->insert($chunk);
        }

        $this->command?->info('Seeded ' . count($rows) . ' expenses for ' . $accountIds->count() . ' posting accounts.');
    }
}

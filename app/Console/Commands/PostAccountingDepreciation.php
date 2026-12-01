<?php

namespace App\Console\Commands;

use App\Services\Accounting\AccAssetDepreciationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class PostAccountingDepreciation extends Command
{
    protected $signature = 'accounting:post-depreciation
                            {--year= : Calendar year (default: current year)}
                            {--month= : Calendar month 1–12 (default: current month)}
                            {--office= : Optional acc_office_id}
                            {--previous : Post for the previous calendar month instead of current}';

    protected $description = 'Post pending asset depreciation lines as system opex for a given month';

    public function handle(AccAssetDepreciationService $service): int
    {
        $tz = config('accounting.depreciation_schedule.timezone', config('app.timezone', 'UTC'));

        if ($this->option('previous')) {
            $period = Carbon::now($tz)->subMonth()->startOfMonth();
        } elseif ($this->option('year') && $this->option('month')) {
            $period = Carbon::create(
                (int) $this->option('year'),
                (int) $this->option('month'),
                1,
                0,
                0,
                0,
                $tz
            )->startOfMonth();
        } else {
            $period = Carbon::now($tz)->startOfMonth();
        }

        $officeId = $this->option('office') !== null && $this->option('office') !== ''
            ? (int) $this->option('office')
            : null;

        $this->info('Posting depreciation for '.$period->format('F Y').($officeId ? " (office #{$officeId})" : ' (all offices)').'…');

        try {
            $result = $service->postDepreciationForPeriod($period, $officeId);
        } catch (ValidationException $e) {
            $messages = collect($e->errors())->flatten()->implode(' ');
            $this->error($messages);

            return self::FAILURE;
        }

        $this->info("Posted: {$result['posted']}, skipped: {$result['skipped']}");

        return self::SUCCESS;
    }
}
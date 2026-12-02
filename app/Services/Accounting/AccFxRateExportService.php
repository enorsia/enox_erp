<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccFxRate;
use App\Services\Exports\Async\OpenSpoutXlsxWriter;
use App\Services\Exports\Async\SpreadsheetWriterProfile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccFxRateExportService
{
    /** @var list<string> */
    private const HEADINGS = [
        'SL.',
        'Period',
        'Currency',
        'Units per 1 GBP',
        'Source',
    ];

    /**
     * @param  list<AccFxRate>  $rates
     */
    public function download(array $rates, string $filterSummary): BinaryFileResponse
    {
        $profile = SpreadsheetWriterProfile::accountingFxRates(self::HEADINGS);
        $months = config('constants.months', []);

        $tempPath = storage_path('app/temp/acc-fx-rates-'.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader(self::HEADINGS, [
            'filter_summary' => $filterSummary,
        ]);

        $rows = [];
        $sl = 0;
        foreach ($rates as $rate) {
            $sl++;
            $period = $rate->period_month;
            $periodLabel = ($months[$period->month] ?? $period->format('m')).' '.$period->format('Y');

            $rows[] = [
                $sl,
                $periodLabel,
                (string) $rate->currency,
                number_format((float) $rate->units_per_gbp, 6, '.', ''),
                (string) ($rate->source ?? '—'),
            ];
        }

        $writer->writeRows($rows);
        $writer->close();

        $filename = 'Conversion Rates '.now()->format('Y-m-d').'.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
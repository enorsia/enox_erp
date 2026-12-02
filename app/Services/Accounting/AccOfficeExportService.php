<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccOffice;
use App\Services\Exports\Async\OpenSpoutXlsxWriter;
use App\Services\Exports\Async\SpreadsheetWriterProfile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccOfficeExportService
{
    /** @var list<string> */
    private const HEADINGS = [
        'SL.',
        'Name',
        'Code',
        'Currency',
        'Country code',
        'Parent code',
        'Parent name',
    ];

    /**
     * @param  list<AccOffice>  $offices
     */
    public function download(array $offices, string $filterSummary): BinaryFileResponse
    {
        $profile = SpreadsheetWriterProfile::accountingOffices(self::HEADINGS);

        $tempPath = storage_path('app/temp/acc-offices-'.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader(self::HEADINGS, [
            'filter_summary' => $filterSummary,
        ]);

        $rows = [];
        $sl = 0;
        foreach ($offices as $office) {
            $sl++;
            $rows[] = [
                $sl,
                (string) $office->name,
                (string) $office->code,
                (string) $office->currency,
                (string) $office->country_code,
                (string) ($office->parent?->code ?? '—'),
                (string) ($office->parent?->name ?? '—'),
            ];
        }

        $writer->writeRows($rows);
        $writer->close();

        $filename = 'Accounting Offices '.now()->format('Y-m-d').'.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}

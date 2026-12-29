<?php

namespace App\Services\Shop;

use App\Services\Exports\Async\OpenSpoutXlsxWriter;
use App\Services\Exports\Async\SpreadsheetWriterProfile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EcommerceStyleProfitExportService
{
    /** @var list<string> */
    private const HEADINGS = [
        'PO Style Number',
        'Ecom SKU',
        'Sold Qty',
        'Sold Amount',
        'Refund Qty',
        'Refund Amount',
        'Net Qty',
        'Net Amount',
        'FOB (USD)',
        'FOB (GBP)',
        'Status',
        'P/L',
    ];

    public function download(
        EcommerceStyleProfitService $profitService,
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        string $filterSummary,
    ): BinaryFileResponse {
        $profile = SpreadsheetWriterProfile::ecomStyleProfit(self::HEADINGS);

        $tempPath = storage_path('app/temp/ecom-style-profit-'.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader(self::HEADINGS, [
            'filter_summary' => $filterSummary,
            'start_date' => $fromDate,
            'end_date' => $toDate,
        ]);

        $profitService->exportRowsInChunks(
            $fromDate,
            $toDate,
            $search,
            $sortKey,
            $sortDir,
            function (array $rows) use ($writer): void {
                $spreadsheetRows = [];
                foreach ($rows as $row) {
                    $fob = $row['fob'] ?? [];
                    $spreadsheetRows[] = [
                        (string) ($row['po_style_number'] ?? ''),
                        (string) ($row['ecom_sku'] ?? ''),
                        (int) ($row['sold_qty'] ?? 0),
                        round((float) ($row['sold_amount'] ?? 0), 2),
                        (int) ($row['refund_qty'] ?? 0),
                        round((float) ($row['refund_amount'] ?? 0), 2),
                        (int) ($row['net_qty'] ?? 0),
                        round((float) ($row['net_amount'] ?? 0), 2),
                        (string) ($fob['current_fob_usd'] ?? '—'),
                        (string) ($fob['current_fob_gbp'] ?? '—'),
                        (string) ($fob['status_label'] ?? 'Break-even'),
                        (string) ($fob['profit_amount_formatted'] ?? '£0.00'),
                    ];
                }

                if ($spreadsheetRows !== []) {
                    $writer->writeRows($spreadsheetRows);
                }
            },
        );

        $writer->close();

        $filename = 'Style Profit '.now()->format('Y-m-d').'.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
<?php

namespace App\Services\Shop;

use App\Services\Exports\Async\OpenSpoutSpreadsheetStyler;
use App\Services\Exports\Async\OpenSpoutXlsxWriter;
use App\Services\Exports\Async\SpreadsheetWriterProfile;
use App\Services\Exports\Async\XlsxWorksheetRowOutline;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EcommerceStyleProfitExportService
{
    /** @var list<string> */
    private const SUMMARY_HEADINGS = [
        'Style Number',
        'Ecom SKU',
        'Sold Qty',
        'Sold Amount',
        'Refund Qty',
        'Refund Amount',
        'Net Qty',
        'Net Amount',
        'FOB (USD)',
        'FOB (GBP)',
        'Gross Amount',
    ];

    public function downloadGrouped(
        EcommerceStyleProfitService $profitService,
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        string $filterSummary,
    ): BinaryFileResponse {
        $tempPath = storage_path('app/temp/ecom-style-performance-'.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $profile = SpreadsheetWriterProfile::ecomStylePerformanceSummary(self::SUMMARY_HEADINGS);
        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader(self::SUMMARY_HEADINGS, [
            'filter_summary' => $filterSummary,
            'start_date' => $fromDate,
            'end_date' => $toDate,
        ]);

        /** @var list<int> */
        $platformDetailRows = [];
        /** @var list<int> */
        $groupParentRows = [];

        $profitService->exportRowsInChunks(
            $fromDate,
            $toDate,
            $search,
            $sortKey,
            $sortDir,
            function (array $rows) use ($writer, &$platformDetailRows, &$groupParentRows): void {
                $this->writeGroupedChunk($writer, $rows, $platformDetailRows, $groupParentRows);
            },
        );

        $writer->close();

        $groupedPath = storage_path('app/temp/ecom-style-performance-grouped-'.uniqid('', true).'.xlsx');
        $grouped = (new XlsxWorksheetRowOutline)->applyCollapsedGroups(
            $tempPath,
            $platformDetailRows,
            $groupParentRows,
            'xl/worksheets/sheet1.xml',
            $groupedPath,
        );

        if ($grouped) {
            @unlink($tempPath);

            return $this->fileResponse($groupedPath, 'Style Performance by Platform');
        }

        if ($platformDetailRows !== []) {
            report(new \RuntimeException('Style Performance export: Excel row grouping could not be applied.'));
        }

        return $this->fileResponse($tempPath, 'Style Performance by Platform');
    }

    public function downloadSummary(
        EcommerceStyleProfitService $profitService,
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        string $filterSummary,
    ): BinaryFileResponse {
        return $this->download(
            $profitService,
            $fromDate,
            $toDate,
            $search,
            $sortKey,
            $sortDir,
            $filterSummary,
            self::SUMMARY_HEADINGS,
            SpreadsheetWriterProfile::ecomStylePerformanceSummary(self::SUMMARY_HEADINGS),
            'ecom-style-performance-summary-',
            function (array $rows): array {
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
                        (string) ($fob['profit_amount_formatted'] ?? '£0.00'),
                    ];
                }

                return $spreadsheetRows;
            },
            'Style Performance Summary',
        );
    }

    /**
     * @param  list<string>  $headings
     * @param  callable(list<array<string, mixed>>): list<list<mixed>>  $mapChunk
     */
    private function download(
        EcommerceStyleProfitService $profitService,
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        string $filterSummary,
        array $headings,
        SpreadsheetWriterProfile $profile,
        string $tempFilePrefix,
        callable $mapChunk,
        string $filenamePrefix,
    ): BinaryFileResponse {
        $tempPath = storage_path('app/temp/'.$tempFilePrefix.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader($headings, [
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
            function (array $rows) use ($writer, $mapChunk): void {
                $spreadsheetRows = $mapChunk($rows);
                if ($spreadsheetRows !== []) {
                    $writer->writeRows($spreadsheetRows);
                }
            },
        );

        $writer->close();

        return $this->fileResponse($tempPath, $filenamePrefix);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<int>  $platformDetailRows
     * @param  list<int>  $groupParentRows
     */
    private function writeGroupedChunk(
        OpenSpoutXlsxWriter $writer,
        array $rows,
        array &$platformDetailRows,
        array &$groupParentRows,
    ): void {
        foreach ($rows as $row) {
            $fob = $row['fob'] ?? [];
            $platforms = $row['platforms'] ?? [];

            if ($platforms !== []) {
                $groupParentRows[] = $writer->getNextRowNumber();
            }

            $writer->writeRows(
                [
                    $this->styleTotalRow(
                        (string) ($row['po_style_number'] ?? ''),
                        (string) ($row['ecom_sku'] ?? ''),
                        $row,
                        $fob,
                    ),
                ],
                [
                    'row_variants' => [
                        0 => OpenSpoutSpreadsheetStyler::ROW_VARIANT_STYLE_PERFORMANCE_TOTAL,
                    ],
                ],
            );

            foreach ($platforms as $platform) {
                $platformFob = $platform['fob'] ?? [];
                $platformDetailRows[] = $writer->getNextRowNumber();
                $writer->writeRows(
                    [
                        $this->platformDetailRow(
                            (string) ($platform['label'] ?? ''),
                            $platform,
                            $platformFob,
                        ),
                    ],
                    [
                        'row_variants' => [
                            0 => OpenSpoutSpreadsheetStyler::ROW_VARIANT_STYLE_PERFORMANCE_PLATFORM,
                        ],
                    ],
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $fob
     * @return list<mixed>
     */
    private function styleTotalRow(string $styleNumber, string $sku, array $metrics, array $fob): array
    {
        return [
            $styleNumber,
            $sku,
            ...$this->metricValues($metrics, $fob),
        ];
    }

    /**
     * Platform row: empty style number, platform name in the Ecom SKU column, same metrics columns as total.
     *
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $fob
     * @return list<mixed>
     */
    private function platformDetailRow(string $platformLabel, array $metrics, array $fob): array
    {
        return [
            '',
            $platformLabel,
            ...$this->metricValues($metrics, $fob),
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $fob
     * @return list<mixed>
     */
    private function metricValues(array $metrics, array $fob): array
    {
        return [
            (int) ($metrics['sold_qty'] ?? 0),
            round((float) ($metrics['sold_amount'] ?? 0), 2),
            (int) ($metrics['refund_qty'] ?? 0),
            round((float) ($metrics['refund_amount'] ?? 0), 2),
            (int) ($metrics['net_qty'] ?? 0),
            round((float) ($metrics['net_amount'] ?? 0), 2),
            (string) ($fob['current_fob_usd'] ?? '—'),
            (string) ($fob['current_fob_gbp'] ?? '—'),
            (string) ($fob['profit_amount_formatted'] ?? '£0.00'),
        ];
    }

    private function fileResponse(string $tempPath, string $filenamePrefix): BinaryFileResponse
    {
        $filename = $filenamePrefix.' '.now()->format('Y-m-d').'.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
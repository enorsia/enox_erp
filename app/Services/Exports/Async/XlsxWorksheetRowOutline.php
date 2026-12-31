<?php

namespace App\Services\Exports\Async;

use App\Services\Exports\Async\SpreadsheetExportLayout;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border as SpreadsheetBorder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Throwable;

/**
 * Applies Excel row grouping for platform-wise Style Performance export.
 * Platform detail rows are visible when the file opens; users can collapse groups in Excel.
 */
class XlsxWorksheetRowOutline
{
    /**
     * @param  list<int>  $detailRowNumbers  1-based worksheet row numbers (platform rows).
     * @param  list<int>  $groupParentRowNumbers  Total rows that control each group (+ / − in Excel).
     * @return bool Whether the grouped workbook was written successfully.
     */
    public function applyCollapsedGroups(
        string $sourceXlsxPath,
        array $detailRowNumbers,
        array $groupParentRowNumbers = [],
        string $worksheetPath = 'xl/worksheets/sheet1.xml',
        ?string $outputXlsxPath = null,
        bool $collapseByDefault = false,
    ): bool {
        unset($worksheetPath);

        if ($detailRowNumbers === [] || ! is_readable($sourceXlsxPath)) {
            return false;
        }

        $outputXlsxPath = $outputXlsxPath ?? $sourceXlsxPath;

        try {
            $spreadsheet = IOFactory::load($sourceXlsxPath);
            $sheet = $spreadsheet->getSheet(0);
            $sheet->setShowSummaryBelow(false);

            foreach ($groupParentRowNumbers as $rowNumber) {
                $sheet->getRowDimension($rowNumber)->setCollapsed($collapseByDefault);
            }

            foreach ($detailRowNumbers as $rowNumber) {
                $sheet->getRowDimension($rowNumber)
                    ->setOutlineLevel(1)
                    ->setVisible(! $collapseByDefault)
                    ->setCollapsed($collapseByDefault);
            }

            $this->applyStylePerformanceColumnHeaderRow($sheet);
            $this->applyStylePerformanceReportHeaderRows($sheet);
            $this->applyStylePerformanceSkuRowBold($sheet, $groupParentRowNumbers);

            $writer = new XlsxWriter($spreadsheet);
            $writer->save($outputXlsxPath);
            $spreadsheet->disconnectWorksheets();

            return is_readable($outputXlsxPath);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private function applyStylePerformanceReportHeaderRows(Worksheet $sheet): void
    {
        $columnIndex = max(1, Coordinate::columnIndexFromString($sheet->getHighestDataColumn(1)));
        $lastColumn = Coordinate::stringFromColumnIndex($columnIndex);

        $sheet->mergeCells('A1:'.$lastColumn.'1');
        $sheet->mergeCells('A2:'.$lastColumn.'2');

        foreach ([1 => 11, 2 => 15] as $row => $fontSize) {
            $range = 'A'.$row.':'.$lastColumn.$row;
            $styles = [
                'font' => [
                    'bold' => true,
                    'size' => $fontSize,
                    'color' => ['argb' => 'FF000000'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFFFFFFF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ];

            if ($row === 2) {
                $styles['borders'] = [
                    'bottom' => [
                        'borderStyle' => SpreadsheetBorder::BORDER_THIN,
                        'color' => ['argb' => 'FFE2E8F0'],
                    ],
                ];
            }

            $sheet->getStyle($range)->applyFromArray($styles);
        }
    }

    /**
     * @param  list<int>  $skuTotalRowNumbers
     */
    private function applyStylePerformanceSkuRowBold(Worksheet $sheet, array $skuTotalRowNumbers): void
    {
        if ($skuTotalRowNumbers === []) {
            return;
        }

        $columnIndex = max(1, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));
        $lastColumn = Coordinate::stringFromColumnIndex($columnIndex);

        foreach ($skuTotalRowNumbers as $rowNumber) {
            $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)
                ->getFont()
                ->setBold(true);
        }
    }

    private function applyStylePerformanceColumnHeaderRow(Worksheet $sheet): void
    {
        $headerRow = SpreadsheetExportLayout::HEADER_ROW;
        $columnIndex = max(1, Coordinate::columnIndexFromString($sheet->getHighestDataColumn($headerRow)));
        $lastColumn = Coordinate::stringFromColumnIndex($columnIndex);
        $range = 'A'.$headerRow.':'.$lastColumn.$headerRow;

        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E293B'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => SpreadsheetBorder::BORDER_THIN,
                    'color' => ['argb' => 'FF475569'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A'.$headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        if ($columnIndex >= 2) {
            $sheet->getStyle('B'.$headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $metricRange = 'C'.$headerRow.':'.$lastColumn.$headerRow;
            $sheet->getStyle($metricRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
    }
}
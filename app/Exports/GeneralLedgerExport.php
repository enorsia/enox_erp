<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class GeneralLedgerExport implements FromCollection, WithEvents, ShouldAutoSize
{
    private array $accountRows = [];

    private array $headingRows = [];

    private array $totalRows = [];

    public function __construct(
        private array $sections,
        private array $filters
    ) {}

    public function collection(): Collection
    {
        $rows = collect([
            [config('app.name', 'ENOX ERP'), '', '', '', '', ''],
            ['General Ledger', '', '', '', '', ''],
            ['Period: '.$this->filters['from'].' to '.$this->filters['to'], '', '', '', '', ''],
            ['', '', '', '', '', ''],
        ]);
        $rowNumber = 5;

        foreach ($this->sections as $section) {
            $this->accountRows[] = $rowNumber;
            $rows->push([
                $section['account']->account_code.'  '.$section['account']->account_name,
                '',
                '',
                '',
                '',
                '',
            ]);
            $rowNumber++;

            $this->headingRows[] = $rowNumber;
            $rows->push(['Date', 'Journal', 'Description', 'Debit', 'Credit', 'Balance']);
            $rowNumber++;

            foreach ($section['lines'] as $line) {
                $rows->push([
                    $line->journal_date,
                    $line->journal_number,
                    trim(strip_tags((string) $line->description)),
                    (float) $line->debit_base_amount ?: '',
                    (float) $line->credit_base_amount ?: '',
                    $line->balance,
                ]);
                $rowNumber++;
            }

            $this->totalRows[] = $rowNumber;
            $rows->push([
                '',
                '',
                'Totals / Closing balance',
                $section['period_debit'] ?: '',
                $section['period_credit'] ?: '',
                $section['closing'],
            ]);
            $rowNumber++;

            $rows->push(['', '', '', '', '', '']);
            $rowNumber++;
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $endCol = 'F';

                foreach ([1, 2, 3] as $row) {
                    $sheet->mergeCells("A{$row}:{$endCol}{$row}");
                }

                $sheet->getStyle("A1:{$endCol}3")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1F2937']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                foreach ($this->accountRows as $row) {
                    $sheet->mergeCells("A{$row}:{$endCol}{$row}");
                    $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF4F6F8F']],
                        'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getRowDimension($row)->setRowHeight(22);
                }

                foreach ($this->headingRows as $row) {
                    $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F2937']],
                        'font' => ['bold' => true, 'color' => ['argb' => 'FFF8FAFC']],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                }

                foreach ($this->totalRows as $row) {
                    $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE8E4D9']],
                        'font' => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
                    ]);
                }

                $highestRow = $sheet->getHighestRow();
                if ($highestRow >= 5) {
                    $sheet->getStyle("D5:F{$highestRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                }
            },
        ];
    }
}

<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class AccAccountExport implements FromCollection, WithHeadings, WithEvents, WithCustomStartCell, WithColumnWidths
{
    private const FRAME = 'FF064E3B';

    private const GRAY = 'FFB0B0B0';

    private array $rows = [];

    public function __construct(private Collection $accounts)
    {
        foreach ($this->accounts as $account) {
            $this->rows[] = [
                'values' => [
                    $account->name,
                    $account->level,
                    $account->is_posting ? 'Yes' : 'No',
                    $account->is_active ? 'Active' : 'Inactive',
                ],
                'level' => (int) $account->level,
                'kind' => $account->has_children || ! $account->is_posting ? 'group' : 'leaf',
            ];
        }
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return ['Account', 'Level', 'Posting', 'Status'];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 58,
            'B' => 12,
            'C' => 14,
            'D' => 14,
        ];
    }

    public function collection()
    {
        return collect($this->rows)->map(fn (array $row) => $row['values']);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->applyHeader($sheet);
                $this->applyHeading($sheet);
                $this->applyRows($sheet);
            },
        ];
    }

    private function applyHeader($sheet): void
    {
        $appName = config('app.name', 'ENOX ERP');
        foreach ([$appName, 'ACCOUNTS', 'Generated: ' . now()->format('d M Y H:i')] as $i => $text) {
            $row = $i + 1;
            $sheet->setCellValue("A{$row}", $text);
            $sheet->mergeCells("A{$row}:D{$row}");
        }
        $sheet->getStyle('A1:D3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle('A1')->getFont()->setSize(18)->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(22);
    }

    private function applyHeading($sheet): void
    {
        $sheet->getStyle('A6:D6')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF009966']],
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(20);
    }

    private function applyRows($sheet): void
    {
        $start = 7;
        foreach ($this->rows as $index => $row) {
            $excelRow = $start + $index;
            $kind = $row['kind'];
            $level = $row['level'];

            $sheet->getRowDimension($excelRow)->setRowHeight($kind === 'group' && $level === 1 ? 24 : 21);
            $sheet->getStyle("B{$excelRow}:D{$excelRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            if ($kind === 'group' && $level === 1) {
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F6E56']],
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                ]);
            } elseif ($kind === 'group' && $level === 2) {
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE1F5EE']],
                    'font' => ['bold' => true, 'color' => ['argb' => 'FF0F6E56']],
                ]);
            } elseif ($kind === 'group') {
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF8FAFC']],
                    'font' => ['bold' => true, 'color' => ['argb' => 'FF334155']],
                ]);
            } else {
                $fill = $index % 2 === 0 ? 'FFFFFFFF' : 'FFF8FAFC';
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $fill]],
                    'font' => ['color' => ['argb' => 'FF1E293B']],
                ]);
            }

            $sheet->getStyle("A{$excelRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setIndent(max(0, ($level - 1) * 2));
        }

        $last = max(6, 6 + count($this->rows));
        $this->applyTableBorders($sheet, $last);
        $sheet->getStyle("A6:D{$last}")->applyFromArray([
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_THICK,
                    'color' => ['argb' => self::FRAME],
                ],
            ],
        ]);
        $sheet->freezePane('A7');
        $sheet->setShowGridlines(true);
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    private function applyTableBorders($sheet, int $lastRow): void
    {
        $columns = ['A', 'B', 'C', 'D'];
        $lastColumn = count($columns) - 1;

        for ($row = 6; $row <= $lastRow; $row++) {
            $isHeading = $row === 6;
            $isLastRow = $row === $lastRow;

            foreach ($columns as $columnIndex => $column) {
                $isFirstColumn = $columnIndex === 0;
                $isLastColumn = $columnIndex === $lastColumn;

                $sheet->getStyle("{$column}{$row}")->applyFromArray([
                    'borders' => [
                        'left' => [
                            'borderStyle' => $isFirstColumn ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                            'color' => ['argb' => $isFirstColumn ? self::FRAME : self::GRAY],
                        ],
                        'right' => [
                            'borderStyle' => $isLastColumn ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                            'color' => ['argb' => $isLastColumn ? self::FRAME : self::GRAY],
                        ],
                        'top' => [
                            'borderStyle' => $isHeading ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                            'color' => ['argb' => $isHeading ? self::FRAME : self::GRAY],
                        ],
                        'bottom' => [
                            'borderStyle' => $isLastRow ? Border::BORDER_MEDIUM : Border::BORDER_THIN,
                            'color' => ['argb' => $isLastRow ? self::FRAME : self::GRAY],
                        ],
                    ],
                ]);
            }
        }
    }
}

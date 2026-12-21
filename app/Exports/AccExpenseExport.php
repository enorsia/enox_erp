<?php

namespace App\Exports;

use App\Models\AccAccount;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\HeaderFooter;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Writer;
use ZipArchive;

class AccExpenseExport
{
    private const GREEN = '009966';

    private const GRAY = 'B0B0B0';

    private const YEAR_FILL = '0F6E56';

    private const MONTH_FILL = 'E1F5EE';

    private const DAY_FILL = 'F8FAFC';

    private const TOTAL_FILL = '0F172A';

    private const MONEY_FORMAT = '"£"#,##0.00';

    private array $rows = [];

    private array $accountsById = [];

    private array $childrenByParent = [];

    /** @var array<string, Style> */
    private array $styles = [];

    public function __construct(
        private Collection $accounts,
        private Collection $expenses
    ) {
        $this->buildRows();
    }

    public function store(string $path): void
    {
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $options = new Options;
        $options->setColumnWidth(58, 1);
        $options->setColumnWidth(16, 2);
        $options->setColumnWidth(15, 3);
        $options->setColumnWidth(46, 4);
        $options->setColumnWidth(14, 5);
        $options->mergeCells(0, 1, 4, 1);
        $options->mergeCells(0, 2, 4, 2);
        $options->mergeCells(0, 3, 4, 3);
        $options->setPageMargin(new PageMargin(0.5, 0.5, 0.5, 0.5));
        $options->setPageSetup(new PageSetup(PageOrientation::LANDSCAPE, null, 0, 1));
        $options->setHeaderFooter(new HeaderFooter(oddFooter: '&amp;LExpenses&amp;RPage &amp;P of &amp;N'));

        $writer = new Writer($options);
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Expenses');
        $sheet->setSheetView((new SheetView)->setFreezeRow(7));

        $appName = config('app.name', 'ENOX ERP');
        $writer->addRow(Row::fromValues([$appName], $this->headerStyle(18))->setHeight(30));
        $writer->addRow(Row::fromValues(['EXPENSES'], $this->headerStyle(14))->setHeight(22));
        $writer->addRow(Row::fromValues(['Generated: ' . now()->format('d M Y H:i')], $this->headerStyle(14)));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyles(
            ['Line Item', 'Amount', 'Date', 'Note', 'Published'],
            null,
            [
                0 => $this->headingStyle(0),
                1 => $this->headingStyle(1),
                2 => $this->headingStyle(2),
                3 => $this->headingStyle(3),
                4 => $this->headingStyle(4),
            ]
        )->setHeight(20));

        $lastIndex = count($this->rows) - 1;
        foreach ($this->rows as $index => $row) {
            $isLast = $index === $lastIndex;
            $kind = $row['kind'];
            $level = $row['level'];
            $note = (string) ($row['values'][3] ?? '');
            $rowHeight = in_array($kind, ['year', 'group'], true) && $level === 1 ? 24 : 21;
            if (mb_strlen($note) > 42) {
                $rowHeight = 34;
            }

            $columnStyles = [];
            for ($column = 0; $column < 5; $column++) {
                $columnStyles[$column] = $this->dataStyle($kind, $level, $index, $column, $isLast);
            }

            $writer->addRow(Row::fromValuesWithStyles($row['values'], null, $columnStyles)->setHeight($rowHeight));
        }

        $writer->close();
        $this->applyOutlineAndIndent($path);
    }

    private function buildRows(): void
    {
        foreach ($this->accounts as $account) {
            $this->accountsById[(int) $account->id] = $account;
            $this->childrenByParent[(int) ($account->parent_id ?? 0)][] = $account;
        }

        $months = config('constants.months', []);
        $sorted = $this->expenses
            ->sortBy(fn ($expense) => ($expense->expense_date?->format('Y-m-d') ?? '') . sprintf('%010d', $expense->id))
            ->values();

        foreach ($sorted->groupBy(fn ($expense) => $expense->expense_date?->format('Y') ?? '') as $year => $yearExpenses) {
            $this->rows[] = [
                'values' => [(string) $year, (float) $yearExpenses->sum('amount'), null, null, null],
                'level' => 1,
                'kind' => 'year',
            ];

            foreach ($yearExpenses->groupBy(fn ($expense) => (int) $expense->expense_date?->format('n')) as $month => $monthExpenses) {
                $this->rows[] = [
                    'values' => [$months[(int) $month] ?? (string) $month, (float) $monthExpenses->sum('amount'), null, null, null],
                    'level' => 2,
                    'kind' => 'month',
                ];

                foreach ($monthExpenses->groupBy(fn ($expense) => $expense->expense_date?->format('Y-m-d') ?? '') as $day => $dayExpenses) {
                    $this->rows[] = [
                        'values' => [(string) $day, (float) $dayExpenses->sum('amount'), (string) $day, null, null],
                        'level' => 3,
                        'kind' => 'day',
                    ];

                    $this->appendTree($dayExpenses);
                }
            }
        }

        $this->rows[] = [
            'values' => ['Total', (float) $this->expenses->sum('amount'), null, null, null],
            'level' => 1,
            'kind' => 'total',
        ];
    }

    private function appendTree(Collection $expenses): void
    {
        $grouped = [];
        $visible = [];
        $direct = [];

        foreach ($expenses as $expense) {
            $id = (int) $expense->account_id;
            $grouped[$id][] = $expense;
            $visible[$id] = true;
            $direct[$id] = ($direct[$id] ?? 0) + (float) $expense->amount;
            foreach ($this->accountsById[$id]?->ancestor_ids ?? [] as $ancestorId) {
                $visible[(int) $ancestorId] = true;
            }
        }

        $totals = $direct;
        $byLevel = [];
        foreach ($visible as $id => $_) {
            $byLevel[(int) ($this->accountsById[$id]->level ?? 1)][] = $id;
        }
        krsort($byLevel);
        foreach ($byLevel as $ids) {
            foreach ($ids as $id) {
                $parentId = (int) ($this->accountsById[$id]->parent_id ?? 0);
                if ($parentId && isset($visible[$parentId])) {
                    $totals[$parentId] = ($totals[$parentId] ?? 0) + ($totals[$id] ?? 0);
                }
            }
        }

        $this->writeBranch(0, $grouped, $visible, $totals);
    }

    private function writeBranch(int $parentId, array $grouped, array $visible, array $totals): void
    {
        foreach ($this->childrenByParent[$parentId] ?? [] as $account) {
            $id = (int) $account->id;
            if (! isset($visible[$id])) {
                continue;
            }

            $items = $grouped[$id] ?? [];
            $count = count($items);
            $single = $count === 1 ? $items[0] : null;
            $amount = $totals[$id] ?? 0;

            $this->rows[] = [
                'values' => [
                    $account->name,
                    $amount > 0 ? $amount : null,
                    $single?->expense_date?->format('Y-m-d'),
                    $single ? ($single->note ?: null) : ($count > 1 ? $count . ' expenses' : null),
                    $single ? ($single->is_published ? 'Published' : 'Unpublished') : null,
                ],
                'level' => (int) $account->level,
                'kind' => $account->is_posting ? 'leaf' : 'group',
            ];

            if ($count > 1) {
                foreach ($items as $expense) {
                    $this->rows[] = [
                        'values' => [
                            null,
                            (float) $expense->amount,
                            $expense->expense_date?->format('Y-m-d'),
                            $expense->note ?: null,
                            $expense->is_published ? 'Published' : 'Unpublished',
                        ],
                        'level' => (int) $account->level + 1,
                        'kind' => 'detail',
                    ];
                }
            }

            $this->writeBranch($id, $grouped, $visible, $totals);
        }
    }

    private function rowIndent(string $kind, int $level): int
    {
        return match ($kind) {
            'total', 'year' => 0,
            'month' => 2,
            'day' => 4,
            'detail' => 6 + ($level * 2),
            default => 6 + max(0, ($level - 1) * 2),
        };
    }

    private function outlineLevel(string $kind, int $level): int
    {
        $outline = match ($kind) {
            'total', 'year' => 0,
            'month' => 1,
            'day' => 2,
            default => 2 + $level,
        };

        return min(7, $outline);
    }

    private function headerStyle(int $size): Style
    {
        $key = 'header-' . $size;
        if (isset($this->styles[$key])) {
            return $this->styles[$key];
        }

        return $this->styles[$key] = (new Style)
            ->setFontBold()
            ->setFontSize($size)
            ->setFontName('Calibri')
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function headingStyle(int $column): Style
    {
        $key = 'heading-' . $column;
        if (isset($this->styles[$key])) {
            return $this->styles[$key];
        }

        return $this->styles[$key] = (new Style)
            ->setFontBold()
            ->setFontSize(11)
            ->setFontName('Calibri')
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(Color::toARGB(self::GREEN))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->border($column, $column === 4, true, false));
    }

    private function dataStyle(string $kind, int $level, int $index, int $column, bool $isLast): Style
    {
        $key = implode(':', [$kind, $level, $index % 2, $column, (int) $isLast]);
        if (isset($this->styles[$key])) {
            return $this->styles[$key];
        }

        [$fill, $fontColor, $bold, $italic] = $this->rowLook($kind, $level, $index);
        $style = (new Style)
            ->setFontName('Calibri')
            ->setFontSize(11)
            ->setFontColor($fontColor)
            ->setBackgroundColor(Color::toARGB($fill))
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->border($column, $column === 4, false, $isLast));

        if ($bold) {
            $style->setFontBold();
        }
        if ($italic) {
            $style->setFontItalic();
        }

        if ($column === 0) {
            $style->setCellAlignment(CellAlignment::LEFT);
        } elseif ($column === 1) {
            $style->setCellAlignment(CellAlignment::RIGHT);
            $style->setFormat(self::MONEY_FORMAT);
        } elseif ($column === 3) {
            $style->setShouldWrapText(true);
        } else {
            $style->setCellAlignment(CellAlignment::CENTER);
        }

        return $this->styles[$key] = $style;
    }

    private function rowLook(string $kind, int $level, int $index): array
    {
        if ($kind === 'year' || ($kind === 'group' && $level === 1)) {
            return [self::YEAR_FILL, Color::WHITE, true, false];
        }
        if ($kind === 'month' || ($kind === 'group' && $level === 2)) {
            return [self::MONTH_FILL, self::YEAR_FILL, true, false];
        }
        if ($kind === 'day' || $kind === 'group') {
            return [self::DAY_FILL, '334155', true, false];
        }
        if ($kind === 'detail') {
            return [self::DAY_FILL, '64748B', false, true];
        }
        if ($kind === 'total') {
            return [self::TOTAL_FILL, Color::WHITE, true, false];
        }

        return [$index % 2 === 0 ? 'FFFFFF' : self::DAY_FILL, '1E293B', false, false];
    }

    private function border(int $column, bool $isLastColumn, bool $isHeading, bool $isLastRow): Border
    {
        $leftWidth = $column === 0 ? Border::WIDTH_MEDIUM : Border::WIDTH_THIN;
        $rightWidth = $isLastColumn ? Border::WIDTH_MEDIUM : Border::WIDTH_THIN;
        $topWidth = $isHeading ? Border::WIDTH_MEDIUM : Border::WIDTH_THIN;
        $bottomWidth = $isLastRow ? Border::WIDTH_MEDIUM : Border::WIDTH_THIN;
        $leftColor = $column === 0 ? self::GREEN : self::GRAY;
        $rightColor = $isLastColumn ? self::GREEN : self::GRAY;
        $topColor = $isHeading ? self::GREEN : self::GRAY;
        $bottomColor = $isLastRow ? self::GREEN : self::GRAY;

        return new Border(
            new BorderPart(Border::LEFT, Color::toARGB($leftColor), $leftWidth, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, Color::toARGB($rightColor), $rightWidth, Border::STYLE_SOLID),
            new BorderPart(Border::TOP, Color::toARGB($topColor), $topWidth, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, Color::toARGB($bottomColor), $bottomWidth, Border::STYLE_SOLID),
        );
    }

    private function applyOutlineAndIndent(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return;
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $stylesXml = $zip->getFromName('xl/styles.xml');
        if ($sheetXml === false || $stylesXml === false) {
            $zip->close();

            return;
        }

        $outlineByRow = [];
        $indentByRow = [];
        foreach ($this->rows as $index => $row) {
            $excelRow = 7 + $index;
            $outlineByRow[$excelRow] = $this->outlineLevel($row['kind'], $row['level']);
            $indentByRow[$excelRow] = $this->rowIndent($row['kind'], $row['level']);
        }

        $sheetXml = $this->applyOutlineXml($sheetXml, $outlineByRow);
        [$sheetXml, $stylesXml] = $this->applyIndentXml($sheetXml, $stylesXml, $indentByRow);

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->close();
    }

    private function applyOutlineXml(string $sheetXml, array $outlineByRow): string
    {
        if (! str_contains($sheetXml, '<sheetPr')) {
            $sheetXml = preg_replace(
                '/<worksheet([^>]*)>/',
                '<worksheet$1><sheetPr><outlinePr summaryBelow="0" summaryRight="1"/></sheetPr>',
                $sheetXml,
                1
            ) ?? $sheetXml;
        } elseif (! str_contains($sheetXml, '<outlinePr')) {
            $sheetXml = str_replace('<sheetPr>', '<sheetPr><outlinePr summaryBelow="0" summaryRight="1"/>', $sheetXml);
            $sheetXml = str_replace('<sheetPr/>', '<sheetPr><outlinePr summaryBelow="0" summaryRight="1"/></sheetPr>', $sheetXml);
        }

        if (str_contains($sheetXml, '<sheetFormatPr') && ! str_contains($sheetXml, 'outlineLevelRow')) {
            $sheetXml = preg_replace('/<sheetFormatPr\b/', '<sheetFormatPr outlineLevelRow="7"', $sheetXml, 1) ?? $sheetXml;
        }

        return preg_replace_callback('/<row r="(\d+)"([^>]*)>/', function (array $match) use ($outlineByRow) {
            $row = (int) $match[1];
            $level = $outlineByRow[$row] ?? 0;
            if ($level < 1 || str_contains($match[2], 'outlineLevel=')) {
                return $match[0];
            }

            return '<row r="' . $row . '"' . $match[2] . ' outlineLevel="' . $level . '">';
        }, $sheetXml) ?? $sheetXml;
    }

    private function applyIndentXml(string $sheetXml, string $stylesXml, array $indentByRow): array
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;
        if (! @$dom->loadXML($stylesXml)) {
            return [$sheetXml, $stylesXml];
        }

        $cellXfs = $dom->getElementsByTagName('cellXfs')->item(0);
        if (! $cellXfs instanceof DOMElement) {
            return [$sheetXml, $stylesXml];
        }

        $xfNodes = [];
        foreach ($cellXfs->getElementsByTagName('xf') as $xf) {
            $xfNodes[] = $xf;
        }

        $styleMap = [];
        $sheetXml = preg_replace_callback('/<c r="A(\d+)"([^>]*)>/', function (array $match) use ($indentByRow, &$xfNodes, $cellXfs, $dom, &$styleMap) {
            $row = (int) $match[1];
            $indent = $indentByRow[$row] ?? 0;
            if ($indent < 1) {
                return $match[0];
            }

            $attrs = $match[2];
            $styleId = 0;
            if (preg_match('/\ss="(\d+)"/', $attrs, $styleMatch)) {
                $styleId = (int) $styleMatch[1];
            }

            $mapKey = $styleId . ':' . $indent;
            if (! isset($styleMap[$mapKey])) {
                $source = $xfNodes[$styleId] ?? $xfNodes[0] ?? null;
                if (! $source instanceof DOMElement) {
                    return $match[0];
                }

                $clone = $source->cloneNode(true);
                $alignment = null;
                foreach ($clone->childNodes as $child) {
                    if ($child instanceof DOMElement && $child->localName === 'alignment') {
                        $alignment = $child;
                        break;
                    }
                }
                if (! $alignment instanceof DOMElement) {
                    $alignment = $dom->createElementNS($clone->namespaceURI, 'alignment');
                    $alignment->setAttribute('horizontal', 'left');
                    $alignment->setAttribute('vertical', 'center');
                    $clone->appendChild($alignment);
                }
                $alignment->setAttribute('indent', (string) $indent);
                $clone->setAttribute('applyAlignment', '1');
                $cellXfs->appendChild($clone);
                $styleMap[$mapKey] = count($xfNodes);
                $xfNodes[] = $clone;
            }

            $newStyleId = $styleMap[$mapKey];
            if (preg_match('/\ss="\d+"/', $attrs)) {
                $attrs = preg_replace('/\ss="\d+"/', ' s="' . $newStyleId . '"', $attrs, 1) ?? $attrs;
            } else {
                $attrs .= ' s="' . $newStyleId . '"';
            }

            return '<c r="A' . $row . '"' . $attrs . '>';
        }, $sheetXml) ?? $sheetXml;

        $cellXfs->setAttribute('count', (string) count($xfNodes));

        return [$sheetXml, $dom->saveXML() ?: $stylesXml];
    }
}

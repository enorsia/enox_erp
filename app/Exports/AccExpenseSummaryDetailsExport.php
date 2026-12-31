<?php

namespace App\Exports;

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

class AccExpenseSummaryDetailsExport
{
    private const GREEN = '009966';

    private const GRAY = 'B0B0B0';

    private const YEAR_FILL = '0F6E56';

    private const MONTH_FILL = 'E1F5EE';

    private const DAY_FILL = 'F8FAFC';

    private const TOTAL_FILL = '0F172A';

    private const MONEY_FORMAT = '"£"#,##0.00';

    private array $accountsById = [];

    private array $childrenByParent = [];

    private array $accountMonthTotals = [];

    private array $lineKeys = [];

    private array $months = [];

    private array $rows = [];

    /** @var array<string, Style> */
    private array $styles = [];

    public function __construct(
        private Collection $accounts,
        private Collection $expenses
    ) {
        foreach ($this->accounts as $account) {
            $this->accountsById[(int) $account->id] = $account;
            $this->childrenByParent[(int) ($account->parent_id ?? 0)][] = $account;
        }
        foreach ($this->accounts as $account) {
            $this->lineKeys[(int) $account->id] = $this->lineKey((int) $account->id);
        }

        $this->months = $this->monthKeys();
        $this->buildRows();
    }

    public function store(string $path): void
    {
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $lastColumn = 2 + count($this->months);
        $options = new Options;
        $options->setColumnWidth(56, 1);
        $options->setColumnWidth(16, 2);
        $options->setColumnWidth(16, 3);
        for ($column = 4; $column <= $lastColumn + 1; $column++) {
            $options->setColumnWidth(14, $column);
        }
        $options->mergeCells(0, 1, $lastColumn, 1);
        $options->mergeCells(0, 2, $lastColumn, 2);
        $options->mergeCells(0, 3, $lastColumn, 3);
        $options->setPageMargin(new PageMargin(0.5, 0.5, 0.5, 0.5));
        $options->setPageSetup(new PageSetup(PageOrientation::LANDSCAPE, null, 0, 1));
        $options->setHeaderFooter(new HeaderFooter(oddFooter: '&amp;LExpense Summary with Details&amp;RPage &amp;P of &amp;N'));

        $writer = new Writer($options);
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Summary with Details');
        $sheet->setSheetView((new SheetView)->setFreezeRow(7));

        $appName = config('app.name', 'ENOX ERP');
        $writer->addRow(Row::fromValues([$appName], $this->headerStyle(18))->setHeight(30));
        $writer->addRow(Row::fromValues(['EXPENSE SUMMARY WITH DETAILS'], $this->headerStyle(14))->setHeight(22));
        $writer->addRow(Row::fromValues(['Generated: ' . now()->format('d M Y H:i')], $this->headerStyle(14)));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([]));

        $lastIndex = count($this->rows) - 1;
        foreach ($this->rows as $index => $row) {
            $isLast = $index === $lastIndex;
            $kind = $row['kind'];
            $values = $row['values'];
            $depth = (int) ($row['depth'] ?? 0);
            $posting = (bool) ($row['posting'] ?? false);
            $columnCount = count($values);
            $columnStyles = [];
            for ($column = 0; $column < $columnCount; $column++) {
                $columnStyles[$column] = $kind === 'heading'
                    ? $this->headingStyle($column, $column === $columnCount - 1)
                    : $this->dataStyle($kind, $index, $column, $column === $columnCount - 1, $isLast, $depth, $posting);
            }

            $height = in_array($kind, ['option', 'section', 'total'], true) ? 22 : ($kind === 'detail' ? 21 : 20);
            if ($kind === 'blank') {
                $writer->addRow(Row::fromValues([]));
                continue;
            }

            $writer->addRow(Row::fromValuesWithStyles($values, null, $columnStyles)->setHeight($height));
        }

        $writer->close();
    }

    private function monthKeys(): array
    {
        $keys = $this->expenses
            ->pluck('month_key')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $keys;
    }

    private function buildRows(): void
    {
        $this->appendSummary($this->expenses);
    }

    private function appendSummary(Collection $expenses): void
    {
        $totals = $this->lineTotals($expenses);
        $this->accountMonthTotals = $this->rolledAccountTotals($expenses);
        $usedMonths = [];
        foreach ($totals as $monthAmounts) {
            foreach ($monthAmounts as $monthKey => $amount) {
                if (abs((float) $amount) > 0) {
                    $usedMonths[$monthKey] = true;
                }
            }
        }
        $this->months = array_values(array_filter($this->months, fn ($monthKey) => isset($usedMonths[$monthKey])));

        $monthNames = config('constants.months', []);
        $heading = ['Line Item', 'Average', 'Total'];
        foreach ($this->months as $monthKey) {
            [$year, $month] = explode('-', $monthKey);
            $heading[] = $year . ' ' . ($monthNames[(int) $month] ?? $month);
        }

        $this->rows[] = [
            'kind' => 'heading',
            'values' => $heading,
        ];

        $officeKeys = [
            'courier' => 'Courier Charges',
            'communication' => 'Communication Expenses',
            'banking' => 'Banking Charges',
            'insurance' => 'Insurance Expenses',
            'tax' => 'Income Tax & VAT',
            'sample' => 'Sample Purchases',
            'printing' => 'Printing & Stationery Expenses',
            'security' => 'Security Expenses',
            'labour' => 'Labour & Loading Charges',
            'food' => 'Food & Entertainment Expenses',
            'travel' => 'Travel Expenses',
            'electric' => 'Electricity Expenses',
            'rent_guest' => 'Rent Guest House',
            'rent_warehouse' => 'Rent Ware House',
            'equipment' => 'Equipment & Asset Purchases',
            'software' => 'Third-Party Software, AI & Tools Expenses',
            'wgsm' => 'WGSM Expenses',
        ];
        $marketingKeys = [
            'marketplace' => 'Marketplace Sales Commissions & Fees',
            'ads' => 'Paid Advertising',
            'promotion' => 'Promotion',
        ];

        $officeMonthTotals = array_fill_keys($this->months, 0.0);
        $officeLines = [];
        foreach ($officeKeys as $key => $label) {
            if (! $this->hasAmount($totals[$key] ?? [])) {
                continue;
            }
            $officeLines[] = ['key' => $key, 'label' => $label, 'amounts' => $totals[$key]];
            foreach ($this->months as $monthKey) {
                $officeMonthTotals[$monthKey] += (float) ($totals[$key][$monthKey] ?? 0);
            }
        }

        $marketingMonthTotals = array_fill_keys($this->months, 0.0);
        $marketingLines = [];
        foreach ($marketingKeys as $key => $label) {
            if (! $this->hasAmount($totals[$key] ?? [])) {
                continue;
            }
            $marketingLines[] = ['key' => $key, 'label' => $label, 'amounts' => $totals[$key]];
            foreach ($this->months as $monthKey) {
                $marketingMonthTotals[$monthKey] += (float) ($totals[$key][$monthKey] ?? 0);
            }
        }

        if ($officeLines !== []) {
            $this->rows[] = [
                'kind' => 'section',
                'values' => array_pad(['Office Expenses'], count($heading), null),
            ];
            foreach ($officeLines as $line) {
                $this->rows[] = [
                    'kind' => 'line',
                    'values' => $this->amountRow($line['label'], $line['amounts']),
                ];
                $this->appendNested($this->lineAccount($line['key']), 1);
            }
            $this->rows[] = [
                'kind' => 'total',
                'values' => $this->amountRow('Total Office Expenses', $officeMonthTotals),
            ];
        }

        if ($officeLines !== [] && $marketingLines !== []) {
            $this->rows[] = ['kind' => 'blank', 'values' => []];
            $this->rows[] = ['kind' => 'blank', 'values' => []];
        }

        if ($marketingLines !== []) {
            $this->rows[] = [
                'kind' => 'section',
                'values' => array_pad(['Marketing Expenses'], count($heading), null),
            ];
            foreach ($marketingLines as $line) {
                $this->rows[] = [
                    'kind' => 'line',
                    'values' => $this->amountRow($line['label'], $line['amounts']),
                ];
                $this->appendNested($this->lineAccount($line['key']), 1);
            }
            $this->rows[] = [
                'kind' => 'total',
                'values' => $this->amountRow('Total Marketing Expenses', $marketingMonthTotals),
            ];
        }

        if ($officeLines !== [] && $marketingLines !== []) {
            $grand = [];
            foreach ($this->months as $monthKey) {
                $grand[$monthKey] = $officeMonthTotals[$monthKey] + $marketingMonthTotals[$monthKey];
            }
            $this->rows[] = ['kind' => 'blank', 'values' => []];
            $this->rows[] = [
                'kind' => 'total',
                'values' => $this->amountRow('Total Cost', $grand),
            ];
        }
    }

    private function rolledAccountTotals(Collection $expenses): array
    {
        $totals = [];
        foreach ($expenses as $expense) {
            $accountId = (int) $expense->account_id;
            $monthKey = (string) ($expense->month_key ?? '');
            if ($accountId < 1 || $monthKey === '') {
                continue;
            }
            $amount = (float) $expense->total;
            $totals[$accountId][$monthKey] = ($totals[$accountId][$monthKey] ?? 0) + $amount;
            foreach ($this->accountsById[$accountId]?->ancestor_ids ?? [] as $ancestorId) {
                $ancestorId = (int) $ancestorId;
                $totals[$ancestorId][$monthKey] = ($totals[$ancestorId][$monthKey] ?? 0) + $amount;
            }
        }

        return $totals;
    }

    private function lineAccount(string $key): ?object
    {
        foreach ($this->accounts as $account) {
            if ($key === 'rent_guest' && $account->name === 'Guest House' && $this->lineKeys[(int) $account->id] === 'rent_guest') {
                return $account;
            }
            if ($key === 'rent_warehouse' && $account->name === 'Warehouse' && $this->lineKeys[(int) $account->id] === 'rent_warehouse') {
                return $account;
            }
            if (! in_array($key, ['rent_guest', 'rent_warehouse'], true)
                && (int) $account->level === 2
                && ($this->lineKeys[(int) $account->id] ?? null) === $key) {
                return $account;
            }
        }

        return null;
    }

    private function appendNested(?object $account, int $depth): void
    {
        if (! $account) {
            return;
        }

        foreach ($this->childrenByParent[(int) $account->id] ?? [] as $child) {
            $amounts = $this->accountMonthTotals[(int) $child->id] ?? [];
            if (! $this->hasAmount($amounts)) {
                continue;
            }
            $this->rows[] = [
                'kind' => 'detail',
                'depth' => $depth,
                'posting' => (bool) $child->is_posting,
                'values' => $this->amountRow($this->nestedLabel($child->name, $depth), $amounts),
            ];
            $this->appendNested($child, $depth + 1);
        }
    }

    private function nestedLabel(string $name, int $depth): string
    {
        return str_repeat('        ', $depth) . $name;
    }

    private function hasAmount(array $monthAmounts): bool
    {
        foreach ($monthAmounts as $amount) {
            if (abs((float) $amount) > 0) {
                return true;
            }
        }

        return false;
    }

    private function lineTotals(Collection $expenses): array
    {
        $totals = [];
        foreach ($expenses as $expense) {
            $key = $this->lineKeys[(int) $expense->account_id] ?? null;
            $monthKey = (string) ($expense->month_key ?? '');
            if (! $key || $monthKey === '') {
                continue;
            }
            $totals[$key][$monthKey] = ($totals[$key][$monthKey] ?? 0) + (float) $expense->total;
        }

        return $totals;
    }

    private function lineKey(int $accountId): ?string
    {
        $account = $this->accountsById[$accountId] ?? null;
        if (! $account) {
            return null;
        }

        $chain = [$account];
        foreach ($account->ancestor_ids ?? [] as $ancestorId) {
            if (isset($this->accountsById[(int) $ancestorId])) {
                $chain[] = $this->accountsById[(int) $ancestorId];
            }
        }

        $names = array_map(fn ($item) => $item->name, $chain);
        if (in_array('Guest House', $names, true) && in_array('Rent Expenses', $names, true)) {
            return 'rent_guest';
        }
        if (in_array('Warehouse', $names, true) && in_array('Rent Expenses', $names, true)) {
            return 'rent_warehouse';
        }

        $levelTwo = null;
        foreach ($chain as $item) {
            if ((int) $item->level === 2) {
                $levelTwo = $item->name;
                break;
            }
        }
        if ((int) $account->level === 2) {
            $levelTwo = $account->name;
        }

        return match ($levelTwo) {
            'Courier Charges' => 'courier',
            'Communication Expenses' => 'communication',
            'Banking Charges' => 'banking',
            'Insurance Expenses' => 'insurance',
            'Income Tax & VAT' => 'tax',
            'Sample Purchases' => 'sample',
            'Printing & Stationery Expenses' => 'printing',
            'Security Expenses' => 'security',
            'Labour & Loading Charges' => 'labour',
            'Food & Entertainment Expenses' => 'food',
            'Travel Expenses' => 'travel',
            'Electricity Expenses' => 'electric',
            'Equipment & Asset Purchases' => 'equipment',
            'Third-Party Software, AI & Tools Expenses' => 'software',
            'WGSM Expenses' => 'wgsm',
            'Marketplace Sales Commissions & Fees' => 'marketplace',
            'Paid Advertising' => 'ads',
            'Promotion' => 'promotion',
            default => null,
        };
    }

    private function amountRow(string $label, array $monthAmounts): array
    {
        $values = [$label];
        $total = 0.0;
        $monthValues = [];
        foreach ($this->months as $monthKey) {
            $amount = (float) ($monthAmounts[$monthKey] ?? 0);
            $monthValues[] = $amount;
            $total += $amount;
        }
        $monthCount = max(1, count($this->months));
        $values[] = $total / $monthCount;
        $values[] = $total;
        array_push($values, ...$monthValues);

        return $values;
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

    private function headingStyle(int $column, bool $isLastColumn): Style
    {
        $key = 'heading-' . $column . '-' . (int) $isLastColumn;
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
            ->setBorder($this->border($column, $isLastColumn, true, false));
    }

    private function dataStyle(string $kind, int $index, int $column, bool $isLastColumn, bool $isLastRow, int $depth = 0, bool $posting = false): Style
    {
        $key = implode(':', [$kind, $index % 2, $column, (int) $isLastColumn, (int) $isLastRow, $depth, (int) $posting]);
        if (isset($this->styles[$key])) {
            return $this->styles[$key];
        }

        [$fill, $fontColor, $weight] = $this->rowLook($kind, $index, $depth, $posting);
        $style = (new Style)
            ->setFontName($weight === 'semibold' ? 'Calibri Semibold' : 'Calibri')
            ->setFontSize($kind === 'detail' ? 10 : 11)
            ->setFontColor($fontColor)
            ->setBackgroundColor(Color::toARGB($fill))
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->border($column, $isLastColumn, false, $isLastRow));

        if ($weight === 'bold') {
            $style->setFontBold();
        }

        if ($column === 0 || in_array($kind, ['option', 'section'], true)) {
            $style->setCellAlignment($column === 0 ? CellAlignment::LEFT : CellAlignment::CENTER);
        } else {
            $style->setCellAlignment(CellAlignment::RIGHT);
            $style->setFormat(self::MONEY_FORMAT);
        }

        return $this->styles[$key] = $style;
    }

    private function rowLook(string $kind, int $index, int $depth = 0, bool $posting = false): array
    {
        if ($kind === 'option' || $kind === 'section') {
            return [self::YEAR_FILL, Color::WHITE, 'bold'];
        }
        if ($kind === 'total') {
            return [self::TOTAL_FILL, Color::WHITE, 'bold'];
        }
        if ($kind === 'line') {
            return ['CDEDE0', '064E3B', 'bold'];
        }
        if ($kind === 'detail') {
            [$fill, $fontColor, $weight] = match (true) {
                $depth <= 1 => ['F0FDF4', '047857', 'semibold'],
                $depth === 2 => ['F8FAFC', '64748B', 'normal'],
                default => ['FFFFFF', '94A3B8', 'normal'],
            };

            return [$posting ? 'FFFFFF' : $fill, $fontColor, $weight];
        }

        return [$index % 2 === 0 ? 'FFFFFF' : self::DAY_FILL, '1E293B', 'normal'];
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
}

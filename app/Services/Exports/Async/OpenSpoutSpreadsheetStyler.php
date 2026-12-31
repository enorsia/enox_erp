<?php

namespace App\Services\Exports\Async;

use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

final class OpenSpoutSpreadsheetStyler
{
    private const HEADER_PINK = 'FFB6C1';

    public const ROW_VARIANT_STYLE_PERFORMANCE_TOTAL = 'style_performance_total';

    public const ROW_VARIANT_STYLE_PERFORMANCE_PLATFORM = 'style_performance_platform';

    /** Matches `.ssr-row--dept` / `.ssr-row--total` on Style Stock report. */
    private const STYLE_PERFORMANCE_TOTAL_BG = 'F8FAFC';

    /** Matches `.ssr-row--product` on Style Stock report. */
    private const STYLE_PERFORMANCE_PLATFORM_BG = 'FFFFFF';

    private const NUMBER_FORMAT = '0.00';

    private const DISCOUNT_FORMAT = '0.00;-0.00;0.00';

    private Style $companyHeaderStyle;

    private Style $columnHeaderStyle;

    private Style $dataRowStyle;

    private Style $dataRowCenterStyle;

    private Style $orderSeparatorStyle;

    private Style $totalsRowStyle;

    /** @var array<string, Style> */
    private array $cellStyleCache = [];

    public function __construct(private readonly SpreadsheetExportLayout $layout)
    {
        $this->companyHeaderStyle = (new Style)
            ->setFontBold()
            ->setFontSize(16)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        $headerAlignment = $layout->headerCenterAligned ? CellAlignment::CENTER : CellAlignment::LEFT;

        $this->columnHeaderStyle = (new Style)
            ->setFontBold()
            ->setFontSize(12)
            ->setBackgroundColor(Color::toARGB(self::HEADER_PINK))
            ->setCellAlignment($headerAlignment)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->outlineBorder());

        $dataAlignment = $layout->dataCenterAligned ? CellAlignment::CENTER : CellAlignment::LEFT;

        $this->dataRowStyle = (new Style)
            ->setCellAlignment($dataAlignment)
            ->setShouldWrapText(false);

        $this->dataRowCenterStyle = (new Style)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText(false);

        $this->orderSeparatorStyle = (new Style)
            ->setCellAlignment($dataAlignment)
            ->setShouldWrapText(false)
            ->setBorder(new Border(
                new BorderPart(Border::BOTTOM, Color::BLACK, Border::WIDTH_MEDIUM, Border::STYLE_SOLID),
            ));

        $this->totalsRowStyle = (new Style)
            ->setFontBold()
            ->setFontSize(14)
            ->setCellAlignment($dataAlignment);
    }

    public function companyHeaderStyle(): Style
    {
        return $this->companyHeaderStyle;
    }

    public function companyHeaderStyleForLine(int $lineIndex): Style
    {
        if (! $this->usesStyleStockTableStyle()) {
            return $this->companyHeaderStyle;
        }

        $cacheKey = 'style-stock-company-header:'.$lineIndex;

        if (isset($this->cellStyleCache[$cacheKey])) {
            return $this->cellStyleCache[$cacheKey];
        }

        $style = (new Style)
            ->setFontBold()
            ->setFontColor('000000')
            ->setBackgroundColor(Color::toARGB('FFFFFF'))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        if ($lineIndex === 0) {
            $style->setFontSize(11);
        } else {
            $style->setFontSize(15);
            $style->setBorder(new Border(
                new BorderPart(Border::BOTTOM, Color::toARGB('E2E8F0'), Border::WIDTH_THIN, Border::STYLE_SOLID),
            ));
        }

        return $this->cellStyleCache[$cacheKey] = $style;
    }

    public function columnHeaderStyle(): Style
    {
        return $this->columnHeaderStyle;
    }

    public function columnHeaderStyleForColumn(int $columnIndex): Style
    {
        if ($this->usesStyleStockTableStyle()) {
            return $this->styleStockColumnHeaderStyle($columnIndex);
        }

        if (! $this->layout->shouldCenterAlignColumn($columnIndex)) {
            return $this->columnHeaderStyle;
        }

        if (isset($this->cellStyleCache['header-center'])) {
            return $this->cellStyleCache['header-center'];
        }

        return $this->cellStyleCache['header-center'] = (new Style)
            ->setFontBold()
            ->setFontSize(12)
            ->setBackgroundColor(Color::toARGB(self::HEADER_PINK))
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->outlineBorder());
    }

    public function totalsRowStyle(): Style
    {
        return $this->totalsRowStyle;
    }

    public function cellStyleForColumn(
        int $columnIndex,
        bool $isOrderEnd,
        bool $verticallyCentered = false,
        ?string $rowVariant = null,
    ): Style {
        $rightAligned = $this->layout->shouldRightAlignColumn($columnIndex);
        $centerAligned = $this->layout->shouldCenterAlignColumn($columnIndex);
        $cacheKey = ($isOrderEnd ? 'order' : 'row')
            .':'.$columnIndex
            .':'.($verticallyCentered ? 'vc' : 'vt')
            .':'.($rightAligned ? 'r' : ($centerAligned ? 'c' : 'l'))
            .':'.$this->numberFormatForColumn($columnIndex)
            .':'.($rowVariant ?? 'default');

        if (isset($this->cellStyleCache[$cacheKey])) {
            return $this->cellStyleCache[$cacheKey];
        }

        $style = new Style;
        $baseStyle = $this->baseDataStyle($isOrderEnd);

        $style->setCellAlignment(match (true) {
            $rightAligned => CellAlignment::RIGHT,
            $centerAligned => CellAlignment::CENTER,
            default => $baseStyle->getCellAlignment(),
        });
        $style->setShouldWrapText(false);

        if ($verticallyCentered) {
            $style->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
        }

        if ($baseStyle->getBorder() !== null) {
            $style->setBorder($baseStyle->getBorder());
        }

        $format = $this->numberFormatForColumn($columnIndex);

        if ($format !== null) {
            $style->setFormat($format);
        }

        $background = $this->backgroundForRowVariant($rowVariant);
        if ($background !== null) {
            $style->setBackgroundColor(Color::toARGB($background));
        }

        if ($this->usesStyleStockTableStyle()) {
            $style->setBorder($this->styleStockDataRowBorder());
        }

        if ($rowVariant === self::ROW_VARIANT_STYLE_PERFORMANCE_PLATFORM && $columnIndex === 1) {
            $style->setFontColor('475569');
        }

        if ($this->isStylePerformanceSkuRow($rowVariant)) {
            $style->setFontBold();
        }

        return $this->cellStyleCache[$cacheKey] = $style;
    }

    private function backgroundForRowVariant(?string $rowVariant): ?string
    {
        return match ($rowVariant) {
            self::ROW_VARIANT_STYLE_PERFORMANCE_TOTAL => self::STYLE_PERFORMANCE_TOTAL_BG,
            self::ROW_VARIANT_STYLE_PERFORMANCE_PLATFORM => self::STYLE_PERFORMANCE_PLATFORM_BG,
            default => null,
        };
    }

    private function isStylePerformanceSkuRow(?string $rowVariant): bool
    {
        return $rowVariant === self::ROW_VARIANT_STYLE_PERFORMANCE_TOTAL;
    }

    private function usesStyleStockTableStyle(): bool
    {
        $layoutKey = $this->layout->profile->layoutKey;

        return str_starts_with($layoutKey, 'ecom_style_performance');
    }

    private function styleStockColumnHeaderStyle(int $columnIndex): Style
    {
        $cacheKey = 'style-stock-header:'.$columnIndex;

        if (isset($this->cellStyleCache[$cacheKey])) {
            return $this->cellStyleCache[$cacheKey];
        }

        $alignment = match (true) {
            $this->layout->shouldRightAlignColumn($columnIndex) => CellAlignment::RIGHT,
            $this->layout->shouldCenterAlignColumn($columnIndex) => CellAlignment::CENTER,
            default => CellAlignment::LEFT,
        };

        return $this->cellStyleCache[$cacheKey] = (new Style)
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor('FFFFFF')
            ->setBackgroundColor(Color::toARGB('1E293B'))
            ->setCellAlignment($alignment)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setBorder($this->styleStockColumnHeaderBorder());
    }

    private function styleStockColumnHeaderBorder(): Border
    {
        $borderColor = Color::toARGB('475569');

        return new Border(
            new BorderPart(Border::TOP, $borderColor, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, $borderColor, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::LEFT, $borderColor, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, $borderColor, Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }

    private function styleStockDataRowBorder(): Border
    {
        return new Border(
            new BorderPart(Border::TOP, Color::toARGB('F1F5F9'), Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }

    private function baseDataStyle(bool $isOrderEnd): Style
    {
        if ($isOrderEnd && $this->layout->hasOrderSeparators) {
            return $this->orderSeparatorStyle;
        }

        return $this->layout->dataCenterAligned
          ? $this->dataRowCenterStyle
          : $this->dataRowStyle;
    }

    private function numberFormatForColumn(int $columnIndex): ?string
    {
        if ($this->layout->discountColumn === $columnIndex) {
            return self::DISCOUNT_FORMAT;
        }

        if ($this->layout->shouldFormatAsQuantity($columnIndex)) {
            return '0';
        }

        if (in_array($columnIndex, $this->layout->extraMoneyColumns, true)) {
            return self::NUMBER_FORMAT;
        }

        if (
            $this->layout->moneyFormatStart !== null
            && $this->layout->moneyFormatEnd !== null
            && $columnIndex >= $this->layout->moneyFormatStart
            && $columnIndex <= $this->layout->moneyFormatEnd
        ) {
            return self::NUMBER_FORMAT;
        }

        return null;
    }

    private function outlineBorder(): Border
    {
        return new Border(
            new BorderPart(Border::TOP, Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::LEFT, Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }
}

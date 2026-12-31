<?php

namespace App\Services\Shop;

/**
 * USD FOB → GBP using selling-chart expense rates (one rate per calendar year of order date).
 */
final class StyleProfitFobConversion
{
    /**
     * @param  array<string, float>  $ratesByYear  e.g. ['2026' => 0.83]
     */
    public function __construct(
        public readonly float $defaultRate,
        public readonly array $ratesByYear = [],
    ) {}

    public function forOrderDate(string $date): float
    {
        $year = strlen($date) >= 4 ? substr($date, 0, 4) : '';

        if ($year !== '' && isset($this->ratesByYear[$year]) && $this->ratesByYear[$year] > 0) {
            return (float) $this->ratesByYear[$year];
        }

        return $this->defaultRate;
    }

    public function usdToGbp(float $fobUsd, string $orderDate): float
    {
        return convertFobUsdToPound($fobUsd, $this->forOrderDate($orderDate));
    }
}
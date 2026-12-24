<?php

namespace App\Services\Shop;

use Illuminate\Support\Collection;

final class StyleProfitFobCalculator
{
    private const BREAK_EVEN_EPSILON = 0.01;

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichRows(array $rows, Collection $fobBySku, float $conversionRate): array
    {
        return array_map(function (array $row) use ($fobBySku, $conversionRate): array {
            $sku = (string) ($row['ecom_sku'] ?? '');
            /** @var Collection<int, object> $tiers */
            $tiers = $fobBySku->get($sku, collect());

            $row['fob'] = $this->buildSkuFobSummary(
                (int) ($row['net_qty'] ?? 0),
                (float) ($row['net_amount'] ?? 0),
                $tiers,
                $conversionRate,
            );

            $row['platforms'] = array_map(function (array $platform) use ($row): array {
                $platform['fob'] = $this->buildPlatformFobSummary($platform, $row['fob']);

                return $platform;
            }, $row['platforms'] ?? []);

            return $row;
        }, $rows);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSkuFobSummary(int $netQty, float $netAmountGbp, Collection $tiers, float $conversionRate): array
    {
        $tierPresentation = $this->buildTierPresentation($tiers, $conversionRate);
        $allocation = $this->allocateFifo($netQty, $tiers, $conversionRate);

        $fobCostGbp = $allocation['fob_cost_gbp'];
        $profitAmount = $netAmountGbp - $fobCostGbp;
        $status = $this->profitStatus($profitAmount, $netQty > 0 || abs($netAmountGbp) > self::BREAK_EVEN_EPSILON);

        return [
            'conversion_rate' => $conversionRate,
            'tiers' => $tierPresentation,
            'allocation' => $allocation['lines'],
            'allocated_qty' => $allocation['allocated_qty'],
            'unallocated_qty' => max(0, $netQty - $allocation['allocated_qty']),
            'current_unit_usd' => $allocation['weighted_unit_usd'],
            'current_unit_gbp' => $allocation['weighted_unit_gbp'],
            'fob_cost_usd' => $allocation['fob_cost_usd'],
            'fob_cost_gbp' => $fobCostGbp,
            'current_fob_usd' => $this->formatMoneyUsd($allocation['fob_cost_usd']),
            'current_fob_gbp' => $this->formatMoneyGbp($fobCostGbp),
            'profit_amount' => $profitAmount,
            'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
            'status' => $status['key'],
            'status_label' => $status['label'],
        ];
    }

    /**
     * @param  array<string, mixed>  $platform
     * @param  array<string, mixed>  $skuFob
     * @return array<string, mixed>
     */
    private function buildPlatformFobSummary(array $platform, array $skuFob): array
    {
        $netQty = (int) ($platform['net_qty'] ?? 0);
        $netAmount = (float) ($platform['net_amount'] ?? 0);
        $unitGbp = (float) ($skuFob['current_unit_gbp'] ?? 0);
        $unitUsd = (float) ($skuFob['current_unit_usd'] ?? 0);

        if ($netQty <= 0 || $unitGbp <= 0) {
            $profitAmount = $netAmount;
            $status = $this->profitStatus($profitAmount, abs($netAmount) > self::BREAK_EVEN_EPSILON || $netQty !== 0);

            return [
                'current_fob_usd' => '—',
                'current_fob_gbp' => '—',
                'fob_cost_usd' => 0.0,
                'fob_cost_gbp' => 0.0,
                'profit_amount' => $profitAmount,
                'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
                'status' => $status['key'],
                'status_label' => $status['label'],
            ];
        }

        $fobCostUsd = $netQty * $unitUsd;
        $fobCostGbp = $netQty * $unitGbp;
        $profitAmount = $netAmount - $fobCostGbp;
        $status = $this->profitStatus($profitAmount, true);

        return [
            'current_fob_usd' => $this->formatMoneyUsd($fobCostUsd),
            'current_fob_gbp' => $this->formatMoneyGbp($fobCostGbp),
            'fob_cost_usd' => $fobCostUsd,
            'fob_cost_gbp' => $fobCostGbp,
            'profit_amount' => $profitAmount,
            'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
            'status' => $status['key'],
            'status_label' => $status['label'],
        ];
    }

    /**
     * @param  Collection<int, object>  $tiers
     * @return list<array<string, mixed>>
     */
    private function buildTierPresentation(Collection $tiers, float $conversionRate): array
    {
        $cumulative = 0;
        $presentation = [];

        foreach ($tiers->values() as $tier) {
            $stockQty = (int) ($tier->total_qty ?? 0);
            if ($stockQty <= 0) {
                continue;
            }

            $from = $cumulative + 1;
            $cumulative += $stockQty;
            $unitUsd = (float) ($tier->unit_price ?? 0);
            $unitGbp = convertFobUsdToPound($unitUsd, $conversionRate);

            $presentation[] = [
                'range_label' => $from === $cumulative
                    ? (string) $from
                    : "{$from}-{$cumulative}",
                'stock_qty' => $stockQty,
                'unit_price_usd' => $unitUsd,
                'unit_price_gbp' => $unitGbp,
                'display_usd' => $this->formatMoneyUsd($unitUsd),
                'display_gbp' => $this->formatMoneyGbp($unitGbp),
                'effect_label' => sprintf(
                    'qty %s → %s / %s',
                    $from === $cumulative ? (string) $from : "{$from}-{$cumulative}",
                    $this->formatMoneyUsd($unitUsd),
                    $this->formatMoneyGbp($unitGbp),
                ),
            ];
        }

        return $presentation;
    }

    /**
     * @param  Collection<int, object>  $tiers
     * @return array{
     *     allocated_qty: int,
     *     fob_cost_usd: float,
     *     fob_cost_gbp: float,
     *     weighted_unit_usd: ?float,
     *     weighted_unit_gbp: ?float,
     *     lines: list<array<string, mixed>>
     * }
     */
    private function allocateFifo(int $netQty, Collection $tiers, float $conversionRate): array
    {
        if ($netQty <= 0 || $tiers->isEmpty()) {
            return [
                'allocated_qty' => 0,
                'fob_cost_usd' => 0.0,
                'fob_cost_gbp' => 0.0,
                'weighted_unit_usd' => null,
                'weighted_unit_gbp' => null,
                'lines' => [],
            ];
        }

        $remaining = $netQty;
        $totalUsd = 0.0;
        $totalGbp = 0.0;
        $allocatedQty = 0;
        $lines = [];

        foreach ($tiers as $tier) {
            if ($remaining <= 0) {
                break;
            }

            $availableQty = (int) ($tier->total_qty ?? 0);
            $take = min($remaining, $availableQty);
            if ($take <= 0) {
                continue;
            }

            $unitUsd = (float) ($tier->unit_price ?? 0);
            $unitGbp = convertFobUsdToPound($unitUsd, $conversionRate);
            $lineUsd = $take * $unitUsd;
            $lineGbp = $take * $unitGbp;

            $totalUsd += $lineUsd;
            $totalGbp += $lineGbp;
            $allocatedQty += $take;
            $remaining -= $take;

            $lines[] = [
                'qty' => $take,
                'unit_price_usd' => $unitUsd,
                'unit_price_gbp' => $unitGbp,
                'line_cost_usd' => $lineUsd,
                'line_cost_gbp' => $lineGbp,
                'display_usd' => $this->formatMoneyUsd($unitUsd),
                'display_gbp' => $this->formatMoneyGbp($unitGbp),
            ];
        }

        return [
            'allocated_qty' => $allocatedQty,
            'fob_cost_usd' => $totalUsd,
            'fob_cost_gbp' => $totalGbp,
            'weighted_unit_usd' => $allocatedQty > 0 ? $totalUsd / $allocatedQty : null,
            'weighted_unit_gbp' => $allocatedQty > 0 ? $totalGbp / $allocatedQty : null,
            'lines' => $lines,
        ];
    }

    /**
     * @return array{key: string, label: string}
     */
    private function profitStatus(float $profitAmount, bool $meaningful): array
    {
        if (! $meaningful) {
            return ['key' => 'break_even', 'label' => 'Break-even'];
        }

        if ($profitAmount > self::BREAK_EVEN_EPSILON) {
            return ['key' => 'profit', 'label' => 'Profit'];
        }

        if ($profitAmount < -self::BREAK_EVEN_EPSILON) {
            return ['key' => 'loss', 'label' => 'Loss'];
        }

        return ['key' => 'break_even', 'label' => 'Break-even'];
    }

    private function formatMoneyUsd(?float $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return '$'.number_format($amount, 2);
    }

    private function formatMoneyGbp(?float $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return '£'.number_format($amount, 2);
    }

    private function formatGbpAmount(float $amount): string
    {
        if (abs($amount) <= self::BREAK_EVEN_EPSILON) {
            return '£'.number_format(0, 2);
        }

        if ($amount < 0) {
            return '-£'.number_format(abs($amount), 2);
        }

        return '£'.number_format($amount, 2);
    }
}
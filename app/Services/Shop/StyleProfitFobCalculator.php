<?php

namespace App\Services\Shop;

use Carbon\Carbon;
use Illuminate\Support\Collection;

final class StyleProfitFobCalculator
{
    private const BREAK_EVEN_EPSILON = 0.01;

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    /**
     * SKU-level FOB + P/L only (for sorting large lists without platform allocation).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichRowsSkuFobOnly(array $rows, Collection $fobBySku, float $conversionRate): array
    {
        return array_map(function (array $row) use ($fobBySku, $conversionRate): array {
            $row['fob'] = $this->buildSkuFobSummaryForRow($row, $fobBySku, $conversionRate);

            return $row;
        }, $rows);
    }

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

            $hasMultipleFobRates = $this->hasMultipleFobPrices($tiers);

            if (! isset($row['fob'])) {
                $row['fob'] = $this->buildSkuFobSummary(
                    (int) ($row['net_qty'] ?? 0),
                    (float) ($row['net_amount'] ?? 0),
                    $tiers,
                    $conversionRate,
                    $hasMultipleFobRates,
                );
            }

            $skuFob = $row['fob'];
            if ($hasMultipleFobRates) {
                $platformFobTotals = $this->allocatePlatformFobByOrderDate(
                    $row['platforms'] ?? [],
                    $tiers,
                    $conversionRate,
                );
            } else {
                $platformFobTotals = $this->allocatePlatformFobSingleRate(
                    $row['platforms'] ?? [],
                    $skuFob,
                );
            }

            $row['platforms'] = array_map(function (array $platform) use ($platformFobTotals): array {
                $key = (string) ($platform['key'] ?? '');
                $platform['fob'] = $platformFobTotals[$key] ?? $this->buildPlatformFobResult(
                    (int) ($platform['net_qty'] ?? 0),
                    (float) ($platform['net_amount'] ?? 0),
                    0.0,
                    0.0,
                );

                return $platform;
            }, $row['platforms'] ?? []);

            return $row;
        }, $rows);
    }

    public function hasMultipleFobPricesForSku(Collection $tiers): bool
    {
        return $this->hasMultipleFobPrices($tiers);
    }

    public function profitAmountGbp(
        int $netQty,
        float $netAmountGbp,
        Collection $tiers,
        float $conversionRate,
    ): float {
        if ($tiers->isEmpty()) {
            return $netAmountGbp;
        }

        $fobCostGbp = $this->allocateFifo($netQty, $tiers, $conversionRate)['fob_cost_gbp'];

        return $netAmountGbp - $fobCostGbp;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function buildSkuFobSummaryForRow(array $row, Collection $fobBySku, float $conversionRate): array
    {
        $sku = (string) ($row['ecom_sku'] ?? '');
        /** @var Collection<int, object> $tiers */
        $tiers = $fobBySku->get($sku, collect());

        return $this->buildSkuFobSummary(
            (int) ($row['net_qty'] ?? 0),
            (float) ($row['net_amount'] ?? 0),
            $tiers,
            $conversionRate,
            $this->hasMultipleFobPrices($tiers),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSkuFobSummary(
        int $netQty,
        float $netAmountGbp,
        Collection $tiers,
        float $conversionRate,
        bool $hasMultipleFobRates = false,
    ): array {
        $tierPresentation = $this->buildTierPresentation($tiers, $conversionRate);
        $allocation = $this->allocateFifo($netQty, $tiers, $conversionRate);

        $fobCostGbp = $allocation['fob_cost_gbp'];
        $profitAmount = $netAmountGbp - $fobCostGbp;
        $status = $this->profitStatus($profitAmount, $netQty > 0 || abs($netAmountGbp) > self::BREAK_EVEN_EPSILON);

        return [
            'conversion_rate' => $conversionRate,
            'has_multiple_fob_rates' => $hasMultipleFobRates,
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
     * @param  list<array<string, mixed>>  $platforms
     * @param  array<string, mixed>  $skuFob
     * @return array<string, array<string, mixed>>
     */
    private function allocatePlatformFobSingleRate(array $platforms, array $skuFob): array
    {
        $results = [];
        $unitUsd = (float) ($skuFob['current_unit_usd'] ?? 0);
        $unitGbp = (float) ($skuFob['current_unit_gbp'] ?? 0);

        foreach ($platforms as $platform) {
            $key = (string) ($platform['key'] ?? '');
            $netQty = (int) ($platform['net_qty'] ?? 0);
            $netAmount = (float) ($platform['net_amount'] ?? 0);

            if ($key === '') {
                continue;
            }

            if ($netQty <= 0 || $unitGbp <= 0) {
                $results[$key] = $this->buildPlatformFobResult($netQty, $netAmount, 0.0, 0.0);

                continue;
            }

            $results[$key] = $this->buildPlatformFobResult(
                $netQty,
                $netAmount,
                $netQty * $unitUsd,
                $netQty * $unitGbp,
            );
        }

        return $results;
    }

    private function hasMultipleFobPrices(Collection $tiers): bool
    {
        $unitPrices = [];

        foreach ($tiers as $tier) {
            if ((int) ($tier->total_qty ?? 0) <= 0) {
                continue;
            }

            $unitPrices[(string) (float) ($tier->unit_price ?? 0)] = true;
        }

        return count($unitPrices) > 1;
    }

    /**
     * Platform FOB when multiple PO rates: chronological daily net qty; tier eligible when po_created_at <= order date.
     *
     * @param  list<array<string, mixed>>  $platforms
     * @return array<string, array<string, mixed>>
     */
    private function allocatePlatformFobByOrderDate(array $platforms, Collection $tiers, float $conversionRate): array
    {
        $results = [];

        foreach ($platforms as $platform) {
            $key = (string) ($platform['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $results[$key] = $this->buildPlatformFobResult(
                (int) ($platform['net_qty'] ?? 0),
                (float) ($platform['net_amount'] ?? 0),
                0.0,
                0.0,
            );
        }

        if ($platforms === [] || $tiers->isEmpty()) {
            return $results;
        }

        /** @var list<array{unit_usd: float, unit_gbp: float, remaining: int, original: int, po_created_at: Carbon}> $pool */
        $pool = [];
        foreach ($tiers->values() as $tier) {
            $stockQty = (int) ($tier->total_qty ?? 0);
            if ($stockQty <= 0) {
                continue;
            }

            $unitUsd = (float) ($tier->unit_price ?? 0);
            $pool[] = [
                'unit_usd' => $unitUsd,
                'unit_gbp' => convertFobUsdToPound($unitUsd, $conversionRate),
                'remaining' => $stockQty,
                'original' => $stockQty,
                'po_created_at' => Carbon::parse((string) ($tier->po_created_at ?? '1970-01-01')),
            ];
        }

        if ($pool === []) {
            return $results;
        }

        $tierPresentation = $this->buildTierPresentation($tiers, $conversionRate);

        /** @var array<string, list<array<string, mixed>>> $platformAllocation */
        $platformAllocation = [];
        foreach ($platforms as $platform) {
            $platformAllocation[(string) $platform['key']] = [];
        }

        $events = [];
        foreach ($platforms as $platform) {
            $platformKey = (string) ($platform['key'] ?? '');
            foreach ($platform['date_wise_net'] ?? [] as $day) {
                $date = (string) ($day['date'] ?? '');
                if ($date === '') {
                    continue;
                }

                $events[] = [
                    'platform_key' => $platformKey,
                    'date' => $date,
                    'net_qty' => (int) ($day['net_qty'] ?? 0),
                ];
            }
        }

        usort($events, function (array $a, array $b): int {
            $byDate = strcmp($a['date'], $b['date']);
            if ($byDate !== 0) {
                return $byDate;
            }

            return strcmp($a['platform_key'], $b['platform_key']);
        });

        /** @var array<string, array{fob_cost_usd: float, fob_cost_gbp: float}> $costs */
        $costs = [];
        foreach ($platforms as $platform) {
            $costs[(string) $platform['key']] = ['fob_cost_usd' => 0.0, 'fob_cost_gbp' => 0.0];
        }

        foreach ($events as $event) {
            $netQty = $event['net_qty'];
            if ($netQty === 0) {
                continue;
            }

            $platformKey = $event['platform_key'];
            $orderCutoff = Carbon::parse($event['date'])->endOfDay();

            if ($netQty > 0) {
                $remaining = $netQty;
                foreach ($pool as &$tier) {
                    if ($remaining <= 0) {
                        break;
                    }
                    if ($tier['po_created_at']->gt($orderCutoff)) {
                        continue;
                    }
                    if ($tier['remaining'] <= 0) {
                        continue;
                    }

                    $take = min($remaining, $tier['remaining']);
                    $costs[$platformKey]['fob_cost_usd'] += $take * $tier['unit_usd'];
                    $costs[$platformKey]['fob_cost_gbp'] += $take * $tier['unit_gbp'];
                    $this->addPlatformAllocationQty(
                        $platformAllocation[$platformKey],
                        $take,
                        $tier['unit_usd'],
                        $tier['unit_gbp'],
                    );
                    $tier['remaining'] -= $take;
                    $remaining -= $take;
                }
                unset($tier);

                continue;
            }

            $toReturn = abs($netQty);
            for ($index = count($pool) - 1; $index >= 0 && $toReturn > 0; $index--) {
                $tier = &$pool[$index];
                if ($tier['po_created_at']->gt($orderCutoff)) {
                    continue;
                }

                $capacity = $tier['original'] - $tier['remaining'];
                if ($capacity <= 0) {
                    continue;
                }

                $giveBack = min($toReturn, $capacity);
                $costs[$platformKey]['fob_cost_usd'] -= $giveBack * $tier['unit_usd'];
                $costs[$platformKey]['fob_cost_gbp'] -= $giveBack * $tier['unit_gbp'];
                $this->subtractPlatformAllocationQty($platformAllocation[$platformKey], $giveBack);
                $tier['remaining'] += $giveBack;
                $toReturn -= $giveBack;
            }
            unset($tier);
        }

        foreach ($platforms as $platform) {
            $key = (string) ($platform['key'] ?? '');
            $platformCosts = $costs[$key] ?? ['fob_cost_usd' => 0.0, 'fob_cost_gbp' => 0.0];
            $fobCostUsd = max(0.0, $platformCosts['fob_cost_usd']);
            $fobCostGbp = max(0.0, $platformCosts['fob_cost_gbp']);
            $results[$key] = $this->buildPlatformFobResult(
                (int) ($platform['net_qty'] ?? 0),
                (float) ($platform['net_amount'] ?? 0),
                $fobCostUsd,
                $fobCostGbp,
                $tierPresentation,
                $platformAllocation[$key] ?? [],
                true,
            );
        }

        return $results;
    }

    /**
     * @param  list<array<string, mixed>>  $tiers
     * @param  list<array<string, mixed>>  $allocation
     * @return array<string, mixed>
     */
    private function buildPlatformFobResult(
        int $netQty,
        float $netAmountGbp,
        float $fobCostUsd,
        float $fobCostGbp,
        array $tiers = [],
        array $allocation = [],
        bool $showBreakdown = false,
    ): array {
        $breakdown = [
            'show_breakdown' => $showBreakdown && $tiers !== [],
            'tiers' => $tiers,
            'allocation' => $allocation,
        ];

        if ($netQty <= 0 || ($fobCostUsd <= 0 && $fobCostGbp <= 0)) {
            $profitAmount = $netAmountGbp;
            $status = $this->profitStatus($profitAmount, abs($netAmountGbp) > self::BREAK_EVEN_EPSILON || $netQty !== 0);

            return array_merge($breakdown, [
                'current_fob_usd' => $fobCostUsd > 0 ? $this->formatMoneyUsd($fobCostUsd) : '—',
                'current_fob_gbp' => $fobCostGbp > 0 ? $this->formatMoneyGbp($fobCostGbp) : '—',
                'fob_cost_usd' => $fobCostUsd,
                'fob_cost_gbp' => $fobCostGbp,
                'profit_amount' => $profitAmount,
                'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
                'status' => $status['key'],
                'status_label' => $status['label'],
            ]);
        }

        $profitAmount = $netAmountGbp - $fobCostGbp;
        $status = $this->profitStatus($profitAmount, true);

        return array_merge($breakdown, [
            'current_fob_usd' => $this->formatMoneyUsd($fobCostUsd),
            'current_fob_gbp' => $this->formatMoneyGbp($fobCostGbp),
            'fob_cost_usd' => $fobCostUsd,
            'fob_cost_gbp' => $fobCostGbp,
            'profit_amount' => $profitAmount,
            'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
            'status' => $status['key'],
            'status_label' => $status['label'],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function addPlatformAllocationQty(array &$lines, int $qty, float $unitUsd, float $unitGbp): void
    {
        if ($qty <= 0) {
            return;
        }

        $lastIndex = count($lines) - 1;
        if ($lastIndex >= 0 && abs((float) ($lines[$lastIndex]['unit_price_usd'] ?? 0) - $unitUsd) < 0.0001) {
            $lines[$lastIndex]['qty'] = (int) ($lines[$lastIndex]['qty'] ?? 0) + $qty;

            return;
        }

        $lines[] = $this->allocationLine($qty, $unitUsd, $unitGbp);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function subtractPlatformAllocationQty(array &$lines, int $qty): void
    {
        $remaining = $qty;

        while ($remaining > 0 && $lines !== []) {
            $lastIndex = count($lines) - 1;
            $lineQty = (int) ($lines[$lastIndex]['qty'] ?? 0);

            if ($lineQty <= $remaining) {
                $remaining -= $lineQty;
                array_pop($lines);

                continue;
            }

            $lines[$lastIndex]['qty'] = $lineQty - $remaining;
            $remaining = 0;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function allocationLine(int $qty, float $unitUsd, float $unitGbp): array
    {
        return [
            'qty' => $qty,
            'unit_price_usd' => $unitUsd,
            'unit_price_gbp' => $unitGbp,
            'display_usd' => $this->formatMoneyUsd($unitUsd),
            'display_gbp' => $this->formatMoneyGbp($unitGbp),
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
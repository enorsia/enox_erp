<?php

namespace App\Services\Shop;

use Carbon\Carbon;
use Illuminate\Support\Collection;

final class StyleProfitFobCalculator
{
    private const BREAK_EVEN_EPSILON = 0.01;

    public function __construct(
        private readonly StyleProfitFobConversion $fobConversion = new StyleProfitFobConversion(0),
    ) {}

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
    public function enrichRowsSkuFobOnly(array $rows, Collection $fobBySku): array
    {
        return array_map(function (array $row) use ($fobBySku): array {
            $row['fob'] = $this->buildSkuFobSummaryForRow($row, $fobBySku);

            return $row;
        }, $rows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichRows(array $rows, Collection $fobBySku): array
    {
        return array_map(function (array $row) use ($fobBySku): array {
            $sku = (string) ($row['ecom_sku'] ?? '');
            /** @var Collection<int, object> $tiers */
            $tiers = $fobBySku->get($sku, collect());

            $hasMultipleFobRates = $this->hasMultipleFobPrices($tiers);

            $allocationFromDate = isset($row['fob_allocation_from_date'])
                ? (string) $row['fob_allocation_from_date']
                : null;

            $fobPoolPlatforms = $row['fob_pool_platforms'] ?? [];
            $platformFobTotals = [];
            if ($fobPoolPlatforms !== []) {
                $multiRateFob = $this->walkMultiRateChronologicalFob(
                    $fobPoolPlatforms,
                    $tiers,
                    $allocationFromDate,
                );
                $platformFobTotals = $multiRateFob['platforms'];
                if (! isset($row['fob'])) {
                    $row['fob'] = $this->buildSkuFobSummaryFromWalk(
                        (int) ($row['net_qty'] ?? 0),
                        (float) ($row['net_amount'] ?? 0),
                        $tiers,
                        $multiRateFob,
                    );
                }
            } else {
                $productChron = $row['fob_chronological_product_net'] ?? [];
                if (! isset($row['fob'])) {
                    $row['fob'] = $this->buildSkuFobSummary(
                        (int) ($row['net_qty'] ?? 0),
                        (float) ($row['net_amount'] ?? 0),
                        $tiers,
                        $hasMultipleFobRates,
                        $productChron,
                        $allocationFromDate,
                    );
                }
                $platformFobTotals = $this->allocatePlatformFobSingleRate(
                    $row['platforms'] ?? [],
                    $row['fob'],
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

    /**
     * @param  list<array<string, mixed>>|array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}  $chronologicalNet
     */
    /**
     * @param  list<array<string, mixed>>  $fobPoolPlatforms
     */
    public function profitAmountGbp(
        int $netQty,
        float $netAmountGbp,
        Collection $tiers,
        array $chronologicalNet = [],
        ?string $allocationFromDate = null,
        array $fobPoolPlatforms = [],
    ): float {
        if ($tiers->isEmpty()) {
            return $netAmountGbp;
        }

        if ($netQty <= 0) {
            return $netAmountGbp;
        }

        if ($fobPoolPlatforms !== []) {
            $walk = $this->walkMultiRateChronologicalFob(
                $fobPoolPlatforms,
                $tiers,
                $allocationFromDate,
            );
            $fobCostGbp = (float) ($walk['fob_cost_gbp'] ?? 0.0);
        } elseif ($chronologicalNet !== []) {
            $platformStubs = $this->platformStubsFromChronologicalNet($chronologicalNet);
            if ($platformStubs !== []) {
                $walk = $this->walkMultiRateChronologicalFob(
                    $platformStubs,
                    $tiers,
                    $allocationFromDate,
                );
                $fobCostGbp = (float) ($walk['fob_cost_gbp'] ?? 0.0);
            } else {
                $productDays = array_is_list($chronologicalNet)
                    ? $chronologicalNet
                    : ($chronologicalNet['product'] ?? []);
                $fobCostGbp = $this->allocateChronologicalSku(
                    $productDays,
                    $tiers,
                    $allocationFromDate,
                )['fob_cost_gbp'];
            }
        } else {
            $fobCostGbp = $this->allocateFifo($netQty, $tiers)['fob_cost_gbp'];
        }

        return $netAmountGbp - $fobCostGbp;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function buildSkuFobSummaryForRow(array $row, Collection $fobBySku): array
    {
        $sku = (string) ($row['ecom_sku'] ?? '');
        /** @var Collection<int, object> $tiers */
        $tiers = $fobBySku->get($sku, collect());

        return $this->buildSkuFobSummary(
            (int) ($row['net_qty'] ?? 0),
            (float) ($row['net_amount'] ?? 0),
            $tiers,
            $this->hasMultipleFobPrices($tiers),
            $row['fob_chronological_product_net'] ?? [],
            isset($row['fob_allocation_from_date']) ? (string) $row['fob_allocation_from_date'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @param  list<array<string, mixed>>  $chronologicalNetByDay
     */
    public function buildSkuFobSummary(
        int $netQty,
        float $netAmountGbp,
        Collection $tiers,
        bool $hasMultipleFobRates = false,
        array $chronologicalNetByDay = [],
        ?string $allocationFromDate = null,
    ): array {
        $tierPresentation = $this->buildTierPresentation($tiers);
        if ($chronologicalNetByDay !== []) {
            $allocation = $this->allocateChronologicalSku(
                $chronologicalNetByDay,
                $tiers,
                $allocationFromDate,
            );
        } else {
            $allocation = $this->allocateFifo($netQty, $tiers);
        }

        if ($netQty <= 0) {
            $allocation = [
                'allocated_qty' => 0,
                'fob_cost_usd' => 0.0,
                'fob_cost_gbp' => 0.0,
                'weighted_unit_usd' => null,
                'weighted_unit_gbp' => null,
                'lines' => [],
            ];
        }

        $fobCostGbp = $allocation['fob_cost_gbp'];
        $profitAmount = $netAmountGbp - $fobCostGbp;
        $status = $this->profitStatus(
            $profitAmount,
            $netQty !== 0 || abs($netAmountGbp) > self::BREAK_EVEN_EPSILON,
        );

        return [
            'conversion_rate' => $this->fobConversion->defaultRate,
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
     * One shared FIFO pool walk using per-platform daily events.
     *
     * @param  list<array<string, mixed>>  $platforms
     * @return array{
     *     platforms: array<string, array<string, mixed>>,
     *     fob_cost_usd: float,
     *     fob_cost_gbp: float,
     *     allocation_lines: list<array<string, mixed>>,
     *     allocated_qty: int,
     *     tier_presentation: list<array<string, mixed>>
     * }
     */
    private function walkMultiRateChronologicalFob(
        array $platforms,
        Collection $tiers,
        ?string $allocationFromDate = null,
    ): array {
        $tierPresentation = $this->buildTierPresentation($tiers);
        $empty = [
            'platforms' => [],
            'fob_cost_usd' => 0.0,
            'fob_cost_gbp' => 0.0,
            'allocation_lines' => [],
            'allocated_qty' => 0,
            'tier_presentation' => $tierPresentation,
        ];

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
            $empty['platforms'] = $results;

            return $empty;
        }

        $pool = $this->createTierPool($tiers);
        if ($pool === []) {
            $empty['platforms'] = $results;

            return $empty;
        }

        /** @var array<string, list<array<string, mixed>>> $platformAllocation */
        $platformAllocation = [];
        foreach ($platforms as $platform) {
            $platformAllocation[(string) $platform['key']] = [];
        }

        $events = [];
        foreach ($platforms as $platform) {
            $platformKey = (string) ($platform['key'] ?? '');
            $days = $platform['fob_chronological_net'] ?? $platform['date_wise_net'] ?? [];
            foreach ($days as $day) {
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
            $this->applyChronologicalNetEvent(
                $pool,
                $event['date'],
                $event['net_qty'],
                $allocationFromDate,
                function (int $take, float $unitUsd, float $unitGbp, bool $countsForPeriod) use (
                    &$costs,
                    &$platformAllocation,
                    $event,
                ): void {
                    $platformKey = $event['platform_key'];
                    if (! $countsForPeriod) {
                        return;
                    }

                    $costs[$platformKey]['fob_cost_usd'] += $take * $unitUsd;
                    $costs[$platformKey]['fob_cost_gbp'] += $take * $unitGbp;
                    $this->addPlatformAllocationQty(
                        $platformAllocation[$platformKey],
                        $take,
                        $unitUsd,
                        $unitGbp,
                    );
                },
                function (int $giveBack, float $unitUsd, float $unitGbp, bool $countsForPeriod) use (
                    &$costs,
                    &$platformAllocation,
                    $event,
                ): void {
                    $platformKey = $event['platform_key'];
                    if (! $countsForPeriod) {
                        return;
                    }

                    $costs[$platformKey]['fob_cost_usd'] -= $giveBack * $unitUsd;
                    $costs[$platformKey]['fob_cost_gbp'] -= $giveBack * $unitGbp;
                    $this->subtractPlatformAllocationQty($platformAllocation[$platformKey], $giveBack);
                },
            );
        }

        $skuLines = [];
        $totalUsd = 0.0;
        $totalGbp = 0.0;

        foreach ($platforms as $platform) {
            $key = (string) ($platform['key'] ?? '');
            $periodNetQty = (int) ($platform['net_qty'] ?? 0);
            $platformCosts = $costs[$key] ?? ['fob_cost_usd' => 0.0, 'fob_cost_gbp' => 0.0];
            $fobCostUsd = max(0.0, $platformCosts['fob_cost_usd']);
            $fobCostGbp = max(0.0, $platformCosts['fob_cost_gbp']);

            $platformFob = $this->buildPlatformFobResult(
                $periodNetQty,
                (float) ($platform['net_amount'] ?? 0),
                $fobCostUsd,
                $fobCostGbp,
                $tierPresentation,
                $this->mergeAllocationLinesByUnitPrice($platformAllocation[$key] ?? []),
                true,
            );
            $results[$key] = $platformFob;

            if ($periodNetQty <= 0) {
                continue;
            }

            $totalUsd += (float) ($platformFob['fob_cost_usd'] ?? 0.0);
            $totalGbp += (float) ($platformFob['fob_cost_gbp'] ?? 0.0);

            foreach ($platformFob['allocation'] ?? [] as $line) {
                $this->addSkuAllocationQty(
                    $skuLines,
                    (int) ($line['qty'] ?? 0),
                    (float) ($line['unit_price_usd'] ?? 0),
                    (float) ($line['unit_price_gbp'] ?? 0),
                );
            }
        }

        $skuLines = $this->mergeAllocationLinesByUnitPrice($skuLines);

        $allocatedQty = 0;
        foreach ($skuLines as $line) {
            $allocatedQty += (int) ($line['qty'] ?? 0);
        }

        return [
            'platforms' => $results,
            'fob_cost_usd' => $totalUsd,
            'fob_cost_gbp' => $totalGbp,
            'allocation_lines' => $skuLines,
            'allocated_qty' => $allocatedQty,
            'tier_presentation' => $tierPresentation,
        ];
    }

    /**
     * @param  array{
     *     fob_cost_usd: float,
     *     fob_cost_gbp: float,
     *     allocation_lines: list<array<string, mixed>>,
     *     allocated_qty: int,
     *     tier_presentation: list<array<string, mixed>>
     * }  $walk
     * @return array<string, mixed>
     */
    private function buildSkuFobSummaryFromWalk(
        int $netQty,
        float $netAmountGbp,
        Collection $tiers,
        array $walk,
    ): array {
        $hasMultipleFobRates = $this->hasMultipleFobPrices($tiers);
        $allocationLines = $walk['allocation_lines'] ?? [];
        $fobCostGbp = (float) ($walk['fob_cost_gbp'] ?? 0.0);
        $fobCostUsd = (float) ($walk['fob_cost_usd'] ?? 0.0);
        $allocatedQty = (int) ($walk['allocated_qty'] ?? 0);

        if ($netQty <= 0) {
            $allocationLines = [];
            $fobCostGbp = 0.0;
            $fobCostUsd = 0.0;
            $allocatedQty = 0;
        }

        $profitAmount = $netAmountGbp - $fobCostGbp;
        $status = $this->profitStatus(
            $profitAmount,
            $netQty !== 0 || abs($netAmountGbp) > self::BREAK_EVEN_EPSILON,
        );

        $weightedUnitUsd = $allocatedQty > 0 ? $fobCostUsd / $allocatedQty : null;
        $weightedUnitGbp = $allocatedQty > 0 ? $fobCostGbp / $allocatedQty : null;

        return [
            'conversion_rate' => $this->fobConversion->defaultRate,
            'has_multiple_fob_rates' => $hasMultipleFobRates,
            'tiers' => $walk['tier_presentation'] ?? $this->buildTierPresentation($tiers),
            'allocation' => $allocationLines,
            'allocated_qty' => $allocatedQty,
            'unallocated_qty' => max(0, $netQty - $allocatedQty),
            'current_unit_usd' => $weightedUnitUsd,
            'current_unit_gbp' => $weightedUnitGbp,
            'fob_cost_usd' => $fobCostUsd,
            'fob_cost_gbp' => $fobCostGbp,
            'current_fob_usd' => $this->formatMoneyUsd($fobCostUsd),
            'current_fob_gbp' => $this->formatMoneyGbp($fobCostGbp),
            'profit_amount' => $profitAmount,
            'profit_amount_formatted' => $this->formatGbpAmount($profitAmount),
            'status' => $status['key'],
            'status_label' => $status['label'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>|array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}  $chronologicalNet
     * @return list<array<string, mixed>>
     */
    private function platformStubsFromChronologicalNet(array $chronologicalNet): array
    {
        if (! isset($chronologicalNet['platforms']) || ! is_array($chronologicalNet['platforms'])) {
            return [];
        }

        $platforms = [];
        foreach ($chronologicalNet['platforms'] as $key => $days) {
            if (! is_array($days) || $days === []) {
                continue;
            }
            $platforms[] = [
                'key' => (string) $key,
                'net_qty' => 0,
                'net_amount' => 0.0,
                'fob_chronological_net' => $days,
            ];
        }

        return $platforms;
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
        if ($netQty <= 0) {
            $allocation = [];
            $showBreakdown = false;
            $fobCostUsd = 0.0;
            $fobCostGbp = 0.0;
        }

        $breakdown = [
            'show_breakdown' => $showBreakdown && $tiers !== [] && $allocation !== [],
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

        foreach ($lines as &$line) {
            if ($this->sameAllocationUnit(
                (float) ($line['unit_price_usd'] ?? 0),
                (float) ($line['unit_price_gbp'] ?? 0),
                $unitUsd,
                $unitGbp,
            )) {
                $line['qty'] = (int) ($line['qty'] ?? 0) + $qty;

                return;
            }
        }
        unset($line);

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
    private function sameAllocationUnit(float $unitUsdA, float $unitGbpA, float $unitUsdB, float $unitGbpB): bool
    {
        return abs($unitUsdA - $unitUsdB) < 0.0001
            && abs($unitGbpA - $unitGbpB) < 0.0001;
    }

    private function allocationLine(int $qty, float $unitUsd, float $unitGbp): array
    {
        $conversionRate = $unitUsd > 0 ? $unitGbp / $unitUsd : null;

        return [
            'qty' => $qty,
            'unit_price_usd' => $unitUsd,
            'unit_price_gbp' => $unitGbp,
            'conversion_rate' => $conversionRate,
            'conversion_rate_display' => $conversionRate !== null
                ? number_format($conversionRate, 2, '.', '')
                : null,
            'display_usd' => $this->formatMoneyUsd($unitUsd),
            'display_gbp' => $this->formatMoneyGbp($unitGbp),
        ];
    }

    /**
     * @param  Collection<int, object>  $tiers
     * @return list<array<string, mixed>>
     */
    private function buildTierPresentation(Collection $tiers): array
    {
        $cumulative = 0;
        $presentation = [];
        $displayRate = $this->fobConversion->defaultRate;

        foreach ($tiers->values() as $tier) {
            $stockQty = (int) ($tier->total_qty ?? 0);
            if ($stockQty <= 0) {
                continue;
            }

            $from = $cumulative + 1;
            $cumulative += $stockQty;
            $unitUsd = (float) ($tier->unit_price ?? 0);
            $unitGbp = convertFobUsdToPound($unitUsd, $displayRate);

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
     * Chronological FIFO for multi-rate SKUs: process full sales history to seed the batch pool,
     * but only count cost / net allocation lines from {@see $allocationFromDate} onward.
     *
     * @param  list<array<string, mixed>>  $chronologicalNetByDay
     * @return array{
     *     allocated_qty: int,
     *     fob_cost_usd: float,
     *     fob_cost_gbp: float,
     *     weighted_unit_usd: ?float,
     *     weighted_unit_gbp: ?float,
     *     lines: list<array<string, mixed>>
     * }
     */
    private function allocateChronologicalSku(
        array $chronologicalNetByDay,
        Collection $tiers,
        ?string $allocationFromDate = null,
    ): array {
        if ($chronologicalNetByDay === [] || $tiers->isEmpty()) {
            return [
                'allocated_qty' => 0,
                'fob_cost_usd' => 0.0,
                'fob_cost_gbp' => 0.0,
                'weighted_unit_usd' => null,
                'weighted_unit_gbp' => null,
                'lines' => [],
            ];
        }

        $pool = $this->createTierPool($tiers);
        if ($pool === []) {
            return [
                'allocated_qty' => 0,
                'fob_cost_usd' => 0.0,
                'fob_cost_gbp' => 0.0,
                'weighted_unit_usd' => null,
                'weighted_unit_gbp' => null,
                'lines' => [],
            ];
        }

        $events = [];
        foreach ($chronologicalNetByDay as $day) {
            $date = (string) ($day['date'] ?? '');
            if ($date === '') {
                continue;
            }

            $events[] = [
                'date' => $date,
                'net_qty' => (int) ($day['net_qty'] ?? 0),
            ];
        }

        usort($events, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        $totalUsd = 0.0;
        $totalGbp = 0.0;
        $allocatedQty = 0;
        $lines = [];

        foreach ($events as $event) {
            $this->applyChronologicalNetEvent(
                $pool,
                $event['date'],
                $event['net_qty'],
                $allocationFromDate,
                function (int $take, float $unitUsd, float $unitGbp, bool $countsForPeriod) use (
                    &$totalUsd,
                    &$totalGbp,
                    &$allocatedQty,
                    &$lines,
                ): void {
                    if (! $countsForPeriod) {
                        return;
                    }

                    $lineUsd = $take * $unitUsd;
                    $lineGbp = $take * $unitGbp;
                    $totalUsd += $lineUsd;
                    $totalGbp += $lineGbp;
                    $allocatedQty += $take;
                    $this->addSkuAllocationQty($lines, $take, $unitUsd, $unitGbp);
                },
                function (int $giveBack, float $unitUsd, float $unitGbp, bool $countsForPeriod) use (
                    &$totalUsd,
                    &$totalGbp,
                    &$allocatedQty,
                    &$lines,
                ): void {
                    if (! $countsForPeriod) {
                        return;
                    }

                    $totalUsd -= $giveBack * $unitUsd;
                    $totalGbp -= $giveBack * $unitGbp;
                    $allocatedQty -= $giveBack;
                    $this->subtractSkuAllocationQty($lines, $giveBack);
                },
            );
        }

        $allocatedQty = max(0, $allocatedQty);
        $totalUsd = max(0.0, $totalUsd);
        $totalGbp = max(0.0, $totalGbp);
        $lines = $this->mergeAllocationLinesByUnitPrice($lines);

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
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    private function mergeAllocationLinesByUnitPrice(array $lines): array
    {
        if ($lines === []) {
            return [];
        }

        /** @var array<string, array<string, mixed>> $merged */
        $merged = [];

        foreach ($lines as $line) {
            $qty = (int) ($line['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $unitUsd = (float) ($line['unit_price_usd'] ?? 0);
            $unitGbp = (float) ($line['unit_price_gbp'] ?? 0);
            $key = sprintf('%.4f-%.4f', $unitUsd, $unitGbp);

            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'qty' => 0,
                    'unit_price_usd' => $unitUsd,
                    'unit_price_gbp' => $unitGbp,
                ];
            }

            $merged[$key]['qty'] += $qty;
        }

        uasort(
            $merged,
            fn (array $a, array $b): int => ((float) ($a['unit_price_usd'] ?? 0)) <=> ((float) ($b['unit_price_usd'] ?? 0)),
        );

        $result = [];
        foreach ($merged as $line) {
            $qty = (int) ($line['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $unitUsd = (float) ($line['unit_price_usd'] ?? 0);
            $unitGbp = (float) ($line['unit_price_gbp'] ?? 0);

            $conversionRate = $unitUsd > 0 ? $unitGbp / $unitUsd : null;

            $result[] = [
                'qty' => $qty,
                'unit_price_usd' => $unitUsd,
                'unit_price_gbp' => $unitGbp,
                'conversion_rate' => $conversionRate,
                'conversion_rate_display' => $conversionRate !== null
                    ? number_format($conversionRate, 2, '.', '')
                    : null,
                'line_cost_usd' => $qty * $unitUsd,
                'line_cost_gbp' => $qty * $unitGbp,
                'display_usd' => $this->formatMoneyUsd($unitUsd),
                'display_gbp' => $this->formatMoneyGbp($unitGbp),
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, object>  $tiers
     * @return list<array{unit_usd: float, unit_gbp: float, remaining: int, original: int, po_created_at: Carbon}>
     */
    private function createTierPool(Collection $tiers): array
    {
        $pool = [];

        foreach ($tiers->values() as $tier) {
            $stockQty = (int) ($tier->total_qty ?? 0);
            if ($stockQty <= 0) {
                continue;
            }

            $unitUsd = (float) ($tier->unit_price ?? 0);
            $pool[] = [
                'unit_usd' => $unitUsd,
                'remaining' => $stockQty,
                'original' => $stockQty,
                'po_created_at' => Carbon::parse((string) ($tier->po_created_at ?? '1970-01-01')),
            ];
        }

        return $pool;
    }

    /**
     * @param  list<array{unit_usd: float, remaining: int, original: int, po_created_at: Carbon}>  $pool
     * @param  callable(int, float, float, bool): void  $onSaleTake
     * @param  callable(int, float, float, bool): void  $onRefundGiveBack
     */
    private function applyChronologicalNetEvent(
        array &$pool,
        string $date,
        int $netQty,
        ?string $allocationFromDate,
        callable $onSaleTake,
        callable $onRefundGiveBack,
    ): void {
        if ($netQty === 0) {
            return;
        }

        $countsForPeriod = $allocationFromDate === null || $allocationFromDate === '' || $date >= $allocationFromDate;
        $orderCutoff = Carbon::parse($date)->endOfDay();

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
                $unitGbp = $this->fobConversion->usdToGbp($tier['unit_usd'], $date);
                $onSaleTake($take, $tier['unit_usd'], $unitGbp, $countsForPeriod);
                $tier['remaining'] -= $take;
                $remaining -= $take;
            }
            unset($tier);

            return;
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
            $unitGbp = $this->fobConversion->usdToGbp($tier['unit_usd'], $date);
            $onRefundGiveBack($giveBack, $tier['unit_usd'], $unitGbp, $countsForPeriod);
            $tier['remaining'] += $giveBack;
            $toReturn -= $giveBack;
        }
        unset($tier);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function addSkuAllocationQty(array &$lines, int $qty, float $unitUsd, float $unitGbp): void
    {
        if ($qty <= 0) {
            return;
        }

        foreach ($lines as &$line) {
            if ($this->sameAllocationUnit(
                (float) ($line['unit_price_usd'] ?? 0),
                (float) ($line['unit_price_gbp'] ?? 0),
                $unitUsd,
                $unitGbp,
            )) {
                $newQty = (int) ($line['qty'] ?? 0) + $qty;
                $line['qty'] = $newQty;
                $line['line_cost_usd'] = $newQty * $unitUsd;
                $line['line_cost_gbp'] = $newQty * $unitGbp;

                return;
            }
        }
        unset($line);

        $line = $this->allocationLine($qty, $unitUsd, $unitGbp);
        $line['line_cost_usd'] = $qty * $unitUsd;
        $line['line_cost_gbp'] = $qty * $unitGbp;
        $lines[] = $line;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function subtractSkuAllocationQty(array &$lines, int $qty): void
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
            $lines[$lastIndex]['line_cost_usd'] = $lines[$lastIndex]['qty'] * (float) ($lines[$lastIndex]['unit_price_usd'] ?? 0);
            $lines[$lastIndex]['line_cost_gbp'] = $lines[$lastIndex]['qty'] * (float) ($lines[$lastIndex]['unit_price_gbp'] ?? 0);
            $remaining = 0;
        }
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
    private function allocateFifo(int $netQty, Collection $tiers): array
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
            $unitGbp = convertFobUsdToPound($unitUsd, $this->fobConversion->defaultRate);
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
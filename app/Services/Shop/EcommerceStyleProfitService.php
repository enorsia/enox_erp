<?php

namespace App\Services\Shop;

use App\Models\SellingChartExpense;
use App\Support\Enox;
use App\Support\TrackerTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EcommerceStyleProfitService
{
    private const LIFETIME_MIN_DATE_CACHE_KEY = 'style_profit:daily_sales_min_date';

    private const FOB_CONVERSION_RATE_CACHE_KEY = 'style_profit:fob_conversion_rate';

    private const FOB_CONVERSION_RATES_BY_YEAR_CACHE_KEY = 'style_profit:fob_conversion_rates_by_year';

    /** Bumped when selling-chart expense rows change so profit-sort caches miss. */
    private const EXPENSE_CACHE_EPOCH_KEY = 'style_profit:expense_cache_epoch';

    private const LIFETIME_ROLLUP_TOTAL_CACHE_KEY = 'style_profit:lifetime_rollup_total';

    private const PROFIT_RANK_CACHE_PREFIX = 'style_profit:profit_rank:';

    private const ROLLUP_TOTAL_CACHE_MINUTES = 10;

    private const PROFIT_RANK_CACHE_MINUTES = 10;

    private const PROFIT_RANK_LIFETIME_CACHE_MINUTES = 30;

    /** @var int SKUs processed per batch when building the P/L rank (limits peak memory). */
    private const PROFIT_RANK_BUILD_CHUNK_SIZE = 600;

    /** @var array{from: string, to: string}|null */
    private ?array $lifetimeDateRangeMemo = null;

    private ?StyleProfitFobConversion $fobConversionContextMemo = null;

    private const EXPORT_CHUNK_SIZE = 400;

    public const SORT_PROFIT_AMOUNT = 'profit_amount';

    /** @var array<string, string> */
    public const SORT_COLUMNS = [
        'sold_qty' => 'sold_qty',
        'sold_amount' => 'sold_amount',
        'refund_qty' => 'refund_qty',
        'refund_amount' => 'refund_amount',
        'net_qty' => 'net_qty',
        'net_amount' => 'net_amount',
    ];

    /**
     * Channels on daily_sales_summary used for Style Profit platform breakdown.
     *
     * @return list<array{key: string, label: string, qty_column: string, sale_column: string}>
     */
    private function salesPlatformDefinitions(): array
    {
        return [
            ['key' => 'enorsia', 'label' => 'Enorsia', 'qty_column' => 'enorsia_total_qty', 'sale_column' => 'enorsia_total_sale'],
            ['key' => 'debenhams', 'label' => 'Debenhams', 'qty_column' => 'debenhams_total_qty', 'sale_column' => 'debenhams_total_sale'],
            ['key' => 'amazon_uk', 'label' => 'Amazon UK', 'qty_column' => 'amazon_uk_total_qty', 'sale_column' => 'amazon_uk_total_sale'],
            ['key' => 'amazon_eu', 'label' => 'Amazon EU', 'qty_column' => 'amazon_eu_total_qty', 'sale_column' => 'amazon_eu_total_sale'],
            ['key' => 'spartoo_uk', 'label' => 'Spartoo UK', 'qty_column' => 'spartoo_uk_total_qty', 'sale_column' => 'spartoo_uk_total_sale'],
            ['key' => 'spartoo_fr', 'label' => 'Spartoo FR', 'qty_column' => 'spartoo_fr_total_qty', 'sale_column' => 'spartoo_fr_total_sale'],
            ['key' => 'temu', 'label' => 'Temu', 'qty_column' => 'temu_total_qty', 'sale_column' => 'temu_total_sale'],
        ];
    }

    /**
     * @return array{from: string, to: string}
     */
    public function lifetimeDateRange(): array
    {
        if ($this->lifetimeDateRangeMemo !== null) {
            return $this->lifetimeDateRangeMemo;
        }

        $today = TrackerTime::localNow()->toDateString();
        $minDate = Cache::remember(
            self::LIFETIME_MIN_DATE_CACHE_KEY,
            now()->addDay(),
            fn(): ?string => Enox::table('daily_sales_summary')->min('order_date'),
        );

        return $this->lifetimeDateRangeMemo = [
            'from' => $minDate ? (string) $minDate : $today,
            'to' => $today,
        ];
    }

    public function paginate(
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        int $perPage,
        int $page,
        string $path,
        array $query,
    ): LengthAwarePaginator {
        if ($sortKey === self::SORT_PROFIT_AMOUNT) {
            return $this->paginateSortedByProfitAmount(
                $fromDate,
                $toDate,
                $search,
                $sortDir,
                $perPage,
                $page,
                $path,
                $query,
            );
        }

        $rollup = $this->rollupSubquery($fromDate, $toDate, $search);
        $total = $this->rollupTotalCount($fromDate, $toDate, $search, $rollup);

        $listQuery = $this->listQueryFromRollup($rollup);
        $this->applySort($listQuery, $sortKey, $sortDir);

        $pageRows = $listQuery
            ->forPage($page, $perPage)
            ->get();

        $skus = $pageRows
            ->pluck('product_code')
            ->map(fn($code): string => (string) $code)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $rows = $this->buildRowsForSkus($pageRows, $skus, $fromDate, $toDate);

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    private function rollupSubquery(string $fromDate, string $toDate, string $search): Builder
    {
        $qtySql = ShopDailySalesMetrics::TOTAL_QTY_SQL;
        $saleSql = ShopDailySalesMetrics::TOTAL_SALE_SQL;

        $query = Enox::table('daily_sales_summary as dss')
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->selectRaw('dss.product_code as product_code')
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) as sold_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) as sold_amount")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) as refund_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) as refund_amount");

        $query->groupBy('dss.product_code')
            ->havingRaw(
                "(SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) > 0
                OR SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) > 0
                OR SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) > 0
                OR SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) > 0)",
            );

        if ($search !== '') {
            $like = '%' . $this->escapeLike(mb_strtolower($search)) . '%';
            $query->where(function ($outer) use ($like): void {
                $outer->whereRaw('LOWER(dss.product_code) LIKE ?', [$like])
                    ->orWhereExists(function ($sub) use ($like): void {
                        $sub->from('ecommerce_products as ep_s')
                            ->join('lookup_names as po_s', 'po_s.id', '=', 'ep_s.style_design_id')
                            ->whereColumn('ep_s.sku', 'dss.product_code')
                            ->whereRaw('LOWER(po_s.name) LIKE ?', [$like]);
                    });
            });
        }

        return $query;
    }

    private function listQueryFromRollup(Builder $rollup): Builder
    {
        $query = Enox::query()
            ->fromSub($rollup, 'profit')
            ->leftJoin('ecommerce_products as ep', 'ep.sku', '=', 'profit.product_code')
            ->leftJoin('lookup_names as po_style', 'po_style.id', '=', 'ep.style_design_id')
            ->selectRaw('profit.product_code as product_code')
            ->selectRaw('profit.sold_qty as sold_qty')
            ->selectRaw('profit.sold_amount as sold_amount')
            ->selectRaw('profit.refund_qty as refund_qty')
            ->selectRaw('profit.refund_amount as refund_amount')
            ->selectRaw('(profit.sold_qty - profit.refund_qty) as net_qty')
            ->selectRaw('(profit.sold_amount - profit.refund_amount) as net_amount')
            ->selectRaw('COALESCE(po_style.name, profit.product_code) as po_style_number');

        return $query;
    }

    /**
     * Platform channel totals for a page of SKUs (kept out of the lifetime rollup for speed).
     *
     * @param  list<string>  $skus
     * @return Collection<string, object>
     */
    private function platformTotalsBySkus(string $fromDate, string $toDate, array $skus): Collection
    {
        if ($skus === []) {
            return collect();
        }

        $query = Enox::table('daily_sales_summary as dss')
            ->whereIn('dss.product_code', $skus)
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->groupBy('dss.product_code')
            ->selectRaw('dss.product_code as product_code');

        $this->appendPlatformMetricAggregates($query, 'dss');

        return $query->get()->keyBy(fn (object $row): string => (string) ($row->product_code ?? ''));
    }

    private function appendPlatformMetricAggregates(Builder $query, string $tableAlias): void
    {
        $this->appendPlatformQtyAggregates($query, $tableAlias);

        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $saleColumn = $platform['sale_column'];
            $query->selectRaw("SUM(CASE WHEN {$tableAlias}.type = 1 THEN COALESCE({$tableAlias}.{$saleColumn}, 0) ELSE 0 END) as sold_{$key}_amount");
            $query->selectRaw("SUM(CASE WHEN {$tableAlias}.type = 2 THEN COALESCE({$tableAlias}.{$saleColumn}, 0) ELSE 0 END) as refund_{$key}_amount");
        }
    }

    private function appendPlatformQtyAggregates(Builder $query, string $tableAlias): void
    {
        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $qtyColumn = $platform['qty_column'];
            $query->selectRaw("SUM(CASE WHEN {$tableAlias}.type = 1 THEN COALESCE({$tableAlias}.{$qtyColumn}, 0) ELSE 0 END) as sold_{$key}_qty");
            $query->selectRaw("SUM(CASE WHEN {$tableAlias}.type = 2 THEN COALESCE({$tableAlias}.{$qtyColumn}, 0) ELSE 0 END) as refund_{$key}_qty");
        }
    }

    private function mergePlatformTotalsIntoRow(object $row, ?object $platformTotals): object
    {
        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $row->{"sold_{$key}_qty"} = (int) ($platformTotals->{"sold_{$key}_qty"} ?? 0);
            $row->{"refund_{$key}_qty"} = (int) ($platformTotals->{"refund_{$key}_qty"} ?? 0);
            $row->{"sold_{$key}_amount"} = (float) ($platformTotals->{"sold_{$key}_amount"} ?? 0);
            $row->{"refund_{$key}_amount"} = (float) ($platformTotals->{"refund_{$key}_amount"} ?? 0);
        }

        return $row;
    }

    /**
     * @param  list<string>  $skus
     * @return list<array<string, mixed>>
     */
    private function buildRowsForSkus(Collection $pageRows, array $skus, string $fromDate, string $toDate): array
    {
        if ($skus === []) {
            return [];
        }

        $fobConversion = $this->fobConversionContext();
        $fobBySku = $this->skuWiseFobPrices($skus);
        $dateWiseSkus = $this->skusNeedingDateWiseNet($skus, $fobBySku);
        $platformTotalsBySku = $this->platformTotalsBySkus($fromDate, $toDate, $skus);
        $productMeta = $this->productMetaBySkus($skus);
        $lifetimeRange = $this->lifetimeDateRange();
        $fobChronologicalBySku = $dateWiseSkus !== []
            ? $this->dateWiseFobChronologicalBySkus($lifetimeRange['from'], $toDate, $dateWiseSkus)
            : [];

        $emptyDateWise = ['product' => [], 'platforms' => []];

        $rows = $pageRows
            ->map(function (object $row) use ($productMeta, $emptyDateWise, $platformTotalsBySku, $fobChronologicalBySku, $fromDate): array {
                $sku = (string) ($row->product_code ?? '');
                $this->mergePlatformTotalsIntoRow($row, $platformTotalsBySku->get($sku));

                return $this->mapRow(
                    $row,
                    $productMeta,
                    $emptyDateWise,
                    $fromDate,
                    $fobChronologicalBySku[$sku] ?? null,
                );
            })
            ->all();

        return $this->enrichRowsWithFob($rows, $fobBySku, $fobConversion);
    }

    /**
     * @param  list<string>  $skus
     * @return Collection<string, object>
     */
    private function productMetaBySkus(array $skus): Collection
    {
        if ($skus === []) {
            return collect();
        }

        return Enox::table('ecommerce_products as ep')
            ->whereIn('ep.sku', $skus)
            ->selectRaw('ep.sku as sku')
            ->selectRaw('ep.product_name as product_name')
            ->selectRaw('ep.slug as slug')
            ->selectRaw('ep.featured_image as featured_image')
            ->get()
            ->keyBy(fn(object $row): string => (string) $row->sku);
    }

    /**
     * Daily net qty for FIFO FOB (same platform net_qty as {@see dateWiseNetBySkus()}, less SQL work).
     *
     * @param  list<string>  $skus
     * @return array<string, array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}>
     */
    private function dateWiseFobChronologicalBySkus(string $fromDate, string $toDate, array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $qtySql = ShopDailySalesMetrics::TOTAL_QTY_SQL;
        $saleSql = ShopDailySalesMetrics::TOTAL_SALE_SQL;

        $query = Enox::table('daily_sales_summary as dss')
            ->whereIn('dss.product_code', $skus)
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->groupBy('dss.product_code', 'dss.order_date')
            ->selectRaw('dss.product_code as product_code')
            ->selectRaw('dss.order_date as order_date')
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) as sold_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) as refund_qty");

        $this->appendPlatformQtyAggregates($query, 'dss');

        $query->havingRaw(
            "(SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) > 0)",
        );

        /** @var array<string, array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}> $bySku */
        $bySku = [];

        foreach ($query->get() as $dayRow) {
            $sku = (string) $dayRow->product_code;
            if (! isset($bySku[$sku])) {
                $bySku[$sku] = ['product' => [], 'platforms' => []];
            }

            $soldQty = (int) ($dayRow->sold_qty ?? 0);
            $refundQty = (int) ($dayRow->refund_qty ?? 0);
            $bySku[$sku]['product'][] = [
                'date' => $this->formatOrderDate($dayRow->order_date ?? null),
                'net_qty' => $soldQty - $refundQty,
            ];

            foreach ($this->salesPlatformDefinitions() as $platform) {
                $key = $platform['key'];
                $pSoldQty = (int) ($dayRow->{"sold_{$key}_qty"} ?? 0);
                $pRefundQty = (int) ($dayRow->{"refund_{$key}_qty"} ?? 0);

                if ($pSoldQty === 0 && $pRefundQty === 0) {
                    continue;
                }

                if (! isset($bySku[$sku]['platforms'][$key])) {
                    $bySku[$sku]['platforms'][$key] = [];
                }

                $bySku[$sku]['platforms'][$key][] = [
                    'date' => $this->formatOrderDate($dayRow->order_date ?? null),
                    'net_qty' => $pSoldQty - $pRefundQty,
                ];
            }
        }

        return $bySku;
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}>
     */
    private function dateWiseNetBySkus(string $fromDate, string $toDate, array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $qtySql = ShopDailySalesMetrics::TOTAL_QTY_SQL;
        $saleSql = ShopDailySalesMetrics::TOTAL_SALE_SQL;

        $query = Enox::table('daily_sales_summary as dss')
            ->whereIn('dss.product_code', $skus)
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->groupBy('dss.product_code', 'dss.order_date')
            ->selectRaw('dss.product_code as product_code')
            ->selectRaw('dss.order_date as order_date')
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) as sold_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) as sold_amount")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) as refund_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) as refund_amount");

        $this->appendPlatformMetricAggregates($query, 'dss');

        $query->havingRaw(
            "(SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) > 0
            OR SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) > 0)",
        );

        /** @var array<string, array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}> $bySku */
        $bySku = [];

        foreach ($query->get() as $dayRow) {
            $sku = (string) $dayRow->product_code;
            if (! isset($bySku[$sku])) {
                $bySku[$sku] = ['product' => [], 'platforms' => []];
            }

            $bySku[$sku]['product'][] = $this->mapDateWiseNetMetrics($dayRow);

            foreach ($this->salesPlatformDefinitions() as $platform) {
                $key = $platform['key'];
                $pSoldQty = (int) ($dayRow->{"sold_{$key}_qty"} ?? 0);
                $pRefundQty = (int) ($dayRow->{"refund_{$key}_qty"} ?? 0);
                $pSoldAmount = (float) ($dayRow->{"sold_{$key}_amount"} ?? 0);
                $pRefundAmount = (float) ($dayRow->{"refund_{$key}_amount"} ?? 0);

                if ($pSoldQty === 0 && $pRefundQty === 0 && $pSoldAmount == 0.0 && $pRefundAmount == 0.0) {
                    continue;
                }

                if (! isset($bySku[$sku]['platforms'][$key])) {
                    $bySku[$sku]['platforms'][$key] = [];
                }

                $bySku[$sku]['platforms'][$key][] = array_merge(
                    ['date' => $this->formatOrderDate($dayRow->order_date ?? null)],
                    $this->netMetricsFromParts($pSoldQty, $pSoldAmount, $pRefundQty, $pRefundAmount),
                );
            }
        }

        return $bySku;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapDateWiseNetMetrics(object $dayRow): array
    {
        $soldQty = (int) ($dayRow->sold_qty ?? 0);
        $refundQty = (int) ($dayRow->refund_qty ?? 0);
        $soldAmount = (float) ($dayRow->sold_amount ?? 0);
        $refundAmount = (float) ($dayRow->refund_amount ?? 0);

        return array_merge(
            ['date' => $this->formatOrderDate($dayRow->order_date ?? null)],
            $this->netMetricsFromParts($soldQty, $soldAmount, $refundQty, $refundAmount),
        );
    }

    /**
     * @return array{sold_qty: int, sold_amount: float, refund_qty: int, refund_amount: float, net_qty: int, net_amount: float}
     */
    private function netMetricsFromParts(int $soldQty, float $soldAmount, int $refundQty, float $refundAmount): array
    {
        return [
            'sold_qty' => $soldQty,
            'sold_amount' => $soldAmount,
            'refund_qty' => $refundQty,
            'refund_amount' => $refundAmount,
            'net_qty' => $soldQty - $refundQty,
            'net_amount' => $soldAmount - $refundAmount,
        ];
    }

    private function formatOrderDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    /**
     * @param  array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}  $dateWiseNet
     */
    /**
     * @param  array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}|null  $fobChronologicalNet
     */
    private function mapRow(object $row, Collection $productMeta, array $dateWiseNet, string $fromDate, ?array $fobChronologicalNet): array
    {
        $sku = (string) ($row->product_code ?? '');
        $meta = $productMeta->get($sku);
        $soldQty = (int) ($row->sold_qty ?? 0);
        $refundQty = (int) ($row->refund_qty ?? 0);
        $soldAmount = (float) ($row->sold_amount ?? 0);
        $refundAmount = (float) ($row->refund_amount ?? 0);

        $platforms = [];
        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $pSoldQty = (int) ($row->{"sold_{$key}_qty"} ?? 0);
            $pRefundQty = (int) ($row->{"refund_{$key}_qty"} ?? 0);
            $pSoldAmount = (float) ($row->{"sold_{$key}_amount"} ?? 0);
            $pRefundAmount = (float) ($row->{"refund_{$key}_amount"} ?? 0);

            if ($pSoldQty === 0 && $pRefundQty === 0 && $pSoldAmount == 0.0 && $pRefundAmount == 0.0) {
                continue;
            }

            $platforms[] = [
                'key' => $key,
                'label' => $platform['label'],
                'sold_qty' => $pSoldQty,
                'sold_amount' => $pSoldAmount,
                'refund_qty' => $pRefundQty,
                'refund_amount' => $pRefundAmount,
                'net_qty' => $pSoldQty - $pRefundQty,
                'net_amount' => $pSoldAmount - $pRefundAmount,
                'date_wise_net' => $dateWiseNet['platforms'][$key] ?? [],
                'fob_chronological_net' => $fobChronologicalNet['platforms'][$key] ?? ($dateWiseNet['platforms'][$key] ?? []),
            ];
        }

        $fobPoolPlatforms = $this->buildFobPoolPlatforms($fobChronologicalNet, $row, $platforms);

        $slug = $meta?->slug ?? null;
        $featuredImage = $meta?->featured_image ?? null;

        return [
            'po_style_number' => (string) ($row->po_style_number ?? $sku),
            'ecom_sku' => $sku,
            'sold_qty' => $soldQty,
            'sold_amount' => $soldAmount,
            'refund_qty' => $refundQty,
            'refund_amount' => $refundAmount,
            'net_qty' => (int) ($row->net_qty ?? ($soldQty - $refundQty)),
            'net_amount' => (float) ($row->net_amount ?? ($soldAmount - $refundAmount)),
            'product_name' => (string) ($meta?->product_name ?? ''),
            'product_url' => enorsiaStyleUrl(is_string($slug) ? $slug : null),
            'image_url' => cloudflareImage(is_string($featuredImage) ? $featuredImage : null, 160),
            'image_url_full' => cloudflareImage(is_string($featuredImage) ? $featuredImage : null),
            'fob_chronological_product_net' => $fobChronologicalNet['product'] ?? [],
            'fob_allocation_from_date' => $fromDate,
            'fob_pool_platforms' => $fobPoolPlatforms,
            'platforms' => $platforms,
        ];
    }

    /**
     * FIFO pool walk inputs: every channel with FOB history, plus period net qty/amount when sold in range.
     *
     * @param  array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}|null  $fobChronologicalNet
     * @param  list<array<string, mixed>>  $periodPlatforms
     * @return list<array<string, mixed>>
     */
    private function buildFobPoolPlatforms(?array $fobChronologicalNet, ?object $metricsSource, array $periodPlatforms = []): array
    {
        if ($fobChronologicalNet === null || ! is_array($fobChronologicalNet['platforms'] ?? null)) {
            return [];
        }

        $periodByKey = [];
        foreach ($periodPlatforms as $platformRow) {
            $key = (string) ($platformRow['key'] ?? '');
            if ($key !== '') {
                $periodByKey[$key] = $platformRow;
            }
        }

        $fobPoolPlatforms = [];
        foreach ($this->salesPlatformDefinitions() as $platformDef) {
            $key = $platformDef['key'];
            $history = $fobChronologicalNet['platforms'][$key] ?? [];
            if ($history === []) {
                continue;
            }

            if (isset($periodByKey[$key])) {
                $existing = $periodByKey[$key];
                $fobPoolPlatforms[] = array_merge($existing, [
                    'fob_chronological_net' => $history,
                ]);

                continue;
            }

            $pSoldQty = (int) ($metricsSource?->{"sold_{$key}_qty"} ?? 0);
            $pRefundQty = (int) ($metricsSource?->{"refund_{$key}_qty"} ?? 0);
            $pSoldAmount = (float) ($metricsSource?->{"sold_{$key}_amount"} ?? 0);
            $pRefundAmount = (float) ($metricsSource?->{"refund_{$key}_amount"} ?? 0);

            $fobPoolPlatforms[] = [
                'key' => $key,
                'label' => $platformDef['label'],
                'sold_qty' => $pSoldQty,
                'sold_amount' => $pSoldAmount,
                'refund_qty' => $pRefundQty,
                'refund_amount' => $pRefundAmount,
                'net_qty' => $pSoldQty - $pRefundQty,
                'net_amount' => $pSoldAmount - $pRefundAmount,
                'date_wise_net' => [],
                'fob_chronological_net' => $history,
            ];
        }

        return $fobPoolPlatforms;
    }

    /**
     * Period platform qty totals derived from lifetime daily net (avoids extra rollup per rank chunk).
     *
     * @param  array{product: list<array<string, mixed>>, platforms: array<string, list<array<string, mixed>>>}  $chronologicalNet
     */
    private function periodNetFromDaily(array $chronologicalNet, string $fromDate): object
    {
        $metrics = new \stdClass();

        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $periodNetQty = 0;

            foreach ($chronologicalNet['platforms'][$key] ?? [] as $day) {
                $date = (string) ($day['date'] ?? '');
                if ($date === '' || $date < $fromDate) {
                    continue;
                }

                $periodNetQty += (int) ($day['net_qty'] ?? 0);
            }

            if ($periodNetQty >= 0) {
                $metrics->{"sold_{$key}_qty"} = $periodNetQty;
                $metrics->{"refund_{$key}_qty"} = 0;
            } else {
                $metrics->{"sold_{$key}_qty"} = 0;
                $metrics->{"refund_{$key}_qty"} = abs($periodNetQty);
            }

            $metrics->{"sold_{$key}_amount"} = 0.0;
            $metrics->{"refund_{$key}_amount"} = 0.0;
        }

        return $metrics;
    }

    private function paginateSortedByProfitAmount(
        string $fromDate,
        string $toDate,
        string $search,
        string $sortDir,
        int $perPage,
        int $page,
        string $path,
        array $query,
    ): LengthAwarePaginator {
        $rollup = $this->rollupSubquery($fromDate, $toDate, $search);

        $orderedSkus = $this->cachedProfitRankedSkus($fromDate, $toDate, $search, $sortDir);
        $total = count($orderedSkus);
        $offset = max(0, ($page - 1) * $perPage);
        $pageSkus = array_values(array_filter(array_slice($orderedSkus, $offset, $perPage)));

        if ($pageSkus === []) {
            return new LengthAwarePaginator(
                [],
                $total,
                $perPage,
                $page,
                ['path' => $path, 'query' => $query],
            );
        }

        $pageRollup = (clone $rollup)->whereIn('dss.product_code', $pageSkus);
        $pageRows = $this->listQueryFromRollup($pageRollup)
            ->get()
            ->keyBy(fn (object $row): string => (string) ($row->product_code ?? ''));

        $orderedPageRows = collect();
        foreach ($pageSkus as $sku) {
            $rowObject = $pageRows->get($sku);
            if ($rowObject !== null) {
                $orderedPageRows->push($rowObject);
            }
        }

        $rows = $this->buildRowsForSkus($orderedPageRows, $pageSkus, $fromDate, $toDate);

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    private function rollupTotalCount(
        string $fromDate,
        string $toDate,
        string $search,
        Builder $rollup,
    ): int {
        if ($this->isLifetimeUnfilteredRange($fromDate, $toDate, $search)) {
            return (int) Cache::remember(
                self::LIFETIME_ROLLUP_TOTAL_CACHE_KEY.'/'.$toDate,
                now()->addMinutes(self::ROLLUP_TOTAL_CACHE_MINUTES),
                fn (): int => Enox::query()->fromSub((clone $rollup), 'profit_rollup')->count(),
            );
        }

        return Enox::query()->fromSub((clone $rollup), 'profit_rollup')->count();
    }

    /**
     * @return list<string>
     */
    private function cachedProfitRankedSkus(
        string $fromDate,
        string $toDate,
        string $search,
        string $sortDir,
    ): array {
        $direction = $sortDir === 'asc' ? 'asc' : 'desc';
        $cacheKey = self::PROFIT_RANK_CACHE_PREFIX.'v5:'.self::expenseCacheEpoch().':'.implode(':', [
            $fromDate,
            $toDate,
            hash('xxh128', $search),
            $direction,
        ]);

        $cacheMinutes = $this->isLifetimeUnfilteredRange($fromDate, $toDate, $search)
            ? self::PROFIT_RANK_LIFETIME_CACHE_MINUTES
            : self::PROFIT_RANK_CACHE_MINUTES;

        /** @var list<string> */
        return Cache::remember(
            $cacheKey,
            now()->addMinutes($cacheMinutes),
            fn (): array => $this->buildProfitRankedSkus($fromDate, $toDate, $search, $direction),
        );
    }

    private function isLifetimeUnfilteredRange(string $fromDate, string $toDate, string $search): bool
    {
        $lifetime = $this->lifetimeDateRange();

        return $search === ''
            && $fromDate === $lifetime['from']
            && $toDate === $lifetime['to'];
    }

    /**
     * @return list<string>
     */
    private function buildProfitRankedSkus(
        string $fromDate,
        string $toDate,
        string $search,
        string $sortDir,
    ): array {
        $rollup = $this->rollupSubquery($fromDate, $toDate, $search);

        $metrics = Enox::query()
            ->fromSub($rollup, 'profit')
            ->orderBy('profit.product_code')
            ->get()
            ->keyBy(fn (object $row): string => (string) ($row->product_code ?? ''));

        if ($metrics->isEmpty()) {
            return [];
        }

        $fobConversion = $this->fobConversionContext();
        $calculator = new StyleProfitFobCalculator($fobConversion);

        /** @var list<array{ecom_sku: string, profit_amount: float}> $sortRows */
        $sortRows = [];

        foreach ($metrics->chunk(self::PROFIT_RANK_BUILD_CHUNK_SIZE) as $chunk) {
            /** @var list<string> $skuChunk */
            $skuChunk = $chunk->keys()->map(fn (string $code): string => $code)->values()->all();

            $fobBySku = $this->skuWiseFobPrices($skuChunk);
            $fobSkus = $this->skusNeedingDateWiseNet($skuChunk, $fobBySku);
            $fobChronologicalBySku = $fobSkus !== []
                ? $this->dateWiseFobChronologicalBySkus($this->lifetimeDateRange()['from'], $toDate, $fobSkus)
                : [];

            foreach ($skuChunk as $sku) {
                $row = $chunk->get($sku);
                if ($row === null) {
                    continue;
                }

                $soldQty = (int) ($row->sold_qty ?? 0);
                $refundQty = (int) ($row->refund_qty ?? 0);
                $soldAmount = (float) ($row->sold_amount ?? 0);
                $refundAmount = (float) ($row->refund_amount ?? 0);
                $netQty = $soldQty - $refundQty;
                $netAmount = $soldAmount - $refundAmount;

                /** @var Collection<int, object> $tiers */
                $tiers = $fobBySku->get($sku, collect());
                $chronologicalNet = $fobChronologicalBySku[$sku] ?? null;
                $periodMetrics = is_array($chronologicalNet)
                    ? $this->periodNetFromDaily($chronologicalNet, $fromDate)
                    : null;
                $fobPoolPlatforms = $this->buildFobPoolPlatforms(
                    is_array($chronologicalNet) ? $chronologicalNet : null,
                    $periodMetrics,
                );

                $sortRows[] = [
                    'ecom_sku' => $sku,
                    'profit_amount' => $calculator->profitAmountGbp(
                        $netQty,
                        $netAmount,
                        $tiers,
                        is_array($chronologicalNet) ? $chronologicalNet : [],
                        $fromDate,
                        $fobPoolPlatforms,
                    ),
                ];
            }

            unset($fobBySku, $fobChronologicalBySku);
        }

        unset($metrics, $calculator);

        $descending = $sortDir !== 'asc';
        usort($sortRows, function (array $a, array $b) use ($descending): int {
            $profitCompare = ($a['profit_amount'] ?? 0.0) <=> ($b['profit_amount'] ?? 0.0);
            if ($profitCompare === 0) {
                return strcmp((string) ($a['ecom_sku'] ?? ''), (string) ($b['ecom_sku'] ?? ''));
            }

            return $descending ? -$profitCompare : $profitCompare;
        });

        return array_values(array_map(
            fn (array $row): string => (string) ($row['ecom_sku'] ?? ''),
            $sortRows,
        ));
    }

    private function applySort(Builder $query, string $sortKey, string $sortDir): void
    {
        $column = self::SORT_COLUMNS[$sortKey] ?? self::SORT_COLUMNS['net_amount'];
        $direction = $sortDir === 'asc' ? 'asc' : 'desc';
        $query->orderBy($column, $direction);
        $query->orderBy('product_code', 'asc');
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichRowsWithSkuFobOnly(array $rows, Collection $fobBySku, ?StyleProfitFobConversion $fobConversion = null): array
    {
        $conversion = $fobConversion ?? $this->fobConversionContext();

        return (new StyleProfitFobCalculator($conversion))->enrichRowsSkuFobOnly($rows, $fobBySku);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichRowsWithFob(array $rows, Collection $fobBySku, ?StyleProfitFobConversion $fobConversion = null): array
    {
        $conversion = $fobConversion ?? $this->fobConversionContext();

        return (new StyleProfitFobCalculator($conversion))->enrichRows($rows, $fobBySku);
    }

    /**
     * @param  list<string>  $skus
     * @return list<string>
     */
    private function skusNeedingDateWiseNet(array $skus, Collection $fobBySku): array
    {
        if ($skus === []) {
            return [];
        }

        return array_values(array_filter($skus, function (string $sku) use ($fobBySku): bool {
            /** @var Collection<int, object> $tiers */
            $tiers = $fobBySku->get($sku, collect());

            foreach ($tiers as $tier) {
                if ((int) ($tier->total_qty ?? 0) > 0) {
                    return true;
                }
            }

            return false;
        }));
    }

    public function fobConversionRate(): float
    {
        $rates = $this->fobConversionRatesByYear();
        if ($rates === []) {
            return 0.0;
        }

        krsort($rates);

        return (float) reset($rates);
    }

    /**
     * Active selling-chart expense conversion rates keyed by calendar year (YYYY).
     *
     * @return array<string, float>
     */
    public function fobConversionRatesByYear(): array
    {
        /** @var array<string, float> */
        return Cache::remember(
            self::FOB_CONVERSION_RATES_BY_YEAR_CACHE_KEY,
            now()->addMinutes(30),
            function (): array {
                $map = [];
                foreach (SellingChartExpense::activeOrdered() as $expense) {
                    $year = (string) ($expense->year ?? '');
                    if (strlen($year) >= 4) {
                        $map[substr($year, 0, 4)] = (float) ($expense->conversion_rate ?? 0);
                    }
                }

                return $map;
            },
        );
    }

    public static function expenseCacheEpoch(): int
    {
        return (int) Cache::get(self::EXPENSE_CACHE_EPOCH_KEY, 0);
    }

    /**
     * Call after selling-chart expense create/update so Style Performance FOB uses fresh rates.
     */
    public static function flushCachesAfterExpenseChange(): void
    {
        Cache::forget(self::FOB_CONVERSION_RATES_BY_YEAR_CACHE_KEY);
        Cache::forget(self::FOB_CONVERSION_RATE_CACHE_KEY);

        $epoch = self::expenseCacheEpoch();
        Cache::forever(self::EXPENSE_CACHE_EPOCH_KEY, $epoch + 1);
    }

    public function fobConversionContext(): StyleProfitFobConversion
    {
        if ($this->fobConversionContextMemo !== null) {
            return $this->fobConversionContextMemo;
        }

        return $this->fobConversionContextMemo = new StyleProfitFobConversion(
            $this->fobConversionRate(),
            $this->fobConversionRatesByYear(),
        );
    }

    /**
     * Stream export rows in chunks (current filters + sort).
     *
     * @param  callable(list<array<string, mixed>>): void  $onChunk
     */
    public function exportRowsInChunks(
        string $fromDate,
        string $toDate,
        string $search,
        string $sortKey,
        string $sortDir,
        callable $onChunk,
    ): void {
        $rollup = $this->rollupSubquery($fromDate, $toDate, $search);

        if ($sortKey === self::SORT_PROFIT_AMOUNT) {
            $orderedSkus = $this->cachedProfitRankedSkus($fromDate, $toDate, $search, $sortDir);
            foreach (array_chunk($orderedSkus, self::EXPORT_CHUNK_SIZE) as $skuChunk) {
                $onChunk($this->rowsForOrderedSkuChunk($rollup, $skuChunk, $fromDate, $toDate));
            }

            return;
        }

        $listQuery = $this->listQueryFromRollup($rollup);
        $this->applySort($listQuery, $sortKey, $sortDir);

        $page = 1;
        do {
            $pageRows = $listQuery->forPage($page, self::EXPORT_CHUNK_SIZE)->get();
            if ($pageRows->isEmpty()) {
                break;
            }

            $skus = $pageRows
                ->pluck('product_code')
                ->map(fn ($code): string => (string) $code)
                ->filter()
                ->values()
                ->all();

            $onChunk($this->buildRowsForSkus($pageRows, $skus, $fromDate, $toDate));
            $page++;
        } while ($pageRows->count() === self::EXPORT_CHUNK_SIZE);
    }

    /**
     * @param  list<string>  $skuChunk
     * @return list<array<string, mixed>>
     */
    private function rowsForOrderedSkuChunk(
        Builder $rollup,
        array $skuChunk,
        string $fromDate,
        string $toDate,
    ): array {
        if ($skuChunk === []) {
            return [];
        }

        $pageRollup = (clone $rollup)->whereIn('dss.product_code', $skuChunk);
        $pageRows = $this->listQueryFromRollup($pageRollup)
            ->get()
            ->keyBy(fn (object $row): string => (string) ($row->product_code ?? ''));

        $orderedPageRows = collect();
        foreach ($skuChunk as $sku) {
            $rowObject = $pageRows->get($sku);
            if ($rowObject !== null) {
                $orderedPageRows->push($rowObject);
            }
        }

        return $this->buildRowsForSkus($orderedPageRows, $skuChunk, $fromDate, $toDate);
    }

    public function skuWiseFobPrices($skus = [])
    {
        $poPrices = Enox::table('po_histories as ph')
            ->select(
                'ph.style_design_id',
                'ph.po_id',
                'ph.color_id',
                'ph.product_size_id',
                'ph.unit_price'
            )
            ->groupBy(
                'ph.style_design_id',
                'ph.po_id',
                'ph.color_id',
                'ph.product_size_id',
                'ph.unit_price'
            );

        $productionStocks = Enox::table('po_production_stocks as pps')
            ->join('product_orders as po', 'po.id', '=', 'pps.po_id')
            ->select(
                'pps.style_design_id',
                'pps.po_id',
                'pps.color_id',
                'pps.product_size_id',
                DB::raw('SUM(pps.size_stock) as total_qty'),
                'po.created_at as po_created_at'
            )
            ->groupBy(
                'pps.style_design_id',
                'pps.po_id',
                'pps.color_id',
                'pps.product_size_id',
                'po.created_at'
            );

        if ($skus !== []) {
            /** @var list<int|string> $styleIds */
            $styleIds = Enox::table('ecommerce_products')
                ->whereIn('sku', $skus)
                ->pluck('style_design_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($styleIds === []) {
                return collect();
            }

            $poPrices->whereIn('ph.style_design_id', $styleIds);
            $productionStocks->whereIn('pps.style_design_id', $styleIds);
        }

        $fobPrices = Enox::query()
            ->fromSub($poPrices, 'ph')
            ->joinSub($productionStocks, 'pps', function ($join) {
                $join->on('pps.style_design_id', '=', 'ph.style_design_id')
                    ->on('pps.po_id', '=', 'ph.po_id')
                    ->on('pps.color_id', '=', 'ph.color_id')
                    ->on('pps.product_size_id', '=', 'ph.product_size_id');
            })
            ->join('ecommerce_products as ep', 'ep.style_design_id', '=', 'ph.style_design_id')
            ->select(
                'ep.sku',
                'ph.style_design_id',
                'ph.unit_price',
                DB::raw('SUM(pps.total_qty) as total_qty'),
                DB::raw('MIN(pps.po_created_at) as po_created_at')
            )
            ->when($skus !== [], function ($query) use ($skus) {
                $query->whereIn('ep.sku', $skus);
            })
            ->groupBy(
                'ep.sku',
                'ph.style_design_id',
                'ph.unit_price'
            )
            ->havingRaw('total_qty > 0')
            ->orderBy('po_created_at')
            ->orderBy('ph.unit_price')
            ->get()
            ->groupBy('sku');

        return $fobPrices;
    }
}

<?php

namespace App\Services\Shop;

use App\Models\SellingChartExpense;
use App\Support\EcommerceProductPresentation;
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
        $today = TrackerTime::localNow()->toDateString();
        $minDate = Cache::remember(
            self::LIFETIME_MIN_DATE_CACHE_KEY,
            now()->addHour(),
            fn(): ?string => Enox::table('daily_sales_summary')->min('order_date'),
        );

        return [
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
        $total = Enox::query()->fromSub((clone $rollup), 'profit_rollup')->count();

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

        $productMeta = $this->productMetaBySkus($skus);
        $dateWiseNetBySku = $this->dateWiseNetBySkus($fromDate, $toDate, $skus);

        $rows = $pageRows
            ->map(fn(object $row): array => $this->mapRow(
                $row,
                $productMeta,
                $dateWiseNetBySku[(string) ($row->product_code ?? '')] ?? ['product' => [], 'platforms' => []],
            ))
            ->all();

        $fobBySku = $this->skuWiseFobPrices($skus);
        $rows = $this->enrichRowsWithFob($rows, $fobBySku);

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

        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $qtyColumn = $platform['qty_column'];
            $saleColumn = $platform['sale_column'];
            $query->selectRaw("SUM(CASE WHEN dss.type = 1 THEN COALESCE(dss.{$qtyColumn}, 0) ELSE 0 END) as sold_{$key}_qty");
            $query->selectRaw("SUM(CASE WHEN dss.type = 2 THEN COALESCE(dss.{$qtyColumn}, 0) ELSE 0 END) as refund_{$key}_qty");
            $query->selectRaw("SUM(CASE WHEN dss.type = 1 THEN COALESCE(dss.{$saleColumn}, 0) ELSE 0 END) as sold_{$key}_amount");
            $query->selectRaw("SUM(CASE WHEN dss.type = 2 THEN COALESCE(dss.{$saleColumn}, 0) ELSE 0 END) as refund_{$key}_amount");
        }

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

        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $query->selectRaw("profit.sold_{$key}_qty as sold_{$key}_qty");
            $query->selectRaw("profit.refund_{$key}_qty as refund_{$key}_qty");
            $query->selectRaw("profit.sold_{$key}_amount as sold_{$key}_amount");
            $query->selectRaw("profit.refund_{$key}_amount as refund_{$key}_amount");
        }

        return $query;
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
            ->orderByDesc('dss.order_date')
            ->selectRaw('dss.product_code as product_code')
            ->selectRaw('dss.order_date as order_date')
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$qtySql} ELSE 0 END) as sold_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 1 THEN {$saleSql} ELSE 0 END) as sold_amount")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$qtySql} ELSE 0 END) as refund_qty")
            ->selectRaw("SUM(CASE WHEN dss.type = 2 THEN {$saleSql} ELSE 0 END) as refund_amount");

        foreach ($this->salesPlatformDefinitions() as $platform) {
            $key = $platform['key'];
            $qtyColumn = $platform['qty_column'];
            $saleColumn = $platform['sale_column'];
            $query->selectRaw("SUM(CASE WHEN dss.type = 1 THEN COALESCE(dss.{$qtyColumn}, 0) ELSE 0 END) as sold_{$key}_qty");
            $query->selectRaw("SUM(CASE WHEN dss.type = 2 THEN COALESCE(dss.{$qtyColumn}, 0) ELSE 0 END) as refund_{$key}_qty");
            $query->selectRaw("SUM(CASE WHEN dss.type = 1 THEN COALESCE(dss.{$saleColumn}, 0) ELSE 0 END) as sold_{$key}_amount");
            $query->selectRaw("SUM(CASE WHEN dss.type = 2 THEN COALESCE(dss.{$saleColumn}, 0) ELSE 0 END) as refund_{$key}_amount");
        }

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
    private function mapRow(object $row, Collection $productMeta, array $dateWiseNet): array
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
            ];
        }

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
            'product_url' => EcommerceProductPresentation::storefrontProductUrl(is_string($slug) ? $slug : null),
            'image_url' => EcommerceProductPresentation::imageUrl(is_string($featuredImage) ? $featuredImage : null),
            // 'date_wise_net' => $dateWiseNet['product'] ?? [],
            'platforms' => $platforms,
        ];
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
        $total = Enox::query()->fromSub((clone $rollup), 'profit_rollup')->count();

        $pageRows = $this->listQueryFromRollup($rollup)->get();

        $skus = $pageRows
            ->pluck('product_code')
            ->map(fn ($code): string => (string) $code)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $productMeta = $this->productMetaBySkus($skus);
        $dateWiseNetBySku = $this->dateWiseNetBySkus($fromDate, $toDate, $skus);

        $rows = $pageRows
            ->map(fn (object $row): array => $this->mapRow(
                $row,
                $productMeta,
                $dateWiseNetBySku[(string) ($row->product_code ?? '')] ?? ['product' => [], 'platforms' => []],
            ))
            ->all();

        $fobBySku = $this->skuWiseFobPrices($skus);
        $rows = $this->enrichRowsWithFob($rows, $fobBySku);

        $descending = $sortDir !== 'asc';
        usort($rows, function (array $a, array $b) use ($descending): int {
            $profitCompare = ($a['fob']['profit_amount'] ?? 0.0) <=> ($b['fob']['profit_amount'] ?? 0.0);
            if ($profitCompare === 0) {
                return strcmp((string) ($a['ecom_sku'] ?? ''), (string) ($b['ecom_sku'] ?? ''));
            }

            return $descending ? -$profitCompare : $profitCompare;
        });

        $offset = max(0, ($page - 1) * $perPage);
        $pageItems = array_slice($rows, $offset, $perPage);

        return new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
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
    public function enrichRowsWithFob(array $rows, Collection $fobBySku, $conversionRate = null): array
    {
        $rate = $conversionRate ?? $this->fobConversionRate();

        return (new StyleProfitFobCalculator())->enrichRows($rows, $fobBySku, $rate);
    }

    public function fobConversionRate(): float
    {
        return (float) (SellingChartExpense::activeOrdered()->first()?->conversion_rate ?? 0);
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

<?php

namespace App\Services\Shop;

use App\Support\Enox;
use App\Support\TrackerTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class EcommerceDepartmentProductSalesService
{
    public const SUMMARY_TYPE_SALES = 1;

    public const DEPT_ALL_PREFIX = 'dept_all:';

    private const HYDRATE_CATEGORIES_PAGE_THRESHOLD = 100;

    private const LIFETIME_MIN_DATE_CACHE_KEY = 'style_sold:daily_sales_min_date';

    private const LIFETIME_CATEGORY_GROUPS_CACHE_KEY = 'style_sold:category_filter_groups:lifetime';

    /** @var list<string> */
    public const DEPARTMENT_ORDER = ['Women', 'Men', 'Girls', 'Boys'];

    /**
     * @return array{from: string, to: string}
     */
    public function lifetimeSalesDateRange(): array
    {
        $today = TrackerTime::localNow()->toDateString();
        $minDate = Cache::remember(
            self::LIFETIME_MIN_DATE_CACHE_KEY,
            now()->addHour(),
            fn (): ?string => Enox::table('daily_sales_summary')
                ->where('type', self::SUMMARY_TYPE_SALES)
                ->min('order_date'),
        );

        return [
            'from' => $minDate ? (string) $minDate : $today,
            'to' => $today,
        ];
    }

    /** @var array<string, string> */
    public const SORT_COLUMNS = [
        'department' => 'department_name',
        'product_code' => 'product_code',
        'total_qty' => 'total_qty',
        'total_sale' => 'total_sale',
    ];

    /**
     * @param  list<string>  $categoryFilterValues  Numeric category IDs or `dept_all:{department_id}`.
     */
    public function paginate(
        string $fromDate,
        string $toDate,
        string $search,
        array $categoryFilterValues,
        string $sortKey,
        string $sortDir,
        int $perPage,
        int $page,
        string $path,
        array $query,
    ): LengthAwarePaginator {
        $resolved = $this->resolveCategoryFilterValues($categoryFilterValues);
        $rollup = $this->salesRollupSubquery(
            $fromDate,
            $toDate,
            $search,
            $resolved['category_ids'],
            $resolved['department_all_ids'],
        );
        $total = $this->rollupTotalCount($fromDate, $toDate, $search, $categoryFilterValues, $rollup);

        if ($perPage > self::HYDRATE_CATEGORIES_PAGE_THRESHOLD) {
            $queryBuilder = $this->listQueryWithCategoriesFromRollup($rollup);
            $this->applySort($queryBuilder, $sortKey, $sortDir);
            $rows = $queryBuilder
                ->forPage($page, $perPage)
                ->get()
                ->map(fn (object $row): array => $this->mapRow($row))
                ->all();
        } else {
            $queryBuilder = $this->listQueryForSortFromRollup($rollup);
            $this->applySort($queryBuilder, $sortKey, $sortDir);
            $pageRows = $queryBuilder
                ->forPage($page, $perPage)
                ->get();
            $categoryNamesByCode = $this->categoryNamesByProductCodes(
                $pageRows->pluck('product_code')
                    ->map(fn ($code): string => (string) $code)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
            );
            $rows = $pageRows
                ->map(fn (object $row): array => $this->mapRowWithCategoryNames($row, $categoryNamesByCode))
                ->all();
        }

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => $path, 'query' => $query],
        );
    }

    /**
     * @return list<array{
     *     department_id: int,
     *     department_name: string,
     *     options: list<array{value: string, label: string}>
     * }>
     */
    public function categoryFilterGroups(string $fromDate, string $toDate): array
    {
        $lifetime = $this->lifetimeSalesDateRange();
        if ($fromDate === $lifetime['from'] && $toDate === $lifetime['to']) {
            return Cache::remember(
                self::LIFETIME_CATEGORY_GROUPS_CACHE_KEY.'/'.$toDate,
                now()->addMinutes(10),
                fn (): array => $this->buildCategoryFilterGroups($fromDate, $toDate),
            );
        }

        return $this->buildCategoryFilterGroups($fromDate, $toDate);
    }

    /**
     * @return list<array{
     *     department_id: int,
     *     department_name: string,
     *     options: list<array{value: string, label: string}>
     * }>
     */
    private function buildCategoryFilterGroups(string $fromDate, string $toDate): array
    {
        $rows = Enox::table('daily_sales_summary as dss')
            ->where('dss.type', self::SUMMARY_TYPE_SALES)
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->join('ecommerce_products as ep', 'ep.id', '=', 'dss.product_id')
            ->join('ecom_product_categories as epc', 'epc.product_id', '=', 'ep.id')
            ->join('dept_wise_category_image_news as cat', function ($join): void {
                $join->on('cat.id', '=', 'epc.category_id')
                    ->where('cat.status', '=', 1);
            })
            ->join('lookup_names as dept', 'dept.id', '=', 'cat.department_id')
            ->select(
                'cat.id as category_id',
                'cat.category_name',
                'cat.department_id',
                'dept.name as department_name',
            )
            ->distinct()
            ->get();

        /** @var array<int, array{department_id: int, department_name: string, categories: array<int, string>}> $byDepartment */
        $byDepartment = [];
        foreach ($rows as $row) {
            $departmentId = (int) $row->department_id;
            if (! isset($byDepartment[$departmentId])) {
                $byDepartment[$departmentId] = [
                    'department_id' => $departmentId,
                    'department_name' => (string) $row->department_name,
                    'categories' => [],
                ];
            }
            $byDepartment[$departmentId]['categories'][(int) $row->category_id] = (string) $row->category_name;
        }

        $groups = array_values($byDepartment);
        usort($groups, function (array $a, array $b): int {
            $rankA = $this->departmentCatalogRank($a['department_name']);
            $rankB = $this->departmentCatalogRank($b['department_name']);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return strcasecmp($a['department_name'], $b['department_name']);
        });

        return array_map(function (array $group): array {
            $categories = $group['categories'];
            asort($categories, SORT_NATURAL | SORT_FLAG_CASE);

            $options = [
                [
                    'value' => self::DEPT_ALL_PREFIX.$group['department_id'],
                    'label' => 'All',
                ],
            ];
            foreach ($categories as $categoryId => $categoryName) {
                $options[] = [
                    'value' => (string) $categoryId,
                    'label' => $categoryName,
                ];
            }

            return [
                'department_id' => $group['department_id'],
                'department_name' => $group['department_name'],
                'options' => $options,
            ];
        }, $groups);
    }

    /**
     * @param  list<string>  $categoryFilterValues
     * @return array<string, string> Map of filter value => `Department › Label`
     */
    public function categoryFilterLabels(string $fromDate, string $toDate, array $categoryFilterValues = []): array
    {
        $labels = [];
        foreach ($this->categoryFilterGroups($fromDate, $toDate) as $group) {
            foreach ($group['options'] as $option) {
                $labels[$option['value']] = $group['department_name'].' › '.$option['label'];
            }
        }

        if ($categoryFilterValues !== []) {
            foreach ($categoryFilterValues as $value) {
                if (! isset($labels[$value]) && $this->isDepartmentAllFilterValue($value)) {
                    $departmentId = (int) substr($value, strlen(self::DEPT_ALL_PREFIX));
                    $labels[$value] = 'Department '.$departmentId.' › All';
                }
            }
        }

        return $labels;
    }

    /**
     * @param  list<string>  $values
     * @return array{category_ids: list<int>, department_all_ids: list<int>}
     */
    public function resolveCategoryFilterValues(array $values): array
    {
        $categoryIds = [];
        $departmentAllIds = [];

        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value === '' || $value === '__all__') {
                continue;
            }

            if ($this->isDepartmentAllFilterValue($value)) {
                $departmentAllIds[] = (int) substr($value, strlen(self::DEPT_ALL_PREFIX));

                continue;
            }

            if (ctype_digit($value)) {
                $categoryIds[] = (int) $value;
            }
        }

        return [
            'category_ids' => array_values(array_unique($categoryIds)),
            'department_all_ids' => array_values(array_unique($departmentAllIds)),
        ];
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $departmentAllIds
     */
    /**
     * @param  list<string>  $categoryFilterValues
     */
    private function rollupTotalCount(
        string $fromDate,
        string $toDate,
        string $search,
        array $categoryFilterValues,
        Builder $rollup,
    ): int {
        $lifetime = $this->lifetimeSalesDateRange();
        $isLifetimeUnfiltered = $search === ''
            && $categoryFilterValues === []
            && $fromDate === $lifetime['from']
            && $toDate === $lifetime['to'];

        if ($isLifetimeUnfiltered) {
            return (int) Cache::remember(
                self::LIFETIME_CATEGORY_GROUPS_CACHE_KEY.'/total/'.$toDate,
                now()->addMinutes(10),
                fn (): int => Enox::query()->fromSub((clone $rollup), 'sales_rollup')->count(),
            );
        }

        return Enox::query()->fromSub((clone $rollup), 'sales_rollup')->count();
    }

    private function salesRollupSubquery(
        string $fromDate,
        string $toDate,
        string $search,
        array $categoryIds,
        array $departmentAllIds,
    ): Builder {
        $qtySql = ShopDailySalesMetrics::TOTAL_QTY_SQL;
        $saleSql = ShopDailySalesMetrics::TOTAL_SALE_SQL;

        $query = Enox::table('daily_sales_summary as dss')
            ->where('dss.type', self::SUMMARY_TYPE_SALES)
            ->whereBetween('dss.order_date', [$fromDate, $toDate])
            ->selectRaw('dss.product_code as product_code')
            ->selectRaw('MAX(dss.product_id) as product_id')
            ->selectRaw("SUM({$qtySql}) as total_qty")
            ->selectRaw("SUM({$saleSql}) as total_sale")
            ->groupBy('dss.product_code')
            ->havingRaw("SUM({$qtySql}) > 0 OR SUM({$saleSql}) > 0");

        if ($search !== '') {
            $like = '%'.$this->escapeLike(mb_strtolower($search)).'%';
            $query->whereRaw('LOWER(dss.product_code) LIKE ?', [$like]);
        }

        $this->applyStyleCategoryFilter($query, 'dss.product_code', $categoryIds, $departmentAllIds);

        return $query;
    }

    private function listQueryForSortFromRollup(Builder $rollup): Builder
    {
        $styleDepartments = $this->styleDepartmentSubquery();

        return Enox::query()
            ->fromSub($rollup, 'sales')
            ->join('ecommerce_products as ep', 'ep.id', '=', 'sales.product_id')
            ->leftJoinSub($styleDepartments, 'pd_map', function ($join): void {
                $join->on('pd_map.style_design_id', '=', 'ep.style_design_id');
            })
            ->leftJoin('lookup_names as dept', 'dept.id', '=', 'pd_map.department_id')
            ->selectRaw('COALESCE(dept.name, ?) as department_name', ['—'])
            ->selectRaw('pd_map.department_id as department_id')
            ->selectRaw('sales.product_code as product_code')
            ->selectRaw('sales.total_qty as total_qty')
            ->selectRaw('sales.total_sale as total_sale');
    }

    private function listQueryWithCategoriesFromRollup(Builder $rollup): Builder
    {
        $styleCategoryNames = $this->styleCategoryNamesSubquery();

        return $this->listQueryForSortFromRollup($rollup)
            ->leftJoinSub($styleCategoryNames, 'cat_map', function ($join): void {
                $join->on('cat_map.product_code', '=', 'sales.product_code');
            })
            ->selectRaw('COALESCE(cat_map.category_names, ?) as category_names', ['—']);
    }

    /**
     * @param  list<string>  $productCodes
     * @return Collection<string, string> product_code => category_names
     */
    private function categoryNamesByProductCodes(array $productCodes): Collection
    {
        if ($productCodes === []) {
            return collect();
        }

        $deptOrderSql = $this->departmentOrderSqlExpressionForColumn('dept_cat.name');

        return Enox::table('ecommerce_products as ep')
            ->whereIn('ep.sku', $productCodes)
            ->join('ecom_product_categories as epc', 'epc.product_id', '=', 'ep.id')
            ->join('dept_wise_category_image_news as cat', function ($join): void {
                $join->on('cat.id', '=', 'epc.category_id')
                    ->where('cat.status', '=', 1);
            })
            ->join('lookup_names as dept_cat', 'dept_cat.id', '=', 'cat.department_id')
            ->groupBy('ep.sku')
            ->selectRaw('ep.sku as product_code')
            ->selectRaw(
                "GROUP_CONCAT(DISTINCT CONCAT(dept_cat.name, ' › ', cat.category_name) ORDER BY {$deptOrderSql}, cat.category_name SEPARATOR 0x0a) as category_names",
            )
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->product_code => (string) ($row->category_names ?? '')]);
    }

    /**
     * @param  Collection<string, string>  $categoryNamesByCode
     */
    private function mapRowWithCategoryNames(object $row, Collection $categoryNamesByCode): array
    {
        $code = (string) ($row->product_code ?? '');
        $row->category_names = $categoryNamesByCode->get($code, '—');

        return $this->mapRow($row);
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $departmentAllIds
     */
    private function applyStyleCategoryFilter(
        Builder $query,
        string $productCodeColumn,
        array $categoryIds,
        array $departmentAllIds,
    ): void {
        if ($categoryIds === [] && $departmentAllIds === []) {
            return;
        }

        $query->where(function ($outer) use ($productCodeColumn, $categoryIds, $departmentAllIds): void {
            if ($categoryIds !== []) {
                $outer->whereExists(function ($sub) use ($productCodeColumn, $categoryIds): void {
                    $sub->from('ecommerce_products as ep_cat')
                        ->join('ecom_product_categories as epc_cat', 'epc_cat.product_id', '=', 'ep_cat.id')
                        ->join('dept_wise_category_image_news as cat_f', function ($join): void {
                            $join->on('cat_f.id', '=', 'epc_cat.category_id')
                                ->where('cat_f.status', '=', 1);
                        })
                        ->whereColumn('ep_cat.sku', $productCodeColumn)
                        ->whereIn('cat_f.id', array_map(intval(...), $categoryIds));
                });
            }

            if ($departmentAllIds !== []) {
                $method = $categoryIds !== [] ? 'orWhereExists' : 'whereExists';
                $outer->{$method}(function ($sub) use ($productCodeColumn, $departmentAllIds): void {
                    $sub->from('ecommerce_products as ep_cat')
                        ->join('ecom_product_categories as epc_cat', 'epc_cat.product_id', '=', 'ep_cat.id')
                        ->join('dept_wise_category_image_news as cat_f', function ($join): void {
                            $join->on('cat_f.id', '=', 'epc_cat.category_id')
                                ->where('cat_f.status', '=', 1);
                        })
                        ->whereColumn('ep_cat.sku', $productCodeColumn)
                        ->whereIn('cat_f.department_id', array_map(intval(...), $departmentAllIds));
                });
            }
        });
    }

    private function styleDepartmentSubquery(): Builder
    {
        return Enox::table('product_details')
            ->selectRaw('style_design_id')
            ->selectRaw('MIN(department_id) as department_id')
            ->groupBy('style_design_id');
    }

    private function styleCategoryNamesSubquery(): Builder
    {
        $deptOrderSql = $this->departmentOrderSqlExpressionForColumn('dept_cat.name');

        return Enox::table('ecommerce_products as ep')
            ->join('ecom_product_categories as epc', 'epc.product_id', '=', 'ep.id')
            ->join('dept_wise_category_image_news as cat', function ($join): void {
                $join->on('cat.id', '=', 'epc.category_id')
                    ->where('cat.status', '=', 1);
            })
            ->join('lookup_names as dept_cat', 'dept_cat.id', '=', 'cat.department_id')
            ->whereNotNull('ep.sku')
            ->where('ep.sku', '!=', '')
            ->groupBy('ep.sku')
            ->selectRaw('ep.sku as product_code')
            ->selectRaw(
                "GROUP_CONCAT(DISTINCT CONCAT(dept_cat.name, ' › ', cat.category_name) ORDER BY {$deptOrderSql}, cat.category_name SEPARATOR 0x0a) as category_names",
            );
    }

    private function departmentOrderSqlExpressionForColumn(string $column): string
    {
        $quoted = implode(', ', array_map(
            fn (string $name): string => "'".str_replace("'", "''", $name)."'",
            self::DEPARTMENT_ORDER,
        ));

        return "FIELD({$column}, {$quoted})";
    }

    private function isDepartmentAllFilterValue(string $value): bool
    {
        if (! str_starts_with($value, self::DEPT_ALL_PREFIX)) {
            return false;
        }

        $departmentId = substr($value, strlen(self::DEPT_ALL_PREFIX));

        return $departmentId !== '' && ctype_digit($departmentId);
    }

    private function applySort(Builder $query, string $sortKey, string $sortDir): void
    {
        $column = self::SORT_COLUMNS[$sortKey] ?? self::SORT_COLUMNS['total_sale'];
        $direction = $sortDir === 'asc' ? 'asc' : 'desc';
        $departmentOrderSql = $this->departmentOrderSqlExpression();

        // Primary: full department blocks (Women → Men → Girls → Boys), never mixed with metrics.
        $departmentDirection = ($sortKey === 'department' && $direction === 'desc') ? 'desc' : 'asc';
        $query->orderByRaw(sprintf('%s %s', $departmentOrderSql, $departmentDirection));

        if ($sortKey !== 'department') {
            $query->orderBy($column, $direction);
        }

        if ($sortKey !== 'product_code') {
            $query->orderBy('product_code', 'asc');
        }
    }

    private function departmentOrderSqlExpression(): string
    {
        $quoted = implode(', ', array_map(
            fn (string $name): string => "'".str_replace("'", "''", $name)."'",
            self::DEPARTMENT_ORDER,
        ));

        return "CASE WHEN department_name = '—' THEN 999 ELSE FIELD(department_name, {$quoted}) END";
    }

    private function departmentCatalogRank(string $name): int
    {
        foreach (self::DEPARTMENT_ORDER as $index => $orderedName) {
            if (strcasecmp($name, $orderedName) === 0) {
                return $index;
            }
        }

        return 999;
    }

    private function mapRow(object $row): array
    {
        $categoryNames = (string) ($row->category_names ?? '—');
        $categoryNameLines = $this->categoryNameLines($categoryNames);

        return [
            'department_name' => (string) ($row->department_name ?? '—'),
            'department_id' => $row->department_id !== null ? (int) $row->department_id : null,
            'product_code' => (string) ($row->product_code ?? ''),
            'category_names' => $categoryNameLines !== [] ? implode("\n", $categoryNameLines) : '—',
            'category_name_lines' => $categoryNameLines,
            'total_qty' => (int) ($row->total_qty ?? 0),
            'total_sale' => (float) ($row->total_sale ?? 0),
        ];
    }

    /**
     * @return list<string>
     */
    private function categoryNameLines(string $categoryNames): array
    {
        if ($categoryNames === '' || $categoryNames === '—') {
            return [];
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $categoryNames);
        if (! str_contains($normalized, "\n") && str_contains($normalized, ', ')) {
            $normalized = str_replace(', ', "\n", $normalized);
        }

        return array_values(array_filter(array_map('trim', explode("\n", $normalized)), fn (string $line) => $line !== ''));
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
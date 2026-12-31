<?php

namespace App\Http\Controllers;

use App\Services\EcomActivityListService;
use App\Services\Shop\EcommerceStyleProfitExportService;
use App\Services\Shop\EcommerceStyleProfitService;
use App\Support\TrackerTime;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class EcommerceStyleProfitController extends Controller
{
    public const DEFAULT_PERIOD = 'lifetime';

    public const DEFAULT_SORT = EcommerceStyleProfitService::SORT_PROFIT_AMOUNT;

    /** @var array<string, string> */
    public const PERIOD_PRESETS = [
        'lifetime' => 'Lifetime',
        'yesterday' => 'Yesterday',
        '7d' => '7d',
        '30d' => '30d',
    ];

    private const PER_PAGE = 25;

    /** @var list<string> */
    private const SORT_KEYS = [
        'sold_qty',
        'sold_amount',
        'refund_qty',
        'refund_amount',
        'net_qty',
        'net_amount',
        EcommerceStyleProfitService::SORT_PROFIT_AMOUNT,
    ];

    public function index(
        Request $request,
        EcommerceStyleProfitService $profitService,
    ): View {
        Gate::authorize('ecommerce.style_profit.index');

        $context = $this->listContext($request, $profitService);

        return view('ecommerce.style_profit.index', $context);
    }

    public function export(
        Request $request,
        EcommerceStyleProfitService $profitService,
        EcommerceStyleProfitExportService $exportService,
    ): BinaryFileResponse {
        Gate::authorize('ecommerce.style_profit.export');

        $context = $this->listContext($request, $profitService, forExport: true);

        return $exportService->downloadGrouped(
            $profitService,
            $context['dateFrom'],
            $context['dateTo'],
            $context['search'],
            $context['sortBy'],
            $context['sortDir'],
            $context['filterSummary'],
        );
    }

    public function exportSummary(
        Request $request,
        EcommerceStyleProfitService $profitService,
        EcommerceStyleProfitExportService $exportService,
    ): BinaryFileResponse {
        Gate::authorize('ecommerce.style_profit.export');

        $context = $this->listContext($request, $profitService, forExport: true);

        return $exportService->downloadSummary(
            $profitService,
            $context['dateFrom'],
            $context['dateTo'],
            $context['search'],
            $context['sortBy'],
            $context['sortDir'],
            $context['filterSummary'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function listContext(
        Request $request,
        EcommerceStyleProfitService $profitService,
        bool $forExport = false,
    ): array {
        $period = $this->resolvePeriod($request);
        if ($period === 'lifetime') {
            $lifetimeDates = $profitService->lifetimeDateRange();
            $fromDate = $lifetimeDates['from'];
            $toDate = $lifetimeDates['to'];
            $range = [
                'from' => Carbon::parse($fromDate)->startOfDay(),
                'to' => Carbon::parse($toDate)->endOfDay(),
                'period' => 'lifetime',
            ];
        } else {
            $range = EcomActivityListService::periodRange(
                $period,
                (string) $request->query('date_from', ''),
                (string) $request->query('date_to', ''),
            );
            $fromDate = $range['from']->toDateString();
            $toDate = $range['to']->toDateString();
        }

        [$sortKey, $sortDir] = $this->resolveSort($request);
        $search = trim((string) $request->query('search', ''));

        $filterQuery = array_filter([
            'period' => $period !== self::DEFAULT_PERIOD ? $period : null,
            'date_from' => $period === 'custom' ? $fromDate : null,
            'date_to' => $period === 'custom' ? $toDate : null,
            'search' => $search !== '' ? $search : null,
            'sort' => $sortKey !== self::DEFAULT_SORT ? $sortKey : null,
            'dir' => $sortDir !== 'desc' ? $sortDir : null,
        ], fn ($value) => $value !== null && $value !== []);

        $catalogQuery = array_diff_key($filterQuery, array_flip(['period', 'date_from', 'date_to']));
        $prevQuery = $period === 'lifetime' ? null : EcomActivityListService::shiftedPeriodQuery($range, -1);
        $nextQuery = $period === 'lifetime' ? null : EcomActivityListService::shiftedPeriodQuery($range, 1);

        $connectionError = null;
        $paginator = null;

        if (! $forExport) {
            try {
                $paginator = $profitService->paginate(
                    $fromDate,
                    $toDate,
                    $search,
                    $sortKey,
                    $sortDir,
                    self::PER_PAGE,
                    max(1, $request->integer('page', 1)),
                    $request->url(),
                    $request->query(),
                );
            } catch (Throwable $exception) {
                $connectionError = 'Could not load style profit from the Enorsia database replica. Check ENOX_DB_* settings.';
                report($exception);
            }
        }

        $filtersActive = $search !== ''
            || $sortKey !== self::DEFAULT_SORT
            || $sortDir !== 'desc'
            || $period !== self::DEFAULT_PERIOD;

        $data = [
            'period' => $period,
            'periodLabel' => $this->periodLabel($period),
            'periodPresets' => self::PERIOD_PRESETS,
            'dateFrom' => $fromDate,
            'dateTo' => $toDate,
            'rangeLabel' => TrackerTime::formatLocalDateRangeLabel($range['from'], $range['to']),
            'filterQuery' => $filterQuery,
            'filterFormAction' => route('admin.ecommerce.style-performance.index'),
            'resetUrl' => route('admin.ecommerce.style-performance.index'),
            'prevUrl' => $prevQuery ? route('admin.ecommerce.style-performance.index', $prevQuery + $catalogQuery) : null,
            'nextUrl' => $nextQuery ? route('admin.ecommerce.style-performance.index', $nextQuery + $catalogQuery) : null,
            'exportGroupedUrl' => route('admin.ecommerce.style-performance.export', $filterQuery),
            'exportSummaryUrl' => route('admin.ecommerce.style-performance.export-summary', $filterQuery),
            'periodPresetUrl' => fn (string $periodKey) => route(
                'admin.ecommerce.style-performance.index',
                ['period' => $periodKey] + $catalogQuery,
            ),
        ];

        if ($forExport) {
            return [
                'dateFrom' => $fromDate,
                'dateTo' => $toDate,
                'search' => $search,
                'sortBy' => $sortKey,
                'sortDir' => $sortDir,
                'filterSummary' => $this->buildFilterSummary($period, $search, $sortKey, $sortDir, $range),
            ];
        }

        return [
            'rows' => $paginator,
            'sortBy' => $sortKey,
            'sortDir' => $sortDir,
            'search' => $search,
            'connectionError' => $connectionError,
            'data' => $data,
            'filtersActive' => $filtersActive,
        ];
    }

    private function buildFilterSummary(
        string $period,
        string $search,
        string $sortKey,
        string $sortDir,
        array $range,
    ): string {
        $parts = [
            $period === 'lifetime'
                ? 'Lifetime'
                : TrackerTime::formatLocalDateRangeLabel($range['from'], $range['to']),
        ];

        if ($search !== '') {
            $parts[] = 'Search: '.$search;
        }

        $sortLabels = [
            'sold_qty' => 'Sold Qty',
            'sold_amount' => 'Sold Amount',
            'refund_qty' => 'Refund Qty',
            'refund_amount' => 'Refund Amount',
            'net_qty' => 'Net Qty',
            'net_amount' => 'Net Amount',
            EcommerceStyleProfitService::SORT_PROFIT_AMOUNT => 'Gross Amount',
        ];

        $parts[] = 'Sort: '.($sortLabels[$sortKey] ?? $sortKey).' ('.strtoupper($sortDir).')';

        return implode(' · ', $parts);
    }

    private function resolvePeriod(Request $request): string
    {
        $period = trim((string) $request->query('period', self::DEFAULT_PERIOD));

        return in_array($period, [...array_keys(self::PERIOD_PRESETS), 'custom'], true)
            ? $period
            : self::DEFAULT_PERIOD;
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'lifetime' => 'Lifetime',
            'yesterday' => 'Yesterday',
            '7d' => 'Last 7 days',
            '30d' => 'Last 30 days',
            'custom' => 'Custom range',
            default => 'Date range',
        };
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function resolveSort(Request $request): array
    {
        $sortKey = (string) $request->query('sort', self::DEFAULT_SORT);
        if (! in_array($sortKey, self::SORT_KEYS, true)) {
            $sortKey = self::DEFAULT_SORT;
        }

        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        return [$sortKey, $sortDir];
    }
}
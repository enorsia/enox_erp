<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccAsset;
use App\Models\Accounting\AccAssetDepreciationLine;
use App\Models\Accounting\AccExpense;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccFxRate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccAccountingDashboardService
{
    private const TOP_OPEX_CATEGORY_LIMIT = 10;
    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        $officeId = $request->integer('acc_office_id');
        $officeFilter = $officeId > 0 ? $officeId : null;
        $money = strtoupper($request->string('money')->trim()->toString()) === 'BDT' ? 'bdt' : 'gbp';
        $amountColumn = $money === 'bdt' ? 'amount_bdt' : 'amount_gbp';
        $moneyLabel = strtoupper($money === 'bdt' ? 'BDT' : 'GBP');

        $period = $this->resolvePeriod($request);
        $compare = $this->resolveComparePeriod($request, $period);

        $periodQuery = fn (): Builder => $this->periodExpenseQuery($officeFilter, $period['start'], $period['end']);
        $compareQuery = fn (): Builder => $this->periodExpenseQuery($officeFilter, $compare['start'], $compare['end']);

        $operatingCurrent = (float) (clone $periodQuery())->operatingPnl()->sum($amountColumn);
        $operatingCompare = (float) (clone $compareQuery())->operatingPnl()->sum($amountColumn);
        $totalCurrent = (float) (clone $periodQuery())->sum($amountColumn);
        $capexCurrent = (float) (clone $periodQuery())
            ->whereHas('category', fn ($c) => $c->where('type', 'capex'))
            ->sum($amountColumn);
        $taxCurrent = (float) (clone $periodQuery())
            ->whereHas('category', fn ($c) => $c->where('type', 'tax'))
            ->sum($amountColumn);

        $openDeposits = $this->openBalanceTotal('deposit', $officeFilter, $amountColumn);
        $openAdvances = $this->openBalanceTotal('advance', $officeFilter, $amountColumn);

        $operatingDelta = $operatingCompare != 0.0
            ? round((($operatingCurrent - $operatingCompare) / abs($operatingCompare)) * 100, 1)
            : null;

        $trend = $this->operatingTrend($officeFilter, $period['trendEnd'], $amountColumn);
        $typeMix = $this->typeMix($officeFilter, $period['start'], $period['end'], $amountColumn);
        $topCategories = $this->topOpexCategories($officeFilter, $period['start'], $period['end'], $amountColumn);

        $largestOpex = $this->largestOperatingExpenses($officeFilter, $period['start'], $period['end'], $amountColumn);
        $recentCapitalized = $this->recentCapitalized($officeFilter, $period['start'], $period['end']);
        $openWatchList = $this->topOpenBalances($officeFilter, $amountColumn);
        $transfers = $this->recentTransfers($officeFilter, $period['start'], $period['end'], $amountColumn);

        $assets = $this->assetsSnapshot($officeFilter, $period['start'], $period['end']);
        $alerts = $this->buildAlerts($officeFilter, $period['end']);

        return [
            'money' => $money,
            'moneyLabel' => $moneyLabel,
            'period' => $period,
            'compare' => $compare,
            'officeFilter' => $officeFilter,
            'kpis' => [
                'operating' => $operatingCurrent,
                'operating_compare' => $operatingCompare,
                'operating_delta_pct' => $operatingDelta,
                'total' => $totalCurrent,
                'capex' => $capexCurrent,
                'tax' => $taxCurrent,
                'open_deposits' => $openDeposits,
                'open_advances' => $openAdvances,
            ],
            'trend' => $trend,
            'typeMix' => $typeMix,
            'topCategories' => $topCategories,
            'watch' => [
                'largest_opex' => $largestOpex,
                'capitalized' => $recentCapitalized,
                'open_balances' => $openWatchList,
                'transfers' => $transfers,
            ],
            'assets' => $assets,
            'alerts' => $alerts,
            'expenseTypes' => config('accounting.expense_types', []),
        ];
    }

    /**
     * @return array{start: Carbon, end: Carbon, trendEnd: Carbon, label: string, preset: string}
     */
    private function resolvePeriod(Request $request): array
    {
        $preset = $request->string('period')->trim()->toString();
        if ($preset === '') {
            $preset = 'this_month';
        }

        $year = $request->integer('year');
        $month = $request->integer('month');

        if ($year >= 2022 && $year <= 2035 && $month >= 1 && $month <= 12) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $preset = 'custom';

            return [
                'start' => $start,
                'end' => $end,
                'trendEnd' => $end->copy(),
                'label' => $start->format('F Y'),
                'preset' => $preset,
            ];
        }

        $now = now()->startOfMonth();

        return match ($preset) {
            'last_month' => [
                'start' => $now->copy()->subMonth()->startOfMonth(),
                'end' => $now->copy()->subMonth()->endOfMonth(),
                'trendEnd' => $now->copy()->subMonth()->endOfMonth(),
                'label' => $now->copy()->subMonth()->format('F Y'),
                'preset' => $preset,
            ],
            'ytd' => [
                'start' => $now->copy()->startOfYear(),
                'end' => $now->copy()->endOfMonth(),
                'trendEnd' => $now->copy()->endOfMonth(),
                'label' => 'YTD '.$now->format('Y').' (through '.$now->format('M').')',
                'preset' => $preset,
            ],
            default => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'trendEnd' => $now->copy()->endOfMonth(),
                'label' => $now->format('F Y'),
                'preset' => 'this_month',
            ],
        };
    }

    /**
     * @param  array{start: Carbon, end: Carbon}  $period
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    private function resolveComparePeriod(Request $request, array $period): array
    {
        $mode = $request->string('compare')->trim()->toString();
        if ($mode === '') {
            $mode = 'prior_period';
        }

        $start = $period['start']->copy();
        $end = $period['end']->copy();

        if ($mode === 'same_month_last_year') {
            return [
                'start' => $start->copy()->subYear(),
                'end' => $end->copy()->subYear(),
                'label' => $start->copy()->subYear()->format('F Y'),
            ];
        }

        if ($period['preset'] === 'ytd') {
            $priorEnd = $end->copy()->subYear();
            $priorStart = $priorEnd->copy()->startOfYear();

            return [
                'start' => $priorStart,
                'end' => $priorEnd,
                'label' => 'Prior YTD',
            ];
        }

        $priorStart = $start->copy()->subMonth()->startOfMonth();
        $priorEnd = $start->copy()->subMonth()->endOfMonth();

        return [
            'start' => $priorStart,
            'end' => $priorEnd,
            'label' => $priorStart->format('F Y'),
        ];
    }

    private function periodExpenseQuery(?int $officeId, Carbon $start, Carbon $end): Builder
    {
        $query = AccExpense::query()
            ->whereDate('period_month', '>=', $start->toDateString())
            ->whereDate('period_month', '<=', $end->copy()->startOfMonth()->toDateString());

        if ($officeId !== null) {
            $query->whereHas('category', fn ($c) => $c->where('acc_office_id', $officeId));
        }

        return $query;
    }

    private function openBalanceTotal(string $type, ?int $officeId, string $amountColumn): float
    {
        $parents = AccExpense::query()
            ->where('original_amount', '>', 0)
            ->whereHas('category', function ($c) use ($type, $officeId) {
                $c->where('type', $type);
                if ($officeId !== null) {
                    $c->where('acc_office_id', $officeId);
                }
            })
            ->get(['id', 'original_amount', $amountColumn]);

        if ($parents->isEmpty()) {
            return 0.0;
        }

        $ids = $parents->pluck('id');
        $recoveredByParent = AccExpense::query()
            ->whereIn('related_expense_id', $ids)
            ->where('original_amount', '<', 0)
            ->select('related_expense_id', DB::raw('SUM(ABS('.$amountColumn.')) as total'))
            ->groupBy('related_expense_id')
            ->pluck('total', 'related_expense_id');

        $open = 0.0;
        foreach ($parents as $parent) {
            $cap = abs((float) $parent->{$amountColumn});
            $recovered = (float) ($recoveredByParent[$parent->id] ?? 0);
            $open += max(0, round($cap - $recovered, 4));
        }

        return round($open, 4);
    }

    /**
     * @return array<int, array{label: string, value: float}>
     */
    private function operatingTrend(?int $officeId, Carbon $trendEnd, string $amountColumn): array
    {
        $points = [];
        $cursor = $trendEnd->copy()->startOfMonth()->subMonths(11);

        for ($i = 0; $i < 12; $i++) {
            $monthStart = $cursor->copy();
            $monthEnd = $cursor->copy()->endOfMonth();

            $value = (float) $this->periodExpenseQuery($officeId, $monthStart, $monthEnd)
                ->operatingPnl()
                ->sum($amountColumn);

            $points[] = [
                'label' => $monthStart->format('M y'),
                'value' => round($value, 4),
                'month' => $monthStart->format('Y-m'),
            ];

            $cursor->addMonth();
        }

        return $points;
    }

    /**
     * @return array<int, array{type: string, label: string, value: float, pct: float}>
     */
    private function typeMix(?int $officeId, Carbon $start, Carbon $end, string $amountColumn): array
    {
        $types = array_keys(config('accounting.expense_types', []));
        $labels = config('accounting.expense_types', []);

        $rows = AccExpense::query()
            ->join('acc_expense_categories as cat', 'cat.id', '=', 'acc_expenses.category_id')
            ->whereDate('acc_expenses.period_month', '>=', $start->toDateString())
            ->whereDate('acc_expenses.period_month', '<=', $end->copy()->startOfMonth()->toDateString())
            ->when($officeId, fn ($q) => $q->where('cat.acc_office_id', $officeId))
            ->select('cat.type', DB::raw('SUM(ABS(acc_expenses.'.$amountColumn.')) as total'))
            ->groupBy('cat.type')
            ->pluck('total', 'type');

        $sum = (float) $rows->sum();
        $out = [];
        foreach ($types as $type) {
            $value = (float) ($rows[$type] ?? 0);
            if ($value <= 0 && $sum <= 0) {
                continue;
            }
            $out[] = [
                'type' => $type,
                'label' => $labels[$type] ?? $type,
                'value' => round($value, 4),
                'pct' => $sum > 0 ? round(($value / $sum) * 100, 1) : 0.0,
            ];
        }

        usort($out, fn ($a, $b) => $b['value'] <=> $a['value']);

        return $out;
    }

    /**
     * @return array<int, array{category_id: int, label: string, value: float, pct: float}>
     */
    private function topOpexCategories(?int $officeId, Carbon $start, Carbon $end, string $amountColumn): array
    {
        $rows = AccExpense::query()
            ->join('acc_expense_categories as cat', 'cat.id', '=', 'acc_expenses.category_id')
            ->where('cat.type', 'opex')
            ->where('acc_expenses.is_capitalized', false)
            ->whereDate('acc_expenses.period_month', '>=', $start->toDateString())
            ->whereDate('acc_expenses.period_month', '<=', $end->copy()->startOfMonth()->toDateString())
            ->when($officeId, fn ($q) => $q->where('cat.acc_office_id', $officeId))
            ->select('acc_expenses.category_id', DB::raw('SUM(acc_expenses.'.$amountColumn.') as total'))
            ->groupBy('acc_expenses.category_id')
            ->orderByDesc('total')
            ->limit(self::TOP_OPEX_CATEGORY_LIMIT)
            ->get();

        $total = (float) $rows->sum('total');
        $categories = AccExpenseCategory::query()->whereIn('id', $rows->pluck('category_id'))->with('office')->get()->keyBy('id');

        return $rows->map(function ($row) use ($categories, $total) {
            $cat = $categories[$row->category_id] ?? null;
            $label = $cat ? (($cat->office->name ?? '').' — '.$cat->name) : 'Category #'.$row->category_id;
            $value = (float) $row->total;

            return [
                'category_id' => (int) $row->category_id,
                'label' => $label,
                'value' => round($value, 4),
                'pct' => $total != 0.0 ? round(($value / $total) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @return Collection<int, AccExpense>
     */
    private function largestOperatingExpenses(?int $officeId, Carbon $start, Carbon $end, string $amountColumn): Collection
    {
        return $this->periodExpenseQuery($officeId, $start, $end)
            ->operatingPnl()
            ->with(['category.office'])
            ->orderByDesc($amountColumn)
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, AccExpense>
     */
    private function recentCapitalized(?int $officeId, Carbon $start, Carbon $end): Collection
    {
        return $this->periodExpenseQuery($officeId, $start, $end)
            ->where('is_capitalized', true)
            ->with(['category', 'asset'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return array<int, array{expense_id: int, type: string, open: float, office_name: string, category_name: string, reference: string}>
     */
    private function topOpenBalances(?int $officeId, string $amountColumn): array
    {
        $items = [];
        foreach (['deposit', 'advance'] as $type) {
            $parents = AccExpense::query()
                ->where('original_amount', '>', 0)
                ->whereHas('category', function ($c) use ($type, $officeId) {
                    $c->where('type', $type);
                    if ($officeId !== null) {
                        $c->where('acc_office_id', $officeId);
                    }
                })
                ->with('category.office')
                ->get();

            $ids = $parents->pluck('id');
            $recoveredByParent = AccExpense::query()
                ->whereIn('related_expense_id', $ids)
                ->where('original_amount', '<', 0)
                ->select('related_expense_id', DB::raw('SUM(ABS('.$amountColumn.')) as total'))
                ->groupBy('related_expense_id')
                ->pluck('total', 'related_expense_id');

            foreach ($parents as $parent) {
                $cap = abs((float) $parent->{$amountColumn});
                $recovered = (float) ($recoveredByParent[$parent->id] ?? 0);
                $open = max(0, round($cap - $recovered, 4));
                if ($open < 0.0001) {
                    continue;
                }
                $items[] = [
                    'expense_id' => $parent->id,
                    'type' => $type,
                    'open' => $open,
                    'office_name' => (string) ($parent->category->office->name ?? ''),
                    'category_name' => (string) ($parent->category->name ?? ''),
                    'reference' => trim((string) ($parent->reference ?? '')),
                ];
            }
        }

        usort($items, fn ($a, $b) => $b['open'] <=> $a['open']);

        return array_slice($items, 0, 5);
    }

    /**
     * @return Collection<int, AccExpense>
     */
    private function recentTransfers(?int $officeId, Carbon $start, Carbon $end, string $amountColumn): Collection
    {
        return $this->periodExpenseQuery($officeId, $start, $end)
            ->whereHas('category', fn ($c) => $c->where('type', 'transfer'))
            ->with(['category', 'transferFromOffice', 'transferToOffice'])
            ->orderByDesc($amountColumn)
            ->limit(5)
            ->get();
    }

    /**
     * @return array{nbv: float, depreciation_posted: float, depreciation_scheduled: float, asset_count: int}
     */
    private function assetsSnapshot(?int $officeId, Carbon $start, Carbon $end): array
    {
        $assetQuery = AccAsset::query()->whereIn('status', ['active', 'fully_depreciated']);
        if ($officeId !== null) {
            $assetQuery->where('acc_office_id', $officeId);
        }

        $nbv = (float) (clone $assetQuery)->where('status', 'active')->sum('nbv_gbp');

        $lineQuery = AccAssetDepreciationLine::query()
            ->whereDate('period_month', '>=', $start->toDateString())
            ->whereDate('period_month', '<=', $end->copy()->startOfMonth()->toDateString());

        if ($officeId !== null) {
            $lineQuery->whereHas('asset', fn ($a) => $a->where('acc_office_id', $officeId));
        }

        $posted = (float) (clone $lineQuery)->where('status', 'posted')->sum('amount_gbp');
        $scheduled = (float) (clone $lineQuery)->whereIn('status', ['posted', 'pending'])->sum('amount_gbp');

        return [
            'nbv' => round($nbv, 4),
            'depreciation_posted' => round($posted, 4),
            'depreciation_scheduled' => round($scheduled, 4),
            'asset_count' => (int) (clone $assetQuery)->where('status', 'active')->count(),
        ];
    }

    /**
     * @return array<int, array{tone: string, message: string}>
     */
    private function buildAlerts(?int $officeId, Carbon $periodEnd): array
    {
        $alerts = [];

        $month = $periodEnd->copy()->startOfMonth();
        $needsBdt = AccExpense::query()
            ->where('currency', 'BDT')
            ->whereDate('period_month', $month->toDateString())
            ->when($officeId, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('acc_office_id', $officeId)))
            ->exists();

        $hasFx = AccFxRate::query()
            ->where('currency', 'BDT')
            ->whereDate('period_month', $month->toDateString())
            ->exists();

        if ($needsBdt && ! $hasFx) {
            $alerts[] = [
                'tone' => 'amber',
                'message' => 'BDT expenses exist for '.$month->format('F Y').' but no FX rate is saved for that month.',
            ];
        }

        $pendingDepreciation = AccAssetDepreciationLine::query()
            ->whereDate('period_month', $month->toDateString())
            ->where('status', 'pending')
            ->when($officeId, fn ($q) => $q->whereHas('asset', fn ($a) => $a->where('acc_office_id', $officeId)))
            ->count();

        if ($pendingDepreciation > 0) {
            $alerts[] = [
                'tone' => 'amber',
                'message' => $pendingDepreciation.' depreciation line(s) still pending for '.$month->format('F Y').'.',
            ];
        }

        return $alerts;
    }
}
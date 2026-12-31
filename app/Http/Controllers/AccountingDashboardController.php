<?php

namespace App\Http\Controllers;

use App\Models\AccAccount;
use App\Models\AccExpense;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountingDashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.dashboard.index');

        $accounts = AccAccount::treeList();
        $filterAccounts = AccAccount::activeBranch($accounts);
        $accountId = $request->integer('account_id') ?: null;
        $range = $this->resolveRange($request);
        $scopeIds = $this->accountScope($accounts, $accountId);

        $published = $this->expenseBase($range['from'], $range['to'], $scopeIds, true);
        $previous = $this->expenseBase($range['prevFrom'], $range['prevTo'], $scopeIds, true);
        $drafts = $this->expenseBase($range['from'], $range['to'], $scopeIds, false);

        $periodTotal = (float) (clone $published)->sum('amount');
        $previousTotal = (float) (clone $previous)->sum('amount');
        $txnCount = (int) (clone $published)->count();
        $draftCount = (int) (clone $drafts)->count();
        $draftAmount = (float) (clone $drafts)->sum('amount');

        $ytdFrom = now()->startOfYear()->toDateString();
        $ytdTo = now()->toDateString();
        $ytdTotal = (float) $this->expenseBase($ytdFrom, $ytdTo, $scopeIds, true)->sum('amount');

        $dayCount = max(1, Carbon::parse($range['from'])->diffInDays(Carbon::parse($range['to'])) + 1);
        $avgDaily = $periodTotal / $dayCount;
        $avgTicket = $txnCount > 0 ? $periodTotal / $txnCount : 0.0;

        $own = (clone $published)
            ->reorder()
            ->toBase()
            ->selectRaw('account_id, SUM(amount) as total, COUNT(*) as txn_count')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $prevOwn = (clone $previous)
            ->reorder()
            ->toBase()
            ->selectRaw('account_id, SUM(amount) as total')
            ->groupBy('account_id')
            ->pluck('total', 'account_id');

        $rolled = $this->rollUp($accounts, $own);
        $prevRolled = $this->rollUpAmounts($accounts, $prevOwn);

        $mix = $this->mixRows($accounts, $rolled, $prevRolled, $accountId, $periodTotal);
        $categories = $this->categoryRows($accounts, $rolled, $prevRolled, $accountId, $periodTotal);
        $topAccounts = $this->topPostingRows($accounts, $own, $prevOwn, $periodTotal);
        $trend = $this->trendSeries($published, $range);
        $largest = $this->expenseRows((clone $published)->orderByDesc('amount')->orderByDesc('id')->limit(8)->get(), $accounts);
        $recent = $this->expenseRows((clone $published)->orderByDesc('expense_date')->orderByDesc('id')->limit(8)->get(), $accounts);

        $peakDay = (clone $published)
            ->reorder()
            ->toBase()
            ->selectRaw('expense_date, SUM(amount) as total')
            ->groupBy('expense_date')
            ->orderByDesc('total')
            ->first();

        $topFiveShare = $periodTotal > 0
            ? round(($topAccounts->take(5)->sum('total') / $periodTotal) * 100, 1)
            : 0.0;

        $inactiveSpend = $this->inactiveSpend($accounts, $own);

        $deltaPct = $this->deltaPct($periodTotal, $previousTotal);
        $selectedAccount = $accountId ? $accounts->firstWhere('id', $accountId) : null;

        $ledgerQuery = array_filter([
            'period' => $range['period'] === 'this_year' ? 'year' : 'custom',
            'date_from' => $range['period'] === 'this_year' ? null : $range['from'],
            'date_to' => $range['period'] === 'this_year' ? null : $range['to'],
            'account_id' => $accountId,
        ], fn ($value) => $value !== null && $value !== '');

        $expenseQuery = array_filter([
            'date_from' => $range['from'],
            'date_to' => $range['to'],
            'account_id' => $accountId,
            'published' => '1',
        ], fn ($value) => $value !== null && $value !== '');

        $chart = [
            'trend' => $trend,
            'mix' => [
                'labels' => $mix->pluck('name')->values(),
                'values' => $mix->pluck('total')->map(fn ($value) => round((float) $value, 2))->values(),
            ],
            'categories' => [
                'labels' => $categories->take(8)->pluck('name')->values(),
                'values' => $categories->take(8)->pluck('total')->map(fn ($value) => round((float) $value, 2))->values(),
            ],
        ];

        return view('accounting.dashboard.index', [
            'filterAccounts' => $filterAccounts,
            'accountId' => $accountId,
            'selectedAccount' => $selectedAccount,
            'period' => $range['period'],
            'dateFrom' => $range['from'],
            'dateTo' => $range['to'],
            'rangeLabel' => $range['label'],
            'prevLabel' => $range['prevLabel'],
            'periodTotal' => $periodTotal,
            'previousTotal' => $previousTotal,
            'deltaPct' => $deltaPct,
            'ytdTotal' => $ytdTotal,
            'avgDaily' => $avgDaily,
            'avgTicket' => $avgTicket,
            'txnCount' => $txnCount,
            'dayCount' => $dayCount,
            'draftCount' => $draftCount,
            'draftAmount' => $draftAmount,
            'peakDay' => $peakDay,
            'topFiveShare' => $topFiveShare,
            'inactiveSpend' => $inactiveSpend,
            'mix' => $mix,
            'categories' => $categories,
            'topAccounts' => $topAccounts,
            'largest' => $largest,
            'recent' => $recent,
            'chart' => $chart,
            'ledgerQuery' => $ledgerQuery,
            'expenseQuery' => $expenseQuery,
        ]);
    }

    /**
     * @return array{period: string, from: string, to: string, prevFrom: string, prevTo: string, label: string, prevLabel: string}
     */
    private function resolveRange(Request $request): array
    {
        $period = $request->string('period')->toString();
        if (! in_array($period, ['this_month', 'last_month', 'last_30', 'this_year', 'custom'], true)) {
            $period = ($request->filled('date_from') || $request->filled('date_to')) ? 'custom' : 'this_month';
        }

        $today = now()->startOfDay();

        if ($period === 'last_month') {
            $from = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $to = $today->copy()->subMonthNoOverflow()->endOfMonth();
        } elseif ($period === 'last_30') {
            $from = $today->copy()->subDays(29);
            $to = $today->copy();
        } elseif ($period === 'this_year') {
            $from = $today->copy()->startOfYear();
            $to = $today->copy();
        } elseif ($period === 'custom') {
            $from = $request->filled('date_from') ? ($request->date('date_from') ?? $today->copy()->startOfMonth()) : $today->copy()->startOfMonth();
            $to = $request->filled('date_to') ? ($request->date('date_to') ?? $today->copy()) : $today->copy();
            if ($from->gt($to)) {
                [$from, $to] = [$to->copy(), $from->copy()];
            }
        } else {
            $from = $today->copy()->startOfMonth();
            $to = $today->copy();
            $period = 'this_month';
        }

        $days = $from->diffInDays($to) + 1;
        $prevTo = $from->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1);

        if ($period === 'this_month' || $period === 'last_month') {
            $prevFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
            $prevTo = $prevFrom->copy()->addDays($days - 1);
            $monthEnd = $prevFrom->copy()->endOfMonth();
            if ($prevTo->gt($monthEnd)) {
                $prevTo = $monthEnd;
            }
        }

        if ($period === 'this_year') {
            $prevFrom = $from->copy()->subYear();
            $prevTo = $to->copy()->subYear();
        }

        $label = $from->isSameDay($to)
            ? $from->format('d M Y')
            : $from->format('d M Y') . ' – ' . $to->format('d M Y');

        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'prevFrom' => $prevFrom->toDateString(),
            'prevTo' => $prevTo->toDateString(),
            'label' => $label,
            'prevLabel' => $prevFrom->format('d M Y') . ' – ' . $prevTo->format('d M Y'),
        ];
    }

    /**
     * @return list<int>
     */
    private function accountScope(Collection $accounts, ?int $accountId): array
    {
        if (! $accountId) {
            return [];
        }

        return [$accountId, ...AccAccount::descendantIdsFrom($accounts, $accountId)];
    }

    private function expenseBase(string $from, string $to, array $scopeIds, bool $published)
    {
        return AccExpense::query()
            ->where('is_published', $published)
            ->where('expense_date', '>=', $from)
            ->where('expense_date', '<=', $to)
            ->when($scopeIds !== [], fn ($query) => $query->whereIn('account_id', $scopeIds));
    }

    /**
     * @return array<int, array{total: float, txn_count: int}>
     */
    private function rollUp(Collection $accounts, Collection $own): array
    {
        $rolled = [];
        foreach ($accounts as $account) {
            $row = $own->get($account->id);
            $rolled[$account->id] = [
                'total' => (float) ($row->total ?? 0),
                'txn_count' => (int) ($row->txn_count ?? 0),
            ];
        }

        foreach ($accounts as $account) {
            foreach ($account->ancestor_ids ?? [] as $ancestorId) {
                $rolled[$ancestorId]['total'] += $rolled[$account->id]['total'];
                $rolled[$ancestorId]['txn_count'] += $rolled[$account->id]['txn_count'];
            }
        }

        return $rolled;
    }

    /**
     * @return array<int, float>
     */
    private function rollUpAmounts(Collection $accounts, Collection $own): array
    {
        $rolled = [];
        foreach ($accounts as $account) {
            $rolled[$account->id] = (float) ($own[$account->id] ?? 0);
        }

        foreach ($accounts as $account) {
            foreach ($account->ancestor_ids ?? [] as $ancestorId) {
                $rolled[$ancestorId] += $rolled[$account->id];
            }
        }

        return $rolled;
    }

    private function mixRows(Collection $accounts, array $rolled, array $prevRolled, ?int $accountId, float $periodTotal): Collection
    {
        $nodes = $accountId
            ? $accounts->filter(fn (AccAccount $item) => (int) $item->parent_id === $accountId)
            : $accounts->where('level', 1);

        if ($nodes->isEmpty() && $accountId) {
            $nodes = $accounts->where('id', $accountId);
        }

        return $nodes
            ->map(fn (AccAccount $account) => $this->metricRow($account, $rolled, $prevRolled, $periodTotal))
            ->filter(fn (array $row) => $row['total'] > 0 || $row['previous'] > 0)
            ->sortByDesc('total')
            ->values();
    }

    private function categoryRows(Collection $accounts, array $rolled, array $prevRolled, ?int $accountId, float $periodTotal): Collection
    {
        if ($accountId) {
            $nodes = $accounts->filter(fn (AccAccount $item) => (int) $item->parent_id === $accountId);
            if ($nodes->isEmpty()) {
                $nodes = $accounts->where('id', $accountId);
            }
        } else {
            $nodes = $accounts->where('level', 2);
        }

        return $nodes
            ->map(fn (AccAccount $account) => $this->metricRow($account, $rolled, $prevRolled, $periodTotal))
            ->filter(fn (array $row) => $row['total'] > 0)
            ->sortByDesc('total')
            ->values();
    }

    private function topPostingRows(Collection $accounts, Collection $own, Collection $prevOwn, float $periodTotal): Collection
    {
        $byId = $accounts->keyBy('id');

        return $own
            ->map(function ($row) use ($byId, $prevOwn, $periodTotal) {
                $account = $byId->get((int) $row->account_id);
                $total = (float) $row->total;
                $previous = (float) ($prevOwn[$row->account_id] ?? 0);

                return [
                    'id' => (int) $row->account_id,
                    'name' => $account?->name ?? 'Unknown',
                    'path' => $account?->path ?? ($account?->name ?? 'Unknown'),
                    'total' => $total,
                    'previous' => $previous,
                    'delta' => $this->deltaPct($total, $previous),
                    'share' => $periodTotal > 0 ? round(($total / $periodTotal) * 100, 1) : 0.0,
                    'txn_count' => (int) $row->txn_count,
                ];
            })
            ->sortByDesc('total')
            ->take(8)
            ->values();
    }

    /**
     * @return array{id: int, name: string, path: string, total: float, previous: float, delta: float|null, share: float, txn_count: int}
     */
    private function metricRow(AccAccount $account, array $rolled, array $prevRolled, float $periodTotal): array
    {
        $total = (float) ($rolled[$account->id]['total'] ?? 0);
        $previous = (float) ($prevRolled[$account->id] ?? 0);

        return [
            'id' => (int) $account->id,
            'name' => $account->name,
            'path' => $account->path ?? $account->name,
            'total' => $total,
            'previous' => $previous,
            'delta' => $this->deltaPct($total, $previous),
            'share' => $periodTotal > 0 ? round(($total / $periodTotal) * 100, 1) : 0.0,
            'txn_count' => (int) ($rolled[$account->id]['txn_count'] ?? 0),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<float>, grain: string}
     */
    private function trendSeries($query, array $range): array
    {
        $from = Carbon::parse($range['from']);
        $to = Carbon::parse($range['to']);
        $daily = $from->diffInDays($to) <= 45;

        $rows = (clone $query)
            ->reorder()
            ->toBase()
            ->selectRaw($daily
                ? 'expense_date as bucket, SUM(amount) as total'
                : "DATE_FORMAT(expense_date, '%Y-%m') as bucket, SUM(amount) as total")
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $labels = [];
        $values = [];

        if ($daily) {
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $key = $day->toDateString();
                $labels[] = $day->format('d M');
                $values[] = round((float) ($rows[$key] ?? 0), 2);
            }
        } else {
            for ($month = $from->copy()->startOfMonth(); $month->lte($to); $month->addMonth()) {
                $key = $month->format('Y-m');
                $labels[] = $month->format('M Y');
                $values[] = round((float) ($rows[$key] ?? 0), 2);
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'grain' => $daily ? 'day' : 'month',
        ];
    }

    private function expenseRows(Collection $expenses, Collection $accounts): Collection
    {
        $paths = $accounts->pluck('path', 'id');

        return $expenses->map(fn (AccExpense $expense) => [
            'id' => (int) $expense->id,
            'date' => $expense->expense_date?->format('d M Y'),
            'amount' => (float) $expense->amount,
            'note' => $expense->note,
            'account' => $paths[$expense->account_id] ?? ($expense->account?->name ?? '—'),
            'account_id' => (int) $expense->account_id,
        ]);
    }

    private function inactiveSpend(Collection $accounts, Collection $own): float
    {
        $inactiveIds = $accounts->filter(fn (AccAccount $account) => ! $account->is_active)->pluck('id');
        $total = 0.0;
        foreach ($inactiveIds as $id) {
            $total += (float) ($own->get($id)->total ?? 0);
        }

        return $total;
    }

    private function deltaPct(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return $current == 0.0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}

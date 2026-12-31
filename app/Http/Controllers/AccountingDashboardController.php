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
        $accountId = $request->integer('account_id') ?: null;
        $range = $this->resolveRange($request);
        $scopeIds = $accountId
            ? [$accountId, ...AccAccount::descendantIdsFrom($accounts, $accountId)]
            : [];

        $own = $this->spendByAccount($range['from'], $range['to'], $scopeIds);
        $periodTotal = 0.0;
        $txnCount = 0;
        foreach ($own as $row) {
            $periodTotal += $row['total'];
            $txnCount += $row['txn_count'];
        }

        $lifetimeTotal = (float) AccExpense::query()
            ->where('is_published', true)
            ->when($scopeIds !== [], fn ($query) => $query->whereIn('account_id', $scopeIds))
            ->sum('amount');

        $rolled = $this->rollUp($accounts, $own);
        $mix = $this->rankedRows($accounts, $rolled, $accountId, 1, $periodTotal);
        $categories = $this->rankedRows($accounts, $rolled, $accountId, 2, $periodTotal)->take(5);
        $topAccounts = $this->topPostingRows($accounts, $own);
        $trend = $this->trendSeries($range, $scopeIds);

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

        return view('accounting.dashboard.index', [
            'filterAccounts' => AccAccount::activeBranch($accounts),
            'accountId' => $accountId,
            'selectedAccount' => $accountId ? $accounts->firstWhere('id', $accountId) : null,
            'period' => $range['period'],
            'dateFrom' => $range['from'],
            'dateTo' => $range['to'],
            'rangeLabel' => $range['label'],
            'periodTotal' => $periodTotal,
            'lifetimeTotal' => $lifetimeTotal,
            'txnCount' => $txnCount,
            'inactiveSpend' => $this->inactiveSpend($accounts, $own),
            'categories' => $categories,
            'topAccounts' => $topAccounts,
            'chart' => [
                'trend' => $trend,
                'mix' => [
                    'labels' => $mix->pluck('name')->values(),
                    'values' => $mix->pluck('total')->map(fn ($value) => round((float) $value, 2))->values(),
                ],
            ],
            'ledgerQuery' => $ledgerQuery,
            'expenseQuery' => $expenseQuery,
        ]);
    }

    /**
     * @return array{period: string, from: string, to: string, label: string}
     */
    private function resolveRange(Request $request): array
    {
        $period = $request->string('period')->toString();
        if (! in_array($period, ['this_year', 'last_year', 'this_month', 'last_month', 'custom'], true)) {
            $period = ($request->filled('date_from') || $request->filled('date_to')) ? 'custom' : 'this_year';
        }

        $today = now()->startOfDay();

        if ($period === 'last_year') {
            $from = $today->copy()->subYear()->startOfYear();
            $to = $today->copy()->subYear()->endOfYear();
        } elseif ($period === 'this_month') {
            $from = $today->copy()->startOfMonth();
            $to = $today->copy();
        } elseif ($period === 'last_month') {
            $from = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $to = $today->copy()->subMonthNoOverflow()->endOfMonth();
        } elseif ($period === 'custom') {
            $from = $request->filled('date_from') ? ($request->date('date_from') ?? $today->copy()->startOfYear()) : $today->copy()->startOfYear();
            $to = $request->filled('date_to') ? ($request->date('date_to') ?? $today->copy()) : $today->copy();
            if ($from->gt($to)) {
                [$from, $to] = [$to->copy(), $from->copy()];
            }
        } else {
            $from = $today->copy()->startOfYear();
            $to = $today->copy();
            $period = 'this_year';
        }

        $label = $from->isSameDay($to)
            ? $from->format('d M Y')
            : $from->format('d M Y') . ' – ' . $to->format('d M Y');

        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'label' => $label,
        ];
    }

    /**
     * @return array<int, array{total: float, txn_count: int}>
     */
    private function spendByAccount(string $from, string $to, array $scopeIds): array
    {
        $rows = AccExpense::query()
            ->where('is_published', true)
            ->where('expense_date', '>=', $from)
            ->where('expense_date', '<=', $to)
            ->when($scopeIds !== [], fn ($query) => $query->whereIn('account_id', $scopeIds))
            ->toBase()
            ->selectRaw('account_id, SUM(amount) as total, COUNT(*) as txn_count')
            ->groupBy('account_id')
            ->get();

        $own = [];
        foreach ($rows as $row) {
            $own[(int) $row->account_id] = [
                'total' => (float) $row->total,
                'txn_count' => (int) $row->txn_count,
            ];
        }

        return $own;
    }

    /**
     * @param  array<int, array{total: float, txn_count: int}>  $own
     * @return array<int, array{total: float, txn_count: int}>
     */
    private function rollUp(Collection $accounts, array $own): array
    {
        $rolled = [];
        foreach ($accounts as $account) {
            $rolled[$account->id] = $own[$account->id] ?? ['total' => 0.0, 'txn_count' => 0];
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
     * @param  array<int, array{total: float, txn_count: int}>  $rolled
     */
    private function rankedRows(Collection $accounts, array $rolled, ?int $accountId, int $level, float $periodTotal): Collection
    {
        if ($accountId) {
            $nodes = $accounts->filter(fn (AccAccount $item) => (int) $item->parent_id === $accountId);
            if ($nodes->isEmpty()) {
                $nodes = $accounts->where('id', $accountId);
            }
        } else {
            $nodes = $accounts->where('level', $level);
        }

        return $nodes
            ->map(function (AccAccount $account) use ($rolled, $periodTotal) {
                $total = (float) ($rolled[$account->id]['total'] ?? 0);

                return [
                    'id' => (int) $account->id,
                    'name' => $account->name,
                    'total' => $total,
                    'share' => $periodTotal > 0 ? round(($total / $periodTotal) * 100, 1) : 0.0,
                ];
            })
            ->filter(fn (array $row) => $row['total'] > 0)
            ->sortByDesc('total')
            ->values();
    }

    /**
     * @param  array<int, array{total: float, txn_count: int}>  $own
     */
    private function topPostingRows(Collection $accounts, array $own): Collection
    {
        $byId = $accounts->keyBy('id');

        return collect($own)
            ->map(function (array $row, int $id) use ($byId) {
                $account = $byId->get($id);

                return [
                    'id' => $id,
                    'name' => $account?->name ?? 'Unknown',
                    'path' => $account?->path ?? ($account?->name ?? 'Unknown'),
                    'total' => $row['total'],
                    'txn_count' => $row['txn_count'],
                ];
            })
            ->sortByDesc('total')
            ->take(5)
            ->values();
    }

    /**
     * @return array{labels: list<string>, values: list<float>, grain: string}
     */
    private function trendSeries(array $range, array $scopeIds): array
    {
        $from = Carbon::parse($range['from']);
        $to = Carbon::parse($range['to']);
        $daily = $from->diffInDays($to) <= 45;

        $rows = AccExpense::query()
            ->where('is_published', true)
            ->where('expense_date', '>=', $range['from'])
            ->where('expense_date', '<=', $range['to'])
            ->when($scopeIds !== [], fn ($query) => $query->whereIn('account_id', $scopeIds))
            ->toBase()
            ->selectRaw('expense_date as bucket, SUM(amount) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $byDate = [];
        foreach ($rows as $bucket => $total) {
            $byDate[substr((string) $bucket, 0, 10)] = (float) $total;
        }

        $labels = [];
        $values = [];

        if ($daily) {
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $labels[] = $day->format('d M');
                $values[] = round($byDate[$day->toDateString()] ?? 0, 2);
            }
        } else {
            $byMonth = [];
            foreach ($byDate as $date => $total) {
                $month = substr($date, 0, 7);
                $byMonth[$month] = ($byMonth[$month] ?? 0) + $total;
            }

            for ($month = $from->copy()->startOfMonth(); $month->lte($to); $month->addMonth()) {
                $labels[] = $month->format('M Y');
                $values[] = round($byMonth[$month->format('Y-m')] ?? 0, 2);
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'grain' => $daily ? 'day' : 'month',
        ];
    }

    /**
     * @param  array<int, array{total: float, txn_count: int}>  $own
     */
    private function inactiveSpend(Collection $accounts, array $own): float
    {
        $total = 0.0;
        foreach ($accounts as $account) {
            if (! $account->is_active) {
                $total += $own[$account->id]['total'] ?? 0;
            }
        }

        return $total;
    }
}

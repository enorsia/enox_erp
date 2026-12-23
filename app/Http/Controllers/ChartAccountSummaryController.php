<?php

namespace App\Http\Controllers;

use App\Models\AccAccount;
use App\Models\AccExpense;
use App\Models\UserExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChartAccountSummaryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.account_summaries.index');

        $search = $request->string('q')->trim()->toString();
        $accountId = $request->integer('account_id') ?: null;
        $dateFrom = $request->filled('date_from') ? ($request->date('date_from')?->toDateString() ?? '') : now()->startOfYear()->toDateString();
        $dateTo = $request->filled('date_to') ? ($request->date('date_to')?->toDateString() ?? '') : now()->endOfYear()->toDateString();
        $filtering = $search !== '' || $accountId;

        $own = AccExpense::query()
            ->where('is_published', true)
            ->when($dateFrom !== '', fn ($query) => $query->where('expense_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->where('expense_date', '<=', $dateTo))
            ->groupBy('account_id')
            ->selectRaw('account_id, SUM(amount) as total')
            ->pluck('total', 'account_id');

        $accounts = AccAccount::treeList();
        $filterAccounts = AccAccount::activeBranch($accounts);
        $totals = [];
        foreach ($accounts as $account) {
            $totals[$account->id] = (float) ($own[$account->id] ?? 0);
        }
        foreach ($accounts as $account) {
            foreach ($account->ancestor_ids ?? [] as $ancestorId) {
                $totals[$ancestorId] += $totals[$account->id];
            }
        }

        $tree = $accounts;

        if ($accountId) {
            $ids = [$accountId, ...AccAccount::descendantIdsFrom($tree, $accountId)];
            $accounts = $accounts->filter(fn (AccAccount $item) => in_array((int) $item->id, $ids, true))->values();
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $accounts = $accounts->filter(fn (AccAccount $item) => str_contains(mb_strtolower($item->name), $needle))->values();
        }

        if ($filtering) {
            $covered = [];
            foreach ($accounts as $item) {
                $covered[(int) $item->id] = true;
                foreach (AccAccount::descendantIdsFrom($tree, (int) $item->id) as $descendantId) {
                    $covered[(int) $descendantId] = true;
                }
            }
            $grandTotal = 0.0;
            foreach (array_keys($covered) as $id) {
                $grandTotal += (float) ($own[$id] ?? 0);
            }
        } else {
            $grandTotal = (float) $own->sum();
        }

        $filters = [
            'q' => $search,
            'account_id' => $accountId,
            'date_from' => $dateFrom !== '' ? $dateFrom : null,
            'date_to' => $dateTo !== '' ? $dateTo : null,
            'published' => '',
        ];
        $activeSummaryExport = UserExport::getActiveForUser((int) $request->user()->id, UserExport::TYPE_CHART_EXPENSE_SUMMARY);
        if ($activeSummaryExport && ! $activeSummaryExport->isActive() && ($activeSummaryExport->filters['query'] ?? []) != $filters) {
            $activeSummaryExport = null;
        }

        return view('accounting.account-summaries.index', compact('accounts', 'filterAccounts', 'totals', 'grandTotal', 'search', 'accountId', 'dateFrom', 'dateTo', 'filtering', 'activeSummaryExport'));
    }
}

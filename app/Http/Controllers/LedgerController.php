<?php

namespace App\Http\Controllers;

use App\Jobs\Exports\ChartExpenseExportJob;
use App\Models\AccAccount;
use App\Models\AccExpense;
use App\Models\UserExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.ledger.index');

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

        return view('accounting.ledger.index', compact('accounts', 'filterAccounts', 'totals', 'grandTotal', 'search', 'accountId', 'dateFrom', 'dateTo', 'filtering', 'activeSummaryExport'));
    }

    public function exportSummary(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.ledger.index');

        $dateFrom = $request->filled('date_from') ? ($request->date('date_from')?->toDateString() ?? '') : now()->startOfYear()->toDateString();
        $dateTo = $request->filled('date_to') ? ($request->date('date_to')?->toDateString() ?? '') : now()->endOfYear()->toDateString();
        $request->merge([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        return $this->queueExport($request, UserExport::TYPE_CHART_EXPENSE_SUMMARY, 'Expense Summary - ' . now()->format('d M Y') . '.xlsx', 'admin.chart-of-account.ledger.index');
    }

    private function queueExport(Request $request, string $type, string $filename, string $redirectRoute = 'admin.chart-of-account.ledger.index'): RedirectResponse
    {
        $filters = $this->exportFilters($request);
        $active = UserExport::getActiveForUser((int) $request->user()->id, $type);

        if (! $active?->isActive()) {
            if ($active?->isDownloadReady()) {
                $active->dismiss();
            }

            $export = UserExport::query()->create([
                'user_id' => $request->user()->id,
                'type' => $type,
                'format' => 'xlsx',
                'filters' => [
                    'query' => $filters,
                    'filename' => $filename,
                ],
                'status' => UserExport::STATUS_QUEUED,
                'progress' => 0,
                'processed_rows' => 0,
            ]);

            ChartExpenseExportJob::dispatch($export->id);
        }

        return redirect()->route($redirectRoute, $request->except(['_token', 'page']));
    }

    private function exportFilters(Request $request): array
    {
        return [
            'q' => $request->string('q')->trim()->toString(),
            'account_id' => $request->integer('account_id') ?: null,
            'date_from' => $request->date('date_from')?->toDateString(),
            'date_to' => $request->date('date_to')?->toDateString(),
            'published' => in_array((string) $request->input('published'), ['0', '1'], true) ? (string) $request->input('published') : '',
        ];
    }
}

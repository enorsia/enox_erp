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
        $periodMeta = $this->resolveLedgerPeriod($request);
        $period = $periodMeta['period'];
        $dateFrom = $periodMeta['dateFrom'];
        $dateTo = $periodMeta['dateTo'];
        $currentYear = $periodMeta['currentYear'];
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
            'period' => $period,
            'date_from' => $dateFrom !== '' ? $dateFrom : null,
            'date_to' => $dateTo !== '' ? $dateTo : null,
            'published' => '',
        ];
        $activeSummaryExport = $this->activeExportForFilters((int) $request->user()->id, UserExport::TYPE_CHART_EXPENSE_SUMMARY, $filters);
        $activeDetailsExport = $this->activeExportForFilters((int) $request->user()->id, UserExport::TYPE_CHART_EXPENSE_SUMMARY_DETAILS, $filters);

        return view('accounting.ledger.index', compact(
            'accounts',
            'filterAccounts',
            'totals',
            'grandTotal',
            'search',
            'accountId',
            'period',
            'currentYear',
            'dateFrom',
            'dateTo',
            'filtering',
            'activeSummaryExport',
            'activeDetailsExport',
        ));
    }

    public function exportSummary(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.ledger.export');

        $periodMeta = $this->resolveLedgerPeriod($request);
        $request->merge([
            'period' => $periodMeta['period'],
            'date_from' => $periodMeta['dateFrom'] !== '' ? $periodMeta['dateFrom'] : null,
            'date_to' => $periodMeta['dateTo'] !== '' ? $periodMeta['dateTo'] : null,
        ]);

        $details = $request->input('export_mode') === 'details';

        return $this->queueExport(
            $request,
            $details ? UserExport::TYPE_CHART_EXPENSE_SUMMARY_DETAILS : UserExport::TYPE_CHART_EXPENSE_SUMMARY,
            ($details ? 'Expense Summary with Details - ' : 'Expense Summary - ') . now()->format('d M Y') . '.xlsx',
            'admin.accounting.ledger.index'
        );
    }

    private function activeExportForFilters(int $userId, string $type, array $filters): ?UserExport
    {
        $activeExport = UserExport::getActiveForUser($userId, $type);
        if ($activeExport && ! $activeExport->isActive() && ($activeExport->filters['query'] ?? []) != $filters) {
            return null;
        }

        return $activeExport;
    }

    private function queueExport(Request $request, string $type, string $filename, string $redirectRoute = 'admin.accounting.ledger.index'): RedirectResponse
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

        return redirect()->route($redirectRoute, $this->ledgerRouteParams($request));
    }

    /**
     * @return array{period: string, dateFrom: string, dateTo: string, currentYear: int}
     */
    private function resolveLedgerPeriod(Request $request): array
    {
        $currentYear = (int) now()->format('Y');
        $period = $request->string('period')->toString();

        if (! in_array($period, ['year', 'lifetime', 'custom'], true)) {
            $period = ($request->filled('date_from') || $request->filled('date_to')) ? 'custom' : 'year';
        }

        if ($period === 'lifetime') {
            return [
                'period' => 'lifetime',
                'dateFrom' => '',
                'dateTo' => '',
                'currentYear' => $currentYear,
            ];
        }

        if ($period === 'custom') {
            $dateFrom = $request->filled('date_from') ? ($request->date('date_from')?->toDateString() ?? '') : now()->startOfYear()->toDateString();
            $dateTo = $request->filled('date_to') ? ($request->date('date_to')?->toDateString() ?? '') : now()->endOfYear()->toDateString();

            return [
                'period' => 'custom',
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'currentYear' => $currentYear,
            ];
        }

        return [
            'period' => 'year',
            'dateFrom' => now()->startOfYear()->toDateString(),
            'dateTo' => now()->endOfYear()->toDateString(),
            'currentYear' => $currentYear,
        ];
    }

    private function ledgerRouteParams(Request $request): array
    {
        $periodMeta = $this->resolveLedgerPeriod($request);

        return array_filter([
            'period' => $periodMeta['period'],
            'date_from' => $periodMeta['period'] === 'custom' ? $periodMeta['dateFrom'] : null,
            'date_to' => $periodMeta['period'] === 'custom' ? $periodMeta['dateTo'] : null,
            'account_id' => $request->integer('account_id') ?: null,
            'q' => $request->string('q')->trim()->toString() ?: null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function exportFilters(Request $request): array
    {
        $periodMeta = $this->resolveLedgerPeriod($request);

        return [
            'q' => $request->string('q')->trim()->toString(),
            'account_id' => $request->integer('account_id') ?: null,
            'period' => $periodMeta['period'],
            'date_from' => $periodMeta['dateFrom'] !== '' ? $periodMeta['dateFrom'] : null,
            'date_to' => $periodMeta['dateTo'] !== '' ? $periodMeta['dateTo'] : null,
            'published' => in_array((string) $request->input('published'), ['0', '1'], true) ? (string) $request->input('published') : '',
        ];
    }
}

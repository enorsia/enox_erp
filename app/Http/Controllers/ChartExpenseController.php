<?php

namespace App\Http\Controllers;

use App\Jobs\Exports\ChartExpenseExportJob;
use App\Models\AccAccount;
use App\Models\AccExpense;
use App\Models\UserExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChartExpenseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.expenses.index');

        $search = $request->string('q')->trim()->toString();
        $accountId = $request->integer('account_id') ?: null;
        [$dateFrom, $dateTo] = $this->resolveExpenseDateRange($request);
        $published = in_array((string) $request->input('published'), ['0', '1'], true) ? (string) $request->input('published') : '';
        $accounts = AccAccount::treeList();
        $accountOptions = AccAccount::activeBranch($accounts);
        $paths = $accounts->pluck('path', 'id');
        $filters = $this->exportFilters($request);
        $expenses = AccExpense::filtered($filters, $accounts)
            ->paginate(20, ['id', 'account_id', 'expense_date', 'amount', 'note', 'is_published'])
            ->withQueryString();
        $activeExport = $this->activeExportForFilters((int) $request->user()->id, UserExport::TYPE_CHART_EXPENSES, $filters);

        return view('accounting.expenses.index', compact('expenses', 'search', 'accountId', 'dateFrom', 'dateTo', 'published', 'accounts', 'accountOptions', 'paths', 'activeExport'));
    }

    public function export(Request $request): RedirectResponse
    {
        return $this->queueExport($request, UserExport::TYPE_CHART_EXPENSES, 'Expenses - ' . now()->format('d M Y') . '.xlsx');
    }

    private function queueExport(Request $request, string $type, string $filename, string $redirectRoute = 'admin.accounting.expenses.index'): RedirectResponse
    {
        Gate::authorize('accounting.expenses.export');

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

    private function activeExportForFilters(int $userId, string $type, array $filters): ?UserExport
    {
        $activeExport = UserExport::getActiveForUser($userId, $type);
        if ($activeExport && ! $activeExport->isActive() && ($activeExport->filters['query'] ?? []) != $filters) {
            return null;
        }

        return $activeExport;
    }

    private function exportFilters(Request $request): array
    {
        [$dateFrom, $dateTo] = $this->resolveExpenseDateRange($request);

        return [
            'q' => $request->string('q')->trim()->toString(),
            'account_id' => $request->integer('account_id') ?: null,
            'date_from' => $dateFrom !== '' ? $dateFrom : null,
            'date_to' => $dateTo !== '' ? $dateTo : null,
            'published' => in_array((string) $request->input('published'), ['0', '1'], true) ? (string) $request->input('published') : '',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveExpenseDateRange(Request $request): array
    {
        if ($request->filled('date_from') || $request->filled('date_to')) {
            return [
                $request->date('date_from')?->toDateString() ?? '',
                $request->date('date_to')?->toDateString() ?? '',
            ];
        }

        $lastMonth = now()->subMonthNoOverflow();

        return [
            $lastMonth->copy()->startOfMonth()->toDateString(),
            $lastMonth->copy()->endOfMonth()->toDateString(),
        ];
    }

    public function show(AccExpense $expense): View
    {
        Gate::authorize('accounting.expenses.show');

        $expense->load('account');
        $accountPath = AccAccount::treeList()->firstWhere('id', (int) $expense->account_id)?->path
            ?? $expense->account?->name
            ?? '—';

        return view('accounting.expenses.show', compact('expense', 'accountPath'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.expenses.create');

        $accounts = AccAccount::activeBranch(AccAccount::treeList())->filter(fn (AccAccount $item) => $item->is_posting)->values();

        return view('accounting.expenses.create', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.expenses.create');

        $validated = $request->validate([
            'entries' => 'required|array|min:1',
            'entries.*.expense_date' => 'required|date',
            'entries.*.account_id' => 'required|exists:acc_accounts,id|distinct',
            'entries.*.amount' => 'required|numeric|gt:0',
            'entries.*.note' => 'nullable|string|max:255',
            'entries.*.is_published' => 'nullable|boolean',
        ]);

        $postingIds = AccAccount::query()->where('is_posting', true)->pluck('id')->all();
        foreach ($validated['entries'] as $index => $entry) {
            if (! in_array((int) $entry['account_id'], $postingIds, true)) {
                throw ValidationException::withMessages([
                    'entries.' . $index . '.account_id' => 'Select a posting account.',
                ]);
            }
        }

        try {
            DB::transaction(function () use ($validated) {
                foreach ($validated['entries'] as $entry) {
                    $expense = AccExpense::create([
                        'account_id' => $entry['account_id'],
                        'expense_date' => $entry['expense_date'],
                        'amount' => $entry['amount'],
                        'note' => $entry['note'] ?? null,
                        'is_published' => (bool) ($entry['is_published'] ?? false),
                    ]);

                    activity()
                        ->causedBy(Auth::user())
                        ->performedOn($expense)
                        ->withProperties(['attributes' => $expense->toArray()])
                        ->log('Created expense: ' . $expense->id);
                }
            });

            notify()->success('Expense created successfully.', 'Success');

            return redirect()->route('admin.accounting.expenses.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('EXPENSE - creation failed: ' . $e->getMessage());
            notify()->error('Failed to create expense', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function edit(AccExpense $expense): View
    {
        Gate::authorize('accounting.expenses.edit');

        $tree = AccAccount::treeList();
        $accounts = AccAccount::activeBranch($tree)->filter(fn (AccAccount $item) => $item->is_posting)->values();
        if (! $accounts->contains(fn (AccAccount $item) => (int) $item->id === (int) $expense->account_id)) {
            $current = $tree->firstWhere('id', (int) $expense->account_id);
            if ($current) {
                $accounts->push($current);
            }
        }

        return view('accounting.expenses.edit', compact('expense', 'accounts'));
    }

    public function update(Request $request, AccExpense $expense): RedirectResponse
    {
        Gate::authorize('accounting.expenses.edit');

        $validated = $this->validated($request);

        try {
            $expense->update($validated);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->withProperties(['attributes' => $expense->fresh()->toArray()])
                ->log('Updated expense: ' . $expense->id);

            notify()->success('Expense updated successfully.', 'Success');

            return redirect()->route('admin.accounting.expenses.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('EXPENSE - update failed: ' . $e->getMessage());
            notify()->error('Failed to update expense', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function destroy(AccExpense $expense): RedirectResponse
    {
        Gate::authorize('accounting.expenses.delete');

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->withProperties(['deleted_expense' => $expense->id])
                ->log('Deleted expense: ' . $expense->id);

            $expense->delete();

            notify()->success('Expense deleted successfully.', 'Deleted');

            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('EXPENSE - deletion failed: ' . $e->getMessage());
            notify()->error('Failed to delete expense', 'Error');

            return redirect()->back();
        }
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'account_id' => 'required|exists:acc_accounts,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'note' => 'nullable|string|max:255',
            'is_published' => 'nullable|boolean',
        ]);

        $account = AccAccount::query()->find($validated['account_id']);
        if (! $account || ! $account->is_posting) {
            throw ValidationException::withMessages(['account_id' => 'Select a posting account.']);
        }

        $validated['is_published'] = (bool) ($validated['is_published'] ?? false);

        return $validated;
    }
}

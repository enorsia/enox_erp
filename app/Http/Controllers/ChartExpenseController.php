<?php

namespace App\Http\Controllers;

use App\Models\AccAccount;
use App\Models\AccExpense;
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
        $paths = AccAccount::treeList()->pluck('path', 'id');
        $expenses = AccExpense::query()
            ->with('account')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('note', 'like', '%' . $search . '%')
                        ->orWhereHas('account', fn ($account) => $account->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('accounting.expenses.index', compact('expenses', 'search', 'paths'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.expenses.create');

        $accounts = AccAccount::treeList()->filter(fn (AccAccount $item) => $item->is_posting)->values();

        return view('accounting.expenses.create', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.expenses.create');

        $validated = $request->validate([
            'expense_date' => 'required|date',
            'entries' => 'required|array|min:1',
            'entries.*.account_id' => 'required|exists:acc_accounts,id|distinct',
            'entries.*.amount' => 'required|numeric|min:0.01',
            'entries.*.note' => 'nullable|string|max:255',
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
                        'expense_date' => $validated['expense_date'],
                        'amount' => $entry['amount'],
                        'note' => $entry['note'] ?? null,
                    ]);

                    activity()
                        ->causedBy(Auth::user())
                        ->performedOn($expense)
                        ->withProperties(['attributes' => $expense->toArray()])
                        ->log('Created expense: ' . $expense->id);
                }
            });

            notify()->success('Expense created successfully.', 'Success');

            return redirect()->route('admin.chart-of-account.expenses.index');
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

        $accounts = AccAccount::treeList()->filter(fn (AccAccount $item) => $item->is_posting)->values();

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

            return redirect()->route('admin.chart-of-account.expenses.index');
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
            'amount' => 'required|numeric|min:0.01',
            'note' => 'nullable|string|max:255',
        ]);

        $account = AccAccount::query()->find($validated['account_id']);
        if (! $account || ! $account->is_posting) {
            throw ValidationException::withMessages(['account_id' => 'Select a posting account.']);
        }

        return $validated;
    }
}

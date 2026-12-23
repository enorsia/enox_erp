<?php

namespace App\Http\Controllers;

use App\Exports\AccAccountExport;
use App\Models\AccAccount;
use App\Models\AccExpense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChartAccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.accounts.index');

        $search = $request->string('q')->trim()->toString();
        $posting = in_array((string) $request->input('is_posting'), ['0', '1'], true) ? (string) $request->input('is_posting') : '';
        $status = in_array((string) $request->input('is_active'), ['0', '1'], true) ? (string) $request->input('is_active') : '';
        $filtering = $search !== '' || $posting !== '' || $status !== '';
        $accounts = $this->filteredAccounts($request);
        $maxNested = AccAccount::maxNested();

        return view('accounting.accounts.index', compact('accounts', 'search', 'posting', 'status', 'filtering', 'maxNested'));
    }

    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('accounting.accounts.index');

        $accounts = $this->filteredAccounts($request, true);

        return Excel::download(
            new AccAccountExport($accounts),
            'Accounts - ' . now()->format('d M Y') . '.xlsx'
        );
    }

    public function show(AccAccount $account): View
    {
        Gate::authorize('accounting.accounts.index');

        $account->load([
            'parent',
            'children' => fn ($query) => $query->orderBy('id'),
        ]);

        $breadcrumbs = [];
        $current = $account->parent;
        while ($current) {
            array_unshift($breadcrumbs, $current);
            $current = $current->parent;
            if ($current) {
                $current->load('parent');
            }
        }

        $pathNames = array_map(fn (AccAccount $item) => $item->name, $breadcrumbs);
        $pathNames[] = $account->name;
        $fullPath = implode(' › ', $pathNames);

        $descendantIds = $account->descendantIds();
        $rollupIds = [$account->id, ...$descendantIds];

        $siblingsCount = $account->parent_id
            ? AccAccount::query()->where('parent_id', $account->parent_id)->where('id', '!=', $account->id)->count()
            : AccAccount::query()->whereNull('parent_id')->where('id', '!=', $account->id)->count();

        $directExpenseTotal = (float) AccExpense::query()
            ->where('account_id', $account->id)
            ->where('is_published', true)
            ->sum('amount');
        $directExpenseCount = (int) AccExpense::query()
            ->where('account_id', $account->id)
            ->where('is_published', true)
            ->count();
        $rollupExpenseTotal = (float) AccExpense::query()
            ->whereIn('account_id', $rollupIds)
            ->where('is_published', true)
            ->sum('amount');
        $postingAccountCount = (int) AccAccount::query()
            ->whereIn('id', $rollupIds)
            ->where('is_posting', true)
            ->count();

        $recentExpenses = AccExpense::query()
            ->with(['account:id,name,parent_id'])
            ->whereIn('account_id', $rollupIds)
            ->where('is_published', true)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $maxNested = AccAccount::maxNested();

        return view('accounting.accounts.show', compact(
            'account',
            'breadcrumbs',
            'fullPath',
            'siblingsCount',
            'descendantIds',
            'directExpenseTotal',
            'directExpenseCount',
            'rollupExpenseTotal',
            'postingAccountCount',
            'recentExpenses',
            'maxNested',
        ));
    }

    public function create(): View
    {
        Gate::authorize('accounting.accounts.create');

        $parents = AccAccount::parentOptions();
        $maxNested = AccAccount::maxNested();

        return view('accounting.accounts.create', compact('parents', 'maxNested'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.accounts.create');

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'required|exists:acc_accounts,id',
            'is_posting' => 'nullable|in:on,1,true',
            'is_active' => 'nullable|in:on,1,true',
        ]);

        try {
            $account = AccAccount::create($this->payload($validated, $request->boolean('is_posting'), $request->boolean('is_active')));

            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->withProperties(['attributes' => $account->toArray()])
                ->log('Created account: ' . $account->name);

            notify()->success('Account created successfully.', 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('CHART ACCOUNT - creation failed: ' . $e->getMessage());
            notify()->error('Failed to create account', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function edit(AccAccount $account): View|RedirectResponse
    {
        Gate::authorize('accounting.accounts.edit');

        if ($account->parent_id === null) {
            notify()->error('This parent account is fixed.', 'Error');

            return redirect()->route('admin.accounting.accounts.index');
        }

        $parents = AccAccount::parentOptions($account);
        $maxNested = AccAccount::maxNested();
        $hasPosting = $account->hasPostedExpenses();

        return view('accounting.accounts.edit', compact('account', 'parents', 'maxNested', 'hasPosting'));
    }

    public function update(Request $request, AccAccount $account): RedirectResponse
    {
        Gate::authorize('accounting.accounts.edit');

        if ($account->parent_id === null) {
            notify()->error('This parent account is fixed.', 'Error');

            return redirect()->route('admin.accounting.accounts.index');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'required|exists:acc_accounts,id',
            'is_posting' => 'nullable|in:on,1,true',
            'is_active' => 'nullable|in:on,1,true',
        ]);

        try {
            $payload = $this->payload($validated, $request->boolean('is_posting'), $request->boolean('is_active'), $account);
            $account->update($payload);
            $refreshLevels = function (AccAccount $item) use (&$refreshLevels): void {
                foreach ($item->children as $child) {
                    $child->update(['level' => $item->level + 1]);
                    $refreshLevels($child);
                }
            };
            $refreshLevels($account);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->withProperties(['attributes' => $account->fresh()->toArray()])
                ->log('Updated account: ' . $account->name);

            notify()->success('Account updated successfully.', 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('CHART ACCOUNT - update failed: ' . $e->getMessage());
            notify()->error('Failed to update account', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function destroy(Request $request, AccAccount $account): RedirectResponse|JsonResponse
    {
        Gate::authorize('accounting.accounts.delete');

        if ($account->parent_id === null) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'This parent account is fixed.',
                ], 422);
            }

            notify()->error('This parent account is fixed.', 'Error');

            return redirect()->back();
        }

        if ($account->children()->exists()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delete child accounts first.',
                ], 422);
            }

            notify()->error('Delete child accounts first.', 'Error');

            return redirect()->back();
        }

        if ($account->expenses()->exists()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Delete expenses first.',
                ], 422);
            }

            notify()->error('Delete expenses first.', 'Error');

            return redirect()->back();
        }

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->withProperties(['deleted_account' => $account->name])
                ->log('Deleted account: ' . $account->name);

            $account->delete();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Account deleted successfully.',
                ]);
            }

            notify()->success('Account deleted successfully.', 'Deleted');

            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('CHART ACCOUNT - deletion failed: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to delete account',
                ], 422);
            }

            notify()->error('Failed to delete account', 'Error');

            return redirect()->back();
        }
    }

    private function filteredAccounts(Request $request, bool $withAncestors = false)
    {
        $search = $request->string('q')->trim()->toString();
        $posting = in_array((string) $request->input('is_posting'), ['0', '1'], true) ? (string) $request->input('is_posting') : '';
        $status = in_array((string) $request->input('is_active'), ['0', '1'], true) ? (string) $request->input('is_active') : '';
        $accounts = AccAccount::treeList();

        if ($search === '' && $posting === '' && $status === '') {
            return $accounts;
        }

        $needle = mb_strtolower($search);
        $matched = $accounts->filter(function (AccAccount $item) use ($search, $needle, $posting, $status) {
            if ($search !== '' && ! str_contains(mb_strtolower($item->name), $needle)) {
                return false;
            }
            if ($posting !== '' && (int) $item->is_posting !== (int) $posting) {
                return false;
            }
            if ($status !== '' && (int) $item->is_active !== (int) $status) {
                return false;
            }

            return true;
        });

        if (! $withAncestors) {
            return $matched->values();
        }

        $ids = [];
        foreach ($matched as $item) {
            $ids[] = (int) $item->id;
            foreach ($item->ancestor_ids ?? [] as $ancestorId) {
                $ids[] = (int) $ancestorId;
            }
        }
        $ids = array_values(array_unique($ids));

        return $accounts->filter(fn (AccAccount $item) => in_array((int) $item->id, $ids, true))->values();
    }

    private function payload(array $validated, bool $isPosting, bool $isActive, ?AccAccount $account = null): array
    {
        $parentId = filled($validated['parent_id'] ?? null) ? (int) $validated['parent_id'] : null;
        $parent = $parentId ? AccAccount::query()->find($parentId) : null;
        $level = $parent ? $parent->level + 1 : 1;
        $maxNested = AccAccount::maxNested();

        if ($account && $parentId === $account->id) {
            throw ValidationException::withMessages(['parent_id' => 'Account cannot be its own parent.']);
        }

        if ($account && $parent && in_array($parent->id, $account->descendantIds(), true)) {
            throw ValidationException::withMessages(['parent_id' => 'Account cannot use a child as parent.']);
        }

        if ($parent && $parent->is_posting) {
            throw ValidationException::withMessages(['parent_id' => 'Posting account cannot have child accounts.']);
        }

        $height = 0;
        if ($account) {
            $maxLevel = AccAccount::query()->whereIn('id', [$account->id, ...$account->descendantIds()])->max('level');
            $height = (int) $maxLevel - $account->level;
        }
        $allowed = $account ? max($maxNested, $account->level + $height) : $maxNested;
        if (($level + $height) > $allowed) {
            throw ValidationException::withMessages([
                'parent_id' => 'Nested level cannot be more than ' . $maxNested . '.',
            ]);
        }

        if ($isPosting && $account && $account->children()->exists()) {
            throw ValidationException::withMessages(['is_posting' => 'Account with children cannot be posting.']);
        }

        if (! $isPosting && $account && $account->expenses()->exists()) {
            throw ValidationException::withMessages(['is_posting' => 'Account with expenses must stay posting.']);
        }

        if (! $isActive && $account && $account->hasPostedExpenses()) {
            throw ValidationException::withMessages(['is_active' => 'Account with expenses must stay active.']);
        }

        return [
            'name' => $validated['name'],
            'parent_id' => $parentId,
            'level' => $level,
            'is_posting' => $isPosting,
            'is_active' => $isActive,
        ];
    }
}

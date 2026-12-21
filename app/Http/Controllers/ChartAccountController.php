<?php

namespace App\Http\Controllers;

use App\Models\ChartAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChartAccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.accounts.index');

        $search = $request->string('q')->trim()->toString();
        $accounts = ChartAccount::treeList($search !== '' ? $search : null);
        $maxNested = ChartAccount::maxNested();

        return view('accounting.accounts.index', compact('accounts', 'search', 'maxNested'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.accounts.create');

        $parents = ChartAccount::parentOptions();
        $maxNested = ChartAccount::maxNested();

        return view('accounting.accounts.create', compact('parents', 'maxNested'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.accounts.create');

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'required|exists:chart_accounts,id',
            'is_posting' => 'nullable|in:on,1,true',
        ]);

        try {
            $account = ChartAccount::create($this->payload($validated, $request->boolean('is_posting')));

            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->withProperties(['attributes' => $account->toArray()])
                ->log('Created chart account: ' . $account->name);

            notify()->success('Account created successfully.', 'Success');

            return redirect()->route('admin.chart-of-account.accounts.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('CHART ACCOUNT - creation failed: ' . $e->getMessage());
            notify()->error('Failed to create account', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function edit(ChartAccount $account): View|RedirectResponse
    {
        Gate::authorize('accounting.accounts.edit');

        if ($account->parent_id === null) {
            notify()->error('This parent account is fixed.', 'Error');

            return redirect()->route('admin.chart-of-account.accounts.index');
        }

        $parents = ChartAccount::parentOptions($account);
        $maxNested = ChartAccount::maxNested();

        return view('accounting.accounts.edit', compact('account', 'parents', 'maxNested'));
    }

    public function update(Request $request, ChartAccount $account): RedirectResponse
    {
        Gate::authorize('accounting.accounts.edit');

        if ($account->parent_id === null) {
            notify()->error('This parent account is fixed.', 'Error');

            return redirect()->route('admin.chart-of-account.accounts.index');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'required|exists:chart_accounts,id',
            'is_posting' => 'nullable|in:on,1,true',
        ]);

        try {
            $payload = $this->payload($validated, $request->boolean('is_posting'), $account);
            $account->update($payload);
            $refreshLevels = function (ChartAccount $item) use (&$refreshLevels): void {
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
                ->log('Updated chart account: ' . $account->name);

            notify()->success('Account updated successfully.', 'Success');

            return redirect()->route('admin.chart-of-account.accounts.index');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('CHART ACCOUNT - update failed: ' . $e->getMessage());
            notify()->error('Failed to update account', 'Error');

            return redirect()->back()->withInput();
        }
    }

    public function destroy(Request $request, ChartAccount $account): RedirectResponse|JsonResponse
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

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->withProperties(['deleted_account' => $account->name])
                ->log('Deleted chart account: ' . $account->name);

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

    private function payload(array $validated, bool $isPosting, ?ChartAccount $account = null): array
    {
        $parentId = filled($validated['parent_id'] ?? null) ? (int) $validated['parent_id'] : null;
        $parent = $parentId ? ChartAccount::query()->find($parentId) : null;
        $level = $parent ? $parent->level + 1 : 1;
        $maxNested = ChartAccount::maxNested();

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
            $maxLevel = ChartAccount::query()->whereIn('id', [$account->id, ...$account->descendantIds()])->max('level');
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

        return [
            'name' => $validated['name'],
            'parent_id' => $parentId,
            'level' => $level,
            'is_posting' => $isPosting,
        ];
    }
}

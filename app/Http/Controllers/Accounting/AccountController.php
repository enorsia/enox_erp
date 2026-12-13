<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.accounts.index');

        $filters = AccAccount::filtersFromRequest($request);
        $search = $filters['search'];
        $accounts = AccAccount::getAccountTree($filters, $this->perPage);

        $offices = AccOffice::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name']);

        return view('accounting.accounts.index', compact('accounts', 'search', 'offices'));
    }

    public function create(Request $request): View|JsonResponse
    {
        Gate::authorize('accounting.accounts.create');

        if ($request->filled('account_type') && $request->expectsJson()) {
            $type = $request->string('account_type')->toString();

            if (! array_key_exists($type, AccAccount::TYPES)) {
                return response()->json(['parents' => []]);
            }

            $parents = AccAccount::treeBuilder(
                AccAccount::parentAccounts()->where('account_type', $type)->values()
            );

            return response()->json([
                'parents' => $parents->map(fn (AccAccount $account) => [
                    'id' => $account->id,
                    'label' => $account->parentOptionLabel(),
                ])->values(),
            ]);
        }

        $data['account_base_types'] = AccAccount::TYPES;
        $data['parent_account_with_tree'] = AccAccount::treeBuilder(AccAccount::parentAccounts());
        $data['offices'] = AccOffice::getActiveOffices();

        return view('accounting.accounts.create', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.accounts.create');

        $rows = $this->validateAccountRows($request);
        $errors = [];

        foreach ($rows as $index => $row) {
            $normalized = $this->normalizeAccountRow($row);
            if ($message = $this->validateHierarchyRules($normalized)) {
                $errors["accounts.{$index}.parent_id"] = $message;
            } elseif ($message = $this->validateRootParentRule($normalized)) {
                $errors["accounts.{$index}.parent_id"] = $message;
            }
        }

        if ($errors !== []) {
            return back()->withInput()->withErrors($errors);
        }

        try {
            $created = 0;

            DB::transaction(function () use ($rows, &$created) {
                foreach ($rows as $row) {
                    $normalized = $this->normalizeAccountRow($row);
                    $parentId = isset($normalized['parent_id']) ? (int) $normalized['parent_id'] : null;

                    $accountCode = acc_generate_account_code($parentId, $normalized['account_type']);
                    $payload = $this->accountPayloadFromRow($normalized);
                    $payload['account_code'] = $accountCode;

                    $account = AccAccount::query()->create($payload);

                    activity()
                        ->causedBy(Auth::user())
                        ->performedOn($account)
                        ->withProperties(['attributes' => $account->getAttributes()])
                        ->log('Created chart account: ' . $account->account_code);

                    $created++;
                }
            });

            notify()->success($created === 1 ? 'Account created successfully.' : "{$created} accounts created successfully.", 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['accounts' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::error('Failed to create chart accounts', [
                'message' => $e->getMessage(),
                'input' => $request->except(['_token']),
            ]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccAccount $account): View
    {
        Gate::authorize('accounting.accounts.show');

        $account->load(['parent:id,account_code,account_name', 'office:id,code,name,country_code']);

        return view('accounting.accounts.show', compact('account'));
    }

    public function edit(AccAccount $account): View
    {
        Gate::authorize('accounting.accounts.edit');

        $account->load('parent:id,account_code,account_name');

        return view('accounting.accounts.edit', array_merge(
            $this->formLookups($account),
            [
                'account' => $account,
                'structureLocked' => $account->hasPostedLines(),
                'systemAccount' => $account->is_system,
            ]
        ));
    }

    public function update(Request $request, AccAccount $account): RedirectResponse
    {
        Gate::authorize('accounting.accounts.edit');

        $validated = $this->validateAccount($request, $account);

        if ($account->is_system) {
            $validated = array_intersect_key($validated, array_flip([
                'account_name', 'description', 'is_active',
            ]));
        }

        if (! $account->is_system && isset($validated['parent_id'])) {
            if ($error = $this->validateHierarchyRules($validated, $account)) {
                return back()->withInput()->withErrors(['parent_id' => $error]);
            }
        }

        if (! $account->is_system && array_key_exists('is_group', $validated)) {
            if (! $validated['is_group'] && $account->hasChildren()) {
                return back()->withInput()->withErrors([
                    'is_postable' => 'Remove or move child accounts before marking this as postable.',
                ]);
            }
            if ($validated['is_group'] && $account->hasPostedLines()) {
                return back()->withInput()->withErrors([
                    'is_postable' => 'Accounts with posted lines must remain postable.',
                ]);
            }
        }

        try {
            if ($account->is_system) {
                $payload = $this->systemAccountPayload($request, $validated);
            } else {
                $payload = $this->accountPayload($request, $validated, $account);
                if ($account->hasPostedLines()) {
                    $payload['account_type'] = $account->account_type;
                    $payload['normal_balance'] = $account->normal_balance;
                    $payload['parent_id'] = $account->parent_id;
                    $payload['cash_bank_type'] = $account->cash_bank_type;
                    $payload['is_group'] = $account->is_group;
                    $payload['level'] = $account->level;
                }
            }

            $account->fill($payload);
            $account->save();

            activity()
                ->causedBy(Auth::user())
                ->performedOn($account)
                ->log('Updated chart account: ' . $account->account_code);

            notify()->success('Account updated successfully.', 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (Throwable $e) {
            Log::error('Failed to update chart account', [
                'account_id' => $account->id,
                'message' => $e->getMessage(),
            ]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(?AccAccount $exclude = null): array
    {
        $parents = AccAccount::groupParentsForSelect($exclude);

        $offices = AccOffice::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return compact('parents', 'offices');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateHierarchyRules(array $validated, ?AccAccount $account = null): ?string
    {
        $parentId = $validated['parent_id'] ?? null;
        $accountType = $validated['account_type'] ?? $account?->account_type;
        $isGroup = (bool) ($validated['is_group'] ?? $account?->is_group ?? false);

        if ($parentId && $account && (int) $parentId === (int) $account->id) {
            return 'An account cannot be its own parent.';
        }

        if ($parentId && $account && $this->wouldCreateCycle($account->id, (int) $parentId)) {
            return 'Parent selection would create a circular hierarchy.';
        }

        if ($parentId) {
            $parent = AccAccount::query()->find($parentId);
            if (! $parent || ! $parent->is_group) {
                return 'Parent must be an existing group account.';
            }
            if ($accountType && $parent->account_type !== $accountType) {
                return 'Child account type must match the parent account type.';
            }
        }

        if ($isGroup && ! empty($validated['office_id'])) {
            return 'Group accounts cannot be assigned to an office.';
        }

        if ($isGroup && ! empty($validated['cash_bank_type'])) {
            return 'Group accounts cannot have a cash or bank type.';
        }

        $cashBank = $validated['cash_bank_type'] ?? null;
        if ($cashBank) {
            if ($isGroup || $accountType !== 'asset') {
                return 'Cash or bank type is only allowed on asset posting accounts.';
            }
            if (empty($validated['office_id'])) {
                return 'Cash and bank accounts must be assigned to an office.';
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateRootParentRule(array $validated): ?string
    {
        $accountType = $validated['account_type'];
        $parentId = $validated['parent_id'] ?? null;
        $rootCode = AccAccount::typeRootCode($accountType);
        $rootExists = AccAccount::query()->where('account_code', $rootCode)->exists();

        if (! $rootExists && $parentId) {
            return 'Leave parent empty to create the type root for this account type first.';
        }

        if ($rootExists && ! $parentId) {
            return 'Select a parent group. The type root for this account type already exists.';
        }

        return null;
    }

    private function wouldCreateCycle(int $accountId, int $parentId): bool
    {
        $current = $parentId;

        while ($current) {
            if ($current === $accountId) {
                return true;
            }
            $current = AccAccount::query()->whereKey($current)->value('parent_id');
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validateAccountRows(Request $request): array
    {
        $validated = $request->validate([
            'accounts' => ['required', 'array', 'min:1'],
            'accounts.*.account_name' => ['required', 'string', 'max:150'],
            'accounts.*.parent_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
            'accounts.*.account_type' => ['required', Rule::in(AccAccount::TYPES)],
            'accounts.*.is_postable' => ['nullable', 'boolean'],
            'accounts.*.cash_bank_type' => ['nullable', Rule::in(['cash', 'bank'])],
            'accounts.*.office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
            'accounts.*.description' => ['nullable', 'string', 'max:5000'],
            'accounts.*.is_active' => ['nullable', 'boolean'],
        ], [], [
            'accounts.*.account_name' => 'account name',
            'accounts.*.parent_id' => 'parent group',
            'accounts.*.account_type' => 'account type',
            'accounts.*.cash_bank_type' => 'cash / bank type',
            'accounts.*.office_id' => 'office',
        ]);

        return array_values($validated['accounts']);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeAccountRow(array $row): array
    {
        $row['is_group'] = ! (bool) ($row['is_postable'] ?? false);
        $row['parent_id'] = filled($row['parent_id'] ?? null) ? (int) $row['parent_id'] : null;

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccount(Request $request, ?AccAccount $account = null): array
    {
        $rules = [
            'account_name' => ['required', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
            'account_type' => ['required', Rule::in(AccAccount::TYPES)],
            'is_postable' => ['nullable', 'boolean'],
            'cash_bank_type' => ['nullable', Rule::in(['cash', 'bank'])],
            'office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($account?->is_system) {
            $rules = [
                'account_name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string', 'max:5000'],
                'is_active' => ['nullable', 'boolean'],
            ];
        }

        $validated = $request->validate($rules, [], [
            'account_name' => 'account name',
            'parent_id' => 'parent account',
            'account_type' => 'account type',
            'is_postable' => 'postable',
            'cash_bank_type' => 'cash / bank type',
            'office_id' => 'office',
        ]);

        return $this->normalizeAccountRow($validated);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function accountPayload(Request $request, array $validated, ?AccAccount $account = null): array
    {
        $payload = $this->accountPayloadFromRow($validated);
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function accountPayloadFromRow(array $validated): array
    {
        $isGroup = (bool) ($validated['is_group'] ?? true);
        $accountType = $validated['account_type'];
        $parentId = $validated['parent_id'] ?? null;

        $officeId = null;
        $cashBank = null;

        if (! $isGroup) {
            $officeId = $validated['office_id'] ?? null;
            if ($accountType === 'asset' && ! empty($validated['cash_bank_type'])) {
                $cashBank = $validated['cash_bank_type'];
            }
        }

        return [
            'account_name' => $validated['account_name'],
            'parent_id' => $parentId,
            'account_type' => $accountType,
            'normal_balance' => AccAccount::defaultNormalBalance($accountType),
            'level' => $this->computeLevel($parentId),
            'is_group' => $isGroup,
            'cash_bank_type' => $cashBank,
            'office_id' => $officeId,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function systemAccountPayload(Request $request, array $validated): array
    {
        return [
            'account_name' => $validated['account_name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function computeLevel(?int $parentId): int
    {
        if (! $parentId) {
            return 1;
        }

        $parent = AccAccount::query()->find($parentId);

        return $parent ? ((int) $parent->level + 1) : 1;
    }
}

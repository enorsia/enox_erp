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
                'parents' => $parents,
            ]);
        }

        $data['account_base_types'] = AccAccount::TYPES;
        $data['offices'] = AccOffice::getActiveOffices();

        return view('accounting.accounts.create', $data);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('accounting.accounts.create');

        $wantsJson = $request->ajax() || $request->wantsJson();

        // Step 1: check each input field (required, max length, valid type, etc.)
        $createValidation = $this->createAccountValidation();
        $validated = $request->validate($createValidation['rules'], $createValidation['messages']);
        $rows = array_values($validated['accounts']);

        // Step 2: check parent / hierarchy rules (not covered by basic validate())
        $errors = [];
        foreach ($rows as $index => $row) {
            $rows[$index] = $this->normalizeAccountRow($row);
            $parentError = $this->parentBusinessError($rows[$index]);
            if ($parentError) {
                $errors["accounts.{$index}.parent_id"] = $parentError;
            }
        }
        if ($errors !== []) {
            return $wantsJson
                ? response()->json(['errors' => $errors], 422)
                : back()->withInput()->withErrors($errors);
        }

        // Step 3: save rows in database
        try {
            $created = DB::transaction(function () use ($rows) {
                $count = 0;
                foreach ($rows as $row) {
                    $data = $this->accountPayloadFromRow($row);
                    $data['account_code'] = acc_generate_account_code($row['parent_id'], $row['account_type']);
                    $account = AccAccount::query()->create($data);

                    activity()
                        ->causedBy(Auth::user())
                        ->performedOn($account)
                        ->withProperties(['attributes' => $account->getAttributes()])
                        ->log('Created chart account: ' . $account->account_code);

                    $count++;
                }

                return $count;
            });

            $message = $created === 1
                ? 'Account created successfully.'
                : "{$created} accounts created successfully.";

            if ($wantsJson) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('admin.accounting.accounts.index'),
                ]);
            }

            notify()->success($message, 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (InvalidArgumentException $e) {
            return $wantsJson
                ? response()->json(['errors' => ['accounts' => [$e->getMessage()]]], 422)
                : back()->withInput()->withErrors(['accounts' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::error('Failed to create chart accounts', ['message' => $e->getMessage()]);

            if ($wantsJson) {
                return response()->json(['message' => 'Something went wrong.'], 500);
            }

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

        $editValidation = $this->editAccountValidation($account);
        $validated = $this->normalizeAccountRow(
            $request->validate($editValidation['rules'], $editValidation['messages'])
        );

        if (! $account->is_system && ($parentError = $this->parentBusinessError($validated, $account))) {
            return back()->withInput()->withErrors(['parent_id' => $parentError]);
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

    /** Bulk create form: rules + messages together. */
    private function createAccountValidation(): array
    {
        return [
            'rules' => [
                'accounts' => ['required', 'array', 'min:1'],
                'accounts.*.account_name' => ['required', 'string', 'max:150'],
                'accounts.*.parent_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
                'accounts.*.account_type' => ['required', Rule::in(array_keys(AccAccount::TYPES))],
                'accounts.*.is_postable' => ['nullable', 'boolean'],
                'accounts.*.cash_bank_type' => ['nullable', Rule::in(['cash', 'bank'])],
                'accounts.*.office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
                'accounts.*.description' => ['nullable', 'string', 'max:5000'],
                'accounts.*.is_active' => ['nullable', 'boolean'],
            ],
            'messages' => [
                'accounts.required' => 'Add at least one row.',
                'accounts.min' => 'Add at least one row.',
                'accounts.*.account_name.required' => 'Required.',
                'accounts.*.account_name.max' => 'Max 150 chars.',
                'accounts.*.account_type.required' => 'Required.',
                'accounts.*.account_type.in' => 'Invalid type.',
                'accounts.*.parent_id.integer' => 'Invalid parent.',
                'accounts.*.parent_id.exists' => 'Invalid parent.',
                'accounts.*.cash_bank_type.in' => 'Invalid cash/bank.',
                'accounts.*.office_id.exists' => 'Invalid office.',
                'accounts.*.description.max' => 'Max 5000 chars.',
            ],
        ];
    }

    /** Edit form: rules + messages together. */
    private function editAccountValidation(AccAccount $account): array
    {
        $messages = [
            'account_name.required' => 'Required.',
            'account_name.max' => 'Max 150 chars.',
            'account_type.required' => 'Required.',
            'account_type.in' => 'Invalid type.',
            'parent_id.integer' => 'Invalid parent.',
            'parent_id.exists' => 'Invalid parent.',
            'cash_bank_type.in' => 'Invalid cash/bank.',
            'office_id.exists' => 'Invalid office.',
            'description.max' => 'Max 5000 chars.',
        ];

        if ($account->is_system) {
            return [
                'rules' => [
                    'account_name' => ['required', 'string', 'max:150'],
                    'description' => ['nullable', 'string', 'max:5000'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                'messages' => $messages,
            ];
        }

        return [
            'rules' => [
                'account_name' => ['required', 'string', 'max:150'],
                'parent_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
                'account_type' => ['required', Rule::in(array_keys(AccAccount::TYPES))],
                'is_postable' => ['nullable', 'boolean'],
                'cash_bank_type' => ['nullable', Rule::in(['cash', 'bank'])],
                'office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
                'description' => ['nullable', 'string', 'max:5000'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'messages' => $messages,
        ];
    }

    /**
     * Extra parent / hierarchy checks after Laravel validate().
     * Returns error text, or null when the row is OK.
     */
    private function parentBusinessError(array $row, ?AccAccount $account = null): ?string
    {
        if ($error = $this->validateHierarchyRules($row, $account)) {
            return $error;
        }

        if ($account === null) {
            return $this->validateRootParentRule($row);
        }

        return null;
    }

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

    private function validateHierarchyRules(array $validated, ?AccAccount $account = null): ?string
    {
        $parentId = $validated['parent_id'] ?? null;
        $accountType = $validated['account_type'] ?? $account?->account_type;
        $isGroup = (bool) ($validated['is_group'] ?? $account?->is_group ?? false);

        if ($parentId && $account && (int) $parentId === (int) $account->id) {
            return 'Invalid parent.';
        }

        if ($parentId && $account && $this->wouldCreateCycle($account->id, (int) $parentId)) {
            return 'Circular parent.';
        }

        if ($parentId) {
            $parent = AccAccount::query()->find($parentId);
            if (! $parent || ! $parent->is_group) {
                return 'Not a group parent.';
            }
            if ($accountType && $parent->account_type !== $accountType) {
                return 'Type mismatch.';
            }
        }

        if ($isGroup && ! empty($validated['office_id'])) {
            return 'Group: no office.';
        }

        if ($isGroup && ! empty($validated['cash_bank_type'])) {
            return 'Group: no cash/bank.';
        }

        $cashBank = $validated['cash_bank_type'] ?? null;
        if ($cashBank) {
            if ($isGroup || $accountType !== 'asset') {
                return 'Cash/bank: assets only.';
            }
            if (empty($validated['office_id'])) {
                return 'Office required.';
            }
        }

        return null;
    }

    private function validateRootParentRule(array $validated): ?string
    {
        $accountType = $validated['account_type'];
        $parentId = $validated['parent_id'] ?? null;
        $rootCode = AccAccount::typeRootCode($accountType);
        $rootExists = AccAccount::query()->where('account_code', $rootCode)->exists();

        if (! $rootExists && $parentId) {
            return 'Empty parent for root.';
        }

        if ($rootExists && ! $parentId) {
            return 'Parent required.';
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

    /** Turn form checkbox “postable” into DB fields is_group + parent_id. */
    private function normalizeAccountRow(array $row): array
    {
        $row['is_group'] = ! (bool) ($row['is_postable'] ?? false);
        $row['parent_id'] = filled($row['parent_id'] ?? null) ? (int) $row['parent_id'] : null;

        return $row;
    }

    private function accountPayload(Request $request, array $validated, ?AccAccount $account = null): array
    {
        $payload = $this->accountPayloadFromRow($validated);
        $payload['is_active'] = $request->boolean('is_active');

        return $payload;
    }

    /** Columns we pass to AccAccount::create() / fill(). */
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
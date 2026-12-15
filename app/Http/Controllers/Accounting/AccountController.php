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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.accounts.index');

        $filters = AccAccount::filtersFromRequest($request);
        $accounts = AccAccount::getAccountTree($filters, $this->perPage);
        $offices = AccOffice::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name']);
        $accountTypeOptions = AccAccount::typeOptions();

        return view('accounting.accounts.index', compact(
            'accounts',
            'filters',
            'offices',
            'accountTypeOptions',
        ));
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
        $validated = $this->validateAccounts($request);

        try {
            $created = DB::transaction(function () use ($validated) {
                $count = 0;

                foreach (array_values($validated['accounts']) as $index => $row) {
                    $parentId = filled($row['parent_id'] ?? null) ? (int) $row['parent_id'] : null;
                    $isGroup = ! (bool) ($row['is_postable'] ?? false);
                    $accountType = $row['account_type'];
                    $officeId = null;
                    $cashBank = null;

                    if (! $isGroup) {
                        $officeId = $row['office_id'] ?? null;
                        if ($accountType === 'asset' && ! empty($row['cash_bank_type'])) {
                            $cashBank = $row['cash_bank_type'];
                        }
                    }

                    $level = 1;
                    if ($parentId) {
                        $parent = AccAccount::query()->find($parentId);
                        $level = $parent ? ((int) $parent->level + 1) : 1;
                    }

                    try {
                        $accountCode = AccAccount::generateAccountCode($parentId, $accountType);
                    } catch (InvalidArgumentException $e) {
                        $msg = $e->getMessage();
                        $field = str_contains($msg, 'account type') ? 'account_type' : 'parent_id';
                        throw ValidationException::withMessages([
                            "accounts.{$index}.{$field}" => $msg,
                        ]);
                    }

                    $account = AccAccount::query()->create([
                        'account_name' => $row['account_name'],
                        'parent_id' => $parentId,
                        'account_type' => $accountType,
                        'account_code' => $accountCode,
                        'normal_balance' => AccAccount::defaultNormalBalance($accountType),
                        'level' => $level,
                        'is_group' => $isGroup,
                        'cash_bank_type' => $cashBank,
                        'office_id' => $officeId,
                        'description' => $row['description'] ?? null,
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]);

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
                notify()->success($message, 'Success');

                return response()->json([
                    'message' => $message,
                    'redirect' => route('admin.accounting.accounts.index'),
                ]);
            }

            notify()->success($message, 'Success');

            return redirect()->route('admin.accounting.accounts.index');
        } catch (ValidationException $e) {
            if ($wantsJson) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        } catch (Throwable $e) {
            Log::error('Failed to create chart accounts', ['message' => $e->getMessage()]);

            if ($wantsJson) {
                return response()->json(['message' => 'Something went wrong.'], 500);
            }

            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    private function validateAccounts(Request $request): array
    {
        return $request->validate(
            [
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
            [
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
            ]
        );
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

        $validated = $this->validateAccountUpdate($request, $account);

        try {
            if ($account->is_system) {
                $account->fill([
                    'account_name' => $validated['account_name'],
                    'description' => $validated['description'] ?? null,
                    'is_active' => $request->boolean('is_active'),
                ]);
            } else {
                $parentId = filled($validated['parent_id'] ?? null) ? (int) $validated['parent_id'] : null;
                $isGroup = ! (bool) ($validated['is_postable'] ?? false);
                $accountType = $validated['account_type'];

                if (! $isGroup && $account->hasChildren()) {
                    return back()->withInput()->withErrors([
                        'is_postable' => 'Remove or move child accounts before marking this as postable.',
                    ]);
                }
                if ($isGroup && $account->hasPostedLines()) {
                    return back()->withInput()->withErrors([
                        'is_postable' => 'Accounts with posted lines must remain postable.',
                    ]);
                }

                $officeId = null;
                $cashBank = null;
                if (! $isGroup) {
                    $officeId = $validated['office_id'] ?? null;
                    if ($accountType === 'asset' && ! empty($validated['cash_bank_type'])) {
                        $cashBank = $validated['cash_bank_type'];
                    }
                }

                $level = 1;
                if ($parentId) {
                    $parent = AccAccount::query()->find($parentId);
                    $level = $parent ? ((int) $parent->level + 1) : 1;
                }

                $payload = [
                    'account_name' => $validated['account_name'],
                    'parent_id' => $parentId,
                    'account_type' => $accountType,
                    'normal_balance' => AccAccount::defaultNormalBalance($accountType),
                    'level' => $level,
                    'is_group' => $isGroup,
                    'cash_bank_type' => $cashBank,
                    'office_id' => $officeId,
                    'description' => $validated['description'] ?? null,
                    'is_active' => $request->boolean('is_active'),
                ];

                if ($account->hasPostedLines()) {
                    $payload['account_type'] = $account->account_type;
                    $payload['normal_balance'] = $account->normal_balance;
                    $payload['parent_id'] = $account->parent_id;
                    $payload['cash_bank_type'] = $account->cash_bank_type;
                    $payload['is_group'] = $account->is_group;
                    $payload['level'] = $account->level;
                }

                $account->fill($payload);
            }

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

    private function validateAccountUpdate(Request $request, AccAccount $account): array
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
            return $request->validate(
                [
                    'account_name' => ['required', 'string', 'max:150'],
                    'description' => ['nullable', 'string', 'max:5000'],
                    'is_active' => ['nullable', 'boolean'],
                ],
                $messages
            );
        }

        return $request->validate(
            [
                'account_name' => ['required', 'string', 'max:150'],
                'parent_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
                'account_type' => ['required', Rule::in(array_keys(AccAccount::TYPES))],
                'is_postable' => ['nullable', 'boolean'],
                'cash_bank_type' => ['nullable', Rule::in(['cash', 'bank'])],
                'office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
                'description' => ['nullable', 'string', 'max:5000'],
                'is_active' => ['nullable', 'boolean'],
            ],
            $messages
        );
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
}
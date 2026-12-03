<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAssetDepreciationLine;
use App\Models\Accounting\AccExpense;
use App\Models\Accounting\AccExpenseAttachment;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccOffice;
use Carbon\Carbon;
use App\Services\Accounting\AccAssetDepreciationService;
use App\Services\Accounting\AccExpenseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private AccExpenseService $expenseService,
        private AccAssetDepreciationService $assetDepreciationService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('accounting.expenses.index');

        $query = AccExpense::query()
            ->with(['category.office', 'creator', 'depreciationLine', 'relatedExpense'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $officeId = $request->integer('acc_office_id');
        if ($officeId > 0) {
            $query->whereHas('category', fn ($q) => $q->where('acc_office_id', $officeId));
        }

        $categoryFilter = $request->integer('category_id');
        if ($categoryFilter > 0) {
            $categoryIds = AccExpenseCategory::expenseFilterCategoryIds($categoryFilter);
            if ($categoryIds !== null) {
                if ($officeId > 0) {
                    $filterRoot = AccExpenseCategory::query()->find($categoryFilter);
                    if ($filterRoot !== null && $filterRoot->acc_office_id === $officeId) {
                        $query->whereIn('category_id', $categoryIds);
                    }
                } else {
                    $query->whereIn('category_id', $categoryIds);
                }
            }
        }

        $year = $request->integer('year');
        if ($year >= 2022 && $year <= 2035) {
            $query->whereYear('period_month', $year);
        }

        $month = $request->integer('month');
        if ($month >= 1 && $month <= 12) {
            $query->whereMonth('period_month', $month);
        }

        $currency = strtoupper($request->string('currency')->trim()->toString());
        if ($currency !== '' && strlen($currency) === 3) {
            $query->where('currency', $currency);
        }

        $settlement = $request->string('settlement')->trim()->toString();
        if (in_array($settlement, AccExpense::settlements(), true)) {
            $query->where('settlement', $settlement);
        }

        $search = $request->string('q')->trim()->toString();
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('reference', 'like', '%'.$search.'%')
                    ->orWhere('notes', 'like', '%'.$search.'%')
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$search.'%'));
            });
        }

        $queryForTypeSummaries = clone $query;

        $expenseType = strtolower($request->string('expense_type')->trim()->toString());
        $expenseTypeLabels = config('accounting.expense_types', []);
        if ($expenseType !== '' && array_key_exists($expenseType, $expenseTypeLabels)) {
            $query->whereHas('category', fn ($c) => $c->where('type', $expenseType));
        }

        $sumBase = clone $query;
        $expenses = $query->paginate(20)->withQueryString();
        $typeSummaries = $this->typeSummariesForFilteredQuery(
            $queryForTypeSummaries,
            $officeId > 0 ? $officeId : null,
            $year >= 2022 && $year <= 2035 ? $year : null,
            $month >= 1 && $month <= 12 ? $month : null,
        );

        return view('accounting.expenses.index', [
            'expenses' => $expenses,
            'totalGbp' => (float) (clone $sumBase)->sum('amount_gbp'),
            'operatingGbp' => (float) (clone $sumBase)->operatingPnl()->sum('amount_gbp'),
            'typeSummaries' => $typeSummaries,
            'categoryPaths' => $this->categoryPathsForExpenses($expenses),
            'start' => ($expenses->currentPage() - 1) * $expenses->perPage() + 1,
            'offices' => AccOffice::query()->whereIn('code', config('accounting.expense_category_office_codes', []))->orderBy('code')->get(),
            'years' => range(2022, 2035),
            'months' => config('constants.months', []),
            'currencies' => array_keys(config('accounting.currencies', [])),
            'settlements' => config('accounting.expense_settlements', []),
            'expenseTypes' => config('accounting.expense_types', []),
            'officeFilter' => $officeId > 0 ? $officeId : null,
            'categoryTreesByOffice' => AccExpenseCategory::treeFilterOptionsByOffice(),
            'categoryFilter' => $categoryFilter > 0 ? $categoryFilter : null,
            'yearFilter' => $year > 0 ? $year : null,
            'monthFilter' => $month >= 1 && $month <= 12 ? $month : null,
            'currencyFilter' => $currency !== '' ? $currency : null,
            'settlementFilter' => $settlement !== '' ? $settlement : null,
            'expenseTypeFilter' => $expenseType !== '' ? $expenseType : null,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('accounting.expenses.create');

        $officeId = $this->resolveFormOfficeId($request->filled('acc_office_id') ? $request->integer('acc_office_id') : null);

        return view('accounting.expenses.create', $this->formSharedData($officeId));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.expenses.create');

        $validated = $this->validateExpense($request);

        try {
            $expense = DB::transaction(function () use ($validated, $request): AccExpense {
                $expense = AccExpense::query()->create($validated);
                $this->expenseService->storeAttachments($expense, $request);

                return $expense;
            });

            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->withProperties(['attributes' => $expense->toArray()])
                ->log('Created expense #'.$expense->id);

            notify()->success('Expense recorded successfully.', 'Success');

            return redirect()->route('admin.accounting.expenses.show', $expense);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Expense create failed: '.$e->getMessage());
            notify()->error('Failed to save expense.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccExpense $expense): View
    {
        Gate::authorize('accounting.expenses.show');

        $expense->load([
            'category.office',
            'attachments',
            'creator',
            'relatedExpense',
            'recoveries',
            'transferFromOffice',
            'transferToOffice',
            'asset',
            'depreciationLine',
        ]);

        $officeCode = $expense->category->office->code ?? null;
        $paymentMethods = $officeCode
            ? config('accounting.payment_methods.'.$officeCode, [])
            : [];

        return view('accounting.expenses.show', [
            'expense' => $expense,
            'categoryLabel' => $this->categoryLabel($expense->category),
            'settlements' => config('accounting.expense_settlements', []),
            'expenseTypes' => config('accounting.expense_types', []),
            'paymentMethodLabel' => $paymentMethods[$expense->payment_method] ?? $expense->payment_method,
        ]);
    }

    public function downloadAttachment(AccExpense $expense, AccExpenseAttachment $attachment): StreamedResponse
    {
        Gate::authorize('accounting.expenses.show');

        if ($attachment->acc_expense_id !== $expense->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function edit(AccExpense $expense, Request $request): View
    {
        Gate::authorize('accounting.expenses.edit');

        if ($expense->source === 'system' || $expense->is_capitalized) {
            abort(403, 'System depreciation and capitalized capex payments cannot be edited here.');
        }

        $expense->load(['category', 'attachments', 'relatedExpense']);

        $officeId = $this->resolveFormOfficeId(
            $request->filled('acc_office_id')
                ? $request->integer('acc_office_id')
                : $expense->category->acc_office_id
        );
        $shared = $this->formSharedData($officeId);
        if (! old('category_id')) {
            $shared['initialCategoryOfficeId'] = $expense->category->acc_office_id;
        }
        $shared['initialCategoryType'] = (string) (old('category_id')
            ? AccExpenseCategory::query()->whereKey((int) old('category_id'))->value('type')
            : $expense->category->type);
        if ($officeId !== null) {
            $shared['recoveryCandidates'] = $this->recoveryLinkCandidates($officeId, $expense->id);
        }

        return view('accounting.expenses.edit', array_merge(
            ['expense' => $expense],
            $shared
        ));
    }

    public function update(Request $request, AccExpense $expense): RedirectResponse
    {
        Gate::authorize('accounting.expenses.edit');

        $validated = $this->validateExpense($request, $expense);

        try {
            DB::transaction(function () use ($expense, $validated, $request): void {
                $expense->update($validated);
                $this->removeMarkedAttachments($expense, $request);
                $this->expenseService->storeAttachments($expense, $request);
            });

            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->log('Updated expense #'.$expense->id);

            notify()->success('Expense updated successfully.', 'Success');

            return redirect()->route('admin.accounting.expenses.show', $expense);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Expense update failed: '.$e->getMessage());
            notify()->error('Failed to update expense.', 'Error');

            return back()->withInput();
        }
    }

    public function capitalize(Request $request, AccExpense $expense): RedirectResponse
    {
        Gate::authorize('accounting.expenses.capitalize');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
            'depreciation_start' => ['nullable', 'date_format:Y-m'],
        ]);

        $start = ! empty($validated['depreciation_start'])
            ? Carbon::createFromFormat('Y-m', $validated['depreciation_start'])->startOfMonth()
            : null;

        try {
            $asset = $this->assetDepreciationService->capitalize(
                $expense,
                $validated['name'],
                (int) $validated['useful_life_months'],
                $start
            );

            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->log('Capitalized expense #'.$expense->id.' as asset #'.$asset->id);

            notify()->success('Asset created and depreciation schedule generated.', 'Success');

            return redirect()->route('admin.accounting.assets.show', $asset);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Capitalize expense failed: '.$e->getMessage());
            notify()->error('Failed to capitalize payment.', 'Error');

            return back()->withInput();
        }
    }

    public function destroy(AccExpense $expense): RedirectResponse
    {
        Gate::authorize('accounting.expenses.delete');

        if ($expense->is_capitalized || $expense->source === 'system') {
            notify()->error('Cannot delete capitalized capex or system depreciation rows.', 'Error');

            return back();
        }

        try {
            foreach ($expense->attachments as $attachment) {
                $this->expenseService->deleteAttachment($attachment);
            }

            activity()
                ->causedBy(Auth::user())
                ->performedOn($expense)
                ->log('Deleted expense #'.$expense->id);

            $expense->delete();

            notify()->success('Expense deleted.', 'Success');

            return redirect()->route('admin.accounting.expenses.index');
        } catch (\Throwable $e) {
            Log::error('Expense delete failed: '.$e->getMessage());
            notify()->error('Failed to delete expense.', 'Error');

            return back();
        }
    }

    public function destroyAttachment(AccExpense $expense, AccExpenseAttachment $attachment): RedirectResponse
    {
        Gate::authorize('accounting.expenses.edit');

        if ($attachment->acc_expense_id !== $expense->id) {
            abort(404);
        }

        $this->expenseService->deleteAttachment($attachment);
        notify()->success('Attachment removed.', 'Success');

        return back();
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, AccExpense>  $expenses
     * @return array<int, string>
     */
    private function categoryPathsForExpenses($expenses): array
    {
        $officeIds = collect($expenses->items())
            ->map(fn (AccExpense $expense) => $expense->category?->acc_office_id)
            ->filter()
            ->unique()
            ->values();

        if ($officeIds->isEmpty()) {
            return [];
        }

        $byOfficeId = AccExpenseCategory::query()
            ->whereIn('acc_office_id', $officeIds)
            ->get()
            ->groupBy('acc_office_id');

        $paths = [];
        foreach ($expenses as $expense) {
            $leaf = $expense->category;
            if ($leaf === null) {
                continue;
            }
            $byId = ($byOfficeId->get($leaf->acc_office_id) ?? collect())->keyBy('id');
            $paths[$expense->id] = $this->categoryTreePath($leaf, $byId);
        }

        return $paths;
    }

    private function categoryLabel(AccExpenseCategory $leaf): string
    {
        $byId = AccExpenseCategory::query()
            ->where('acc_office_id', $leaf->acc_office_id)
            ->get()
            ->keyBy('id');

        return ($leaf->office->name ?? '').' — '.$this->categoryTreePath($leaf, $byId);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, AccExpenseCategory>  $byId
     */
    private function categoryTreePath(AccExpenseCategory $leaf, $byId): string
    {
        $parts = [];
        $current = $leaf;
        while ($current) {
            array_unshift($parts, $current->name);
            $current = $current->parent_id ? $byId->get($current->parent_id) : null;
        }

        return implode(' › ', $parts);
    }

    private function removeMarkedAttachments(AccExpense $expense, Request $request): void
    {
        $ids = collect($request->input('remove_attachment_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter();

        if ($ids->isEmpty()) {
            return;
        }

        AccExpenseAttachment::query()
            ->where('acc_expense_id', $expense->id)
            ->whereIn('id', $ids)
            ->get()
            ->each(fn (AccExpenseAttachment $attachment) => $this->expenseService->deleteAttachment($attachment));
    }

    private function resolveFormOfficeId(?int $officeId): ?int
    {
        if ($officeId === null) {
            return null;
        }

        $exists = AccOffice::query()
            ->whereIn('code', config('accounting.expense_category_office_codes', []))
            ->whereKey($officeId)
            ->exists();

        return $exists ? $officeId : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formSharedData(?int $officeId): array
    {
        $officeId = $this->resolveFormOfficeId($officeId);
        $offices = AccOffice::query()->whereIn('code', config('accounting.expense_category_office_codes', []))->orderBy('code')->get();

        if ($offices->isEmpty()) {
            throw new \RuntimeException('No expense offices configured.');
        }

        $categoryId = (int) old('category_id', 0);
        $initialCategoryOfficeId = $categoryId > 0
            ? (int) AccExpenseCategory::query()->whereKey($categoryId)->value('acc_office_id')
            : ($officeId ?? 0);
        $initialCategoryType = '';
        if ($categoryId > 0) {
            $initialCategoryType = (string) AccExpenseCategory::query()->whereKey($categoryId)->value('type');
        }

        $officeIds = $offices->pluck('id');
        $categoriesMetaById = AccExpenseCategory::query()
            ->whereIn('acc_office_id', $officeIds)
            ->whereDoesntHave('children')
            ->where('is_active', true)
            ->where('is_system_fed', false)
            ->get(['id', 'type', 'default_settlement'])
            ->mapWithKeys(fn (AccExpenseCategory $category) => [(string) $category->id => [
                'type' => $category->type,
                'default_settlement' => $category->default_settlement,
            ]])
            ->all();

        return [
            'offices' => $offices,
            'officeFilter' => $officeId,
            'officeCodesById' => $offices->pluck('code', 'id')->all(),
            'initialCategoryOfficeId' => $initialCategoryOfficeId,
            'initialCategoryType' => $initialCategoryType,
            'leafCategories' => $officeId !== null
                ? AccExpenseCategory::leafSelectOptions($officeId)
                : [],
            'currencies' => config('accounting.currencies', []),
            'settlements' => config('accounting.expense_settlements', []),
            'paymentMethodsByOffice' => config('accounting.payment_methods', []),
            'expenseTypes' => config('accounting.expense_types', []),
            'expenseEntryRules' => config('accounting.expense_entry_rules', []),
            'categoriesMetaById' => $categoriesMetaById,
            'payoutChannels' => config('accounting.payout_channels', []),
            'recoveryCandidates' => $officeId !== null
                ? $this->recoveryLinkCandidates($officeId, null)
                : [],
        ];
    }

    /**
     * @return list<array{id: int, type: string, label: string}>
     */
    private function recoveryLinkCandidates(int $officeId, ?int $excludeExpenseId): array
    {
        $types = ['deposit', 'advance', 'opex'];

        return AccExpense::query()
            ->with('category')
            ->where('original_amount', '>', 0)
            ->when($excludeExpenseId, fn ($q) => $q->whereKeyNot($excludeExpenseId))
            ->whereHas('category', function ($q) use ($officeId, $types): void {
                $q->where('acc_office_id', $officeId)
                    ->whereIn('type', $types);
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(function (AccExpense $row) {
                $original = (float) $row->original_amount;
                $refunded = (float) AccExpense::query()
                    ->where('related_expense_id', $row->id)
                    ->where('original_amount', '<', 0)
                    ->sum(DB::raw('ABS(original_amount)'));
                $remaining = max(0, round($original - $refunded, 2));
                $balanceHint = $refunded > 0
                    ? ' · '.$remaining.' '.$row->currency.' remaining'
                    : '';

                return [
                    'id' => $row->id,
                    'type' => $row->category->type,
                    'label' => '#'.$row->id.' · '.$row->expense_date->format('d M Y').' · '
                        .number_format($original, 2).' '.$row->currency
                        .($row->reference ? ' · '.$row->reference : '')
                        .$balanceHint,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpense(Request $request, ?AccExpense $expense = null): array
    {
        $currencyKeys = array_keys(config('accounting.currencies', []));

        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('acc_expense_categories', 'id')],
            'expense_date' => ['required', 'date'],
            'original_amount' => ['required', 'numeric'],
            'currency' => ['required', 'string', 'size:3', Rule::in($currencyKeys)],
            'settlement' => ['required', Rule::in(AccExpense::settlements())],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:255'],
            'tax_period' => ['nullable', 'date'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'asset_reference' => ['nullable', 'string', 'max:100'],
            'counterparty' => ['nullable', 'string', 'max:255'],
            'transfer_from_office_id' => ['nullable', 'integer', Rule::exists('acc_offices', 'id')],
            'transfer_to_office_id' => ['nullable', 'integer', Rule::exists('acc_offices', 'id')],
            'related_expense_id' => ['nullable', 'integer', Rule::exists('acc_expenses', 'id')],
            'payout_channel' => ['nullable', 'string', 'max:40'],
            'payout_period' => ['nullable', 'date'],
            'payout_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer'],
        ]);

        $category = AccExpenseCategory::query()->findOrFail($validated['category_id']);
        if ($category->hasChildren()) {
            throw ValidationException::withMessages([
                'category_id' => 'Select a leaf line item, not a category group.',
            ]);
        }

        if (! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => 'This category is inactive.',
            ]);
        }

        if ($category->is_system_fed) {
            throw ValidationException::withMessages([
                'category_id' => 'This line item is system-fed and cannot be entered manually.',
            ]);
        }

        $category->loadMissing('office');
        $entryRules = AccExpense::entryRulesForType($category->type);
        $amount = (float) $validated['original_amount'];

        if (! ($entryRules['allow_netted_settlement'] ?? false) && $validated['settlement'] !== 'cash_out') {
            throw ValidationException::withMessages([
                'settlement' => 'Only cash out settlement is allowed for this transaction type.',
            ]);
        }

        $paymentMethod = trim((string) ($validated['payment_method'] ?? ''));
        if ($entryRules['require_payment_method'] ?? false) {
            if ($paymentMethod === '') {
                throw ValidationException::withMessages([
                    'payment_method' => 'Payment method is required for this transaction type.',
                ]);
            }
        }

        if ($category->type === 'transfer') {
            $paymentMethod = '';
        }

        $reference = trim((string) ($validated['reference'] ?? ''));
        if ($entryRules['require_reference'] ?? false) {
            if ($reference === '') {
                throw ValidationException::withMessages([
                    'reference' => 'Reference is required for this transaction type.',
                ]);
            }
        }

        $officeCode = $category->office->code;
        $allowedPaymentMethods = array_keys(config('accounting.payment_methods.'.$officeCode, []));
        if (
            $paymentMethod !== ''
            && ! in_array($paymentMethod, $allowedPaymentMethods, true)
        ) {
            throw ValidationException::withMessages([
                'payment_method' => 'Invalid payment method for this office.',
            ]);
        }

        $allowedOfficeIds = AccOffice::query()
            ->whereIn('code', config('accounting.expense_category_office_codes', []))
            ->pluck('id');

        $taxPeriod = null;
        if ($category->type === 'tax') {
            if (empty($validated['tax_period'])) {
                throw ValidationException::withMessages([
                    'tax_period' => 'Tax period is required for tax payments.',
                ]);
            }
            $taxPeriod = Carbon::parse($validated['tax_period'])->startOfMonth()->toDateString();
        }

        $transferFromId = $validated['transfer_from_office_id'] ?? null;
        $transferToId = $validated['transfer_to_office_id'] ?? null;
        if ($category->type === 'transfer') {
            if (! $transferFromId || ! $transferToId) {
                throw ValidationException::withMessages([
                    'transfer_from_office_id' => 'Select both from and to offices for internal transfers.',
                ]);
            }
            if ((int) $transferFromId === (int) $transferToId) {
                throw ValidationException::withMessages([
                    'transfer_to_office_id' => 'From and to office must be different.',
                ]);
            }
            if (! $allowedOfficeIds->contains((int) $transferFromId) || ! $allowedOfficeIds->contains((int) $transferToId)) {
                throw ValidationException::withMessages([
                    'transfer_from_office_id' => 'Transfer offices must be Bangladesh or United Kingdom.',
                ]);
            }
        } else {
            $transferFromId = null;
            $transferToId = null;
        }

        $relatedExpenseId = $validated['related_expense_id'] ?? null;
        $recoveryTypes = ['deposit', 'advance', 'opex'];
        if (in_array($category->type, $recoveryTypes, true)) {
            if ($amount < 0) {
                if (! $relatedExpenseId) {
                    throw ValidationException::withMessages([
                        'related_expense_id' => 'Link the original payment this refund or credit reverses.',
                    ]);
                }

                $parent = AccExpense::query()->with('category')->find($relatedExpenseId);
                if (
                    $parent === null
                    || $parent->category->type !== $category->type
                    || $parent->category->acc_office_id !== $category->acc_office_id
                    || (float) $parent->original_amount <= 0
                ) {
                    throw ValidationException::withMessages([
                        'related_expense_id' => 'Selected payment is not a valid original '.$category->type.' for this office.',
                    ]);
                }

                if ($expense !== null && (int) $relatedExpenseId === $expense->id) {
                    throw ValidationException::withMessages([
                        'related_expense_id' => 'An expense cannot be linked to itself.',
                    ]);
                }

                $parentCurrency = strtoupper((string) $parent->currency);
                $refundCurrency = strtoupper($validated['currency']);
                if ($refundCurrency !== $parentCurrency) {
                    throw ValidationException::withMessages([
                        'currency' => 'Refund currency must match the original payment ('.$parentCurrency.').',
                    ]);
                }

                $parentCap = (float) $parent->original_amount;
                $thisRefund = abs($amount);

                $alreadyRefunded = (float) AccExpense::query()
                    ->where('related_expense_id', $parent->id)
                    ->where('original_amount', '<', 0)
                    ->when($expense !== null, fn ($q) => $q->whereKeyNot($expense->id))
                    ->sum(DB::raw('ABS(original_amount)'));

                if ($alreadyRefunded + $thisRefund > $parentCap + 0.0001) {
                    $remaining = max(0, round($parentCap - $alreadyRefunded, 2));
                    throw ValidationException::withMessages([
                        'original_amount' => sprintf(
                            'Refund is %s %s but only %s %s remains on payment #%d (already refunded %s %s).',
                            number_format($thisRefund, 2),
                            $refundCurrency,
                            number_format($remaining, 2),
                            $parentCurrency,
                            $parent->id,
                            number_format($alreadyRefunded, 2),
                            $parentCurrency,
                        ),
                    ]);
                }
            } else {
                $relatedExpenseId = null;
            }
        } else {
            $relatedExpenseId = null;
        }

        $payoutChannel = null;
        $payoutPeriod = null;
        $payoutReference = null;
        $isNettedOpex = $category->type === 'opex' && $validated['settlement'] === 'netted_from_payout';
        if ($isNettedOpex) {
            $allowedChannels = array_keys(config('accounting.payout_channels', []));
            $payoutChannel = trim((string) ($validated['payout_channel'] ?? ''));
            if ($payoutChannel === '' || ! in_array($payoutChannel, $allowedChannels, true)) {
                throw ValidationException::withMessages([
                    'payout_channel' => 'Select the marketplace or processor for this netted deduction.',
                ]);
            }
            if (empty($validated['payout_period'])) {
                throw ValidationException::withMessages([
                    'payout_period' => 'Settlement period is required for netted from payout.',
                ]);
            }
            $payoutPeriod = Carbon::parse($validated['payout_period'])->startOfMonth()->toDateString();
            $payoutReference = trim((string) ($validated['payout_reference'] ?? ''));
            if ($payoutReference === '') {
                throw ValidationException::withMessages([
                    'payout_reference' => 'Settlement or statement reference is required.',
                ]);
            }
            $paymentMethod = '';
        }

        $amounts = $this->expenseService->computeAmounts(
            $validated['currency'],
            $validated['original_amount'],
            $validated['expense_date']
        );

        return [
            'category_id' => $category->id,
            'expense_date' => $validated['expense_date'],
            'period_month' => $amounts['period_month'],
            'original_amount' => $validated['original_amount'],
            'currency' => strtoupper($validated['currency']),
            'fx_rate' => $amounts['fx_rate'],
            'amount_gbp' => $amounts['amount_gbp'],
            'amount_bdt' => $amounts['amount_bdt'],
            'settlement' => $validated['settlement'],
            'payment_method' => $paymentMethod !== '' ? $paymentMethod : null,
            'reference' => $reference !== '' ? $reference : null,
            'tax_period' => $taxPeriod,
            'po_number' => $category->type === 'capex' ? ($validated['po_number'] ?? null) : null,
            'asset_reference' => $category->type === 'capex' ? ($validated['asset_reference'] ?? null) : null,
            'counterparty' => in_array($category->type, ['deposit', 'advance'], true)
                ? ($validated['counterparty'] ?? null)
                : null,
            'transfer_from_office_id' => $transferFromId,
            'transfer_to_office_id' => $transferToId,
            'related_expense_id' => $relatedExpenseId,
            'payout_channel' => $payoutChannel,
            'payout_period' => $payoutPeriod,
            'payout_reference' => $payoutReference,
            'notes' => $validated['notes'] ?? null,
            'source' => $expense?->source ?? 'manual',
            'source_ref' => $expense?->source_ref,
            'created_by' => $expense?->created_by ?? Auth::id(),
        ];
    }

    /**
     * Type totals for the expenses index (Recorded = SUM(|GBP|), same idea as dashboard spend-by-type).
     *
     * @return array<int, array{type: string, label: string, count: int, metrics: array<int, array{label: string, value: float, tone?: string, suffix?: string|null}>}>
     */
    private function typeSummariesForFilteredQuery(
        Builder $query,
        ?int $officeId,
        ?int $year,
        ?int $month,
    ): array {
        $labels = config('accounting.expense_types', []);
        $rows = $this->expenseTypeAggregateRows($query);
        $volumeSum = (float) $rows->sum(fn ($row) => (float) ($row->volume ?? 0));
        $postedDepreciation = $this->depreciationLinesAggregate($officeId, $year, $month, 'posted');
        if ($postedDepreciation === null) {
            $postedDepreciation = $this->systemDepreciationAggregate($query);
        }
        $pendingDepreciation = $this->depreciationLinesAggregate($officeId, $year, $month, 'pending');
        $systemDepreciationCategoryName = (string) config(
            'accounting.depreciation_system_category_name',
            'Depreciation expense (system)',
        );
        $systemDepreciationListUrl = route('admin.accounting.expenses.index', array_filter(array_merge(
            request()->only(['acc_office_id', 'category_id', 'year', 'month', 'currency', 'settlement']),
            ['expense_type' => 'opex', 'q' => $systemDepreciationCategoryName],
        ), fn ($v) => $v !== null && $v !== ''));

        $out = [];
        foreach ($labels as $type => $label) {
            $row = $rows->get($type);
            $volume = round((float) ($row->volume ?? 0), 4);
            $out[] = [
                'type' => $type,
                'label' => $label,
                'count' => (int) ($row->row_count ?? 0),
                'metrics' => $this->expenseTypeSummaryMetrics(
                    $type,
                    $row,
                    $volume,
                    $volumeSum,
                    $postedDepreciation,
                    $pendingDepreciation,
                    $systemDepreciationListUrl,
                    $systemDepreciationCategoryName,
                ),
            ];
        }

        return $out;
    }

    private function expenseTypeAggregateRows(Builder $query): \Illuminate\Support\Collection
    {
        return (clone $query)
            ->reorder()
            ->join('acc_expense_categories as cat', 'cat.id', '=', 'acc_expenses.category_id')
            ->select(
                'cat.type',
                DB::raw('COUNT(*) as row_count'),
                DB::raw('SUM(ABS(acc_expenses.amount_gbp)) as volume'),
                DB::raw('SUM(acc_expenses.amount_gbp) as net_total'),
                DB::raw('SUM(CASE WHEN acc_expenses.original_amount >= 0 THEN acc_expenses.amount_gbp ELSE 0 END) as cash_out'),
                DB::raw('SUM(CASE WHEN acc_expenses.original_amount < 0 THEN ABS(acc_expenses.amount_gbp) ELSE 0 END) as cash_in'),
                DB::raw('SUM(CASE WHEN acc_expenses.settlement = \'netted_from_payout\' THEN acc_expenses.amount_gbp ELSE 0 END) as netted'),
                DB::raw('SUM(CASE WHEN acc_expenses.is_capitalized = 1 THEN acc_expenses.amount_gbp ELSE 0 END) as capitalized'),
                DB::raw('SUM(CASE WHEN acc_expenses.is_capitalized = 1 THEN 1 ELSE 0 END) as capitalized_count'),
                DB::raw('SUM(CASE WHEN acc_expenses.is_capitalized = 0 AND acc_expenses.original_amount > 0 AND cat.type = \'capex\' THEN acc_expenses.amount_gbp ELSE 0 END) as pending_capex'),
                DB::raw('SUM(CASE WHEN acc_expenses.is_capitalized = 0 AND acc_expenses.original_amount > 0 AND cat.type = \'capex\' THEN 1 ELSE 0 END) as pending_capex_count'),
            )
            ->groupBy('cat.type')
            ->get()
            ->keyBy('type');
    }

    /**
     * Totals from acc_asset_depreciation_lines (posted → expense, pending → not yet in ledger).
     */
    private function depreciationLinesAggregate(
        ?int $officeId,
        ?int $year,
        ?int $month,
        string $status,
    ): ?object {
        if (! in_array($status, ['posted', 'pending', 'skipped'], true)) {
            return null;
        }

        $lineQuery = AccAssetDepreciationLine::query()
            ->where('acc_asset_depreciation_lines.status', $status)
            ->when($officeId !== null && $officeId > 0, fn ($q) => $q->whereHas(
                'asset',
                fn ($a) => $a->where('acc_office_id', $officeId),
            ))
            ->when($year !== null && $year >= 2022 && $year <= 2035, fn ($q) => $q->whereYear('period_month', $year))
            ->when($month !== null && $month >= 1 && $month <= 12, fn ($q) => $q->whereMonth('period_month', $month));

        if ($status === 'posted') {
            $lineQuery->whereNotNull('acc_expense_id');
        }

        $row = $lineQuery->select(
            DB::raw('COUNT(*) as row_count'),
            DB::raw('SUM(ABS(amount_gbp)) as volume'),
            DB::raw('SUM(amount_gbp) as net_total'),
        )->first();

        if ($row === null || (int) $row->row_count < 1) {
            return null;
        }

        return $row;
    }

    /**
     * Fallback when schedule lines are missing but system expenses exist (legacy rows).
     */
    private function systemDepreciationAggregate(Builder $query): ?object
    {
        $systemName = (string) config('accounting.depreciation_system_category_name', 'Depreciation expense (system)');

        $row = (clone $query)
            ->reorder()
            ->where('acc_expenses.source', 'system')
            ->join('acc_expense_categories as cat', 'cat.id', '=', 'acc_expenses.category_id')
            ->where(function ($q) use ($systemName) {
                $q->where('cat.name', $systemName)
                    ->orWhere('acc_expenses.reference', 'like', 'Depreciation%');
            })
            ->select(
                DB::raw('COUNT(*) as row_count'),
                DB::raw('SUM(ABS(acc_expenses.amount_gbp)) as volume'),
                DB::raw('SUM(acc_expenses.amount_gbp) as net_total'),
            )
            ->first();

        if ($row === null || (int) $row->row_count < 1) {
            return null;
        }

        return $row;
    }

    /**
     * @return array<int, array{label: string, value: float, tone?: string, suffix?: string|null}>
     */
    private function expenseTypeSummaryMetrics(
        string $type,
        ?object $row,
        float $volume,
        float $volumeSum,
        ?object $postedDepreciation = null,
        ?object $pendingDepreciation = null,
        ?string $systemDepreciationListUrl = null,
        ?string $systemDepreciationCategoryName = null,
    ): array {
        $systemDepreciationCategoryName = $systemDepreciationCategoryName
            ?: (string) config('accounting.depreciation_system_category_name', 'Depreciation expense (system)');

        $count = (int) ($row?->row_count ?? 0);
        if ($count === 0 && $volume <= 0) {
            return [];
        }

        $n = static fn (string $key) => round((float) ($row?->{$key} ?? 0), 4);
        $pct = $volumeSum > 0 ? round(($volume / $volumeSum) * 100, 1) : 0.0;

        $metrics = [
            [
                'label' => 'Recorded',
                'value' => $volume,
                'tone' => 'net',
                'suffix' => $volumeSum > 0 ? $pct.'%' : null,
            ],
        ];

        if ($type !== 'capex') {
            $cashOut = $n('cash_out');
            $cashIn = $n('cash_in');
            $net = $n('net_total');

            if ($cashOut > 0) {
                $metrics[] = ['label' => 'Cash out', 'value' => $cashOut];
            }
            if ($cashIn > 0) {
                $metrics[] = ['label' => 'Cash in', 'value' => $cashIn, 'tone' => 'in'];
            }
            if (abs($net - $cashOut) > 0.0001 || $cashIn > 0) {
                $metrics[] = ['label' => 'Net', 'value' => $net];
            }
        }

        if ($type === 'opex') {
            $netted = $n('netted');
            if ($netted > 0) {
                $metrics[] = ['label' => 'Netted payout', 'value' => $netted];
            }
            if ($postedDepreciation !== null) {
                $depCount = (int) $postedDepreciation->row_count;
                $depVol = round((float) $postedDepreciation->volume, 4);
                if ($depCount > 0 && $depVol > 0) {
                    $metrics[] = [
                        'label' => $systemDepreciationCategoryName,
                        'value' => $depVol,
                        'suffix' => $depCount.' posted',
                        'filter_url' => $systemDepreciationListUrl,
                        'label_normal' => true,
                        'hint' => 'Asset schedule lines (posted) linked to '.$systemDepreciationCategoryName,
                    ];
                }
            }
        }

        if ($type === 'capex') {
            $pending = $n('pending_capex');
            $pendingCount = (int) ($row->pending_capex_count ?? 0);
            if ($pendingCount > 0) {
                $metrics[] = ['label' => 'Pending capitalize', 'value' => $pending, 'suffix' => (string) $pendingCount];
            }
            if ($postedDepreciation !== null) {
                $depCount = (int) $postedDepreciation->row_count;
                $depVol = round((float) $postedDepreciation->volume, 4);
                if ($depCount > 0 && $depVol > 0) {
                    $metrics[] = [
                        'label' => $systemDepreciationCategoryName,
                        'value' => $depVol,
                        'suffix' => $depCount.' posted',
                        'hint' => 'From acc_asset_depreciation_lines (posted) → expense ledger',
                        'filter_url' => $systemDepreciationListUrl,
                        'label_normal' => true,
                    ];
                }
            }
            if ($pendingDepreciation !== null) {
                $pendCount = (int) $pendingDepreciation->row_count;
                $pendVol = round((float) $pendingDepreciation->volume, 4);
                if ($pendCount > 0 && $pendVol > 0) {
                    $metrics[] = [
                        'label' => 'Depreciation scheduled',
                        'value' => $pendVol,
                        'suffix' => $pendCount.' pending',
                        'hint' => 'Schedule lines not yet posted to expenses',
                        'label_normal' => true,
                    ];
                }
            }
        }

        return $metrics;
    }
}
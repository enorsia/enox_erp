<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccOffice;
use App\Services\Accounting\AccExpenseCategoryExportService;
use App\Services\Accounting\AccExpenseCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function __construct(private AccExpenseCategoryService $categoryService) {}

    public function index(Request $request): View
    {
        Gate::authorize('accounting.expense_categories.index');

        $q = $request->string('q')->trim()->toString();
        $officeId = $request->input('acc_office_id');
        $officeId = is_numeric($officeId) ? (int) $officeId : null;
        $isActiveFilter = $request->input('is_active');
        $typeKeys = array_keys(config('accounting.expense_types', []));
        $typeFilter = $request->string('type')->trim()->toString();
        $typeFilter = in_array($typeFilter, $typeKeys, true) ? $typeFilter : null;
        $settlementKeys = array_keys(config('accounting.expense_settlements', []));
        $settlementFilter = $request->string('settlement')->trim()->toString();
        $settlementFilter = in_array($settlementFilter, $settlementKeys, true) ? $settlementFilter : null;

        $isFiltered = $q !== '' || ($isActiveFilter !== null && $isActiveFilter !== '');

        if ($isFiltered) {
            $categories = $this->categoryService->getFilteredList($request->all());
            $flatList = $categories->items();
        } else {
            $categories = null;
            $flatList = $this->categoryService->getFullTreeList($officeId);
            if ($typeFilter !== null) {
                $flatList = $this->categoryService->filterFlatTreeByType($flatList, $typeFilter);
            }
            if ($settlementFilter !== null) {
                $flatList = $this->categoryService->filterFlatTreeBySettlement($flatList, $settlementFilter);
            }
        }

        $exportQuery = array_filter([
            'acc_office_id' => $officeId,
            'type' => $typeFilter,
            'settlement' => $settlementFilter,
            'q' => $q !== '' ? $q : null,
            'is_active' => ($isActiveFilter !== null && $isActiveFilter !== '') ? $isActiveFilter : null,
        ], fn ($v) => $v !== null && $v !== '');

        return view('accounting.expense_categories.index', [
            'categories' => $categories,
            'flat_list' => $flatList,
            'is_filtered' => $isFiltered,
            'stats' => $this->categoryService->getStats($officeId),
            'offices' => AccOffice::forExpenseCategories()->get(),
            'officeFilter' => $officeId,
            'typeFilter' => $typeFilter,
            'settlementFilter' => $settlementFilter,
            'expenseTypes' => config('accounting.expense_types', []),
            'expenseSettlements' => config('accounting.expense_settlements', []),
            'exportUrl' => route('admin.accounting.expense-categories.export', $exportQuery),
        ]);
    }

    public function export(Request $request, AccExpenseCategoryExportService $exportService): BinaryFileResponse
    {
        Gate::authorize('accounting.expense_categories.export');

        $q = $request->string('q')->trim()->toString();
        $officeId = $request->input('acc_office_id');
        $officeId = is_numeric($officeId) ? (int) $officeId : null;
        $isActiveFilter = $request->input('is_active');
        $typeKeys = array_keys(config('accounting.expense_types', []));
        $typeFilter = $request->string('type')->trim()->toString();
        $typeFilter = in_array($typeFilter, $typeKeys, true) ? $typeFilter : null;
        $settlementKeys = array_keys(config('accounting.expense_settlements', []));
        $settlementFilter = $request->string('settlement')->trim()->toString();
        $settlementFilter = in_array($settlementFilter, $settlementKeys, true) ? $settlementFilter : null;

        $isFiltered = $q !== '' || ($isActiveFilter !== null && $isActiveFilter !== '');

        if ($isFiltered) {
            $type = trim((string) $request->input('type', ''));
            $settlement = trim((string) $request->input('settlement', ''));

            $categories = AccExpenseCategory::query()
                ->with(['office', 'parent'])
                ->when($officeId !== null, fn ($query) => $query->where('acc_office_id', $officeId))
                ->when($isActiveFilter !== null && $isActiveFilter !== '', fn ($query) => $query->where('is_active', (bool) $isActiveFilter))
                ->when($type !== '' && in_array($type, $typeKeys, true), fn ($query) => $query->where('type', $type))
                ->when($settlement !== '' && in_array($settlement, $settlementKeys, true), fn ($query) => $query->where('default_settlement', $settlement))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($inner) use ($q) {
                        $inner->where('name', 'like', '%'.$q.'%')
                            ->orWhere('code', 'like', '%'.$q.'%');
                    });
                })
                ->orderBy('sort')
                ->orderBy('name')
                ->get()
                ->all();

            foreach ($categories as $category) {
                $category->depth = 0;
            }

            $filterSummary = $q !== '' ? 'Search: '.$q : 'Filtered categories';
        } else {
            $categories = $this->categoryService->getFullTreeList($officeId);
            if ($typeFilter !== null) {
                $categories = $this->categoryService->filterFlatTreeByType($categories, $typeFilter);
            }
            if ($settlementFilter !== null) {
                $categories = $this->categoryService->filterFlatTreeBySettlement($categories, $settlementFilter);
            }

            $filterSummary = 'All categories (full hierarchy)';
        }

        return $exportService->download($categories, $filterSummary);
    }

    public function create(Request $request): View
    {
        Gate::authorize('accounting.expense_categories.create');

        $officeId = $request->integer('acc_office_id') ?: null;
        $parentId = $request->integer('parent_id') ?: null;
        $parent = $parentId ? AccExpenseCategory::query()->find($parentId) : null;

        if ($parent) {
            $officeId = $parent->acc_office_id;
        }

        $nextCode = null;
        if ($officeId && AccOffice::forExpenseCategories()->whereKey($officeId)->exists()) {
            try {
                $nextCode = AccExpenseCategory::generateNextCode($officeId);
            } catch (\Throwable) {
                $nextCode = null;
            }
        }

        return view('accounting.expense_categories.create', [
            'offices' => AccOffice::forExpenseCategories()->get(),
            'parentOptions' => $officeId ? AccExpenseCategory::parentSelectOptions($officeId) : [],
            'selectedOfficeId' => $officeId,
            'parent' => $parent,
            'nextCode' => $nextCode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.expense_categories.create');

        $validated = $this->validateCategory($request);
        $parent = ! empty($validated['parent_id'])
            ? AccExpenseCategory::query()->findOrFail($validated['parent_id'])
            : null;

        if ($parent) {
            $validated = array_merge($parent->inheritableAttributes(), $validated);
            $validated['acc_office_id'] = $parent->acc_office_id;
        }

        $validated = $this->normalizeBooleansAndRecurring($validated, $request);

        try {
            $category = DB::transaction(function () use ($validated) {
                $code = AccExpenseCategory::generateNextCode((int) $validated['acc_office_id']);
                $validated['code'] = $code;

                return AccExpenseCategory::create($validated);
            });

            activity()
                ->causedBy(Auth::user())
                ->performedOn($category)
                ->withProperties(['attributes' => $category->toArray()])
                ->log('Created expense category: ' . $category->name . ' (Code: ' . $category->code . ')');

            notify()->success('Expense category created successfully.', 'Success');

            return redirect()->route('admin.accounting.expense-categories.index', [
                'acc_office_id' => $category->acc_office_id,
            ]);
        } catch (\InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Error');

            return back()->withInput();
        } catch (\Throwable $e) {
            Log::error('Expense category create failed: ' . $e->getMessage());
            notify()->error('Failed to create expense category.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccExpenseCategory $expenseCategory): View
    {
        Gate::authorize('accounting.expense_categories.show');

        $expenseCategory->load([
            'office',
            'parent',
            'children' => fn ($q) => $q->orderBy('sort')->orderBy('name'),
        ]);

        $breadcrumbs = [];
        $current = $expenseCategory->parent;
        while ($current) {
            array_unshift($breadcrumbs, $current);
            $current = $current->parent;
            if ($current) {
                $current->load('parent');
            }
        }

        $siblingsCount = AccExpenseCategory::query()
            ->where('parent_id', $expenseCategory->parent_id)
            ->where('acc_office_id', $expenseCategory->acc_office_id)
            ->whereKeyNot($expenseCategory->id)
            ->count();

        return view('accounting.expense_categories.show', [
            'category' => $expenseCategory,
            'breadcrumbs' => $breadcrumbs,
            'siblingsCount' => $siblingsCount,
        ]);
    }

    public function edit(AccExpenseCategory $expenseCategory): View
    {
        Gate::authorize('accounting.expense_categories.edit');

        $canManageSystem = Gate::allows('accounting.expense_categories.manage_system');

        return view('accounting.expense_categories.edit', [
            'category' => $expenseCategory,
            'offices' => AccOffice::forExpenseCategories()->get(),
            'parentOptions' => AccExpenseCategory::parentSelectOptions(
                $expenseCategory->acc_office_id,
                $expenseCategory->id
            ),
            'readOnly' => $expenseCategory->isSystemFed() && ! $canManageSystem,
        ]);
    }

    public function update(Request $request, AccExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('accounting.expense_categories.edit');

        if ($expenseCategory->isSystemFed() && ! Gate::allows('accounting.expense_categories.manage_system')) {
            notify()->error('System-fed categories cannot be modified without manage system permission.', 'Forbidden');

            return back();
        }

        $validated = $this->validateCategory($request, $expenseCategory);
        $validated = $this->normalizeBooleansAndRecurring($validated, $request);

        try {
            $oldValues = $expenseCategory->only(array_keys($validated));
            $expenseCategory->update($validated);
            $newValues = $expenseCategory->only(array_keys($validated));

            $changes = array_filter(
                $newValues,
                fn ($value, $key) => $value != $oldValues[$key],
                ARRAY_FILTER_USE_BOTH
            );

            if ($changes !== []) {
                activity()
                    ->causedBy(Auth::user())
                    ->performedOn($expenseCategory)
                    ->withProperties(['old' => $oldValues, 'attributes' => $newValues])
                    ->log('Updated expense category: ' . $expenseCategory->name);
            }

            notify()->success('Expense category updated successfully.', 'Success');

            return redirect()->route('admin.accounting.expense-categories.index', [
                'acc_office_id' => $expenseCategory->acc_office_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Expense category update failed: ' . $e->getMessage());
            notify()->error('Failed to update expense category.', 'Error');

            return back()->withInput();
        }
    }

    public function destroy(AccExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('accounting.expense_categories.delete');

        if ($expenseCategory->isSystemFed() && ! Gate::allows('accounting.expense_categories.manage_system')) {
            notify()->error('System-fed categories cannot be deleted without manage system permission.', 'Forbidden');

            return back();
        }

        if ($expenseCategory->hasChildren()) {
            notify()->error('Cannot delete a category that has children.', 'Error');

            return back();
        }

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($expenseCategory)
                ->withProperties(['name' => $expenseCategory->name, 'code' => $expenseCategory->code])
                ->log('Deleted expense category: ' . $expenseCategory->name);

            $officeId = $expenseCategory->acc_office_id;
            $expenseCategory->delete();

            notify()->success('Expense category deleted successfully.', 'Success');

            return redirect()->route('admin.accounting.expense-categories.index', [
                'acc_office_id' => $officeId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Expense category delete failed: ' . $e->getMessage());
            notify()->error('Failed to delete expense category.', 'Error');

            return back();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?AccExpenseCategory $category = null): array
    {
        $categoryId = $category?->id;
        $officeId = (int) $request->input('acc_office_id');
        $parentId = $request->input('parent_id');
        $parentId = $parentId !== null && $parentId !== '' ? (int) $parentId : null;

        $allowedOfficeIds = AccOffice::forExpenseCategories()->pluck('id')->all();

        if ($category) {
            $officeId = $category->acc_office_id;
        }

        $validated = $request->validate([
            'acc_office_id' => [
                $category ? 'prohibited' : 'required',
                'integer',
                Rule::in($allowedOfficeIds),
            ],
            'name' => ['required', 'string', 'max:255'],
            'code' => $category ? ['prohibited'] : ['prohibited'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'parent_id' => ['nullable', 'integer', Rule::exists('acc_expense_categories', 'id')],
            'type' => ['required', Rule::in(AccExpenseCategory::types())],
            'default_settlement' => ['required', Rule::in(AccExpenseCategory::settlements())],
            'is_recurring' => ['nullable', 'in:on,off'],
            'recurring_amount' => ['nullable', 'numeric', 'min:0'],
            'recurring_currency' => ['nullable', 'string', 'size:3'],
            'is_system_fed' => ['nullable', 'in:on,off'],
            'is_active' => ['nullable', 'in:on,off'],
        ]);

        if (! $category) {
            $officeId = (int) $validated['acc_office_id'];
        }

        $validated['sort'] = (int) ($validated['sort'] ?? 0);
        $validated['acc_office_id'] = $officeId;
        $validated['parent_id'] = $parentId;

        if (AccExpenseCategory::parentWouldCreateCycle($categoryId, $parentId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'parent_id' => 'Invalid parent: would create a circular hierarchy or self-reference.',
            ]);
        }

        if ($parentId) {
            $parent = AccExpenseCategory::query()->findOrFail($parentId);

            if ($parent->acc_office_id !== $officeId) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'Parent category must belong to the same office.',
                ]);
            }
        }

        $nameQuery = AccExpenseCategory::query()
            ->where('acc_office_id', $officeId)
            ->where('name', $validated['name']);

        if ($parentId) {
            $nameQuery->where('parent_id', $parentId);
        } else {
            $nameQuery->whereNull('parent_id');
        }

        if ($categoryId) {
            $nameQuery->whereKeyNot($categoryId);
        }

        if ($nameQuery->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => 'A category with this name already exists under the same parent in this office.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeBooleansAndRecurring(array $validated, Request $request): array
    {
        $validated['is_recurring'] = $request->boolean('is_recurring');
        $validated['is_system_fed'] = $request->boolean('is_system_fed');
        $validated['is_active'] = $request->boolean('is_active');

        if (! $validated['is_recurring']) {
            $validated['recurring_amount'] = null;
            $validated['recurring_currency'] = null;
        } else {
            $validated['recurring_currency'] = isset($validated['recurring_currency'])
                ? strtoupper((string) $validated['recurring_currency'])
                : null;
        }

        return $validated;
    }
}
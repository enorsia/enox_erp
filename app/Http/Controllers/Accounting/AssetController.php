<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAsset;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccOffice;
use App\Services\Accounting\AccAssetDepreciationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(private AccAssetDepreciationService $depreciationService) {}

    public function index(Request $request): View
    {
        Gate::authorize('accounting.assets.index');

        $query = AccAsset::query()
            ->with(['office', 'sourceExpense.category.office', 'lastPostedDepreciationLine'])
            ->withCount([
                'depreciationLines as paid_depreciation_count' => fn ($q) => $q->where('status', 'posted'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $officeId = $request->integer('acc_office_id');
        if ($officeId > 0) {
            $query->where('acc_office_id', $officeId);
        }

        $categoryFilter = $request->integer('category_id');
        if ($categoryFilter > 0) {
            $categoryIds = AccExpenseCategory::expenseFilterCategoryIds($categoryFilter);
            if ($categoryIds !== null) {
                if ($officeId > 0) {
                    $filterRoot = AccExpenseCategory::query()->find($categoryFilter);
                    if ($filterRoot !== null && $filterRoot->acc_office_id === $officeId) {
                        $query->whereHas('sourceExpense', fn ($q) => $q->whereIn('category_id', $categoryIds));
                    }
                } else {
                    $query->whereHas('sourceExpense', fn ($q) => $q->whereIn('category_id', $categoryIds));
                }
            }
        }

        $status = $request->string('status')->trim()->toString();
        if ($status !== '' && in_array($status, ['active', 'fully_depreciated', 'disposed'], true)) {
            $query->where('status', $status);
        }

        $search = $request->string('q')->trim()->toString();
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('sourceExpense', function ($exp) use ($search): void {
                        $exp->where('reference', 'like', '%'.$search.'%')
                            ->orWhere('notes', 'like', '%'.$search.'%')
                            ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$search.'%'));
                    });
            });
        }

        $assets = $query->paginate(20)->withQueryString();

        return view('accounting.assets.index', [
            'assets' => $assets,
            'categoryPaths' => $this->categoryPathsForAssets($assets),
            'start' => ($assets->currentPage() - 1) * $assets->perPage() + 1,
            'offices' => AccOffice::query()->whereIn('code', config('accounting.expense_category_office_codes', []))->orderBy('code')->get(),
            'officeFilter' => $officeId > 0 ? $officeId : null,
            'statusFilter' => $status !== '' ? $status : null,
            'categoryTreesByOffice' => AccExpenseCategory::treeFilterOptionsByOffice(),
            'categoryFilter' => $categoryFilter > 0 ? $categoryFilter : null,
        ]);
    }

    public function show(AccAsset $asset): View
    {
        Gate::authorize('accounting.assets.show');

        $asset->load(['office', 'sourceExpense.category', 'depreciationLines' => fn ($q) => $q->orderBy('period_month')]);

        return view('accounting.assets.show', [
            'asset' => $asset,
        ]);
    }

    public function postDepreciationForm(): View
    {
        Gate::authorize('accounting.assets.post_depreciation');

        return view('accounting.assets.post_depreciation', [
            'offices' => AccOffice::query()->whereIn('code', config('accounting.expense_category_office_codes', []))->orderBy('code')->get(),
            'years' => range(2022, 2035),
            'months' => config('constants.months', []),
        ]);
    }

    public function postDepreciation(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.assets.post_depreciation');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2022', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'acc_office_id' => ['nullable', 'integer'],
        ]);

        $period = Carbon::create((int) $validated['year'], (int) $validated['month'], 1)->startOfMonth();
        $officeId = ! empty($validated['acc_office_id']) ? (int) $validated['acc_office_id'] : null;

        try {
            $result = $this->depreciationService->postDepreciationForPeriod($period, $officeId);
        } catch (ValidationException $e) {
            throw $e;
        }

        notify()->success(
            'Posted '.$result['posted'].' depreciation line(s) for '.$period->format('F Y').($result['skipped'] ? ' ('.$result['skipped'].' skipped).' : '.'),
            'Success'
        );

        return redirect()->route('admin.accounting.assets.index');
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, AccAsset>  $assets
     * @return array<int, string>
     */
    private function categoryPathsForAssets($assets): array
    {
        $officeIds = collect($assets->items())
            ->map(fn (AccAsset $asset) => $asset->sourceExpense?->category?->acc_office_id)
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
        foreach ($assets as $asset) {
            $leaf = $asset->sourceExpense?->category;
            if ($leaf === null) {
                continue;
            }
            $byId = ($byOfficeId->get($leaf->acc_office_id) ?? collect())->keyBy('id');
            $paths[$asset->id] = $this->categoryTreePath($leaf, $byId);
        }

        return $paths;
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
}
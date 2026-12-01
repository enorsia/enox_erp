<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAsset;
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

        $officeId = $request->integer('acc_office_id');
        $status = $request->string('status')->trim()->toString();

        $assets = AccAsset::query()
            ->with(['office', 'sourceExpense.category'])
            ->when($officeId > 0, fn ($q) => $q->where('acc_office_id', $officeId))
            ->when($status !== '' && in_array($status, ['active', 'fully_depreciated', 'disposed'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('accounting.assets.index', [
            'assets' => $assets,
            'offices' => AccOffice::query()->whereIn('code', config('accounting.expense_category_office_codes', []))->orderBy('code')->get(),
            'officeFilter' => $officeId > 0 ? $officeId : null,
            'statusFilter' => $status !== '' ? $status : null,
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
}
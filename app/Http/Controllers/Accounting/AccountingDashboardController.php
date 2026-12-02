<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccOffice;
use App\Services\Accounting\AccAccountingDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountingDashboardController extends Controller
{
    public function __construct(private AccAccountingDashboardService $dashboardService) {}

    public function index(Request $request): View
    {
        Gate::authorize('accounting.expenses.index');

        $dashboard = $this->dashboardService->build($request);

        return view('accounting.dashboard.index', [
            'dashboard' => $dashboard,
            'offices' => AccOffice::query()
                ->whereIn('code', config('accounting.expense_category_office_codes', []))
                ->orderBy('code')
                ->get(),
            'years' => range((int) now()->format('Y') - 2, (int) now()->format('Y') + 1),
            'months' => config('constants.months', []),
            'periodPreset' => $request->string('period')->trim()->toString() ?: ($dashboard['period']['preset'] ?? 'this_month'),
            'compareMode' => $request->string('compare')->trim()->toString() ?: 'prior_period',
            'yearFilter' => $request->integer('year') ?: null,
            'monthFilter' => $request->integer('month') ?: null,
        ]);
    }
}
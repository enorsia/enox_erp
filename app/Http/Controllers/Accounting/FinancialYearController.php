<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class FinancialYearController extends Controller
{
    public function index(): View
    {
        Gate::authorize('accounting.financial_years.index');

        $years = AccFinancialYear::query()
            ->withCount('periods')
            ->orderByDesc('start_date')
            ->paginate($this->perPage);

        return view('accounting.financial-years.index', compact('years'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.financial_years.create');

        $suggestedStart = AccFinancialYear::suggestedNextStartDate();

        return view('accounting.financial-years.create', compact('suggestedStart'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.create');

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
        ]);

        try {
            $year = AccFinancialYear::createWithPeriods($validated['start_date']);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($year)
                ->log('Created financial year: ' . $year->name);

            notify()->success('Financial year ' . $year->name . ' created with 12 periods.', 'Success');

            return redirect()->route('admin.accounting.financial-years.show', $year);
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Validation');

            return back()->withInput();
        } catch (Throwable $e) {
            Log::error('Failed to create financial year', [
                'message' => $e->getMessage(),
                'input' => $request->except(['_token']),
            ]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccFinancialYear $financialYear): View
    {
        Gate::authorize('accounting.financial_years.show');

        $financialYear->load(['periods.bdtExchangeRate']);

        return view('accounting.financial-years.show', ['year' => $financialYear]);
    }

    public function closePeriod(Request $request, AccFiscalPeriod $fiscalPeriod): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $fiscalPeriod->closePeriod((int) Auth::id());

        return $this->workflowResponse($result, $fiscalPeriod->financial_year_id);
    }

    public function reopenPeriod(AccFiscalPeriod $fiscalPeriod): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $fiscalPeriod->reopenPeriod((int) Auth::id());

        return $this->workflowResponse($result, $fiscalPeriod->financial_year_id);
    }

    public function lockPeriod(AccFiscalPeriod $fiscalPeriod): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $fiscalPeriod->lockPeriod((int) Auth::id());

        return $this->workflowResponse($result, $fiscalPeriod->financial_year_id);
    }

    public function closeYear(AccFinancialYear $financialYear): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $financialYear->closeYear((int) Auth::id());

        return $this->workflowResponse($result, $financialYear->id);
    }

    public function reopenYear(AccFinancialYear $financialYear): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $financialYear->reopenYear((int) Auth::id());

        return $this->workflowResponse($result, $financialYear->id);
    }

    public function lockYear(AccFinancialYear $financialYear): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.manage');

        $result = $financialYear->lockYear((int) Auth::id());

        return $this->workflowResponse($result, $financialYear->id);
    }

    private function workflowResponse(array $result, int $yearId): RedirectResponse
    {
        if ($result['ok']) {
            notify()->success($result['message'], 'Success');
        } else {
            notify()->error($result['message'], 'Cannot continue');
        }

        return redirect()->route('admin.accounting.financial-years.show', $yearId);
    }
}
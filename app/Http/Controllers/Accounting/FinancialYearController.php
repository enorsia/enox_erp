<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class FinancialYearController extends Controller
{
    public function index(): View
    {
        Gate::authorize('accounting.financial_years.index');

        $years = AccFinancialYear::query()
            ->orderByDesc('start_date')
            ->paginate($this->perPage);

        return view('accounting.financial-years.index', compact('years'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.financial_years.create');

        $startDate = old('start_date', AccFinancialYear::suggestedNextStartDate());

        return view('accounting.financial-years.create', compact('startDate'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.financial_years.create');

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();

        if ((int) $start->month !== 10 || (int) $start->day !== 1) {
            return back()->withInput()->withErrors([
                'start_date' => 'Financial year must start on 1 October.',
            ]);
        }

        $end = $start->copy()->addYear()->subDay();

        if (AccFinancialYear::query()
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->exists()) {
            return back()->withInput()->withErrors([
                'start_date' => 'This date range overlaps an existing financial year.',
            ]);
        }

        $latest = AccFinancialYear::query()->orderByDesc('end_date')->first();

        if ($latest && $latest->end_date->copy()->addDay()->toDateString() !== $start->toDateString()) {
            return back()->withInput()->withErrors([
                'start_date' => 'There must be no gap: the new year must start the day after '
                    . $latest->name . ' ends (' . $latest->end_date->format('j F Y') . ').',
            ]);
        }

        try {
            $year = DB::transaction(function () use ($start, $end) {
                $year = AccFinancialYear::query()->create([
                    'name' => 'FY ' . $start->year . '–' . $end->year,
                    'year_label' => (string) $start->year,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => 'open',
                ]);

                for ($n = 1; $n <= 12; $n++) {
                    $periodStart = $start->copy()->addMonths($n - 1);
                    AccFiscalPeriod::query()->create([
                        'financial_year_id' => $year->id,
                        'period_number' => $n,
                        'name' => $periodStart->format('F Y'),
                        'start_date' => $periodStart,
                        'end_date' => $periodStart->copy()->endOfMonth(),
                        'status' => 'open',
                    ]);
                }

                return $year;
            });

            notify()->success('Financial year ' . $year->name . ' created with 12 periods.', 'Success');

            return redirect()->route('admin.accounting.financial-years.show', $year);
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

        $year = $financialYear;
        $periods = $year->periods;
        $periodCount = $periods->count();
        $yearIsOpen = $year->status === 'open';

        return view('accounting.financial-years.show', compact(
            'year',
            'periods',
            'periodCount',
            'yearIsOpen',
        ));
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
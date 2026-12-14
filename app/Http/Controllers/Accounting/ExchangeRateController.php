<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccExchangeRate;
use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class ExchangeRateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.exchange_rates.index');

        $financialYearId = $request->integer('financial_year_id') ?: null;

        $rates = AccExchangeRate::query()
            ->select('acc_exchange_rates.*')
            ->join('acc_fiscal_periods', 'acc_fiscal_periods.id', '=', 'acc_exchange_rates.fiscal_period_id')
            ->with(['fiscalPeriod.financialYear'])
            ->where('acc_exchange_rates.currency_code', AccExchangeRate::CURRENCY_BDT)
            ->when($financialYearId, fn ($q) => $q->where('acc_fiscal_periods.financial_year_id', $financialYearId))
            ->orderByDesc('acc_fiscal_periods.start_date')
            ->paginate($this->perPage)
            ->withQueryString();

        $financialYears = AccFinancialYear::query()->orderByDesc('start_date')->get(['id', 'name']);

        return view('accounting.exchange-rates.index', compact('rates', 'financialYears', 'financialYearId'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.exchange_rates.create');

        $periods = $this->periodsAvailableForNewRate();

        return view('accounting.exchange-rates.create', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.exchange_rates.create');

        $validated = $this->validateRate($request);

        try {
            $rate = AccExchangeRate::createBdtRate(
                (int) $validated['fiscal_period_id'],
                (float) $validated['bdt_per_gbp'],
                $validated['note'] ?? null,
                (int) Auth::id(),
                $request->boolean('approve_now')
            );

            activity()
                ->causedBy(Auth::user())
                ->performedOn($rate)
                ->log('Created BDT exchange rate for period ' . $rate->fiscalPeriod->name);

            notify()->success('Exchange rate saved.', 'Success');

            return redirect()->route('admin.accounting.exchange-rates.index');
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Validation');

            return back()->withInput();
        } catch (Throwable $e) {
            Log::error('Failed to create exchange rate', ['message' => $e->getMessage()]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    public function edit(AccExchangeRate $exchangeRate): View
    {
        Gate::authorize('accounting.exchange_rates.edit');

        $exchangeRate->load('fiscalPeriod.financialYear');

        return view('accounting.exchange-rates.edit', [
            'rate' => $exchangeRate,
            'bdtPerGbp' => old('bdt_per_gbp', $exchangeRate->bdtPerGbpDisplay()),
        ]);
    }

    public function update(Request $request, AccExchangeRate $exchangeRate): RedirectResponse
    {
        Gate::authorize('accounting.exchange_rates.edit');

        $validated = $this->validateRate($request, $exchangeRate);

        try {
            $exchangeRate->updateBdtRate(
                (float) $validated['bdt_per_gbp'],
                $validated['note'] ?? null,
                (int) Auth::id(),
                $request->boolean('approve_now')
            );

            $exchangeRate->load('fiscalPeriod');

            activity()
                ->causedBy(Auth::user())
                ->performedOn($exchangeRate)
                ->log('Updated BDT exchange rate for period ' . $exchangeRate->fiscalPeriod->name);

            notify()->success('Exchange rate updated.', 'Success');

            return redirect()->route('admin.accounting.exchange-rates.index');
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Validation');

            return back()->withInput();
        } catch (Throwable $e) {
            Log::error('Failed to update exchange rate', ['message' => $e->getMessage()]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    public function approve(AccExchangeRate $exchangeRate): RedirectResponse
    {
        Gate::authorize('accounting.exchange_rates.approve');

        if ($exchangeRate->isApproved()) {
            notify()->error('This rate is already approved.', 'Notice');

            return back();
        }

        $exchangeRate->load('fiscalPeriod');
        $exchangeRate->approve((int) Auth::id());

        activity()
            ->causedBy(Auth::user())
            ->performedOn($exchangeRate)
            ->log('Approved BDT exchange rate for period ' . $exchangeRate->fiscalPeriod->name);

        notify()->success('Exchange rate approved.', 'Success');

        return redirect()->route('admin.accounting.exchange-rates.index');
    }

    private function validateRate(Request $request, ?AccExchangeRate $existing = null): array
    {
        $rules = [
            'bdt_per_gbp' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'approve_now' => ['sometimes', 'boolean'],
        ];

        if ($existing === null) {
            $rules['fiscal_period_id'] = [
                'required',
                'integer',
                'exists:acc_fiscal_periods,id',
                Rule::unique('acc_exchange_rates', 'fiscal_period_id')
                    ->where('currency_code', AccExchangeRate::CURRENCY_BDT),
            ];
        }

        return $request->validate($rules);
    }

    private function periodsAvailableForNewRate()
    {
        $used = AccExchangeRate::query()
            ->where('currency_code', AccExchangeRate::CURRENCY_BDT)
            ->pluck('fiscal_period_id');

        return AccFiscalPeriod::query()
            ->with('financialYear')
            ->whereNotIn('id', $used)
            ->orderByDesc('start_date')
            ->get();
    }
}
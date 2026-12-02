<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccFxRate;
use App\Services\Accounting\AccFxRateExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FxRateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.fx_rates.index');

        $allowed = AccFxRate::allowedCurrencies();
        $currency = strtoupper($request->string('currency')->trim()->toString());

        $query = AccFxRate::query()->orderByDesc('period_month')->orderBy('currency');

        if ($currency !== '' && in_array($currency, $allowed, true)) {
            $query->where('currency', $currency);
        }

        $year = $request->integer('year');
        if ($year >= 2022 && $year <= 2035) {
            $query->whereYear('period_month', $year);
        }

        $month = $request->integer('month');
        if ($month >= 1 && $month <= 12) {
            $query->whereMonth('period_month', $month);
        }

        $fxRates = $query->paginate(20)->withQueryString();
        $currencies = config('accounting.fx_rate_currencies', []);
        $monthFilter = $month >= 1 && $month <= 12 ? $month : null;
        $yearFilter = $year >= 2022 && $year <= 2035 ? $year : null;
        $currencyFilter = ($currency !== '' && in_array($currency, $allowed, true)) ? $currency : null;

        $exportQuery = array_filter([
            'currency' => $currencyFilter,
            'year' => $yearFilter,
            'month' => $monthFilter,
        ], fn ($v) => $v !== null && $v !== '');

        return view('accounting.fx_rates.index', [
            'fxRates' => $fxRates,
            'start' => ($fxRates->currentPage() - 1) * $fxRates->perPage() + 1,
            'currencies' => $currencies,
            'years' => $this->yearOptions(),
            'months' => config('constants.months', []),
            'currencyFilter' => $currencyFilter,
            'yearFilter' => $yearFilter,
            'monthFilter' => $monthFilter,
            'exportUrl' => route('admin.accounting.fx-rates.export', $exportQuery),
        ]);
    }

    public function export(Request $request, AccFxRateExportService $exportService): BinaryFileResponse
    {
        Gate::authorize('accounting.fx_rates.export');

        $allowed = AccFxRate::allowedCurrencies();
        $currency = strtoupper($request->string('currency')->trim()->toString());
        $year = $request->integer('year');
        $month = $request->integer('month');
        $months = config('constants.months', []);

        $query = AccFxRate::query()->orderByDesc('period_month')->orderBy('currency');

        if ($currency !== '' && in_array($currency, $allowed, true)) {
            $query->where('currency', $currency);
        }

        if ($year >= 2022 && $year <= 2035) {
            $query->whereYear('period_month', $year);
        }

        if ($month >= 1 && $month <= 12) {
            $query->whereMonth('period_month', $month);
        }

        $rates = $query->get()->all();

        $parts = [];
        if ($currency !== '' && in_array($currency, $allowed, true)) {
            $parts[] = 'Currency: '.$currency;
        }
        if ($year >= 2022 && $year <= 2035) {
            $parts[] = 'Year: '.$year;
        }
        if ($month >= 1 && $month <= 12) {
            $parts[] = 'Month: '.($months[$month] ?? $month);
        }

        $filterSummary = $parts === [] ? 'All conversion rates' : implode(' · ', $parts);

        return $exportService->download($rates, $filterSummary);
    }

    public function create(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.fx_rates.create');

        $params = array_filter([
            'currency' => $request->string('currency')->trim()->toString(),
            'year' => $request->input('year'),
            'return_url' => $request->input('return_url'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->route('admin.accounting.fx-rates.year.edit', $params);
    }

    public function editYear(Request $request): View
    {
        abort_unless(
            Gate::any(['accounting.fx_rates.create', 'accounting.fx_rates.edit']),
            403
        );

        return $this->yearFormView($request);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            Gate::any(['accounting.fx_rates.create', 'accounting.fx_rates.edit']),
            403
        );

        return $this->persistYearRates($request);
    }

    public function saveYear(Request $request): RedirectResponse
    {
        return $this->store($request);
    }

    public function show(AccFxRate $fxRate): View
    {
        Gate::authorize('accounting.fx_rates.show');

        return view('accounting.fx_rates.show', [
            'fxRate' => $fxRate,
            'currencyLabel' => $fxRate->currencyLabel(),
        ]);
    }

    public function edit(AccFxRate $fxRate): View
    {
        Gate::authorize('accounting.fx_rates.edit');

        return view('accounting.fx_rates.edit', array_merge(
            ['fxRate' => $fxRate],
            $this->formSharedData()
        ));
    }

    public function update(Request $request, AccFxRate $fxRate): RedirectResponse
    {
        Gate::authorize('accounting.fx_rates.edit');

        $validated = $this->validateFxRate($request, $fxRate);

        try {
            $oldValues = $fxRate->only(['currency', 'period_month', 'units_per_gbp', 'source']);
            $fxRate->update($validated);
            $newValues = $fxRate->only(['currency', 'period_month', 'units_per_gbp', 'source']);

            $changes = array_filter(
                $newValues,
                fn ($value, $key) => $value != $oldValues[$key],
                ARRAY_FILTER_USE_BOTH
            );

            if ($changes !== []) {
                activity()
                    ->causedBy(Auth::user())
                    ->performedOn($fxRate)
                    ->withProperties(['old' => $oldValues, 'attributes' => $newValues])
                    ->log('Updated FX rate: ' . $fxRate->currency . ' ' . $fxRate->period_month->format('Y-m'));
            }

            notify()->success('Conversion rate updated successfully.', 'Success');

            return redirect()->route('admin.accounting.fx-rates.index', array_filter([
                'currency' => $fxRate->currency,
                'year' => $fxRate->period_month?->year,
                'month' => $fxRate->period_month?->month,
            ]));
        } catch (\Throwable $e) {
            Log::error('FX rate update failed: ' . $e->getMessage());
            notify()->error('Failed to update conversion rate.', 'Error');

            return back()->withInput();
        }
    }

    public function destroy(AccFxRate $fxRate): RedirectResponse
    {
        Gate::authorize('accounting.fx_rates.delete');

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($fxRate)
                ->withProperties([
                    'currency' => $fxRate->currency,
                    'period_month' => $fxRate->period_month?->toDateString(),
                ])
                ->log('Deleted FX rate: ' . $fxRate->currency . ' ' . $fxRate->period_month->format('Y-m'));

            $fxRate->delete();

            notify()->success('Conversion rate deleted successfully.', 'Success');

            return back();
        } catch (\Throwable $e) {
            Log::error('FX rate delete failed: ' . $e->getMessage());
            notify()->error('Failed to delete conversion rate.', 'Error');

            return back();
        }
    }

    private function yearFormView(Request $request): View
    {
        $currencies = config('accounting.fx_rate_currencies', []);
        $defaultCode = array_key_first($currencies) ?: 'BDT';

        $currency = strtoupper(old('currency', $request->string('currency')->trim()->toString()) ?: $defaultCode);
        if (! in_array($currency, AccFxRate::allowedCurrencies(), true)) {
            $currency = $defaultCode;
        }

        $year = (int) old('year', $request->input('year', now()->year));
        $year = min(2035, max(2022, $year));

        $existingRates = AccFxRate::query()
            ->where('currency', $currency)
            ->whereYear('period_month', $year)
            ->get()
            ->keyBy(fn (AccFxRate $rate) => (int) $rate->period_month->format('n'));

        return view('accounting.fx_rates.year', array_merge($this->formSharedData(), [
            'pageTitle' => 'Year conversion rates',
            'pageDescription' => 'Choose currency and year, then Load year. Saved months appear in the grid — fill empty months or change existing values. Leave a month blank to skip it on save.',
            'loadRoute' => route('admin.accounting.fx-rates.year.edit'),
            'saveRoute' => route('admin.accounting.fx-rates.year.store'),
            'submitLabel' => 'Save rates',
            'selectedCurrency' => $currency,
            'selectedYear' => $year,
            'existingRates' => $existingRates,
        ]));
    }

    private function persistYearRates(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'size:3', Rule::in(AccFxRate::allowedCurrencies())],
            'year' => ['required', 'integer', 'min:2022', 'max:2035'],
            'source' => ['nullable', 'string', 'max:50'],
            'rates' => ['nullable', 'array'],
            'rates.*' => ['nullable', 'numeric', 'gt:0', 'max:999999999.999999'],
        ]);

        $currency = strtoupper($validated['currency']);
        $year = (int) $validated['year'];
        $source = $validated['source'] ?? null;

        $toSave = collect($validated['rates'] ?? [])
            ->filter(fn ($value) => $value !== null && $value !== '');

        if ($toSave->isEmpty()) {
            return back()->withInput()->withErrors([
                'rates' => 'Enter at least one monthly rate, or leave a month blank to skip it.',
            ]);
        }

        try {
            $created = 0;
            $updated = 0;

            DB::transaction(function () use ($toSave, $currency, $year, $source, &$created, &$updated): void {
                foreach ($toSave as $month => $units) {
                    $month = (int) $month;
                    if ($month < 1 || $month > 12) {
                        continue;
                    }

                    $period = AccFxRate::periodFromYearMonth($year, $month)->toDateString();

                    $existing = AccFxRate::query()
                        ->where('currency', $currency)
                        ->whereDate('period_month', $period)
                        ->first();

                    if ($existing) {
                        Gate::authorize('accounting.fx_rates.edit');
                        $existing->update([
                            'units_per_gbp' => $units,
                            'source' => $source,
                        ]);
                        $updated++;
                    } else {
                        Gate::authorize('accounting.fx_rates.create');
                        AccFxRate::query()->create([
                            'currency' => $currency,
                            'period_month' => $period,
                            'units_per_gbp' => $units,
                            'source' => $source,
                        ]);
                        $created++;
                    }
                }
            });

            activity()
                ->causedBy(Auth::user())
                ->withProperties([
                    'currency' => $currency,
                    'year' => $year,
                    'created' => $created,
                    'updated' => $updated,
                    'months' => $toSave->keys()->values()->all(),
                ])
                ->log("Bulk saved FX rates for {$currency} {$year} ({$created} created, {$updated} updated)");

            notify()->success(
                "Saved {$toSave->count()} month(s): {$created} new, {$updated} updated.",
                'Success'
            );

            return redirect()->route('admin.accounting.fx-rates.index', array_filter([
                'currency' => $currency,
                'year' => $year,
            ]));
        } catch (\Throwable $e) {
            Log::error('FX rate bulk save failed: ' . $e->getMessage());
            notify()->error('Failed to save conversion rates.', 'Error');

            return back()->withInput();
        }
    }

    /**
     * @return list<int>
     */
    private function yearOptions(): array
    {
        return range(2022, 2035);
    }

    /**
     * @return array<string, mixed>
     */
    private function formSharedData(): array
    {
        return [
            'currencies' => config('accounting.fx_rate_currencies', []),
            'years' => $this->yearOptions(),
            'months' => config('constants.months', []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFxRate(Request $request, ?AccFxRate $fxRate = null): array
    {
        $allowed = AccFxRate::allowedCurrencies();

        $validated = $request->validate([
            'currency' => ['required', 'string', 'size:3', Rule::in($allowed)],
            'year' => ['required', 'integer', 'min:2022', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'units_per_gbp' => ['required', 'numeric', 'gt:0', 'max:999999999.999999'],
            'source' => ['nullable', 'string', 'max:50'],
        ]);

        $currency = strtoupper($validated['currency']);
        $period = AccFxRate::periodFromYearMonth((int) $validated['year'], (int) $validated['month']);

        $request->validate([
            'currency' => [
                Rule::unique('acc_fx_rates', 'currency')
                    ->where(fn ($query) => $query->whereDate('period_month', $period))
                    ->ignore($fxRate?->id),
            ],
        ], [
            'currency.unique' => 'A rate for this currency and month already exists.',
        ]);

        return [
            'currency' => $currency,
            'period_month' => $period->toDateString(),
            'units_per_gbp' => $validated['units_per_gbp'],
            'source' => $validated['source'] ?? null,
        ];
    }
}
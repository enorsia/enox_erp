@extends('layouts.app')

@section('title', 'Conversion rate — ' . $fxRate->period_month->format('F Y'))

@section('content')
    @php
        $months = config('constants.months', []);
        $monthName = $months[$fxRate->period_month->month] ?? $fxRate->period_month->format('F');
        $units = (float) $fxRate->units_per_gbp;
        $gbpPerUnit = $units > 0 ? 1 / $units : null;
        $currencyBadge = match ($fxRate->currency) {
            'BDT' => 'badge-orange',
            default => 'badge-blue',
        };
    @endphp

    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">

        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.fx-rates.index') }}" class="text-slate-400 hover:text-accent-500 transition-colors">
                Conversion rates
            </a>
            <svg class="w-3 h-3 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $monthName }} {{ $fxRate->period_month->format('Y') }}</span>
        </nav>

        <div class="flex items-start gap-3 mb-6 flex-wrap">
            <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-900/20 ring-2 ring-amber-200/80 dark:ring-amber-800/40 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5a3 3 0 001.95-5.303M21 7.5L16.5 3m0 0L12 7.5M16.5 3v13.5"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $monthName }} {{ $fxRate->period_month->format('Y') }}</h1>
                <div class="flex flex-wrap gap-2 mt-1.5">
                    <span class="badge-custom {{ $currencyBadge }} font-mono text-[10px]">{{ $fxRate->currency }}</span>
                    <span class="badge-custom badge-teal text-[10px]">{{ $fxRate->period_month->format('Y-m') }}</span>
                    @if ($fxRate->source)
                        <span class="badge-custom badge-blue text-[10px]">{{ $fxRate->source }}</span>
                    @endif
                </div>
                <p class="text-[12px] text-slate-400 mt-1">{{ $currencyLabel }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5">

            <div class="space-y-5">

                <div class="relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-gradient-to-br from-white via-white to-amber-50/40 dark:from-slate-800 dark:via-slate-800 dark:to-amber-950/20 p-6 sm:p-8">
                    <div class="absolute top-0 right-0 w-40 h-40 bg-accent-400/5 rounded-full -translate-y-1/2 translate-x-1/3 blur-2xl pointer-events-none"></div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400 mb-2">Monthly rate</p>
                    <div class="flex flex-wrap items-end gap-x-3 gap-y-1">
                        <span class="text-4xl sm:text-5xl font-bold font-mono tabular-nums text-slate-800 dark:text-slate-100 tracking-tight">
                            {{ number_format($units, 6, '.', ',') }}
                        </span>
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400 pb-1.5">{{ $fxRate->currency }} per 1 GBP</span>
                    </div>
                    <p class="text-[12px] text-slate-500 dark:text-slate-400 mt-4 max-w-lg">
                        Used when converting {{ $fxRate->currency }} expenses in <strong class="text-slate-600 dark:text-slate-300">{{ $monthName }} {{ $fxRate->period_month->format('Y') }}</strong> to GBP reporting amounts.
                    </p>
                </div>

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5a3 3 0 001.95-5.303"/>
                        </svg>
                        Conversion reference
                    </div>
                    <p class="section-desc">How this rate applies in either direction.</p>

                    <div class="grid sm:grid-cols-2 gap-3 mt-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/50 p-4">
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">GBP → {{ $fxRate->currency }}</p>
                            <p class="text-[15px] font-semibold text-slate-800 dark:text-slate-100 font-mono">
                                1 GBP = {{ number_format($units, 6) }} {{ $fxRate->currency }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/50 p-4">
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">{{ $fxRate->currency }} → GBP</p>
                            <p class="text-[15px] font-semibold text-slate-800 dark:text-slate-100 font-mono">
                                @if ($gbpPerUnit !== null)
                                    1 {{ $fxRate->currency }} = {{ number_format($gbpPerUnit, 6) }} GBP
                                @else
                                    —
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 rounded-lg bg-accent-50/60 dark:bg-accent-900/20 border border-accent-100 dark:border-accent-800/30 px-4 py-3 text-[12px] text-slate-600 dark:text-slate-300">
                        <span class="font-medium text-accent-700 dark:text-accent-300">Formula:</span>
                        amount GBP = original amount ÷ {{ number_format($units, 6) }}
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">Record details</div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60 mt-2 text-[13px]">
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0">
                            <span class="text-slate-500 shrink-0">Period stored</span>
                            <code class="font-mono text-[12px] text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 px-2 py-0.5 rounded">{{ $fxRate->period_month->toDateString() }}</code>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <span class="text-slate-500 shrink-0">Source</span>
                            <span class="font-medium text-slate-800 dark:text-slate-100 text-right">{{ $fxRate->source ?? '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3 last:pb-0">
                            <span class="text-slate-500 shrink-0">Currency</span>
                            <span class="badge-custom {{ $currencyBadge }}">{{ $fxRate->currency }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 text-center">
                        <p class="text-[10px] uppercase text-slate-400">Month</p>
                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $fxRate->period_month->format('m') }}</p>
                        <p class="text-[11px] text-slate-500">{{ $monthName }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 text-center">
                        <p class="text-[10px] uppercase text-slate-400">Year</p>
                        <p class="text-lg font-bold text-accent-600">{{ $fxRate->period_month->format('Y') }}</p>
                    </div>
                </div>

                <div class="section-card text-[12px] text-slate-500 dark:text-slate-400">
                    <p>Created {{ $fxRate->created_at?->format('d M Y, H:i') }}</p>
                    <p class="mt-1">Updated {{ $fxRate->updated_at?->format('d M Y, H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <svg class="w-3.5 h-3.5 text-accent-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>ID: <code class="font-mono text-slate-500">{{ $fxRate->id }}</code></span>
                </div>
                <div class="flex gap-2.5 flex-wrap justify-end">
                    <a href="{{ route('admin.accounting.fx-rates.index') }}"
                       class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                        Back to list
                    </a>
                    @can('accounting.fx_rates.edit')
                        <a href="{{ route('admin.accounting.fx-rates.year.edit', ['currency' => $fxRate->currency, 'year' => $fxRate->period_month->year]) }}"
                           class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                            Edit full year
                        </a>
                        <a href="{{ route('admin.accounting.fx-rates.edit', $fxRate) }}"
                           class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit this month
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
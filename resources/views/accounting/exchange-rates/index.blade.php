@extends('layouts.app')

@section('title', 'Exchange rates')

@section('content')
    <div id="accounting-exchange-rates-page" class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Exchange rates</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Monthly BDT per £1 for BD cost vouchers (stored as GBP per 1 BDT)</p>
            </div>
            @can('accounting.exchange_rates.create')
                <a href="{{ route('admin.accounting.exchange-rates.create') }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add rate
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('admin.accounting.exchange-rates.index') }}">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-4">
                <div class="flex-1 min-w-0 sm:max-w-xs">
                    <select name="financial_year_id" class="tom-select w-full h-9" data-placeholder="All financial years">
                        <option value="">All financial years</option>
                        @foreach ($financialYears as $year)
                            <option value="{{ $year->id }}" @selected($financialYearId === $year->id)>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.exchange-rates.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @php
            $resultsTotal = $rates->total();
            $tableFrom = $rates->firstItem() ?? 0;
            $tableTo = $rates->lastItem() ?? 0;
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 mb-3">
            <p class="text-[12px] text-slate-500 dark:text-slate-400 min-w-0">
                @if ($resultsTotal > 0)
                    Showing {{ number_format($tableFrom) }} to {{ number_format($tableTo) }} of
                    {{ number_format($resultsTotal) }} results
                @else
                    No results
                @endif
            </p>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[720px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Period</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">BDT per £1</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">GBP per 1 BDT</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Note</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rates as $rate)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle text-slate-800 dark:text-slate-100">
                                <span class="block font-medium">{{ $rate->fiscalPeriod->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $rate->fiscalPeriod->financialYear->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-center align-middle font-mono text-slate-800 dark:text-slate-100">
                                {{ $rate->bdtPerGbpDisplay() }}
                            </td>
                            <td class="px-4 py-3 text-center align-middle font-mono text-[12px] text-slate-600 dark:text-slate-300">
                                {{ $rate->rate_to_gbp }}
                            </td>
                            <td class="px-4 py-3 text-left align-middle text-slate-600 dark:text-slate-300 max-w-[200px]">
                                <span class="block truncate" title="{{ $rate->note }}">{{ $rate->note ?: '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($rate->isApproved())
                                    <span class="badge-custom badge-green text-[10px]">Approved</span>
                                @else
                                    <span class="badge-custom badge-amber text-[10px]">Pending</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                <div class="inline-flex items-center justify-center gap-1">
                                    @can('accounting.exchange_rates.edit')
                                        <a href="{{ route('admin.accounting.exchange-rates.edit', $rate) }}"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors"
                                            title="Edit">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('accounting.exchange_rates.approve')
                                        @if (! $rate->isApproved())
                                            <form method="POST" action="{{ route('admin.accounting.exchange-rates.approve', $rate) }}" class="inline js-exchange-rate-approve">
                                                @csrf
                                                <button type="submit"
                                                    class="w-7 h-7 rounded-lg border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors"
                                                    title="Approve">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-400">No exchange rates yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rates->hasPages() || $resultsTotal > 0)
            <div class="mt-4">
                @include('layouts.pagination', ['paginator' => $rates, 'showSummary' => false])
            </div>
        @endif
    </div>
@endsection
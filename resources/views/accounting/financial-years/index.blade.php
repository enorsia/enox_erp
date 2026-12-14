@extends('layouts.app')

@section('title', 'Financial calendar')

@section('content')
    <div id="accounting-financial-years-page" class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Financial calendar</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">October to September financial years and monthly periods</p>
            </div>
            @can('accounting.financial_years.create')
                <a href="{{ route('admin.accounting.financial-years.create') }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add financial year
                </a>
            @endcan
        </div>

        @php
            $resultsTotal = $years->total();
            $tableFrom = $years->firstItem() ?? 0;
            $tableTo = $years->lastItem() ?? 0;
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
            <table class="w-full text-[13px] border-collapse min-w-[640px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Year</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Label</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Dates</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($years as $year)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle font-medium text-slate-800 dark:text-slate-100">{{ $year->name }}</td>
                            <td class="px-4 py-3 text-left align-middle font-mono text-slate-800 dark:text-slate-100">{{ $year->year_label }}</td>
                            <td class="px-4 py-3 text-left align-middle text-slate-600 dark:text-slate-300">
                                {{ $year->start_date->format('j M Y') }} – {{ $year->end_date->format('j M Y') }}
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @include('accounting.financial-years.partials.status-badge', ['status' => $year->status])
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @can('accounting.financial_years.show')
                                    <a href="{{ route('admin.accounting.financial-years.show', $year) }}"
                                        class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 inline-flex items-center justify-center text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors"
                                        title="View periods">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-sm text-slate-400" colspan="5">No financial years yet. Create the first year to generate 12 periods.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($years->hasPages() || $resultsTotal > 0)
            <div class="mt-4">
                @include('layouts.pagination', ['paginator' => $years, 'showSummary' => false])
            </div>
        @endif
    </div>
@endsection
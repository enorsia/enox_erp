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

        <div class="section-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Year</th>
                            <th class="px-4 py-3 font-semibold">Label</th>
                            <th class="px-4 py-3 font-semibold">Dates</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($years as $year)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $year->name }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $year->year_label }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    {{ $year->start_date->format('j M Y') }} – {{ $year->end_date->format('j M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    @include('accounting.financial-years.partials.status-badge', ['status' => $year->status])
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @can('accounting.financial_years.show')
                                        <a href="{{ route('admin.accounting.financial-years.show', $year) }}"
                                            class="text-accent-500 hover:text-accent-600 font-semibold">View periods</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">No financial years yet. Create the first year to generate 12 periods.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($years->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-700">
                    {{ $years->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
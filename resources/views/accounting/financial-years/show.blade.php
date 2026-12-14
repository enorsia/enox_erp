@extends('layouts.app')

@section('title', $year->name)

@section('content')
    <div id="accounting-financial-years-show" class="p-5 lg:p-6 pb-28">
        <div class="flex items-start justify-between mb-6 flex-wrap gap-4">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $year->name }}</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-1">
                    Voucher label <span class="font-mono text-slate-600 dark:text-slate-300">{{ $year->year_label }}</span>
                    · {{ $year->start_date->format('j M Y') }} – {{ $year->end_date->format('j M Y') }}
                </p>
                <div class="mt-2">
                    @include('accounting.financial-years.partials.status-badge', ['status' => $year->status])
                </div>
            </div>
            <a href="{{ route('admin.accounting.financial-years.index') }}"
                class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                Back to calendar
            </a>
        </div>

        @can('accounting.financial_years.manage')
            <div class="flex flex-wrap gap-2 mb-5">
                @if ($year->status === 'open')
                    <form method="POST" action="{{ route('admin.accounting.financial-years.close', $year) }}"
                        class="js-acc-calendar-confirm"
                        data-confirm-title="Close financial year?"
                        data-confirm-text="All 12 periods must already be closed, and year-end journals must exist where required.">
                        @csrf
                        <button type="submit"
                            class="px-3 py-2 text-[13px] rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold">
                            Close year
                        </button>
                    </form>
                @elseif ($year->status === 'closed')
                    <form method="POST" action="{{ route('admin.accounting.financial-years.reopen', $year) }}"
                        class="js-acc-calendar-confirm"
                        data-confirm-title="Reopen financial year?"
                        data-confirm-text="Year-end closing journals must be reversed first.">
                        @csrf
                        <button type="submit"
                            class="px-3 py-2 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-semibold hover:bg-slate-50 dark:hover:bg-slate-700">
                            Reopen year
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.accounting.financial-years.lock', $year) }}"
                        class="js-acc-calendar-confirm"
                        data-confirm-title="Lock year?"
                        data-confirm-text="Closed periods become locked and cannot be reopened in the app.">
                        @csrf
                        <button type="submit"
                            class="px-3 py-2 text-[13px] rounded-lg bg-slate-700 hover:bg-slate-800 text-white font-semibold">
                            Lock year
                        </button>
                    </form>
                @endif
            </div>
        @endcan

        <div class="section-card overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Monthly periods</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold w-12">#</th>
                            <th class="px-4 py-3 font-semibold">Period</th>
                            <th class="px-4 py-3 font-semibold">Dates</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            @can('accounting.financial_years.manage')
                                <th class="px-4 py-3 font-semibold text-right">Actions</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach ($year->periods as $period)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $period->period_number }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $period->name }}</td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    {{ $period->start_date->format('j M') }} – {{ $period->end_date->format('j M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    @include('accounting.financial-years.partials.status-badge', ['status' => $period->status])
                                </td>
                                @can('accounting.financial_years.manage')
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-2 flex-wrap">
                                            @if ($period->status === 'open' && $year->status === 'open')
                                                <form method="POST"
                                                    action="{{ route('admin.accounting.fiscal-periods.close', $period) }}"
                                                    class="js-acc-calendar-confirm inline"
                                                    data-confirm-title="Close {{ $period->name }}?"
                                                    data-confirm-text="No draft, submitted or approved vouchers may remain in this period.">
                                                    @csrf
                                                    <button type="submit"
                                                        class="text-amber-600 hover:text-amber-700 font-semibold text-[12px]">
                                                        Close
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($period->status === 'closed' && $year->status === 'open')
                                                <form method="POST"
                                                    action="{{ route('admin.accounting.fiscal-periods.reopen', $period) }}"
                                                    class="js-acc-calendar-confirm inline"
                                                    data-confirm-title="Reopen {{ $period->name }}?"
                                                    data-confirm-text="Later periods in this year must be open first.">
                                                    @csrf
                                                    <button type="submit"
                                                        class="text-accent-600 hover:text-accent-700 font-semibold text-[12px]">
                                                        Reopen
                                                    </button>
                                                </form>
                                                <form method="POST"
                                                    action="{{ route('admin.accounting.fiscal-periods.lock', $period) }}"
                                                    class="js-acc-calendar-confirm inline"
                                                    data-confirm-title="Lock {{ $period->name }}?"
                                                    data-confirm-text="This period cannot be reopened after locking.">
                                                    @csrf
                                                    <button type="submit"
                                                        class="text-slate-600 hover:text-slate-800 font-semibold text-[12px]">
                                                        Lock
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
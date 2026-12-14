@extends('layouts.app')

@section('title', $year->name)

@section('content')
    <div id="accounting-financial-years-show" class="p-5 lg:p-6 pb-28">
        <div class="flex items-start justify-between mb-6 flex-wrap gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 gap-y-1">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $year->name }}</h1>
                    @include('accounting.financial-years.partials.status-badge', ['status' => $year->status])
                    <span class="text-[12px] text-slate-400 dark:text-slate-500">
                        {{ $year->periods->count() }} monthly periods
                    </span>
                </div>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-1">
                    Voucher label <span class="font-mono text-slate-600 dark:text-slate-300">{{ $year->year_label }}</span>
                    · {{ $year->start_date->format('j M Y') }} – {{ $year->end_date->format('j M Y') }}
                </p>
            </div>
            <div class="flex gap-2 flex-wrap shrink-0 items-center">
                @can('accounting.financial_years.manage')
                    @if ($year->status === 'open')
                        <form method="POST" action="{{ route('admin.accounting.financial-years.close', $year) }}"
                            class="js-acc-calendar-confirm"
                            data-confirm-title="Close financial year?"
                            data-confirm-text="All 12 periods must already be closed, and year-end journals must exist where required.">
                            @csrf
                            <button type="submit"
                                class="action-btn bg-amber-500 hover:bg-amber-600 border-amber-500 hover:border-amber-600 text-white">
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
                                class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                                Reopen year
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.accounting.financial-years.lock', $year) }}"
                            class="js-acc-calendar-confirm"
                            data-confirm-title="Lock year?"
                            data-confirm-text="Closed periods become locked and cannot be reopened in the app.">
                            @csrf
                            <button type="submit"
                                class="action-btn bg-slate-700 hover:bg-slate-800 border-slate-700 hover:border-slate-800 text-white">
                                Lock year
                            </button>
                        </form>
                    @endif
                @endcan
                <a href="{{ route('admin.accounting.financial-years.index') }}"
                    class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                    Back to calendar
                </a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto mt-1">
            <table class="w-full text-[13px] border-collapse min-w-[760px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold w-14">#</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Period</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Dates</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">BDT per £1</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        @can('accounting.financial_years.manage')
                            <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @foreach ($year->periods as $period)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle font-mono text-slate-600 dark:text-slate-300">{{ $period->period_number }}</td>
                            <td class="px-4 py-3 text-left align-middle font-medium text-slate-800 dark:text-slate-100">{{ $period->name }}</td>
                            <td class="px-4 py-3 text-left align-middle text-slate-600 dark:text-slate-300">
                                {{ $period->start_date->format('j M') }} – {{ $period->end_date->format('j M Y') }}
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @php $exchangeRate = $period->bdtExchangeRate; @endphp
                                @if ($exchangeRate)
                                    <div class="inline-flex flex-col items-center gap-0.5">
                                        @can('accounting.exchange_rates.edit')
                                            <a href="{{ route('admin.accounting.exchange-rates.edit', $exchangeRate) }}"
                                                class="font-mono text-slate-800 dark:text-slate-100 hover:text-accent-600"
                                                title="Edit exchange rate">
                                                {{ $exchangeRate->bdtPerGbpDisplay() }}
                                            </a>
                                        @else
                                            <span class="font-mono text-slate-800 dark:text-slate-100">{{ $exchangeRate->bdtPerGbpDisplay() }}</span>
                                        @endcan
                                        @if ($exchangeRate->isApproved())
                                            <span class="badge-custom badge-green text-[9px]">Approved</span>
                                        @else
                                            <span class="badge-custom badge-amber text-[9px]">Pending</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                    @can('accounting.exchange_rates.create')
                                        <a href="{{ route('admin.accounting.exchange-rates.create') }}"
                                            class="block text-[10px] text-accent-500 hover:text-accent-600 mt-0.5">Add rate</a>
                                    @endcan
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @include('accounting.financial-years.partials.status-badge', ['status' => $period->status])
                            </td>
                            @can('accounting.financial_years.manage')
                                <td class="px-4 py-3 text-center align-middle">
                                    <div class="inline-flex items-center justify-center gap-1.5 flex-wrap">
                                        @if ($period->status === 'open' && $year->status === 'open')
                                            <form method="POST"
                                                action="{{ route('admin.accounting.fiscal-periods.close', $period) }}"
                                                class="js-acc-calendar-confirm inline"
                                                data-confirm-title="Close {{ $period->name }}?"
                                                data-confirm-text="No draft, submitted or approved vouchers may remain in this period.">
                                                @csrf
                                                <button type="submit"
                                                    class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-colors">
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
                                                    class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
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
                                                    class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-slate-300 dark:border-slate-500 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">
                                                    Lock
                                                </button>
                                            </form>
                                        @endif
                                        @if ($period->status === 'locked' || ($period->status === 'closed' && $year->status !== 'open'))
                                            <span class="text-[11px] text-slate-400">—</span>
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
@endsection
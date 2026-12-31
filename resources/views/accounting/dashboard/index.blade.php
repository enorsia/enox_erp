@extends('layouts.app')

@section('title', 'Accounting Dashboard')

@section('content')
    @php
        $money = fn ($value) => '£' . number_format((float) $value, 2);
        $compact = function ($value) {
            $value = (float) $value;
            $abs = abs($value);
            if ($abs >= 1000000) {
                return '£' . number_format($value / 1000000, 2) . 'M';
            }
            if ($abs >= 1000) {
                return '£' . number_format($value / 1000, 1) . 'k';
            }

            return '£' . number_format($value, 2);
        };
        $presetUrl = fn (string $preset) => route('admin.accounting.dashboard.index', array_filter([
            'period' => $preset,
            'date_from' => $preset === 'custom' ? $dateFrom : null,
            'date_to' => $preset === 'custom' ? $dateTo : null,
            'account_id' => $accountId,
        ], fn ($value) => $value !== null && $value !== ''));
        $deltaClass = function (?float $delta) {
            if ($delta === null) {
                return 'acc-dash-delta acc-dash-delta--muted';
            }
            if ($delta > 0) {
                return 'acc-dash-delta acc-dash-delta--up';
            }
            if ($delta < 0) {
                return 'acc-dash-delta acc-dash-delta--down';
            }

            return 'acc-dash-delta acc-dash-delta--muted';
        };
        $deltaLabel = function (?float $delta) {
            if ($delta === null) {
                return 'New';
            }
            $sign = $delta > 0 ? '+' : '';

            return $sign . number_format($delta, 1) . '%';
        };
        $office = $mix->firstWhere('name', 'Office Expenses');
        $marketing = $mix->firstWhere('name', 'Marketing Expenses');
    @endphp

    <div id="accounting-dashboard-content" class="acc-page acc-dash p-4 sm:p-5 lg:p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
            <div>
                <p class="acc-dash-kicker">Accounting</p>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Dashboard</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ $rangeLabel }}
                    @if ($selectedAccount)
                        · {{ $selectedAccount->path ?? $selectedAccount->name }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('accounting.ledger.index')
                    <a href="{{ route('admin.accounting.ledger.index', $ledgerQuery) }}"
                        class="acc-dash-ghost-btn">Open ledger</a>
                @endcan
                @can('accounting.expenses.index')
                    <a href="{{ route('admin.accounting.expenses.index', $expenseQuery) }}"
                        class="acc-dash-ghost-btn">View expenses</a>
                @endcan
                @can('accounting.expenses.create')
                    <a href="{{ route('admin.accounting.expenses.create') }}"
                        class="inline-flex items-center h-9 px-3.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Add expense
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('admin.accounting.dashboard.index') }}" class="an-card acc-dash-filter p-3.5 sm:p-4">
            <div class="flex flex-col xl:flex-row xl:items-center gap-2.5">
                <div class="etd-segmented etd-segmented--compact flex h-9 w-full xl:w-auto xl:shrink-0 items-center overflow-x-auto [&_.etd-segmented-btn]:flex [&_.etd-segmented-btn]:h-full [&_.etd-segmented-btn]:flex-1 xl:[&_.etd-segmented-btn]:flex-none [&_.etd-segmented-btn]:items-center [&_.etd-segmented-btn]:justify-center [&_.etd-segmented-btn]:px-3 [&_.etd-segmented-btn]:text-[12px] sm:[&_.etd-segmented-btn]:text-[13px] [&_.etd-segmented-btn]:whitespace-nowrap"
                    role="group" aria-label="Date range">
                    <a href="{{ $presetUrl('this_month') }}" class="etd-segmented-btn {{ $period === 'this_month' ? 'active' : '' }} no-underline">This month</a>
                    <a href="{{ $presetUrl('last_month') }}" class="etd-segmented-btn {{ $period === 'last_month' ? 'active' : '' }} no-underline">Last month</a>
                    <a href="{{ $presetUrl('last_30') }}" class="etd-segmented-btn {{ $period === 'last_30' ? 'active' : '' }} no-underline">Last 30 days</a>
                    <a href="{{ $presetUrl('this_year') }}" class="etd-segmented-btn {{ $period === 'this_year' ? 'active' : '' }} no-underline">This year</a>
                    <a href="{{ $presetUrl('custom') }}" class="etd-segmented-btn {{ $period === 'custom' ? 'active' : '' }} no-underline">Custom</a>
                </div>

                @if ($period === 'custom')
                    <input type="hidden" name="period" value="custom">
                    <div id="acc-dash-custom-dates" class="flex w-full xl:w-auto xl:shrink-0 items-center" data-etd-date-range-single>
                        <input type="text"
                            class="etd-flatpickr-date-range w-full"
                            data-fp-input-class="f-input h-9 w-full xl:w-56 min-w-[14rem] px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"
                            data-default-from="{{ $dateFrom }}"
                            data-default-to="{{ $dateTo }}"
                            placeholder="Select date range"
                            readonly
                            aria-label="Custom date range">
                        <input type="hidden" name="date_from" data-range="from" value="{{ $dateFrom }}">
                        <input type="hidden" name="date_to" data-range="to" value="{{ $dateTo }}">
                    </div>
                @else
                    <input type="hidden" name="period" value="{{ $period }}">
                @endif

                <div class="w-full xl:w-72 shrink-0">
                    <select name="account_id" class="tom-select account-parent-tree w-full"
                        data-placeholder="All accounts" data-max-options="500" data-tree-select="true" data-dropdown-parent="body">
                        <option value="">All accounts</option>
                        @foreach ($filterAccounts as $account)
                            <option value="{{ $account->id }}"
                                data-name="{{ $account->name }}"
                                data-path="{{ $account->path ?? $account->name }}"
                                data-level="{{ $account->level }}"
                                @selected((string) $accountId === (string) $account->id)>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply</button>
                    <a href="{{ route('admin.accounting.dashboard.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
                </div>
            </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="acc-dash-watch {{ $draftCount > 0 ? 'acc-dash-watch--alert' : '' }}">
                <p class="acc-dash-watch__label">Needs review</p>
                <p class="acc-dash-watch__value">{{ $draftCount > 0 ? $draftCount . ' unpublished' : 'Books clear' }}</p>
                <p class="acc-dash-watch__sub">
                    @if ($draftCount > 0)
                        {{ $money($draftAmount) }} still in draft for this period
                    @else
                        No unpublished expenses in this period
                    @endif
                </p>
            </div>
            <div class="acc-dash-watch">
                <p class="acc-dash-watch__label">Peak spend day</p>
                <p class="acc-dash-watch__value">{{ $peakDay ? $money($peakDay->total) : '—' }}</p>
                <p class="acc-dash-watch__sub">
                    {{ $peakDay ? \Carbon\Carbon::parse($peakDay->expense_date)->format('d M Y') : 'No spend in this period' }}
                </p>
            </div>
            <div class="acc-dash-watch {{ $topFiveShare >= 40 ? 'acc-dash-watch--alert' : '' }}">
                <p class="acc-dash-watch__label">Concentration</p>
                <p class="acc-dash-watch__value">{{ number_format($topFiveShare, 1) }}%</p>
                <p class="acc-dash-watch__sub">Share of spend in the top 5 posting accounts</p>
            </div>
        </div>

        <div class="grid grid-cols-2 xl:grid-cols-6 gap-3">
            <div class="acc-dash-kpi acc-dash-kpi--hero col-span-2">
                <p class="acc-dash-kpi__label">Period spend</p>
                <p class="acc-dash-kpi__value">{{ $money($periodTotal) }}</p>
                <p class="acc-dash-kpi__sub">Published expenses · {{ number_format($txnCount) }} entries</p>
            </div>
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">Vs previous</p>
                <p class="acc-dash-kpi__value {{ $deltaClass($deltaPct) }}">{{ $deltaLabel($deltaPct) }}</p>
                <p class="acc-dash-kpi__sub">{{ $compact($previousTotal) }} · {{ $prevLabel }}</p>
            </div>
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">Year to date</p>
                <p class="acc-dash-kpi__value">{{ $compact($ytdTotal) }}</p>
                <p class="acc-dash-kpi__sub">{{ now()->format('Y') }} published spend</p>
            </div>
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">Daily average</p>
                <p class="acc-dash-kpi__value">{{ $compact($avgDaily) }}</p>
                <p class="acc-dash-kpi__sub">{{ $dayCount }} days · ticket {{ $compact($avgTicket) }}</p>
            </div>
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">{{ $accountId ? 'Selected mix' : 'Office / Marketing' }}</p>
                @if (! $accountId && $office && $marketing)
                    <p class="acc-dash-kpi__value">{{ number_format($office['share'], 0) }}% / {{ number_format($marketing['share'], 0) }}%</p>
                    <p class="acc-dash-kpi__sub">{{ $compact($office['total']) }} office · {{ $compact($marketing['total']) }} marketing</p>
                @else
                    <p class="acc-dash-kpi__value">{{ $mix->count() }}</p>
                    <p class="acc-dash-kpi__sub">Heads with spend in this view</p>
                @endif
            </div>
        </div>

        @if ($inactiveSpend > 0)
            <div class="acc-dash-watch acc-dash-watch--alert">
                <p class="acc-dash-watch__label">Inactive accounts</p>
                <p class="acc-dash-watch__sub">{{ $money($inactiveSpend) }} posted to inactive accounts in this period.</p>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
            <div class="an-card p-4 sm:p-5 xl:col-span-2">
                <div class="chart-title">Spend trend</div>
                <p class="chart-subtitle">{{ $chart['trend']['grain'] === 'day' ? 'Daily published spend' : 'Monthly published spend' }} for the selected range</p>
                <div class="mt-4" style="height:280px;"><canvas id="accDashTrendChart"></canvas></div>
            </div>
            <div class="an-card p-4 sm:p-5">
                <div class="chart-title">{{ $accountId ? 'Account mix' : 'Office vs Marketing' }}</div>
                <p class="chart-subtitle">Where the period spend sits</p>
                <div class="mt-4" style="height:280px;"><canvas id="accDashMixChart"></canvas></div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
            <div class="an-card p-4 sm:p-5 xl:col-span-2">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <div class="chart-title">{{ $accountId ? 'Child accounts' : 'Expense heads' }}</div>
                        <p class="chart-subtitle">Share, previous period, and movement</p>
                    </div>
                    @can('accounting.ledger.index')
                        <a href="{{ route('admin.accounting.ledger.index', $ledgerQuery) }}" class="text-[12px] font-medium text-accent-600 dark:text-accent-400 hover:underline">Full ledger</a>
                    @endcan
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-[13px]">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wide text-slate-500">
                                <th class="py-2 pr-3 text-left font-semibold">Account</th>
                                <th class="py-2 px-3 text-right font-semibold">Spend</th>
                                <th class="py-2 px-3 text-right font-semibold hidden sm:table-cell">Share</th>
                                <th class="py-2 pl-3 text-right font-semibold">Vs prev</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $row)
                                <tr class="border-b border-slate-100 dark:border-slate-700/70">
                                    <td class="py-2.5 pr-3">
                                        <div class="font-medium text-slate-800 dark:text-slate-100">{{ $row['name'] }}</div>
                                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full bg-accent-400" style="width: {{ min(100, $row['share']) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right tabular-nums font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $money($row['total']) }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-slate-500 hidden sm:table-cell">{{ number_format($row['share'], 1) }}%</td>
                                    <td class="py-2.5 pl-3 text-right {{ $deltaClass($row['delta']) }}">{{ $deltaLabel($row['delta']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-sm text-slate-400">No published spend in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="an-card p-4 sm:p-5">
                <div class="chart-title">Top heads</div>
                <p class="chart-subtitle">Highest spend in the current filter</p>
                <div class="mt-4" style="height:280px;"><canvas id="accDashHeadsChart"></canvas></div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <div class="an-card p-4 sm:p-5">
                <div class="chart-title">Largest expenses</div>
                <p class="chart-subtitle">Highest single postings in this period</p>
                <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/70">
                    @forelse ($largest as $row)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @can('accounting.expenses.show')
                                    <a href="{{ route('admin.accounting.expenses.show', $row['id']) }}" class="text-[13px] font-medium text-slate-800 dark:text-slate-100 hover:text-accent-600 truncate block">{{ $row['account'] }}</a>
                                @else
                                    <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate">{{ $row['account'] }}</p>
                                @endcan
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $row['date'] }}{{ $row['note'] ? ' · ' . $row['note'] : '' }}</p>
                            </div>
                            <p class="text-[13px] font-semibold tabular-nums text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $money($row['amount']) }}</p>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-400">No expenses in this period.</p>
                    @endforelse
                </div>
            </div>
            <div class="an-card p-4 sm:p-5">
                <div class="chart-title">Latest postings</div>
                <p class="chart-subtitle">Most recent published expenses</p>
                <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/70">
                    @forelse ($recent as $row)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @can('accounting.expenses.show')
                                    <a href="{{ route('admin.accounting.expenses.show', $row['id']) }}" class="text-[13px] font-medium text-slate-800 dark:text-slate-100 hover:text-accent-600 truncate block">{{ $row['account'] }}</a>
                                @else
                                    <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate">{{ $row['account'] }}</p>
                                @endcan
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $row['date'] }}{{ $row['note'] ? ' · ' . $row['note'] : '' }}</p>
                            </div>
                            <p class="text-[13px] font-semibold tabular-nums text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $money($row['amount']) }}</p>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-400">No expenses in this period.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="an-card p-4 sm:p-5">
            <div class="chart-title">Top posting accounts</div>
            <p class="chart-subtitle">Leaf accounts that received the most spend</p>
            <div class="overflow-x-auto mt-3">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3 text-left font-semibold">Account</th>
                            <th class="py-2 px-3 text-right font-semibold hidden md:table-cell">Entries</th>
                            <th class="py-2 px-3 text-right font-semibold">Spend</th>
                            <th class="py-2 px-3 text-right font-semibold hidden sm:table-cell">Share</th>
                            <th class="py-2 pl-3 text-right font-semibold">Vs prev</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topAccounts as $row)
                            <tr class="border-b border-slate-100 dark:border-slate-700/70">
                                <td class="py-2.5 pr-3">
                                    <div class="font-medium text-slate-800 dark:text-slate-100">{{ $row['name'] }}</div>
                                    <div class="text-[11px] text-slate-400 truncate">{{ $row['path'] }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-slate-500 hidden md:table-cell">{{ number_format($row['txn_count']) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums font-semibold whitespace-nowrap">{{ $money($row['total']) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-slate-500 hidden sm:table-cell">{{ number_format($row['share'], 1) }}%</td>
                                <td class="py-2.5 pl-3 text-right {{ $deltaClass($row['delta']) }}">{{ $deltaLabel($row['delta']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-sm text-slate-400">No posting accounts with spend.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('js')
    @php
        $chartJson = json_encode($chart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp
    <script>
        window.accountingDashboardData = {!! $chartJson !!};
    </script>
    @if ($period === 'custom')
        <script>
            (function () {
                const panel = document.getElementById('acc-dash-custom-dates');
                if (!panel) {
                    return;
                }

                const init = () => window.refreshEtdFilterControls?.(panel);

                if (typeof window.refreshEtdFilterControls === 'function') {
                    init();
                } else {
                    document.addEventListener('DOMContentLoaded', init, { once: true });
                }
            })();
        </script>
    @endif
@endpush

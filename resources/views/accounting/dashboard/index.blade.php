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
    @endphp

    <div id="accounting-dashboard-content" class="acc-page acc-dash w-full px-4 sm:px-5 lg:px-12 xl:px-16 py-4 sm:py-5 lg:py-6">
        <div class="acc-dash-container w-full max-w-4xl mx-auto space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
            <div>
                <p class="acc-dash-kicker">Accounting</p>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Dashboard</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 break-words">
                    {{ $rangeLabel }}
                    @if ($selectedAccount)
                        · {{ $selectedAccount->path ?? $selectedAccount->name }}
                    @endif
                </p>
            </div>
            <div class="acc-dash-actions flex flex-wrap items-center gap-2">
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

        <form method="GET" action="{{ route('admin.accounting.dashboard.index') }}" class="an-card acc-dash-filter p-3.5 sm:p-4 min-w-0 max-w-full">
            <div class="acc-dash-filter__row">
                <div class="etd-segmented etd-segmented--compact acc-dash-presets" role="group" aria-label="Date range">
                    <a href="{{ $presetUrl('this_year') }}" class="etd-segmented-btn {{ $period === 'this_year' ? 'active' : '' }} no-underline">This year</a>
                    <a href="{{ $presetUrl('last_year') }}" class="etd-segmented-btn {{ $period === 'last_year' ? 'active' : '' }} no-underline">Last year</a>
                    <a href="{{ $presetUrl('this_month') }}" class="etd-segmented-btn {{ $period === 'this_month' ? 'active' : '' }} no-underline">This month</a>
                    <a href="{{ $presetUrl('last_month') }}" class="etd-segmented-btn {{ $period === 'last_month' ? 'active' : '' }} no-underline">Last month</a>
                    <a href="{{ $presetUrl('custom') }}" class="etd-segmented-btn {{ $period === 'custom' ? 'active' : '' }} no-underline">Custom</a>
                </div>

                @if ($period === 'custom')
                    <input type="hidden" name="period" value="custom">
                    <div id="acc-dash-custom-dates" class="acc-dash-filter__dates" data-etd-date-range-single>
                        <input type="text"
                            class="etd-flatpickr-date-range w-full min-w-0 max-w-full"
                            data-fp-input-class="f-input h-9 w-full min-w-0 max-w-full px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"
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

                <div class="acc-dash-filter__account">
                    <select name="account_id" class="tom-select account-parent-tree w-full min-w-0"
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

                <div class="acc-dash-filter__actions">
                    <button type="submit"
                        class="inline-flex items-center justify-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply</button>
                    <a href="{{ route('admin.accounting.dashboard.index') }}"
                        class="inline-flex items-center justify-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
                </div>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">Period spend</p>
                <p class="acc-dash-kpi__value">{{ $money($periodTotal) }}</p>
                <p class="acc-dash-kpi__sub">Published expenses · {{ number_format($txnCount) }} entries</p>
            </div>
            <div class="acc-dash-kpi">
                <p class="acc-dash-kpi__label">Lifetime spend</p>
                <p class="acc-dash-kpi__value">{{ $compact($lifetimeTotal) }}</p>
                <p class="acc-dash-kpi__sub">Published expenses · all time</p>
            </div>
        </div>

        @if ($inactiveSpend > 0)
            <div class="acc-dash-watch acc-dash-watch--alert">
                <p class="acc-dash-watch__label">Inactive accounts</p>
                <p class="acc-dash-watch__sub">{{ $money($inactiveSpend) }} posted to inactive accounts in this period.</p>
            </div>
        @endif

        <div class="acc-dash-charts grid grid-cols-1 xl:grid-cols-3 gap-4">
            <div class="an-card p-4 sm:p-5 min-w-0 xl:col-span-2">
                <div class="chart-title">Spend trend</div>
                <p class="chart-subtitle">{{ $chart['trend']['grain'] === 'day' ? 'Daily published spend' : 'Monthly published spend' }} for the selected range</p>
                <div class="acc-dash-chart mt-4"><canvas id="accDashTrendChart"></canvas></div>
            </div>
            <div class="an-card p-4 sm:p-5 min-w-0">
                <div class="chart-title">{{ $accountId ? 'Account mix' : 'Office vs Marketing' }}</div>
                <p class="chart-subtitle">Where the period spend sits</p>
                <div class="acc-dash-chart acc-dash-chart--mix mt-4"><canvas id="accDashMixChart"></canvas></div>
            </div>
        </div>

        <div class="an-card p-4 sm:p-5">
                <div class="acc-dash-card-head flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <div class="chart-title">{{ $accountId ? 'Child accounts' : 'Expense heads' }}</div>
                        <p class="chart-subtitle">Top 5 by spend</p>
                    </div>
                    @can('accounting.ledger.index')
                        <a href="{{ route('admin.accounting.ledger.index', $ledgerQuery) }}"
                            class="acc-dash-ghost-btn shrink-0 text-[12px] h-8 px-3">Full ledger</a>
                    @endcan
                </div>
                <div class="acc-dash-table-wrap">
                    <table class="acc-dash-table w-full text-[13px]">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wide text-slate-500">
                                <th class="py-2 pr-3 text-left font-semibold">Account</th>
                                <th class="py-2 pl-3 text-right font-semibold">Spend</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $row)
                                <tr class="border-b border-slate-100 dark:border-slate-700/70">
                                    <td class="py-2.5 pr-3 min-w-0">
                                        <div class="font-medium text-slate-800 dark:text-slate-100 break-words">{{ $row['name'] }}</div>
                                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full bg-accent-400" style="width: {{ min(100, $row['share']) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="acc-dash-table__spend py-2.5 pl-3 text-right tabular-nums font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $money($row['total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-8 text-center text-sm text-slate-400">No published spend in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
        </div>

        <div class="an-card p-4 sm:p-5">
            <div class="acc-dash-card-head flex items-start justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <div class="chart-title">Top posting accounts</div>
                    <p class="chart-subtitle">Top 5 by spend</p>
                </div>
                @can('accounting.expenses.index')
                    <a href="{{ route('admin.accounting.expenses.index', $expenseQuery) }}"
                        class="acc-dash-ghost-btn shrink-0 text-[12px] h-8 px-3">View all</a>
                @endcan
            </div>
            <div class="acc-dash-table-wrap">
                <table class="acc-dash-table w-full text-[13px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3 text-left font-semibold">Account</th>
                            <th class="py-2 px-3 text-right font-semibold hidden md:table-cell">Entries</th>
                            <th class="py-2 pl-3 text-right font-semibold">Spend</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topAccounts as $row)
                            <tr class="border-b border-slate-100 dark:border-slate-700/70">
                                <td class="py-2.5 pr-3 min-w-0">
                                    <div class="font-medium text-slate-800 dark:text-slate-100 break-words">{{ $row['name'] }}</div>
                                    <div class="text-[11px] text-slate-400 break-words">{{ $row['path'] }}</div>
                                    <div class="text-[11px] text-slate-400 md:hidden">{{ number_format($row['txn_count']) }} entries</div>
                                </td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-slate-500 hidden md:table-cell">{{ number_format($row['txn_count']) }}</td>
                                <td class="acc-dash-table__spend py-2.5 pl-3 text-right tabular-nums font-semibold whitespace-nowrap">{{ $money($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-sm text-slate-400">No posting accounts with spend.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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

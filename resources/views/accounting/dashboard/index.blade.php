@extends('layouts.app')

@section('title', 'Accounting dashboard')

@section('content')
@php
    $d = $dashboard;
    $k = $d['kpis'];
    $moneyLabel = $d['moneyLabel'];
    $formatMoney = fn ($v) => number_format((float) $v, $moneyLabel === 'GBP' ? 4 : 4);
    $trendMax = max(1, collect($d['trend'])->max('value') ?: 1);
    $typeMax = max(1, collect($d['typeMix'])->max('value') ?: 1);
    $catMax = max(1, collect($d['topCategories'])->max('value') ?: 1);
    $queryBase = array_filter([
        'acc_office_id' => request('acc_office_id'),
        'period' => request('period'),
        'year' => request('year'),
        'month' => request('month'),
        'compare' => request('compare'),
        'money' => request('money'),
    ], fn ($v) => $v !== null && $v !== '');
    $expenseIndexUrl = fn (array $extra = []) => route('admin.accounting.expenses.index', array_merge($queryBase, $extra));
@endphp

<div class="p-5 lg:p-6" x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false">
    <div x-show="drawerOpen" @click="drawerOpen = false" class="fixed inset-0 bg-black/25 dark:bg-black/50 z-[200]" style="display:none;"></div>

    <div x-show="drawerOpen" class="fixed top-0 right-0 bottom-0 w-full sm:w-[340px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 z-[201] shadow-2xl flex flex-col" style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <p class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">Dashboard filters</p>
            <button type="button" @click="drawerOpen = false" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-600 text-slate-400">&times;</button>
        </div>
        <form method="get" action="{{ route('admin.accounting.dashboard') }}" class="flex-1 overflow-y-auto p-5 space-y-4">
            <div>
                <label class="f-label">Period</label>
                <select name="period" class="tom-select f-input w-full">
                    <option value="this_month" @selected($periodPreset === 'this_month')>This month</option>
                    <option value="last_month" @selected($periodPreset === 'last_month')>Last month</option>
                    <option value="ytd" @selected($periodPreset === 'ytd')>Year to date</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="f-label">Year</label>
                    <select name="year" class="tom-select f-input w-full">
                        <option value="">From preset</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($yearFilter === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="f-label">Month</label>
                    <select name="month" class="tom-select f-input w-full">
                        <option value="">From preset</option>
                        @foreach ($months as $num => $label)
                            <option value="{{ $num }}" @selected($monthFilter === (int) $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="text-[11px] text-slate-400">Pick year and month together to override the preset (single month).</p>
            <div>
                <label class="f-label">Office</label>
                <select name="acc_office_id" class="tom-select f-input w-full">
                    <option value="">All offices</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}" @selected((int) request('acc_office_id') === (int) $office->id)>{{ $office->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="f-label">Compare to</label>
                <select name="compare" class="tom-select f-input w-full">
                    <option value="prior_period" @selected($compareMode === 'prior_period')>Prior period</option>
                    <option value="same_month_last_year" @selected($compareMode === 'same_month_last_year')>Same month last year</option>
                </select>
            </div>
            <div>
                <label class="f-label">Display amounts</label>
                <select name="money" class="tom-select f-input w-full">
                    <option value="gbp" @selected(($d['money'] ?? 'gbp') === 'gbp')>GBP</option>
                    <option value="bdt" @selected(($d['money'] ?? 'gbp') === 'bdt')>BDT</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold text-sm">Apply</button>
                <a href="{{ route('admin.accounting.dashboard') }}" class="block w-full mt-2 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-500">Reset</a>
            </div>
        </form>
    </div>

    <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Accounting dashboard</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ $d['period']['label'] }} · compared to {{ $d['compare']['label'] }}</p>
        </div>
        <div class="flex gap-2">
            <button type="button" @click="drawerOpen = true" class="flex items-center gap-2 px-3.5 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600">
                Filters
            </button>
            <a href="{{ route('admin.accounting.expenses.index') }}" class="px-3.5 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600">All expenses</a>
        </div>
    </div>

    @if (count($d['alerts']) > 0)
        <div class="space-y-2 mb-5">
            @foreach ($d['alerts'] as $alert)
                <div class="rounded-xl border border-amber-200/70 dark:border-amber-800/45 bg-amber-50/60 dark:bg-amber-950/25 px-3.5 py-2.5 text-[12px] text-amber-900/90 dark:text-amber-100/90">
                    {{ $alert['message'] }}
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-5">
        @php
            $delta = $k['operating_delta_pct'];
            $deltaLabel = $delta === null ? '—' : (($delta >= 0 ? '+' : '').$delta.'% vs compare');
        @endphp
        @include('accounting.partials.stat_card', [
            'tone' => 'emerald',
            'label' => 'Operating '.$moneyLabel,
            'value' => $formatMoney($k['operating']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75"/></svg>',
        ])
        <div class="flex items-center gap-3 p-3.5 rounded-xl border bg-white border-slate-200 dark:bg-slate-800 dark:border-slate-600">
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Operating vs compare</p>
                <p class="text-lg font-semibold tabular-nums {{ $delta !== null && $delta > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $deltaLabel }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Compare: {{ $formatMoney($k['operating_compare']) }} {{ $moneyLabel }}</p>
            </div>
        </div>
        @include('accounting.partials.stat_card', [
            'tone' => 'slate',
            'label' => 'Total recorded '.$moneyLabel,
            'value' => $formatMoney($k['total']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0"/></svg>',
        ])
        @include('accounting.partials.stat_card', [
            'tone' => 'violet',
            'label' => 'Capex '.$moneyLabel,
            'value' => $formatMoney($k['capex']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5"/></svg>',
        ])
        @include('accounting.partials.stat_card', [
            'tone' => 'amber',
            'label' => 'Open deposits '.$moneyLabel,
            'value' => $formatMoney($k['open_deposits']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2.25 18.75a5.25 5.25 0 105.25-5.25v0c0-1.24 1.01-2.25 2.25-2.25h15.75"/></svg>',
        ])
        @include('accounting.partials.stat_card', [
            'tone' => 'blue',
            'label' => 'Open advances '.$moneyLabel,
            'value' => $formatMoney($k['open_advances']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v8m-4-4h8"/></svg>',
        ])
        @include('accounting.partials.stat_card', [
            'tone' => 'red',
            'label' => 'Tax paid '.$moneyLabel,
            'value' => $formatMoney($k['tax']),
            'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 013.307-.457"/></svg>',
        ])
    </div>

    <div class="grid lg:grid-cols-2 gap-5 mb-5">
        <div class="section-card">
            <div class="section-title">12-month operating trend</div>
            <p class="section-desc">Based on expense <code class="text-[11px]">period_month</code>.</p>
            <div class="mt-4 space-y-2">
                @foreach ($d['trend'] as $point)
                    @php $pct = min(100, round(($point['value'] / $trendMax) * 100)); @endphp
                    <div class="flex items-center gap-2 text-[12px]">
                        <span class="w-10 shrink-0 text-slate-400 tabular-nums">{{ $point['label'] }}</span>
                        <div class="flex-1 h-6 bg-slate-100 dark:bg-slate-700 rounded-md overflow-hidden">
                            <div class="h-full bg-emerald-500/80 rounded-md" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-20 text-right font-mono tabular-nums text-slate-700 dark:text-slate-200">{{ $formatMoney($point['value']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Spend by transaction type</div>
            <p class="section-desc">Absolute {{ $moneyLabel }} in selected period.</p>
            <div class="mt-4 space-y-2">
                @forelse ($d['typeMix'] as $row)
                    @php $pctBar = min(100, round(($row['value'] / $typeMax) * 100)); @endphp
                    <div>
                        <div class="flex justify-between text-[12px] mb-1">
                            <span class="text-slate-700 dark:text-slate-200">{{ $row['label'] }}</span>
                            <span class="font-mono text-slate-500">{{ $formatMoney($row['value']) }} ({{ $row['pct'] }}%)</span>
                        </div>
                        <div class="h-2 bg-slate-100 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div class="h-full bg-accent-400 rounded-full" style="width: {{ $pctBar }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-[12px] text-slate-400">No expenses in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="section-card mb-5">
        <div class="section-title">Top operating categories</div>
        <div class="mt-4 space-y-3">
            @forelse ($d['topCategories'] as $row)
                @php $pctBar = min(100, round(($row['value'] / $catMax) * 100)); @endphp
                <div>
                    <div class="flex justify-between gap-2 text-[12px] mb-1">
                        <span class="text-slate-700 dark:text-slate-200 line-clamp-1">{{ $row['label'] }}</span>
                        <span class="font-mono text-slate-500 shrink-0">{{ $formatMoney($row['value']) }}</span>
                    </div>
                    <div class="h-2 bg-slate-100 dark:bg-slate-700 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-500/80 rounded-full" style="width: {{ $pctBar }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-[12px] text-slate-400">No operating expenses in this period.</p>
            @endforelse
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-5 mb-5">
        <div class="section-card">
            <div class="section-title">Fixed assets snapshot</div>
            <dl class="mt-3 grid sm:grid-cols-2 gap-3 text-[13px]">
                <div><dt class="text-slate-400">Active assets</dt><dd class="font-semibold">{{ $d['assets']['asset_count'] }}</dd></div>
                <div><dt class="text-slate-400">NBV (GBP)</dt><dd class="font-mono font-semibold">{{ number_format($d['assets']['nbv'], 4) }}</dd></div>
                <div><dt class="text-slate-400">Depreciation posted</dt><dd class="font-mono">{{ number_format($d['assets']['depreciation_posted'], 4) }} GBP</dd></div>
                <div><dt class="text-slate-400">Scheduled (pending+posted)</dt><dd class="font-mono">{{ number_format($d['assets']['depreciation_scheduled'], 4) }} GBP</dd></div>
            </dl>
            @can('accounting.assets.index')
                <a href="{{ route('admin.accounting.assets.index') }}" class="inline-block mt-4 text-[12px] text-accent-600 hover:underline">View fixed assets →</a>
            @endcan
        </div>

        <div class="section-card">
            <div class="section-title">Quick links</div>
            <ul class="mt-3 space-y-2 text-[13px]">
                <li><a href="{{ $expenseIndexUrl(['year' => $d['period']['start']->format('Y'), 'month' => $d['period']['start']->format('n')]) }}" class="text-accent-600 hover:underline">Expenses for this period</a></li>
                @can('accounting.fx_rates.index')
                    <li><a href="{{ route('admin.accounting.fx-rates.index') }}" class="text-accent-600 hover:underline">FX rates</a></li>
                @endcan
                @can('accounting.assets.post_depreciation')
                    <li><a href="{{ route('admin.accounting.assets.post-depreciation.form') }}" class="text-accent-600 hover:underline">Post depreciation</a></li>
                @endcan
            </ul>
            <p class="text-[11px] text-slate-400 mt-4">CSV/Excel exports will be added here in a later phase.</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="section-card">
            <div class="section-title">Largest operating expenses</div>
            <ul class="mt-3 space-y-2 text-[12px]">
                @forelse ($d['watch']['largest_opex'] as $row)
                    @php $col = $d['money'] === 'bdt' ? 'amount_bdt' : 'amount_gbp'; @endphp
                    <li class="flex justify-between gap-2">
                        <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="text-accent-600 hover:underline truncate">#{{ $row->id }} {{ $row->category->name ?? '' }}</a>
                        <span class="font-mono shrink-0">{{ $formatMoney($row->{$col}) }}</span>
                    </li>
                @empty
                    <li class="text-slate-400">None</li>
                @endforelse
            </ul>
        </div>

        <div class="section-card">
            <div class="section-title">Highest open deposit / advance</div>
            <ul class="mt-3 space-y-2 text-[12px]">
                @forelse ($d['watch']['open_balances'] as $row)
                    <li class="flex justify-between gap-2">
                        <a href="{{ route('admin.accounting.expenses.show', $row['expense_id']) }}" class="text-accent-600 hover:underline truncate">{{ $row['label'] }}</a>
                        <span class="font-mono shrink-0">{{ $formatMoney($row['open']) }}</span>
                    </li>
                @empty
                    <li class="text-slate-400">No open balances</li>
                @endforelse
            </ul>
        </div>

        <div class="section-card">
            <div class="section-title">Recent capitalized capex</div>
            <ul class="mt-3 space-y-2 text-[12px]">
                @forelse ($d['watch']['capitalized'] as $row)
                    <li class="flex justify-between gap-2">
                        <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="text-accent-600 hover:underline truncate">#{{ $row->id }} {{ $row->asset->name ?? '' }}</a>
                        @if ($row->asset)
                            <a href="{{ route('admin.accounting.assets.show', $row->asset) }}" class="text-slate-400 hover:text-accent-500 shrink-0">Asset</a>
                        @endif
                    </li>
                @empty
                    <li class="text-slate-400">None in period</li>
                @endforelse
            </ul>
        </div>

        <div class="section-card">
            <div class="section-title">Internal transfers</div>
            <ul class="mt-3 space-y-2 text-[12px]">
                @forelse ($d['watch']['transfers'] as $row)
                    @php $col = $d['money'] === 'bdt' ? 'amount_bdt' : 'amount_gbp'; @endphp
                    <li class="flex justify-between gap-2">
                        <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="text-accent-600 hover:underline truncate">
                            #{{ $row->id }} {{ $row->transferFromOffice->name ?? '?' }} → {{ $row->transferToOffice->name ?? '?' }}
                        </a>
                        <span class="font-mono shrink-0">{{ $formatMoney(abs($row->{$col})) }}</span>
                    </li>
                @empty
                    <li class="text-slate-400">None in period</li>
                @endforelse
            </ul>
        </div>
    </div>

    <p class="text-[11px] text-slate-400 mt-6">Operating {{ $moneyLabel }} includes manual opex and system depreciation. Excludes capex (including capitalized), deposit, advance, tax, and transfer.</p>
</div>
@endsection
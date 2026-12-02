@extends('layouts.app')

@section('title', 'Accounting dashboard')

@section('content')
@php
    $d = $dashboard;
    $k = $d['kpis'];
    $moneyLabel = $d['moneyLabel'];
    $formatMoney = fn ($v) => number_format((float) $v, 4);
    $formatTrendAmount = fn ($v) => (float) $v === 0.0 ? '0' : number_format((float) $v, 2);
    $formatWatchAmount = fn ($v) => (float) $v === 0.0 ? '0' : number_format(abs((float) $v), 2);
    $watchTypeLabels = ['deposit' => 'Deposit', 'advance' => 'Advance'];
    $trendMax = max((float) collect($d['trend'])->max('value'), 0.0);
    $trendTotal = (float) collect($d['trend'])->sum('value');
    $trendActiveMonths = collect($d['trend'])->where('value', '>', 0)->count();
    $typeMax = max(1, collect($d['typeMix'])->max('value') ?: 1);
    $catMax = max(1, collect($d['topCategories'])->max('value') ?: 1);
    $catTotal = (float) collect($d['topCategories'])->sum('value');
    $officeName = $offices->firstWhere('id', (int) request('acc_office_id'))?->name;
    $activeFilters = collect([request('acc_office_id'), request('period'), request('year'), request('month'), request('money')])
        ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'this_month' && $v !== 'gbp')->count()
        + (($periodPreset ?? 'this_month') !== 'this_month' ? 1 : 0);
    $chipQuery = fn (array $except) => array_filter([
        'acc_office_id' => in_array('acc_office_id', $except, true) ? null : request('acc_office_id'),
        'period' => in_array('period', $except, true) ? null : request('period'),
        'year' => in_array('year', $except, true) ? null : request('year'),
        'month' => in_array('month', $except, true) ? null : request('month'),
        'money' => in_array('money', $except, true) ? null : request('money'),
    ], fn ($v) => $v !== null && $v !== '');
    $expenseIndexUrl = fn (array $extra = []) => route('admin.accounting.expenses.index', array_filter(array_merge([
        'acc_office_id' => request('acc_office_id'),
        'year' => $d['period']['start']->format('Y'),
        'month' => $d['period']['start']->format('n'),
    ], $extra)));
    $currentTrendMonth = $d['period']['end']->format('Y-m');
    $typeDot = [
        'opex' => 'bg-blue-500',
        'capex' => 'bg-violet-500',
        'deposit' => 'bg-orange-500',
        'advance' => 'bg-sky-500',
        'tax' => 'bg-red-500',
        'transfer' => 'bg-teal-500',
    ];
@endphp

<div
    class="page-content max-w-6xl mx-auto px-4 sm:px-5 lg:px-6 pb-10"
    x-data="{ drawerOpen: false }"
    x-init="$nextTick(() => { if (typeof window.initTomSelectElements === 'function') window.initTomSelectElements($el); })"
    @keydown.escape.window="drawerOpen = false">

    {{-- Filter drawer --}}
    <div x-show="drawerOpen" x-transition.opacity @click="drawerOpen = false"
         class="fixed inset-0 bg-black/30 dark:bg-black/55 z-[200] backdrop-blur-[2px]" style="display:none;"></div>

    <div x-show="drawerOpen"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full"
         class="fixed top-0 right-0 bottom-0 w-full sm:w-[360px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 z-[201] shadow-2xl flex flex-col"
         style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <div>
                <p class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">Filters</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Refine period, office, and currency view</p>
            </div>
            <button type="button" @click="drawerOpen = false"
                    class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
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
            <p class="text-[11px] text-slate-400 leading-relaxed">Year + month override the preset for a single reporting month.</p>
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
                <label class="f-label">Display amounts</label>
                <select name="money" class="tom-select f-input w-full">
                    <option value="gbp" @selected(($d['money'] ?? 'gbp') === 'gbp')>GBP</option>
                    <option value="bdt" @selected(($d['money'] ?? 'gbp') === 'bdt')>BDT</option>
                </select>
            </div>
            <p class="text-[11px] text-slate-400">Summaries follow <span class="font-medium">period_month</span> on each expense.</p>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold text-sm shadow-sm">Apply filters</button>
            <a href="{{ route('admin.accounting.dashboard') }}" class="block w-full py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-xl text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Reset</a>
        </form>
    </div>

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-accent-500 dark:text-accent-300 mb-1">Finance overview</p>
            <h1 class="text-2xl font-semibold text-slate-800 dark:text-slate-100 tracking-tight">Accounting dashboard</h1>
            <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-1">{{ $d['period']['label'] }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap justify-end">
            <button type="button" @click="drawerOpen = true"
                    class="inline-flex items-center gap-2 px-3.5 py-2 text-[13px] border rounded-xl transition-colors {{ $activeFilters > 0 ? 'border-accent-200 bg-accent-400/10 text-accent-700 dark:text-accent-200' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                Filters
                @if ($activeFilters > 0)
                    <span class="bg-accent-400 text-white text-[9px] font-bold min-w-[18px] h-[18px] rounded-full flex items-center justify-center px-1">{{ $activeFilters }}</span>
                @endif
            </button>
            <a href="{{ route('admin.accounting.expenses.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-[13px] rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-accent-300 dark:hover:border-accent-600 transition-colors">
                <svg class="w-4 h-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                Expense ledger
            </a>
        </div>
    </div>

    @if ($officeName || ($periodPreset ?? '') !== 'this_month' || request('money') === 'bdt')
        <div class="flex flex-wrap gap-2 mb-4">
            @if ($officeName)
                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-800 bg-accent-50/80 dark:bg-accent-900/25 text-accent-700 dark:text-accent-200">
                    Office: {{ $officeName }}
                </span>
            @endif
            @if (($periodPreset ?? 'this_month') !== 'this_month')
                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-3 py-1 rounded-full border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    Period: {{ str_replace('_', ' ', $periodPreset) }}
                </span>
            @endif
            @if (request('money') === 'bdt')
                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-3 py-1 rounded-full border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-200">
                    Display: BDT
                </span>
            @endif
        </div>
    @endif

    @if (count($d['alerts']) > 0)
        <div class="space-y-2 mb-5">
            @foreach ($d['alerts'] as $alert)
                <div class="flex gap-2.5 rounded-xl border border-amber-200/80 dark:border-amber-800/50 bg-amber-50/90 dark:bg-amber-950/30 px-4 py-3">
                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v3.75m-8.91 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L12 15.75z"/></svg>
                    <p class="text-[12px] text-amber-900/90 dark:text-amber-100/90 leading-relaxed">{{ $alert['message'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Hero operating KPI --}}
    <div class="acc-dash-hero mb-5">
        <div class="acc-dash-hero__glow" aria-hidden="true"></div>
        <div class="relative grid lg:grid-cols-[1fr_auto] gap-6 items-end">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700/80 dark:text-emerald-300/90 mb-2">Operating P&amp;L</p>
                <div class="flex flex-wrap items-end gap-x-3 gap-y-2">
                    <span class="text-4xl sm:text-[2.75rem] font-bold font-mono tabular-nums text-slate-900 dark:text-white tracking-tight leading-none">
                        {{ $formatMoney($k['operating']) }}
                    </span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 pb-1">{{ $moneyLabel }}</span>
                </div>
                <p class="text-[12px] text-slate-600 dark:text-slate-400 mt-3 max-w-xl leading-relaxed">
                    Manual opex plus system depreciation for {{ $d['period']['label'] }}.
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:min-w-[220px]">
                <div class="rounded-xl bg-white/70 dark:bg-slate-900/40 border border-white/80 dark:border-slate-600/50 px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400">Total recorded</p>
                    <p class="text-lg font-mono font-bold text-slate-800 dark:text-slate-100">{{ $formatMoney($k['total']) }}</p>
                </div>
                <div class="rounded-xl bg-white/70 dark:bg-slate-900/40 border border-white/80 dark:border-slate-600/50 px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400">Capex</p>
                    <p class="text-lg font-mono font-bold text-violet-700 dark:text-violet-300">{{ $formatMoney($k['capex']) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Secondary KPI strip --}}
    <div class="acc-dash-kpi-grid mb-6">
        @foreach ([
            ['label' => 'Open deposits', 'value' => $k['open_deposits'], 'hint' => 'Outstanding balance'],
            ['label' => 'Open advances', 'value' => $k['open_advances'], 'hint' => 'Outstanding balance'],
            ['label' => 'Tax paid', 'value' => $k['tax'], 'hint' => 'In selected period'],
            ['label' => 'Active assets', 'value' => $d['assets']['asset_count'], 'hint' => 'On register', 'mono' => false],
            ['label' => 'NBV (GBP)', 'value' => $d['assets']['nbv'], 'hint' => 'Net book value', 'mono' => true, 'fixed' => true],
        ] as $card)
            <div class="acc-dash-kpi">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">{{ $card['label'] }}</p>
                <p class="text-xl font-bold tabular-nums text-slate-800 dark:text-slate-100 {{ ($card['mono'] ?? true) ? 'font-mono' : '' }}">
                    @if ($card['fixed'] ?? false)
                        {{ number_format((float) $card['value'], 4) }}
                    @elseif (($card['mono'] ?? true))
                        {{ $formatMoney($card['value']) }}
                    @else
                        {{ (int) $card['value'] }}
                    @endif
                </p>
                <p class="text-[10px] text-slate-400 mt-1">{{ $card['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-2 gap-5 mb-5">
        {{-- Trend chart --}}
        <div class="acc-dash-panel">
            <div class="acc-dash-panel__head">
                <div>
                    <p class="acc-dash-panel__title">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 3v18h18M7 16l4-4 4 4 5-6"/></svg>
                        Operating trend
                    </p>
                    <p class="acc-dash-panel__sub">
                        Last 12 months · {{ $moneyLabel }}
                        · {{ $trendActiveMonths }} month(s) with spend
                        · total {{ $formatTrendAmount($trendTotal) }}
                    </p>
                </div>
            </div>
            @if ($trendMax <= 0)
                <p class="text-[13px] text-slate-500 dark:text-slate-400 py-6 text-center">No operating spend in the last 12 months.</p>
            @else
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mb-3 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span>Scale: 0 – {{ $formatTrendAmount($trendMax) }} {{ $moneyLabel }}</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-sm bg-emerald-500"></span> Other months
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-sm bg-blue-500 ring-1 ring-blue-400/40"></span> Selected period
                    </span>
                </p>
                <div class="acc-dash-trend-list" role="list">
                    @foreach ($d['trend'] as $point)
                        @php
                            $value = (float) $point['value'];
                            $pct = $trendMax > 0 ? min(100, round(($value / $trendMax) * 100, 2)) : 0;
                            $isCurrent = ($point['month'] ?? '') === $currentTrendMonth;
                            $monthLabel = isset($point['month'])
                                ? \Carbon\Carbon::createFromFormat('Y-m', $point['month'])->format('M Y')
                                : ($point['label'] ?? '—');
                        @endphp
                        <div class="acc-dash-trend-row {{ $isCurrent ? 'is-current' : '' }} {{ $value <= 0 ? 'is-zero' : '' }}"
                             role="listitem"
                             title="{{ $monthLabel }}: {{ $formatMoney($value) }} {{ $moneyLabel }} operating">
                            <span class="acc-dash-trend-row__month">{{ $monthLabel }}</span>
                            <div class="acc-dash-trend-row__track" aria-hidden="true">
                                @if ($value > 0)
                                    <div class="acc-dash-trend-row__fill" style="width: {{ $pct }}%"></div>
                                @endif
                            </div>
                            <span class="acc-dash-trend-row__amount" title="{{ $formatMoney($value) }} {{ $moneyLabel }}">
                                {{ $formatTrendAmount($value) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Type mix --}}
        <div class="acc-dash-panel">
            <div class="acc-dash-panel__head">
                <div>
                    <p class="acc-dash-panel__title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" d="M20.488 9H15V3.512"/></svg>
                        Spend by type
                    </p>
                    <p class="acc-dash-panel__sub">Share of recorded {{ $moneyLabel }} in period</p>
                </div>
            </div>
            <div class="acc-dash-type-list mt-1">
                @forelse ($d['typeMix'] as $row)
                    @php
                        $pctBar = min(100, round(($row['value'] / $typeMax) * 100));
                        $typeKey = $row['type'] ?? 'opex';
                    @endphp
                    <div class="acc-dash-type-row">
                        <div class="acc-dash-type-row__head">
                            <span class="flex items-center gap-2 text-slate-700 dark:text-slate-200 min-w-0">
                                <span class="acc-dash-type-dot {{ $typeDot[$typeKey] ?? 'bg-slate-400' }}"></span>
                                <span class="truncate text-[12px] font-medium">{{ $row['label'] }}</span>
                            </span>
                            <span class="font-mono text-[12px] text-slate-600 dark:text-slate-300 shrink-0">
                                {{ $formatTrendAmount($row['value']) }}
                                <span class="text-slate-400 font-sans">({{ $row['pct'] }}%)</span>
                            </span>
                        </div>
                        <div class="acc-dash-type-row__track">
                            <div class="acc-dash-type-row__fill acc-dash-type-row__fill--{{ $typeKey }}" style="width: {{ $pctBar }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-[12px] text-slate-400 py-6 text-center">No activity in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="acc-dash-panel mb-5">
        <div class="acc-dash-panel__head flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="acc-dash-panel__title">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75"/></svg>
                    Top operating categories
                </p>
                <p class="acc-dash-panel__sub">
                    Top 10 opex categories in {{ $d['period']['label'] }}
                    · showing {{ count($d['topCategories']) }}
                    @if ($catTotal > 0)
                        · {{ $formatTrendAmount($catTotal) }} {{ $moneyLabel }} in this list
                    @endif
                </p>
            </div>
            @can('accounting.expenses.index')
                <a href="{{ $expenseIndexUrl(['expense_type' => 'opex']) }}"
                   class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-accent-600 dark:text-accent-400 hover:text-accent-700 dark:hover:text-accent-300 hover:underline shrink-0">
                    View all expenses
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            @endcan
        </div>
        <div class="acc-dash-cat-list">
            @forelse ($d['topCategories'] as $i => $row)
                @php
                    $pctBar = min(100, round(($row['value'] / $catMax) * 100));
                    $rank = $i + 1;
                    $rankClass = min($rank, 10);
                @endphp
                <div class="acc-dash-cat-item acc-dash-cat-item--rank-{{ $rankClass }}" title="{{ $row['label'] }}: {{ $formatMoney($row['value']) }} {{ $moneyLabel }} ({{ $row['pct'] }}% of top list)">
                    <div class="acc-dash-cat-item__rank">{{ $rank }}</div>
                    <div class="acc-dash-cat-item__body">
                        <div class="acc-dash-cat-item__head">
                            <span class="acc-dash-cat-item__label">{{ $row['label'] }}</span>
                            <span class="acc-dash-cat-item__amount">
                                {{ $formatTrendAmount($row['value']) }}
                                <span class="acc-dash-cat-item__pct">{{ $row['pct'] }}%</span>
                            </span>
                        </div>
                        <div class="acc-dash-cat-item__track">
                            <div class="acc-dash-cat-item__fill" style="width: {{ $pctBar }}%"></div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-[12px] text-slate-400 py-4 text-center">No operating expenses in this period.</p>
            @endforelse
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5 mb-5 items-stretch">
        <div class="acc-dash-panel lg:col-span-1 h-full flex flex-col">
            <p class="acc-dash-panel__title mb-3">
                <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5"/></svg>
                Fixed assets
            </p>
            <dl class="space-y-3 text-[13px]">
                <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-700 pb-2">
                    <dt class="text-slate-400">Depreciation posted</dt>
                    <dd class="font-mono font-medium">{{ number_format($d['assets']['depreciation_posted'], 4) }} GBP</dd>
                </div>
                <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-700 pb-2">
                    <dt class="text-slate-400">Scheduled (period)</dt>
                    <dd class="font-mono font-medium">{{ number_format($d['assets']['depreciation_scheduled'], 4) }} GBP</dd>
                </div>
            </dl>
            @can('accounting.assets.index')
                <a href="{{ route('admin.accounting.assets.index') }}" class="inline-flex items-center gap-1 mt-4 text-[12px] font-semibold text-accent-600 hover:text-accent-500">
                    Open asset register
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            @endcan
        </div>

        <div class="acc-dash-panel lg:col-span-2 h-full flex flex-col">
            <p class="acc-dash-panel__title mb-3">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                Quick actions
            </p>
            @php
                $quickCatCreateUrl = route('admin.accounting.expense-categories.create', array_filter([
                    'acc_office_id' => request('acc_office_id'),
                ]));
            @endphp
            <div class="acc-dash-quick-grid flex-1">
                @can('accounting.expense_categories.index')
                    <a href="{{ route('admin.accounting.expense-categories.index', array_filter(['acc_office_id' => request('acc_office_id')])) }}" class="acc-dash-quick-item acc-dash-quick-item--teal">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">Exp Categories</span>
                    </a>
                @endcan
                @can('accounting.expense_categories.create')
                    <a href="{{ $quickCatCreateUrl }}" class="acc-dash-quick-item acc-dash-quick-item--teal">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">Add Category</span>
                    </a>
                @endcan
                @can('accounting.expenses.index')
                    <a href="{{ $expenseIndexUrl() }}" class="acc-dash-quick-item acc-dash-quick-item--accent">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm0 5.25h.007v.008H3.75v-.008zm0 5.25h.007v.008H3.75v-.008z"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">Expenses</span>
                    </a>
                @endcan
                @can('accounting.expenses.create')
                    <a href="{{ route('admin.accounting.expenses.create') }}" class="acc-dash-quick-item acc-dash-quick-item--accent">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">Post Expense</span>
                    </a>
                @endcan
                @can('accounting.assets.index')
                    <a href="{{ route('admin.accounting.assets.index') }}" class="acc-dash-quick-item acc-dash-quick-item--violet">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2.25 21h19.5M3.75 9.75V6.75A2.25 2.25 0 016 4.5h12A2.25 2.25 0 0120.25 6.75v3M3.75 9.75h16.5M6 21v-5.25m12 5.25v-5.25"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">Assets</span>
                    </a>
                @endcan
                @can('accounting.fx_rates.index')
                    <a href="{{ route('admin.accounting.fx-rates.index') }}" class="acc-dash-quick-item acc-dash-quick-item--amber">
                        <span class="acc-dash-quick-item__icon">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 3m0 0h-5.25M21 3v5.25"/></svg>
                        </span>
                        <span class="acc-dash-quick-item__label">FX Rate</span>
                    </a>
                @endcan
            </div>
        </div>
    </div>

    {{-- Activity to review --}}
    <div class="acc-dash-panel mb-4">
        <div class="acc-dash-panel__head mb-4">
            <div>
                <p class="acc-dash-panel__title">Activity to review</p>
                <p class="acc-dash-panel__sub">Shortcuts for this period — each row opens the expense or asset.</p>
            </div>
            <span class="acc-dash-watch-money-tag">{{ $moneyLabel }} amounts</span>
        </div>

        <div class="acc-dash-watch-grid">
            {{-- Largest operating --}}
            <section class="acc-dash-watch-card">
                <header class="acc-dash-watch-card__head">
                    <div>
                        <h3 class="acc-dash-watch-card__title">Largest operating spend</h3>
                        <p class="acc-dash-watch-card__hint">Top 5 by amount in period</p>
                    </div>
                    @can('accounting.expenses.index')
                        <a href="{{ $expenseIndexUrl(['expense_type' => 'opex']) }}" class="acc-dash-watch-card__link">All expenses</a>
                    @endcan
                </header>
                <div class="acc-dash-watch-list">
                    @forelse ($d['watch']['largest_opex'] as $row)
                        @php
                            $col = $d['money'] === 'bdt' ? 'amount_bdt' : 'amount_gbp';
                            $amt = (float) $row->{$col};
                            $neg = $amt < 0;
                        @endphp
                        <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="acc-dash-watch-row">
                            <div class="acc-dash-watch-row__main min-w-0">
                                <p class="acc-dash-watch-row__title truncate">{{ $row->category->name ?? 'Uncategorised' }}</p>
                                <p class="acc-dash-watch-row__meta">
                                    <span class="font-mono">#{{ $row->id }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">·</span>
                                    {{ $row->expense_date?->format('d M Y') ?? '—' }}
                                    @if ($row->category?->office?->name)
                                        <span class="text-slate-300 dark:text-slate-600">·</span>
                                        <span class="truncate">{{ $row->category->office->name }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="acc-dash-watch-row__aside">
                                <span class="acc-dash-watch-row__amount {{ $neg ? 'text-emerald-600 dark:text-emerald-400' : '' }}">
                                    {{ $neg ? '−' : '' }}{{ $formatWatchAmount($amt) }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <p class="acc-dash-watch-empty">No operating expenses in this period.</p>
                    @endforelse
                </div>
            </section>

            {{-- Open deposit / advance --}}
            <section class="acc-dash-watch-card">
                <header class="acc-dash-watch-card__head">
                    <div>
                        <h3 class="acc-dash-watch-card__title">Open deposits &amp; advances</h3>
                        <p class="acc-dash-watch-card__hint">Original payment not fully settled</p>
                    </div>
                </header>
                <div class="acc-dash-watch-list">
                    @forelse ($d['watch']['open_balances'] as $row)
                        <a href="{{ route('admin.accounting.expenses.show', $row['expense_id']) }}" class="acc-dash-watch-row">
                            <div class="acc-dash-watch-row__main min-w-0">
                                <p class="acc-dash-watch-row__title flex items-center gap-2 min-w-0">
                                    <span class="acc-dash-watch-pill acc-dash-watch-pill--{{ $row['type'] }}">{{ $watchTypeLabels[$row['type']] ?? ucfirst($row['type']) }}</span>
                                    <span class="truncate">{{ $row['category_name'] ?: '—' }}</span>
                                </p>
                                <p class="acc-dash-watch-row__meta truncate">
                                    <span class="font-mono">#{{ $row['expense_id'] }}</span>
                                    @if ($row['office_name'] !== '')
                                        <span class="text-slate-300 dark:text-slate-600">·</span> {{ $row['office_name'] }}
                                    @endif
                                    @if ($row['reference'] !== '')
                                        <span class="text-slate-300 dark:text-slate-600">·</span> {{ $row['reference'] }}
                                    @endif
                                </p>
                            </div>
                            <div class="acc-dash-watch-row__aside">
                                <span class="acc-dash-watch-row__label">Open</span>
                                <span class="acc-dash-watch-row__amount">{{ $formatWatchAmount($row['open']) }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="acc-dash-watch-empty">Nothing open — all deposits and advances are settled.</p>
                    @endforelse
                </div>
            </section>

            {{-- Capitalized --}}
            <section class="acc-dash-watch-card">
                <header class="acc-dash-watch-card__head">
                    <div>
                        <h3 class="acc-dash-watch-card__title">Capex → assets</h3>
                        <p class="acc-dash-watch-card__hint">Payments capitalized in period</p>
                    </div>
                    @can('accounting.assets.index')
                        <a href="{{ route('admin.accounting.assets.index') }}" class="acc-dash-watch-card__link">Assets</a>
                    @endcan
                </header>
                <div class="acc-dash-watch-list">
                    @forelse ($d['watch']['capitalized'] as $row)
                        @php $col = $d['money'] === 'bdt' ? 'amount_bdt' : 'amount_gbp'; @endphp
                        <div class="acc-dash-watch-row acc-dash-watch-row--split">
                            <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="acc-dash-watch-row__main min-w-0 flex-1">
                                <p class="acc-dash-watch-row__title truncate">{{ $row->asset->name ?? ($row->category->name ?? 'Capitalized payment') }}</p>
                                <p class="acc-dash-watch-row__meta">
                                    Expense <span class="font-mono">#{{ $row->id }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">·</span>
                                    {{ $formatWatchAmount($row->{$col}) }} {{ $moneyLabel }}
                                </p>
                            </a>
                            @if ($row->asset)
                                <a href="{{ route('admin.accounting.assets.show', $row->asset) }}" class="acc-dash-watch-row__cta">Asset</a>
                            @endif
                        </div>
                    @empty
                        <p class="acc-dash-watch-empty">No capex capitalized in this period.</p>
                    @endforelse
                </div>
            </section>

            {{-- Transfers --}}
            <section class="acc-dash-watch-card">
                <header class="acc-dash-watch-card__head">
                    <div>
                        <h3 class="acc-dash-watch-card__title">Inter-office transfers</h3>
                        <p class="acc-dash-watch-card__hint">Internal moves in period</p>
                    </div>
                </header>
                <div class="acc-dash-watch-list">
                    @forelse ($d['watch']['transfers'] as $row)
                        @php $col = $d['money'] === 'bdt' ? 'amount_bdt' : 'amount_gbp'; @endphp
                        <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="acc-dash-watch-row">
                            <div class="acc-dash-watch-row__main min-w-0">
                                <p class="acc-dash-watch-row__title truncate">
                                    {{ $row->transferFromOffice->name ?? '?' }}
                                    <span class="text-slate-400 font-normal"> → </span>
                                    {{ $row->transferToOffice->name ?? '?' }}
                                </p>
                                <p class="acc-dash-watch-row__meta">
                                    <span class="font-mono">#{{ $row->id }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">·</span>
                                    {{ $row->expense_date?->format('d M Y') ?? '—' }}
                                </p>
                            </div>
                            <div class="acc-dash-watch-row__aside">
                                <span class="acc-dash-watch-row__amount">{{ $formatWatchAmount($row->{$col}) }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="acc-dash-watch-empty">No inter-office transfers in this period.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <p class="text-[11px] text-center text-slate-400 leading-relaxed px-4">
        Operating {{ $moneyLabel }} = opex + system depreciation. Excludes capex, deposit, advance, tax, and transfer from the operating total.
    </p>
</div>
@endsection
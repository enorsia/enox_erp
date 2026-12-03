@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
@php
    $return_url = urlencode(request()->fullUrl());
    $activeFilters = collect([request('acc_office_id'), request('category_id'), request('year'), request('month'), request('currency'), request('settlement'), request('expense_type'), request('q')])->filter(fn ($v) => $v !== null && $v !== '')->count();
    $chipQuery = fn (array $except) => array_filter([
        'acc_office_id' => in_array('acc_office_id', $except, true) ? null : request('acc_office_id'),
        'category_id' => in_array('category_id', $except, true) ? null : request('category_id'),
        'year' => in_array('year', $except, true) ? null : request('year'),
        'month' => in_array('month', $except, true) ? null : request('month'),
        'currency' => in_array('currency', $except, true) ? null : request('currency'),
        'settlement' => in_array('settlement', $except, true) ? null : request('settlement'),
        'expense_type' => in_array('expense_type', $except, true) ? null : request('expense_type'),
        'q' => in_array('q', $except, true) ? null : request('q'),
    ], fn ($v) => $v !== null && $v !== '');
    $officeName = $offices->firstWhere('id', (int) request('acc_office_id'))?->name;
    $categoryLabel = null;
    if (request('acc_office_id') && request('category_id') && isset($categoryTreesByOffice[(int) request('acc_office_id')])) {
        $categoryMatch = collect($categoryTreesByOffice[(int) request('acc_office_id')])->firstWhere('id', (int) request('category_id'));
        $categoryLabel = is_array($categoryMatch) ? ($categoryMatch['label'] ?? null) : null;
    }
    $typeFilterUrl = fn (string $type) => route('admin.accounting.expenses.index', array_filter(array_merge(
        request()->only(['acc_office_id', 'category_id', 'year', 'month', 'currency', 'settlement', 'q']),
        ['expense_type' => $type],
    ), fn ($v) => $v !== null && $v !== ''));
    $typeAccent = [
        'opex' => 'border-l-blue-500',
        'capex' => 'border-l-violet-500',
        'deposit' => 'border-l-orange-500',
        'advance' => 'border-l-sky-500',
        'tax' => 'border-l-red-500',
        'transfer' => 'border-l-teal-500',
    ];
@endphp

<div
    x-data="{
        drawerOpen: false,
        categoriesByOffice: @js($categoryTreesByOffice),
        officeId: @js(request('acc_office_id') ? (string) request('acc_office_id') : ''),
        categoryId: @js(request('category_id') ? (string) request('category_id') : ''),
        onOfficeChange() {
            const opts = this.categoriesByOffice[this.officeId] || [];
            const valid = opts.some(o => String(o.id) === String(this.categoryId));
            if (! valid) {
                this.categoryId = '';
            }
            this.rebuildCategorySelect();
        },
        rebuildCategorySelect() {
            const el = this.$refs.categorySelect;
            if (! el) {
                return;
            }
            if (el.tomselect) {
                el.tomselect.destroy();
                el.tomselect = null;
            }
            el.innerHTML = '';
            const hasOffice = Boolean(this.officeId);
            el.dataset.placeholder = hasOffice ? 'All categories' : 'Select office first';
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = hasOffice ? 'All categories' : 'Select office first';
            el.appendChild(placeholder);
            if (hasOffice && this.categoriesByOffice[this.officeId]) {
                this.categoriesByOffice[this.officeId].forEach((o) => {
                    const opt = document.createElement('option');
                    opt.value = o.id;
                    opt.textContent = o.label;
                    if (String(o.id) === String(this.categoryId)) {
                        opt.selected = true;
                    }
                    el.appendChild(opt);
                });
            } else {
                this.categoryId = '';
            }
            el.disabled = false;
            if (typeof window.initTomSelectElements === 'function') {
                window.initTomSelectElements(el);
            }
            if (el.tomselect) {
                if (hasOffice) {
                    el.tomselect.enable();
                } else {
                    el.tomselect.disable();
                }
                el.tomselect.on('change', (val) => {
                    this.categoryId = val || '';
                });
                if (this.categoryId && hasOffice) {
                    el.tomselect.setValue(this.categoryId, true);
                } else {
                    el.tomselect.clear(true);
                }
            }
        },
        initFilterSelects() {
            this.$nextTick(() => {
                const officeEl = this.$refs.officeSelect;
                if (officeEl?.tomselect) {
                    officeEl.tomselect.on('change', (val) => {
                        this.officeId = val || '';
                        this.onOfficeChange();
                    });
                } else if (officeEl) {
                    officeEl.addEventListener('change', (e) => {
                        this.officeId = e.target.value;
                        this.onOfficeChange();
                    });
                }
                this.rebuildCategorySelect();
            });
        },
    }"
    x-init="initFilterSelects()"
    @keydown.escape.window="drawerOpen = false">

    {{-- Filter drawer backdrop --}}
    <div x-show="drawerOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="drawerOpen = false"
         class="fixed inset-0 bg-black/25 dark:bg-black/50 z-[200]" style="display:none;"></div>

    {{-- Filter drawer --}}
    <div x-show="drawerOpen"
         x-transition:enter="transition ease-out duration-250" x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="fixed top-0 right-0 bottom-0 w-full sm:w-[340px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 flex flex-col z-[201] shadow-2xl"
         style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
            <div class="flex items-center gap-2 text-[15px] font-semibold text-slate-800 dark:text-slate-100">
                <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                Filters
            </div>
            <button type="button" @click="drawerOpen = false" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="get" action="{{ route('admin.accounting.expenses.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5 text-[13px]">
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Office</p>
                    <select name="acc_office_id" x-ref="officeSelect" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All offices">
                        <option value="">All</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected((int) request('acc_office_id') === $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Category</p>
                    <select name="category_id" x-ref="categorySelect" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700"
                            data-placeholder="{{ request('acc_office_id') ? 'All categories' : 'Select office first' }}">
                        <option value="">{{ request('acc_office_id') ? 'All categories' : 'Select office first' }}</option>
                        @if (request('acc_office_id') && isset($categoryTreesByOffice[(int) request('acc_office_id')]))
                            @foreach ($categoryTreesByOffice[(int) request('acc_office_id')] as $option)
                                <option value="{{ $option['id'] }}" @selected((int) request('category_id') === (int) $option['id'])>{{ $option['label'] }}</option>
                            @endforeach
                        @endif
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1.5">Choose an office to load its category tree. Groups include all line items underneath.</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Year</p>
                    <select name="year" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All years">
                        <option value="">All</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) request('year') === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Month</p>
                    <select name="month" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All months">
                        <option value="">All</option>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected((int) request('month') === (int) $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Currency</p>
                    <select name="currency" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All currencies">
                        <option value="">All</option>
                        @foreach ($currencies as $code)
                            <option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Settlement</p>
                    <select name="settlement" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All">
                        <option value="">All</option>
                        @foreach ($settlements as $val => $label)
                            <option value="{{ $val }}" @selected(request('settlement') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Search</p>
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Reference, notes, category…"
                               class="w-full pl-8 pr-3 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"/>
                    </div>
                </div>
            </div>
            <div class="flex gap-2.5 px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
                <a href="{{ route('admin.accounting.expenses.index') }}" class="flex-1 py-2.5 text-[13px] text-center border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors font-medium">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expenses</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Each row shows reference (when set), transaction type, and whether money was <span class="text-emerald-600 dark:text-emerald-400 font-medium">cash in</span> or <span class="text-red-600 dark:text-red-400 font-medium">cash out</span> plus settlement.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap justify-end">
                <button type="button" @click="drawerOpen = true"
                        class="flex items-center gap-2 px-3.5 py-2 text-[13px] border rounded-lg transition-colors {{ $activeFilters > 0 ? 'border-accent-200 bg-accent-400/10 text-accent-600 dark:text-accent-200' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                    Filters
                    @if ($activeFilters > 0)
                        <span class="bg-accent-400 text-white text-[9px] font-semibold min-w-[16px] h-4 rounded-full flex items-center justify-center px-1">{{ $activeFilters }}</span>
                    @endif
                </button>
                @can('accounting.expenses.create')
                    <a href="{{ route('admin.accounting.expenses.create') }}?return_url={{ $return_url }}"
                       class="flex items-center gap-2 px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Record Expense
                    </a>
                @endcan
            </div>
        </div>

        @if ($activeFilters > 0)
            <div class="flex flex-wrap gap-2 mb-4">
                @if (request('acc_office_id') && $officeName)
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Office:</span> {{ $officeName }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['acc_office_id', 'category_id'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('category_id') && $categoryLabel)
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700 max-w-[280px]">
                        <span class="font-semibold shrink-0">Category:</span>
                        <span class="truncate">{{ $categoryLabel }}</span>
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['category_id'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none shrink-0">&times;</a>
                    </div>
                @endif
                @if (request('year'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Year:</span> {{ request('year') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['year'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('month'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Month:</span> {{ $months[(int) request('month')] ?? request('month') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['month'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('currency'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Currency:</span> {{ request('currency') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['currency'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('settlement'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Settlement:</span> {{ $settlements[request('settlement')] ?? request('settlement') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['settlement'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('expense_type'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Type:</span> {{ $expenseTypes[request('expense_type')] ?? request('expense_type') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['expense_type'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('q'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Search:</span> {{ request('q') }}
                        <a href="{{ route('admin.accounting.expenses.index', $chipQuery(['q'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
            </div>
        @endif
        <div class="mb-4 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden" aria-label="Expense summary">
            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 dark:divide-slate-700 bg-slate-50/80 dark:bg-slate-800/50">
                <div class="px-3 py-3 sm:px-5 sm:py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Total GBP (filtered)</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-mono font-bold tabular-nums text-slate-800 dark:text-slate-100 break-all sm:break-normal">{{ number_format($totalGbp ?? 0, 4) }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-snug">All rows including capitalized capex</p>
                </div>
                <div class="px-3 py-3 sm:px-5 sm:py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Operating GBP (filtered)</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-mono font-bold tabular-nums text-emerald-700 dark:text-emerald-400 break-all sm:break-normal">{{ number_format($operatingGbp ?? 0, 4) }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-snug">Opex + system depreciation; excludes capex, deposit, advance, tax, transfer</p>
                </div>
            </div>
            <div class="px-3 py-3 sm:px-5 sm:py-4 border-t border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-3">By expense type</p>
                <div class="w-full min-w-0">
                <div class="grid grid-cols-1 min-[480px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-x-4 gap-y-5 sm:gap-y-4 w-full">
                    @foreach ($typeSummaries ?? [] as $row)
                        @php
                            $typeKey = $row['type'];
                            $activeType = request('expense_type') === $typeKey;
                            $hasMetrics = count($row['metrics'] ?? []) > 0;
                            $isEmpty = ! $hasMetrics && $row['count'] === 0;
                        @endphp
                        <div class="min-w-0 border-l-[3px] pl-3 pr-1 pb-4 border-b border-slate-100 dark:border-slate-700/80 min-[480px]:border-b-0 min-[480px]:pb-0 last:border-b-0 last:pb-0 xl:pb-0 {{ $typeAccent[$typeKey] ?? 'border-l-slate-300' }} {{ $activeType ? 'bg-accent-50/40 dark:bg-accent-900/15 -mx-1 px-3 sm:mx-0 sm:px-3 sm:pl-3.5 rounded-r' : '' }} {{ $isEmpty ? 'opacity-50' : '' }}">
                            <a href="{{ $typeFilterUrl($typeKey) }}"
                               class="block text-[13px] sm:text-sm font-semibold leading-snug text-accent-600 dark:text-accent-400 hover:underline {{ $activeType ? 'underline' : '' }}"
                               title="{{ $row['label'] }}">{{ $row['label'] }}</a>
                            <p class="text-[11px] text-slate-400 tabular-nums mt-1">{{ $row['count'] }} {{ $row['count'] === 1 ? 'row' : 'rows' }}</p>
                            @if ($hasMetrics)
                                @php
                                    $recordedGroup = [];
                                    $cashGroup = [];
                                    $extraGroup = [];
                                    $cashLabels = ['Cash out', 'Cash in', 'Net', 'Netted payout'];
                                    foreach ($row['metrics'] as $metric) {
                                        $label = $metric['label'] ?? '';
                                        if ($label === 'Recorded') {
                                            $recordedGroup[] = $metric;
                                        } elseif (in_array($label, $cashLabels, true)) {
                                            $cashGroup[] = $metric;
                                        } else {
                                            $extraGroup[] = $metric;
                                        }
                                    }
                                    $metricGroups = array_values(array_filter(
                                        [
                                            ['key' => 'recorded', 'items' => $recordedGroup],
                                            ['key' => 'cash', 'items' => $cashGroup],
                                            ['key' => 'extra', 'items' => $extraGroup],
                                        ],
                                        fn ($g) => count($g['items']) > 0,
                                    ));
                                @endphp
                                <div class="mt-2 divide-y divide-slate-200/80 dark:divide-slate-600/80">
                                    @foreach ($metricGroups as $group)
                                        <dl class="space-y-1.5 py-2.5 first:pt-0 last:pb-0">
                                            @foreach ($group['items'] as $metric)
                                                @php
                                                    $tone = $metric['tone'] ?? null;
                                                    $valueClass = match ($tone) {
                                                        'in' => 'text-emerald-700 dark:text-emerald-400',
                                                        'net' => 'font-semibold text-slate-800 dark:text-slate-100',
                                                        default => 'text-slate-700 dark:text-slate-200',
                                                    };
                                                    $isRecorded = ($metric['label'] ?? '') === 'Recorded';
                                                @endphp
                                                <div @if (! empty($metric['hint'])) title="{{ $metric['hint'] }}" @endif>
                                                    <dt class="text-[10px] uppercase tracking-wide text-slate-400 leading-snug {{ $isRecorded ? 'text-slate-500 dark:text-slate-400' : '' }}">
                                                        @if (! empty($metric['filter_url']))
                                                            <a href="{{ $metric['filter_url'] }}" class="normal-case text-xs font-medium tracking-normal text-accent-600 dark:text-accent-400 hover:underline line-clamp-2">{{ $metric['label'] }}</a>
                                                        @elseif (! empty($metric['label_normal']))
                                                            <span class="normal-case text-xs font-medium tracking-normal text-slate-500 dark:text-slate-400 line-clamp-2">{{ $metric['label'] }}</span>
                                                        @else
                                                            {{ $metric['label'] }}
                                                        @endif
                                                    </dt>
                                                    <dd class="font-mono tabular-nums leading-tight mt-1 break-all sm:break-normal {{ $isRecorded ? 'text-base sm:text-[15px] font-bold' : 'text-[13px] sm:text-sm' }} {{ $valueClass }}">
                                                        {{ number_format($metric['value'], 4) }}
                                                        @if (! empty($metric['suffix']))
                                                            <span class="font-sans text-[11px] text-slate-400 font-normal ml-0.5 block sm:inline mt-0.5 sm:mt-0">({{ $metric['suffix'] }})</span>
                                                        @endif
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-xs text-slate-400">—</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 min-w-[240px]">Expense</th>
                            <th class="px-4 py-3 min-w-[180px]">Type &amp; settlement</th>
                            <th class="px-4 py-3 text-left">Original</th>
                            <th class="px-4 py-3 text-left">GBP</th>
                            <th class="px-4 py-3 text-left">BDT</th>
                            <th class="px-4 py-3 w-32 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($expenses as $i => $row)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition-colors">
                                <td class="px-4 py-3 text-slate-400 dark:text-slate-500">{{ $start + $i }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="text-slate-800 dark:text-slate-100">{{ $row->expense_date->format('d M Y') }}</p>
                                    @if ($row->isDepreciationReference())
                                        @php $linkedAssetId = $row->linkedAssetId(); @endphp
                                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-1 max-w-[180px] truncate"
                                           title="Depreciation · Asset #{{ $linkedAssetId }}">
                                            <span class="text-slate-400">Ref:</span>
                                            <span class="font-mono">Depreciation ·</span>
                                            @can('accounting.assets.show')
                                                <a href="{{ route('admin.accounting.assets.show', $linkedAssetId) }}"
                                                   class="font-mono text-accent-600 dark:text-accent-400 hover:underline">
                                                    Asset #{{ $linkedAssetId }}
                                                </a>
                                            @else
                                                <span class="font-mono">Asset #{{ $linkedAssetId }}</span>
                                            @endcan
                                        </p>
                                    @elseif ($originalId = $row->cashInOriginalExpenseId())
                                        @php $refText = $row->cashInReferenceText(); @endphp
                                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-1 max-w-[200px] truncate"
                                           title="{{ $refText ? $refText.' · Expense #'.$originalId : 'Cash in · Expense #'.$originalId }}">
                                            <span class="text-slate-400">Ref:</span>
                                            @if ($refText)
                                                <span class="font-mono">{{ $refText }}</span>
                                                <span class="text-slate-300 dark:text-slate-600 mx-0.5">·</span>
                                            @else
                                                <span class="font-mono text-emerald-600 dark:text-emerald-400">Cash in</span>
                                                <span class="text-slate-300 dark:text-slate-600 mx-0.5">·</span>
                                            @endif
                                            @can('accounting.expenses.show')
                                                <a href="{{ route('admin.accounting.expenses.show', $originalId) }}"
                                                   class="font-mono text-accent-600 dark:text-accent-400 hover:underline">
                                                    Expense #{{ $originalId }}
                                                </a>
                                            @else
                                                <span class="font-mono">Expense #{{ $originalId }}</span>
                                            @endcan
                                        </p>
                                    @elseif ($ref = $row->displayReference())
                                        <p class="text-[11px] font-mono font-medium text-slate-500 dark:text-slate-400 mt-1 truncate max-w-[140px]" title="{{ $ref }}">
                                            Ref: {{ $ref }}
                                        </p>
                                    @elseif ($row->isCashIn())
                                        <p class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 mt-1">Cash in</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 max-w-[320px] text-slate-700 dark:text-slate-200">
                                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate" title="{{ $row->category->office->name ?? '—' }}">
                                        <span class="text-slate-400 dark:text-slate-500">Office:</span>
                                        {{ $row->category->office->name ?? '—' }}
                                    </p>
                                    <p class="text-[13px] line-clamp-2 mt-0.5" title="{{ $categoryPaths[$row->id] ?? $row->category?->name ?? '—' }}">
                                        {{ $categoryPaths[$row->id] ?? $row->category?->name ?? '—' }}
                                    </p>
                                    @if ($row->is_capitalized)
                                        <span class="badge-custom badge-blue text-[9px] mt-1.5">Capitalized</span>
                                    @elseif ($row->source === 'system')
                                        <span class="badge-custom text-[9px] mt-1.5 bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">System</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1 max-w-[200px]">
                                        <span class="badge-custom {{ $row->typeBadgeClass() }} text-[9px] leading-tight" title="Transaction type">
                                            {{ $row->expenseTypeLabel() }}
                                        </span>
                                        @if ($row->isCashIn())
                                            <span class="badge-custom badge-green text-[9px] leading-tight" title="Money received (negative amount)">
                                                Cash in
                                            </span>
                                        @else
                                            <span class="badge-custom badge-red text-[9px] leading-tight" title="Money paid out">
                                                Cash out
                                            </span>
                                            @if ($row->settlement === 'netted_from_payout')
                                                <span class="badge-custom badge-amber text-[9px] leading-tight" title="Settled from marketplace payout">
                                                    {{ $row->settlementLabel() }}
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                @php
                                    $origNegative = (float) $row->original_amount < 0;
                                @endphp
                                <td class="px-4 py-3 text-left font-mono tabular-nums {{ $origNegative ? 'text-red-600 dark:text-red-400' : 'text-slate-800 dark:text-slate-100' }}">
                                    {{ number_format((float) $row->original_amount, 2) }} {{ $row->currency }}
                                </td>
                                <td class="px-4 py-3 text-left font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $row->amount_gbp, 4) }}</td>
                                <td class="px-4 py-3 text-left font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $row->amount_bdt, 4) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('accounting.expenses.show')
                                            <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-100 dark:hover:bg-slate-600 transition-colors" title="View">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </a>
                                        @endcan
                                        @php
                                            $expenseLocked = $row->is_capitalized || $row->source === 'system';
                                            $lockTooltip = $row->is_capitalized
                                                ? 'Cannot change — already capitalized on the asset register.'
                                                : ($row->source === 'system'
                                                    ? 'Cannot change — system depreciation row.'
                                                    : '');
                                        @endphp
                                        @can('accounting.expenses.edit')
                                            @if ($expenseLocked)
                                                <span class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-300 dark:text-slate-600 cursor-not-allowed" title="{{ $lockTooltip }}" role="img" aria-label="{{ $lockTooltip }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </span>
                                            @else
                                                <a href="{{ route('admin.accounting.expenses.edit', $row) }}" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-100 dark:hover:bg-slate-600 transition-colors" title="Edit">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </a>
                                            @endif
                                        @endcan
                                        @can('accounting.expenses.delete')
                                            @if ($expenseLocked)
                                                <span class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-300 dark:text-slate-600 cursor-not-allowed" title="{{ $lockTooltip }}" role="img" aria-label="{{ $lockTooltip }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </span>
                                            @else
                                                <form method="POST" action="{{ route('admin.accounting.expenses.destroy', $row) }}" class="inline" onsubmit="return confirm('Delete this expense? It can be restored from the database if needed.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500 dark:hover:text-red-400 dark:hover:bg-slate-600 transition-colors" title="Delete">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-slate-400 dark:text-slate-500">
                                    No expenses yet. <br/>
                                    @can('accounting.expenses.create')
                                        <a href="{{ route('admin.accounting.expenses.create') }}?return_url={{ $return_url }}" class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 text-sm rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Record Expense</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($expenses->hasPages())
                <div class="px-4 py-3 border-t">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

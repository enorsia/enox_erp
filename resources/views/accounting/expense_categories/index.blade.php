@extends('layouts.app')

@section('title', 'Expense Categories')

@section('content')
@php
    $return_url = urlencode(request()->fullUrl());
    $types = $expenseTypes ?? config('accounting.expense_types', []);
    $typeBadges = [
        'opex' => 'badge-blue',
        'capex' => 'badge-purple',
        'deposit' => 'badge-orange',
        'tax' => 'badge-red',
        'transfer' => 'badge-teal',
        'advance' => 'badge-blue',
    ];
    $settlements = $expenseSettlements ?? config('accounting.expense_settlements', []);
    $activeFilters = collect([request('acc_office_id'), request('type'), request('settlement'), request('q'), request('is_active')])->filter(fn ($v) => $v !== null && $v !== '')->count();
    $filterQuery = fn (array $except = []) => array_filter([
        'acc_office_id' => in_array('acc_office_id', $except, true) ? null : request('acc_office_id'),
        'type' => in_array('type', $except, true) ? null : request('type'),
        'settlement' => in_array('settlement', $except, true) ? null : request('settlement'),
        'q' => in_array('q', $except, true) ? null : request('q'),
        'is_active' => in_array('is_active', $except, true) ? null : request('is_active'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div id="accounting-expense-category-page-content"></div>

<div x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false">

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
        <form method="get" action="{{ route('admin.accounting.expense-categories.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Office</p>
                    <select name="acc_office_id" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All offices">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected((string) $officeFilter === (string) $office->id)>{{ $office->name }} ({{ $office->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Transaction type</p>
                    <select name="type" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All types">
                        <option value="">All types</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected($typeFilter === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Default settlement</p>
                    <select name="settlement" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All settlements">
                        <option value="">All settlements</option>
                        @foreach ($settlements as $key => $label)
                            <option value="{{ $key }}" @selected(($settlementFilter ?? null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1.5">Category default when recording an expense on this line item.</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Search</p>
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or code…"
                               class="w-full pl-8 pr-3 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"/>
                    </div>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Status</p>
                    <select name="is_active" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700">
                        <option value="">All</option>
                        <option value="1" @selected(request('is_active') === '1')>Active</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2.5 px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
                <a href="{{ route('admin.accounting.expense-categories.index') }}" class="flex-1 py-2.5 text-[13px] text-center border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-500 hover:bg-slate-100 transition-colors font-medium">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expense Categories</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Category tree per office (category → sub-group → item)</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('accounting.expense_categories.export')
                    @if (filled($exportUrl ?? null))
                        <a href="{{ $exportUrl }}"
                           class="flex items-center gap-2 px-3.5 py-2 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors font-medium no-underline"
                           title="Export all rows in this view to Excel">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Export Excel
                        </a>
                    @endif
                @endcan
                <button type="button" @click="drawerOpen = true"
                        class="flex items-center gap-2 px-3.5 py-2 text-[13px] border rounded-lg transition-colors {{ $activeFilters > 0 ? 'border-accent-200 bg-accent-400/10 text-accent-600 dark:text-accent-200' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                    Filters
                    @if ($activeFilters > 0)
                        <span class="bg-accent-400 text-white text-[9px] font-semibold min-w-[16px] h-4 rounded-full flex items-center justify-center px-1">{{ $activeFilters }}</span>
                    @endif
                </button>
                @can('accounting.expense_categories.create')
                    <a href="{{ route('admin.accounting.expense-categories.create', array_filter(['acc_office_id' => $officeFilter])) }}?return_url={{ $return_url }}"
                       class="flex items-center gap-2 px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Create Category
                    </a>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
            @include('accounting.partials.stat_card', [
                'label' => 'Total',
                'value' => $stats['total'],
                'tone' => 'sky',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm0 5.25h.007v.008H3.75v-.008z"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'Active',
                'value' => $stats['active'],
                'tone' => 'emerald',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'Inactive',
                'value' => $stats['inactive'],
                'tone' => 'muted',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'Types',
                'value' => $stats['types']->count(),
                'tone' => 'violet',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path stroke-linecap="round" d="M6 6h.008v.008H6V6z"/></svg>',
            ])
        </div>

        @if ($activeFilters > 0 && (request()->filled('q') || request()->filled('type') || request()->filled('settlement') || request()->filled('is_active')))
            <div class="flex flex-wrap gap-2 mb-4">
                @if (request()->filled('type') && $typeFilter)
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Type:</span> {{ $types[$typeFilter] ?? $typeFilter }}
                        <a href="{{ route('admin.accounting.expense-categories.index', $filterQuery(['type'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request()->filled('settlement') && ($settlementFilter ?? null))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Settlement:</span> {{ $settlements[$settlementFilter] ?? $settlementFilter }}
                        <a href="{{ route('admin.accounting.expense-categories.index', $filterQuery(['settlement'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request()->filled('q'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Search:</span> {{ request('q') }}
                        <a href="{{ route('admin.accounting.expense-categories.index', $filterQuery(['q'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
            </div>
        @endif

        @if ($is_filtered)
            <div class="flex items-center gap-2 mb-4 px-3 py-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/50 rounded-lg text-[12px] text-amber-700 dark:text-amber-400">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                Search or status filter active — tree view disabled.
                <a href="{{ route('admin.accounting.expense-categories.index', array_filter(['acc_office_id' => $officeFilter, 'type' => $typeFilter, 'settlement' => $settlementFilter ?? null])) }}" class="underline underline-offset-2 ml-1">Clear text/status filters</a> to see full tree.
            </div>
        @endif

        <div id="expense-category-tree-container" class="flex flex-col gap-0" data-restore-scroll>
            @forelse ($flat_list as $item)
                @php
                    $depth = $item->depth ?? 0;
                    $hasChildren = $item->has_children ?? false;
                    $nodeId = 'cat_' . $item->id;
                    $badge = $typeBadges[$item->type] ?? 'badge-blue';
                @endphp

                <div class="relative flex items-stretch expense-category-tree-item @if($depth === 0) mt-3 @endif @if($depth > 0) expense-category-tree-child hidden @endif"
                     data-tree-node-id="{{ $nodeId }}"
                     data-depth="{{ $depth }}"
                     style="padding-left: {{ $depth * 24 }}px;">

                    @if ($depth > 0)
                        <div class="absolute left-0 top-0 bottom-0 flex" style="left: {{ ($depth - 1) * 24 + 10 }}px; width: 14px;">
                            <div class="w-px bg-slate-200 dark:bg-slate-700 @if ($item->is_last_child) h-5 @else h-full @endif self-start"></div>
                            <div class="w-3.5 h-px bg-slate-200 dark:bg-slate-700 mt-5 shrink-0"></div>
                        </div>
                    @endif

                    <div class="flex-1 min-w-0 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700
                             @if($depth === 0) rounded-xl shadow-sm @else rounded-lg @endif
                             p-3.5 grid grid-cols-[auto_1fr_auto] gap-3 items-center mb-px
                             @if($hasChildren && ! $is_filtered) cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors @endif"
                         @if($hasChildren && ! $is_filtered) onclick="toggleExpenseCategoryTreeCollapse(event, '{{ $nodeId }}')" @endif>

                        <div class="flex flex-col items-center gap-0.5">
                            @if ($hasChildren && ! $is_filtered)
                                <div class="expense-category-collapse-toggle w-7 h-7 rounded-lg bg-accent-50 dark:bg-accent-900/30 flex items-center justify-center transition-transform duration-200" style="transform: rotate(-90deg);">
                                    <svg class="w-3.5 h-3.5 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            @else
                                <div class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12"/></svg>
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-0.5">
                                <span class="font-semibold text-slate-800 dark:text-slate-100 @if($depth === 0) text-[14px] @else text-[13px] @endif">{{ $item->name }}</span>
                                <span class="badge-custom badge-blue font-mono text-[10px]">{{ $item->code }}</span>
                                <span class="badge-custom {{ $badge }} text-[10px]">{{ $types[$item->type] ?? $item->type }}</span>
                                @if ($item->is_active)
                                    <span class="badge-custom badge-green text-[10px]">Active</span>
                                @else
                                    <span class="badge-custom badge-red text-[10px]">Inactive</span>
                                @endif
                                @if ($item->is_system_fed)
                                    <span class="badge-custom badge-purple text-[10px]">System fed</span>
                                @endif
                                @if ($hasChildren)
                                    <span class="text-[10px] text-slate-400 bg-slate-100 dark:bg-slate-700/60 px-1.5 py-0.5 rounded">{{ $item->children_count }} {{ Str::plural('child', $item->children_count) }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-400 flex flex-wrap gap-x-3 gap-y-0.5">
                                @if ($item->office && ! $officeFilter)
                                    <span>Office: <strong class="text-slate-600 dark:text-slate-300">{{ $item->office->name }}</strong></span>
                                @endif
                                @if ($is_filtered && $item->parent)
                                    <span>Parent: {{ $item->parent->name }}</span>
                                @elseif (! empty($item->ancestor_names))
                                    <span class="truncate max-w-[240px]">{{ implode(' › ', $item->ancestor_names) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="expense-category-tree-actions flex gap-1 flex-shrink-0">
                            @can('accounting.expense_categories.show')
                                <a href="{{ route('admin.accounting.expense-categories.show', $item) }}" data-preserve-scroll class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600" title="View">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            @endcan
                            @can('accounting.expense_categories.create')
                                <a href="{{ route('admin.accounting.expense-categories.create', ['acc_office_id' => $item->acc_office_id, 'parent_id' => $item->id]) }}" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-accent-600" title="Add child">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                </a>
                            @endcan
                            @can('accounting.expense_categories.edit')
                                <a href="{{ route('admin.accounting.expense-categories.edit', $item) }}" data-preserve-scroll class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600" title="Edit">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                            @endcan
                            @can('accounting.expense_categories.delete')
                                @if (! $item->is_system_fed || auth()->user()->can('accounting.expense_categories.manage_system'))
                                    <button type="button" onclick="deleteExpenseCategory({{ $item->id }})" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500" title="Delete">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                    <form id="delete-expense-category-form-{{ $item->id }}" method="POST" action="{{ route('admin.accounting.expense-categories.destroy', $item) }}" class="hidden">@csrf @method('DELETE')</form>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-10 text-center">
                    <p class="text-sm text-slate-400 dark:text-slate-500">No categories found.</p>
                    @can('accounting.expense_categories.create')
                        <a href="{{ route('admin.accounting.expense-categories.create') }}" class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 text-sm rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Create Category</a>
                    @endcan
                </div>
            @endforelse
        </div>

        @if ($is_filtered && $categories)
            @include('layouts.pagination', ['paginator' => $categories])
        @endif
    </div>
</div>
@endsection
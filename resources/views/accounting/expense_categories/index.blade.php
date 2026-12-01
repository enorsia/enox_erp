@extends('layouts.app')

@section('title', 'Expense Categories')

@section('content')
@php
    $types = $expenseTypes ?? config('accounting.expense_types', []);
    $typeBadges = [
        'opex' => 'badge-blue',
        'capex' => 'badge-purple',
        'deposit' => 'badge-orange',
        'tax' => 'badge-red',
        'transfer' => 'badge-teal',
        'advance' => 'badge-blue',
    ];
    $activeFilters = collect([request('acc_office_id'), request('type'), request('q'), request('is_active')])->filter(fn ($v) => $v !== null && $v !== '')->count();
@endphp
<div id="accounting-expense-category-page-content"></div>

<div x-data="{ drawerOpen: false }" @keydown.escape.window="drawerOpen = false">
    <div x-show="drawerOpen" @click="drawerOpen = false" class="fixed inset-0 bg-black/25 dark:bg-black/50 z-[200]" style="display:none;"></div>

    <div x-show="drawerOpen"
         class="fixed top-0 right-0 bottom-0 w-full sm:w-[340px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 flex flex-col z-[201] shadow-2xl"
         style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <span class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">Filters</span>
            <button type="button" @click="drawerOpen = false" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-400">×</button>
        </div>
        <form method="get" action="{{ route('admin.accounting.expense-categories.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">Office</p>
                    <select name="acc_office_id" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All offices">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected((string) $officeFilter === (string) $office->id)>{{ $office->name }} ({{ $office->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">Transaction type</p>
                    <select name="type" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All types">
                        <option value="">All types</option>
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected($typeFilter === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">Search</p>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or code…" class="w-full px-3 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700"/>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 mb-2">Status</p>
                    <select name="is_active" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700">
                        <option value="">All</option>
                        <option value="1" @selected(request('is_active') === '1')>Active</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2 px-5 py-4 border-t border-slate-200 dark:border-slate-700">
                <a href="{{ route('admin.accounting.expense-categories.index') }}" class="flex-1 py-2.5 text-center text-[13px] border rounded-lg font-medium text-slate-500">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 text-white font-semibold">Apply</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expense Categories</h1>
                <p class="text-sm text-slate-400 mt-0.5">Category tree per office (category → sub-group → item)</p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <button type="button" @click="drawerOpen = true" class="px-3.5 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg font-medium {{ $activeFilters ? 'border-accent-200 bg-accent-400/10 text-accent-600' : 'text-slate-600' }}">Filters</button>
                @can('accounting.expense_categories.create')
                    <a href="{{ route('admin.accounting.expense-categories.create', array_filter(['acc_office_id' => $officeFilter])) }}" class="px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">Create category</a>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                <p class="text-[11px] uppercase text-slate-400 mb-1">Total</p>
                <p class="text-2xl font-bold">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                <p class="text-[11px] uppercase text-emerald-500 mb-1">Active</p>
                <p class="text-2xl font-bold text-emerald-600">{{ $stats['active'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                <p class="text-[11px] uppercase text-red-400 mb-1">Inactive</p>
                <p class="text-2xl font-bold text-red-500">{{ $stats['inactive'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                <p class="text-[11px] uppercase text-slate-400 mb-1">Types</p>
                <p class="text-2xl font-bold">{{ $stats['types']->count() }}</p>
            </div>
        </div>

        @if ($is_filtered)
            <div class="mb-4 px-3 py-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 rounded-lg text-[12px] text-amber-700">
                Search or status filter active — tree view disabled.
                <a href="{{ route('admin.accounting.expense-categories.index', array_filter(['acc_office_id' => $officeFilter, 'type' => $typeFilter])) }}" class="underline ml-1">Clear text/status filters</a>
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
                        <a href="{{ route('admin.accounting.expense-categories.create') }}" class="inline-flex mt-3 px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Create category</a>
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
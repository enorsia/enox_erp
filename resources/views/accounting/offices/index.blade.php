@extends('layouts.app')

@section('title', 'Offices')

@section('content')
@php $return_url = urlencode(request()->fullUrl()); @endphp
<div id="accounting-office-page-content"></div>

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
        <form method="get" action="{{ route('admin.accounting.offices.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Search</p>
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, code, or country…"
                               class="w-full pl-8 pr-3 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"/>
                    </div>
                </div>
            </div>
            <div class="flex gap-2.5 px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
                <a href="{{ route('admin.accounting.offices.index') }}" class="flex-1 py-2.5 text-[13px] text-center border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-500 hover:bg-slate-100 transition-colors font-medium">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Office Management</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Manage accounting offices and their hierarchy</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @php $activeFilters = request()->filled('q') ? 1 : 0; @endphp
                @can('accounting.offices.export')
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
                @can('accounting.offices.create')
                    <a href="{{ route('admin.accounting.offices.create') }}?return_url={{ $return_url }}"
                       class="flex items-center gap-2 px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Create Office
                    </a>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
            @include('accounting.partials.stat_card', [
                'label' => 'Total',
                'value' => $stats['total'],
                'tone' => 'sky',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2.25 21h19.5M3.75 9v12m16.5-12v12M5.25 5.25h13.5a1.5 1.5 0 011.5 1.5v1.5H3.75V6.75a1.5 1.5 0 011.5-1.5z"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'Root',
                'value' => $stats['roots'],
                'tone' => 'emerald',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3v18M3 12h18"/><path stroke-linecap="round" d="M8 8l4-4 4 4M8 16l4 4 4-4"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'System',
                'value' => $stats['system'],
                'tone' => 'blue',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>',
            ])
            @include('accounting.partials.stat_card', [
                'label' => 'Currencies',
                'value' => $stats['currencies']->count(),
                'tone' => 'violet',
                'icon' => '<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            ])
        </div>

        @if (request()->filled('q'))
            <div class="flex flex-wrap gap-2 mb-4">
                <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                    <span class="font-semibold">Search:</span> {{ request('q') }}
                    <a href="{{ route('admin.accounting.offices.index') }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                </div>
            </div>
        @endif

        @if ($is_filtered)
            <div class="flex items-center gap-2 mb-4 px-3 py-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/50 rounded-lg text-[12px] text-amber-700 dark:text-amber-400">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                Filtered results — hierarchy view disabled.
                <a href="{{ route('admin.accounting.offices.index') }}" class="underline underline-offset-2 ml-1">Clear filters</a> to see full tree.
            </div>
        @endif

        <div class="flex flex-col gap-0" id="office-tree-container" data-restore-scroll>
            @forelse ($flat_list as $office)
                @php
                    $depth = $office->depth ?? 0;
                    $hasChildren = $office->has_children ?? false;
                    $officeNodeId = 'office_' . $office->id;
                @endphp

                <div class="relative flex items-stretch office-tree-item
                        @if($depth === 0) mt-3 @else mt-0 @endif
                        @if($depth > 0) office-tree-child hidden @else office-tree-parent @endif"
                     data-office-id="{{ $officeNodeId }}"
                     data-depth="{{ $depth }}"
                     data-parent-id="@if($depth > 0){{ $office->parent_id }}@endif"
                     style="padding-left: {{ $depth * 24 }}px;">

                    @if ($depth > 0)
                        <div class="absolute left-0 top-0 bottom-0 flex"
                             style="left: {{ ($depth - 1) * 24 + 10 }}px; width: 14px;">
                            <div class="w-px bg-slate-200 dark:bg-slate-700 @if ($office->is_last_child) h-5 @else h-full @endif self-start"></div>
                            <div class="w-3.5 h-px bg-slate-200 dark:bg-slate-700 mt-5 shrink-0"></div>
                        </div>
                    @endif

                    <div class="flex-1 min-w-0 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700
                             @if($depth === 0) rounded-xl shadow-sm @else rounded-lg @endif
                             p-3.5 grid grid-cols-[auto_1fr_auto] gap-3 items-center mb-px office-tree-card
                             @if($hasChildren && ! $is_filtered) cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors @endif"
                         @if($hasChildren && ! $is_filtered) onclick="toggleOfficeTreeCollapse(event, '{{ $officeNodeId }}')" @endif>

                        <div class="flex flex-col items-center gap-0.5">
                            @if ($hasChildren && ! $is_filtered)
                                <div class="office-collapse-toggle w-7 h-7 rounded-lg bg-accent-50 dark:bg-accent-900/30 flex items-center justify-center transition-transform duration-200" style="transform: rotate(-90deg);">
                                    <svg class="w-3.5 h-3.5 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            @elseif($depth === 0)
                                <div class="w-7 h-7 rounded-lg bg-accent-50 dark:bg-accent-900/30 flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2.25 21h19.5M3.75 9v12m16.5-12v12M5.25 5.25h13.5a1.5 1.5 0 011.5 1.5v1.5H3.75V6.75a1.5 1.5 0 011.5-1.5z"/></svg>
                                </div>
                            @else
                                <div class="w-6 h-6 rounded-md bg-slate-100 dark:bg-slate-700 flex items-center justify-center">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12"/></svg>
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-0.5">
                                <span class="font-semibold text-slate-800 dark:text-slate-100 @if($depth === 0) text-[14px] @else text-[13px] @endif">{{ $office->name }}</span>
                                <span class="badge-custom badge-blue font-mono text-[10px]">{{ $office->code }}</span>
                                @if ($office->isSystem())
                                    <span class="badge-custom badge-purple text-[10px]">System</span>
                                @endif
                                @if ($hasChildren)
                                    <span class="inline-flex items-center gap-1 text-[10px] text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-slate-700/60 px-1.5 py-0.5 rounded">
                                        {{ $office->children_count }} {{ Str::plural('child', $office->children_count) }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                <span>Country: <strong class="text-slate-600 dark:text-slate-300">{{ $office->country_code }}</strong></span>
                                <span>Currency: <strong class="text-slate-600 dark:text-slate-300">{{ $office->currency }}</strong></span>
                                @if ($is_filtered && $office->parent)
                                    <span class="truncate max-w-[220px]">Parent: {{ $office->parent->name }}</span>
                                @elseif (! empty($office->ancestor_names))
                                    <span class="truncate max-w-[220px]">{{ implode(' › ', $office->ancestor_names) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="office-tree-actions flex gap-1 flex-shrink-0">
                            @can('accounting.offices.show')
                                <a href="{{ route('admin.accounting.offices.show', $office) }}" data-preserve-scroll class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors" title="View">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            @endcan
                            @can('accounting.offices.edit')
                                <a href="{{ route('admin.accounting.offices.edit', $office) }}?return_url={{ $return_url }}" data-preserve-scroll class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors" title="Edit">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                            @endcan
                            @can('accounting.offices.delete')
                                @if (! $office->isSystem() || auth()->user()->can('accounting.offices.manage_system'))
                                    <button type="button" onclick="deleteAccountingOffice({{ $office->id }})" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500 hover:bg-red-50 transition-colors" title="Delete">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                    <form id="delete-form-{{ $office->id }}" method="POST" action="{{ route('admin.accounting.offices.destroy', $office) }}" class="hidden">
                                        @csrf @method('DELETE')
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-10 text-center">
                    <p class="text-sm text-slate-400 dark:text-slate-500">No offices found.</p>
                    @can('accounting.offices.create')
                        <a href="{{ route('admin.accounting.offices.create') }}" class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 text-sm rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Create your first office</a>
                    @endcan
                </div>
            @endforelse
        </div>

        @if ($is_filtered && $offices)
            @include('layouts.pagination', ['paginator' => $offices])
        @endif
    </div>
</div>

@endsection
@extends('layouts.app')

@section('title', 'View Office — ' . $office->name)

@php
    $countryLabels = [
        'GB' => 'United Kingdom',
        'BD' => 'Bangladesh',
    ];
    $currencyLabels = [
        'GBP' => 'Pound sterling (GBP)',
        'BDT' => 'Bangladeshi taka (BDT)',
    ];
@endphp

@section('content')
    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        {{-- Header --}}
        <div class="flex items-start justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <div
                    class="w-11 h-11 rounded-xl bg-accent-50 dark:bg-accent-900/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-accent-500" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                            d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008H17.25v-.008zm0 3h.008v.008H17.25v-.008zm0 3h.008v.008H17.25v-.008z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $office->name }}</h1>
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <span class="badge-custom badge-blue font-mono text-[10px]">{{ $office->code }}</span>
                        @if ($office->is_active)
                            <span class="badge-custom badge-green text-[10px]">Active</span>
                        @else
                            <span class="badge-custom badge-red text-[10px]">Inactive</span>
                        @endif
                        <span class="text-[11px] text-slate-400 dark:text-slate-500">
                            {{ $countryLabels[$office->country_code] ?? $office->country_code }}
                            · {{ $office->default_currency_code }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex gap-2 flex-wrap shrink-0">
                @can('accounting.offices.edit')
                    <a href="{{ route('admin.accounting.offices.edit', $office) }}"
                        class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit
                    </a>
                @endcan
                <a href="{{ route('admin.accounting.offices.index') }}"
                    class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to list
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_280px] gap-5">
            {{-- Main details --}}
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Office details
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                            <span
                                class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-32 shrink-0 pt-0.5">Office
                                code</span>
                            <code
                                class="text-[13px] font-mono text-slate-800 dark:text-slate-100 bg-slate-100 dark:bg-slate-700/80 px-2.5 py-1 rounded-lg">{{ $office->code }}</code>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-3">
                            <span
                                class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-32 shrink-0 pt-0.5">Name</span>
                            <span
                                class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right">{{ $office->name }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-3">
                            <span
                                class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-32 shrink-0 pt-0.5">Country</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 text-right">
                                <span class="font-medium">{{ $office->country_code }}</span>
                                <span class="text-slate-400 dark:text-slate-500"> —
                                    {{ $countryLabels[$office->country_code] ?? '—' }}</span>
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-3">
                            <span
                                class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-32 shrink-0 pt-0.5">Default
                                currency</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right">
                                {{ $currencyLabels[$office->default_currency_code] ?? $office->default_currency_code }}
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-3 last:pb-0">
                            <span
                                class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-32 shrink-0 pt-0.5">Sort
                                order</span>
                            <span
                                class="text-[13px] text-slate-800 dark:text-slate-100 font-mono text-right">{{ $office->sort_order }}</span>
                        </div>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round"
                                d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        Address
                    </div>
                    @if ($office->address)
                        <p class="text-[13px] text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                            {{ $office->address }}</p>
                    @else
                        <p class="text-[13px] text-slate-400 dark:text-slate-500 italic">No address on file.</p>
                    @endif
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        Status
                    </div>
                    @if ($office->is_active)
                        <div class="flex items-center gap-2.5">
                            <span class="relative flex h-2.5 w-2.5">
                                <span
                                    class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-40"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                            </span>
                            <div>
                                <p class="text-[13px] font-semibold text-emerald-600 dark:text-emerald-400">Active</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">New vouchers allowed</p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex rounded-full h-2.5 w-2.5 bg-red-400"></span>
                            <div>
                                <p class="text-[13px] font-semibold text-red-500 dark:text-red-400">Inactive</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">New vouchers blocked</p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">
                            Code</p>
                        <p class="text-lg font-bold font-mono text-slate-800 dark:text-slate-100">{{ $office->code }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">
                            Sort</p>
                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ $office->sort_order }}</p>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Record info
                    </div>
                    <div class="space-y-3 text-[13px]">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">
                                Created</p>
                            <p class="text-slate-700 dark:text-slate-200">{{ $office->created_at ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">
                                Last updated</p>
                            <p class="text-slate-700 dark:text-slate-200">{{ $office->updated_at ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">
                                Record ID</p>
                            <code class="text-[12px] font-mono text-slate-500 dark:text-slate-400">{{ $office->id }}</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky footer --}}
        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap px-5">
                <p class="text-xs text-slate-400 dark:text-slate-500 flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 text-accent-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                            d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008H17.25v-.008z" />
                    </svg>
                    Accounting · Office
                </p>
                <div class="flex gap-2.5">
                    <a href="{{ route('admin.accounting.offices.index') }}"
                        class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                        Back to list
                    </a>
                    @can('accounting.offices.edit')
                        <a href="{{ route('admin.accounting.offices.edit', $office) }}"
                            class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit office
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
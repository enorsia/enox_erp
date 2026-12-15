@extends('layouts.app')

@section('title', 'View Account — ' . $account->account_name)

@section('content')
    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        <div class="flex items-start justify-between mb-6 flex-wrap gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <div
                    class="w-11 h-11 rounded-xl bg-accent-50 dark:bg-accent-900/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-accent-500" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                            d="M3.75 4.5h16.5M3.75 9h7.5m-7.5 4.5h7.5m-7.5 4.5h16.5M15 9h7.5m-7.5 4.5H22.5" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $account->account_name }}</h1>
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <code class="badge-custom badge-blue font-mono text-[10px]">{{ $account->account_code }}</code>
                        <span class="badge-custom badge-blue text-[10px]">{{ $account->typeLabel() }}</span>
                        @if ($account->is_group)
                            <span class="badge-custom badge-blue text-[10px]">Group</span>
                        @else
                            <span class="badge-custom badge-amber text-[10px]">Posting</span>
                        @endif
                        @if ($account->is_active)
                            <span class="badge-custom badge-green text-[10px]">Active</span>
                        @else
                            <span class="badge-custom badge-red text-[10px]">Inactive</span>
                        @endif
                        @if ($account->is_system)
                            <span class="badge-custom badge-blue text-[10px]">System</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap shrink-0">
                @can('accounting.accounts.edit')
                    <a href="{{ route('admin.accounting.accounts.edit', $account) }}"
                        class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit
                    </a>
                @endcan
                <a href="{{ route('admin.accounting.accounts.index') }}"
                    class="action-btn border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to list
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_280px] gap-5">
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Classification
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @include('accounting.accounts.partials.show-rows', ['account' => $account])
                    </div>
                </div>

                @if ($account->description)
                    <div class="section-card">
                        <div class="section-title">
                            <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    d="M4 6h16M4 10h16M4 14h10M4 18h6" />
                            </svg>
                            Description
                        </div>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $account->description }}</p>
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">Hierarchy</div>
                    <p class="text-[13px] text-slate-700 dark:text-slate-200">
                        Level <span class="font-mono font-semibold">{{ $account->level }}</span>
                    </p>
                    @if ($account->parent)
                        <p class="text-[12px] text-slate-500 mt-2">
                            Parent:
                            <a href="{{ route('admin.accounting.accounts.show', $account->parent) }}"
                                class="text-accent-500 hover:text-accent-700 font-mono">{{ $account->parent?->account_code }}</a>
                            — {{ $account->parent?->account_name }}
                        </p>
                    @else
                        <p class="text-[12px] text-slate-400 mt-2">Root account (no parent)</p>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Normal</p>
                        <p class="text-lg font-bold capitalize text-slate-800 dark:text-slate-100">{{ $account->normal_balance }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Level</p>
                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ $account->level }}</p>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-title">Record info</div>
                    <div class="space-y-3 text-[13px]">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Created</p>
                            <p class="text-slate-700 dark:text-slate-200">{{ $account->created_at ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Last updated</p>
                            <p class="text-slate-700 dark:text-slate-200">{{ $account->updated_at ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-1">Record ID</p>
                            <code class="text-[12px] font-mono text-slate-500">{{ $account->id }}</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap px-5">
                <p class="text-xs text-slate-400">Accounting · Chart of Accounts</p>
                <div class="flex gap-2.5">
                    <a href="{{ route('admin.accounting.accounts.index') }}"
                        class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 font-medium">
                        Back to list
                    </a>
                    @can('accounting.accounts.edit')
                        <a href="{{ route('admin.accounting.accounts.edit', $account) }}"
                            class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold inline-flex items-center gap-2">
                            Edit account
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
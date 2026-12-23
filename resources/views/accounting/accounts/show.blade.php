@extends('layouts.app')

@section('title', 'View Account — ' . $account->name)

@section('content')
    <div class="max-w-4xl mx-auto px-5 py-6 pb-28">
        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.accounts.index') }}"
                class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors">Accounts</a>
            @foreach ($breadcrumbs as $ancestor)
                <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                @can('accounting.accounts.show')
                    <a href="{{ route('admin.accounting.accounts.show', $ancestor->id) }}"
                        class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors truncate max-w-[140px]">{{ $ancestor->name }}</a>
                @else
                    <span class="text-slate-400 dark:text-slate-500 truncate max-w-[140px]">{{ $ancestor->name }}</span>
                @endcan
            @endforeach
            <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium truncate max-w-[180px]">{{ $account->name }}</span>
        </nav>

        <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-xl shrink-0 flex items-center justify-center {{ $account->is_posting ? 'bg-emerald-50 dark:bg-emerald-900/20' : 'bg-sky-50 dark:bg-sky-900/20' }}">
                    @if ($account->is_posting)
                        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    @else
                        <svg class="w-5 h-5 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $account->name }}</h1>
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span class="badge-custom badge-blue text-[10px]">Level {{ $account->level }}</span>
                        <span class="badge-custom {{ $account->is_posting ? 'badge-green' : 'badge-blue' }} text-[10px]">{{ $account->is_posting ? 'Posting' : 'Group' }}</span>
                        <span class="badge-custom {{ $account->is_active ? 'badge-green' : 'badge-red' }} text-[10px]">{{ $account->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                </div>
            </div>
            @if ($account->parent_id)
                @can('accounting.accounts.edit')
                    <a href="{{ route('admin.accounting.accounts.edit', $account->id) }}"
                        class="inline-flex items-center gap-2 px-4 py-2 text-[13px] rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Edit
                    </a>
                @endcan
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_260px] gap-5">
            <div class="section-card mb-0">
                <div class="section-title">
                    <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Account details
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-700/60 mt-3">
                    <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Path</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right min-w-0 break-words">{{ $fullPath }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Parent</span>
                        @if ($account->parent)
                            @can('accounting.accounts.show')
                                <a href="{{ route('admin.accounting.accounts.show', $account->parent->id) }}"
                                    class="text-[13px] font-medium text-accent-600 dark:text-accent-400 hover:underline">{{ $account->parent->name }}</a>
                            @else
                                <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $account->parent->name }}</span>
                            @endcan
                        @else
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">—</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Level</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $account->level }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Posting</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $account->is_posting ? 'Yes' : 'No' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Status</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $account->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3 last:pb-0">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Children</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $account->children->count() }}</span>
                    </div>
                </div>
            </div>

            <div class="section-card mb-0">
                <div class="section-title">Record</div>
                <div class="space-y-3 mt-3">
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Created</p>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $account->created_at ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Updated</p>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $account->updated_at ?? '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        @if ($account->children->isNotEmpty())
            <div class="section-card mt-5 mb-0">
                <div class="section-title">
                    Child accounts
                    <span class="ml-auto text-[11px] text-slate-400 font-normal">{{ $account->children->count() }}</span>
                </div>
                <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-700/60">
                    @foreach ($account->children as $child)
                        <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                @can('accounting.accounts.show')
                                    <a href="{{ route('admin.accounting.accounts.show', $child->id) }}"
                                        class="text-[13px] font-medium text-slate-800 dark:text-slate-100 hover:text-accent-600 dark:hover:text-accent-400 truncate">{{ $child->name }}</a>
                                @else
                                    <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate">{{ $child->name }}</p>
                                @endcan
                                <p class="text-[11px] text-slate-400">{{ $child->is_posting ? 'Posting' : 'Group' }} · Level {{ $child->level }}</p>
                            </div>
                            <span class="badge-custom {{ $child->is_active ? 'badge-green' : 'badge-red' }} text-[10px]">{{ $child->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-4xl mx-auto flex items-center justify-end">
                <a href="{{ route('admin.accounting.accounts.index') }}"
                    class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium">
                    Back to accounts
                </a>
            </div>
        </div>
    </div>
@endsection

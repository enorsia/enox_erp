@extends('layouts.app')

@section('title', 'View Account — ' . $account->name)

@section('content')
    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">

        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.accounts.index') }}"
                class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors">
                Accounts
            </a>
            @foreach ($breadcrumbs as $ancestor)
                <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('admin.accounting.accounts.show', $ancestor->id) }}"
                    class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors truncate max-w-[160px]">
                    {{ $ancestor->name }}
                </a>
            @endforeach
            <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium truncate max-w-[200px]">{{ $account->name }}</span>
        </nav>

        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 dark:border-slate-700/90 bg-gradient-to-br from-white via-slate-50/80 to-accent-50/30 dark:from-slate-800 dark:via-slate-800 dark:to-accent-950/25 p-6 mb-6 shadow-sm">
            <div class="absolute -top-16 -right-16 w-48 h-48 rounded-full bg-accent-400/10 blur-3xl pointer-events-none"></div>
            <div class="relative flex items-start justify-between gap-4 flex-wrap">
                <div class="flex items-start gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl shrink-0 flex items-center justify-center border
                        {{ $account->is_posting ? 'bg-emerald-50 dark:bg-emerald-900/25 border-emerald-200/80 dark:border-emerald-800/40' : 'bg-indigo-50 dark:bg-indigo-900/25 border-indigo-200/80 dark:border-indigo-800/40' }}">
                        @if ($account->is_posting)
                            <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        @else
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                            </svg>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ $account->name }}</h1>
                        <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">{{ $fullPath }}</p>
                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <span class="badge-custom badge-blue text-[10px]">Level {{ $account->level }}</span>
                            @if ($account->is_posting)
                                <span class="badge-custom badge-green text-[10px]">Posting</span>
                            @else
                                <span class="badge-custom badge-blue text-[10px]">Group</span>
                            @endif
                            @if ($account->is_active)
                                <span class="badge-custom badge-green text-[10px]">Active</span>
                            @else
                                <span class="badge-custom badge-red text-[10px]">Inactive</span>
                            @endif
                            @if ($account->parent_id === null)
                                <span class="badge-custom badge-orange text-[10px]">Root account</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @can('accounting.ledger.index')
                        <a href="{{ route('admin.accounting.ledger.index', ['account_id' => $account->id]) }}"
                            class="inline-flex items-center gap-2 px-3.5 py-2 text-[13px] rounded-xl border border-slate-200 dark:border-slate-600 bg-white/80 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:border-accent-300 dark:hover:border-accent-600 transition-colors font-medium">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                            </svg>
                            Ledger
                        </a>
                    @endcan
                    @if ($account->parent_id)
                        @can('accounting.accounts.edit')
                            <a href="{{ route('admin.accounting.accounts.edit', $account->id) }}"
                                class="inline-flex items-center gap-2 px-4 py-2 text-[13px] rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Edit
                            </a>
                        @endcan
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 shadow-sm">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold">Children</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-50 mt-1 tabular-nums">{{ $account->children->count() }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ count($descendantIds) }} in subtree</p>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 shadow-sm">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold">Posting accounts</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-50 mt-1 tabular-nums">{{ $postingAccountCount }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Under this branch</p>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-4 shadow-sm">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold">Direct expenses</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-50 mt-1 tabular-nums">£{{ number_format($directExpenseTotal, 2) }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ number_format($directExpenseCount) }} posted lines</p>
            </div>
            <div class="rounded-xl border border-emerald-200/80 dark:border-emerald-800/50 bg-gradient-to-br from-emerald-50/80 to-white dark:from-emerald-950/30 dark:to-slate-800 p-4 shadow-sm">
                <p class="text-[10px] uppercase tracking-wider text-emerald-600/80 dark:text-emerald-400/80 font-semibold">Branch total</p>
                <p class="text-2xl font-bold text-emerald-800 dark:text-emerald-300 mt-1 tabular-nums">£{{ number_format($rollupExpenseTotal, 2) }}</p>
                <p class="text-[11px] text-emerald-600/70 dark:text-emerald-400/70 mt-0.5">Published rollup</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5">
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Account details
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <div class="flex items-center justify-between gap-4 py-3 first:pt-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Full path</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right">{{ $fullPath }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Nested level</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-mono">{{ $account->level }} / {{ $maxNested }} max</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Posting</span>
                            @if ($account->is_posting)
                                <span class="badge-custom badge-green">Yes — accepts expenses</span>
                            @else
                                <span class="badge-custom badge-blue">No — grouping only</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3 last:pb-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Siblings</span>
                            <span class="text-[13px] text-slate-700 dark:text-slate-200">{{ $siblingsCount }} at same level</span>
                        </div>
                    </div>
                </div>

                @if ($account->children->isNotEmpty())
                    <div class="section-card">
                        <div class="section-title">
                            <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75M6.75 3v5.25M17.25 3v5.25" />
                            </svg>
                            Child accounts
                            <span class="ml-auto text-[11px] text-slate-400 dark:text-slate-500 font-normal">{{ $account->children->count() }} total</span>
                        </div>
                        <div class="flex flex-col gap-2">
                            @foreach ($account->children as $child)
                                <a href="{{ route('admin.accounting.accounts.show', $child->id) }}"
                                    class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-accent-300 dark:hover:border-accent-600 hover:bg-accent-50/60 dark:hover:bg-accent-900/10 transition-colors group">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center shrink-0">
                                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">L{{ $child->level }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate group-hover:text-accent-600 dark:group-hover:text-accent-400 transition-colors">{{ $child->name }}</p>
                                            <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $child->is_posting ? 'Posting account' : 'Group account' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        @if ($child->is_active)
                                            <span class="badge-custom badge-green text-[10px]">Active</span>
                                        @else
                                            <span class="badge-custom badge-red text-[10px]">Inactive</span>
                                        @endif
                                        <svg class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 group-hover:text-accent-400 transition-colors" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Recent expenses
                        <span class="ml-auto text-[11px] text-slate-400 dark:text-slate-500 font-normal">Branch · published</span>
                    </div>
                    @if ($recentExpenses->isEmpty())
                        <p class="text-sm text-slate-400 dark:text-slate-500 py-6 text-center">No published expenses in this branch yet.</p>
                    @else
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            <table class="w-full text-[13px]">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700">
                                        <th class="px-3 py-2 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Date</th>
                                        <th class="px-3 py-2 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Account</th>
                                        <th class="px-3 py-2 text-right text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentExpenses as $expense)
                                        <tr class="border-b border-slate-100 dark:border-slate-700/70 last:border-0">
                                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $expense->expense_date instanceof \DateTimeInterface ? $expense->expense_date->format('d M Y') : ($expense->expense_date ?? '—') }}</td>
                                            <td class="px-3 py-2.5 text-slate-700 dark:text-slate-200 truncate max-w-[200px]">{{ $expense->account?->name ?? '—' }}</td>
                                            <td class="px-3 py-2.5 text-right font-medium tabular-nums text-slate-900 dark:text-slate-100">£{{ number_format((float) $expense->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @can('accounting.expenses.index')
                            <div class="mt-3 text-right">
                                <a href="{{ route('admin.accounting.expenses.index', ['account_id' => $account->id]) }}"
                                    class="text-[12px] font-medium text-accent-600 dark:text-accent-400 hover:underline">
                                    View all expenses in this branch →
                                </a>
                            </div>
                        @endcan
                    @endif
                </div>
            </div>

            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        Status
                    </div>
                    <div class="space-y-4">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium mb-1.5">Activity</p>
                            @if ($account->is_active)
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span class="text-[13px] font-medium text-emerald-600 dark:text-emerald-400">Active</span>
                                </div>
                            @else
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-red-400"></span>
                                    <span class="text-[13px] font-medium text-red-500 dark:text-red-400">Inactive</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium mb-1.5">Created</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $account->created_at ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium mb-1.5">Updated</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $account->updated_at ?? '—' }}</p>
                        </div>
                    </div>
                </div>

                @if ($account->parent)
                    <div class="section-card">
                        <div class="section-title">
                            <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M15 11.25l-3-3m0 0l-3 3m3-3v7.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Parent account
                        </div>
                        <a href="{{ route('admin.accounting.accounts.show', $account->parent->id) }}"
                            class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-accent-300 dark:hover:border-accent-600 hover:bg-accent-50/60 dark:hover:bg-accent-900/10 transition-colors group">
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate group-hover:text-accent-600 dark:group-hover:text-accent-400 transition-colors">{{ $account->parent->name }}</p>
                                <p class="text-[11px] text-slate-400">Level {{ $account->parent->level }}</p>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-300 shrink-0 group-hover:text-accent-400 transition-colors" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                @endif

                <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-600 p-4 text-[12px] text-slate-500 dark:text-slate-400 leading-relaxed">
                    Posting accounts accept expense lines. Group accounts organise the chart and roll totals up to parents in the ledger.
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap">
                <span class="text-xs text-slate-400">Account ID <code class="font-mono text-slate-500">{{ $account->id }}</code></span>
                <a href="{{ route('admin.accounting.accounts.index') }}"
                    class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                    Back to accounts
                </a>
            </div>
        </div>
    </div>
@endsection
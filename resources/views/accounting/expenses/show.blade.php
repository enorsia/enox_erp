@extends('layouts.app')

@php
    $expenseDate = $expense->expense_date;
    $expenseDateLabel = $expenseDate instanceof \DateTimeInterface
        ? $expenseDate->format('d M Y')
        : ($expenseDate ?? '—');
@endphp

@section('title', 'View Expense — #' . $expense->id)

@section('content')
    <div class="max-w-4xl mx-auto px-5 py-6 pb-28">
        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.expenses.index') }}"
                class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors">
                Expenses
            </a>
            <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium">Expense #{{ $expense->id }}</span>
        </nav>

        <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 dark:border-slate-700/90 bg-gradient-to-br from-white via-slate-50/80 to-emerald-50/25 dark:from-slate-800 dark:via-slate-800 dark:to-emerald-950/20 p-6 mb-6 shadow-sm">
            <div class="absolute -bottom-12 -left-12 w-40 h-40 rounded-full bg-emerald-400/10 blur-3xl pointer-events-none"></div>
            <div class="relative flex items-start justify-between gap-4 flex-wrap">
                <div class="flex items-start gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl shrink-0 flex items-center justify-center border bg-emerald-50 dark:bg-emerald-900/25 border-emerald-200/80 dark:border-emerald-800/40">
                        <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold mb-1">Expense amount</p>
                        <h1 class="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50 tabular-nums">£{{ number_format((float) $expense->amount, 2) }}</h1>
                        <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-2">{{ $expenseDateLabel }}</p>
                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            @if ($expense->is_published)
                                <span class="badge-custom badge-green text-[10px]">Published</span>
                            @else
                                <span class="badge-custom badge-red text-[10px]">Unpublished</span>
                            @endif
                            <span class="badge-custom badge-blue text-[10px]">ID #{{ $expense->id }}</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @if ($expense->account)
                        @can('accounting.accounts.index')
                            <a href="{{ route('admin.accounting.accounts.show', $expense->account_id) }}"
                                class="inline-flex items-center gap-2 px-3.5 py-2 text-[13px] rounded-xl border border-slate-200 dark:border-slate-600 bg-white/80 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:border-accent-300 dark:hover:border-accent-600 transition-colors font-medium">
                                View account
                            </a>
                        @endcan
                    @endif
                    @can('accounting.expenses.edit')
                        <a href="{{ route('admin.accounting.expenses.edit', $expense->id) }}"
                            class="inline-flex items-center gap-2 px-4 py-2 text-[13px] rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                            Edit
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_260px] gap-5">
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c1.01.07 1.977-.208 2.753-.52" />
                        </svg>
                        Expense details
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Posting account</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right">{{ $accountPath }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Expense date</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100">{{ $expenseDateLabel }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Amount</span>
                            <span class="text-lg font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">£{{ number_format((float) $expense->amount, 2) }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-3 last:pb-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Note</span>
                            <span class="text-[13px] text-slate-700 dark:text-slate-200 text-right max-w-md">{{ $expense->note ?: '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">Status</div>
                    <div class="space-y-4">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1.5">Publication</p>
                            @if ($expense->is_published)
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span class="text-[13px] font-medium text-emerald-600 dark:text-emerald-400">Included in ledger</span>
                                </div>
                            @else
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <span class="text-[13px] font-medium text-amber-600 dark:text-amber-400">Draft / hidden</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1.5">Created</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $expense->created_at ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1.5">Updated</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $expense->updated_at ?? '—' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-4xl mx-auto flex items-center justify-end gap-2.5">
                <a href="{{ route('admin.accounting.expenses.index') }}"
                    class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium">
                    Back to expenses
                </a>
            </div>
        </div>
    </div>
@endsection
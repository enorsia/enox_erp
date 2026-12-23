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
                class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors">Expenses</a>
            <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium">Expense #{{ $expense->id }}</span>
        </nav>

        <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-xl shrink-0 flex items-center justify-center bg-emerald-50 dark:bg-emerald-900/20">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 tabular-nums">£{{ number_format((float) $expense->amount, 2) }}</h1>
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span class="text-[12px] text-slate-400">{{ $expenseDateLabel }}</span>
                        <span class="badge-custom {{ $expense->is_published ? 'badge-green' : 'badge-red' }} text-[10px]">{{ $expense->is_published ? 'Published' : 'Unpublished' }}</span>
                    </div>
                </div>
            </div>
            @can('accounting.expenses.edit')
                <a href="{{ route('admin.accounting.expenses.edit', $expense->id) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 text-[13px] rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    Edit
                </a>
            @endcan
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_260px] gap-5">
            <div class="section-card mb-0">
                <div class="section-title">
                    <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Expense details
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-700/60 mt-3">
                    <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Account</span>
                        @if ($expense->account)
                            @can('accounting.accounts.show')
                                <a href="{{ route('admin.accounting.accounts.show', $expense->account_id) }}"
                                    class="text-[13px] font-medium text-accent-600 dark:text-accent-400 hover:underline text-right min-w-0 break-words">{{ $accountPath }}</a>
                            @else
                                <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right min-w-0 break-words">{{ $accountPath }}</span>
                            @endcan
                        @else
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right min-w-0 break-words">{{ $accountPath }}</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Date</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $expenseDateLabel }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Amount</span>
                        <span class="text-[13px] font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">£{{ number_format((float) $expense->amount, 2) }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Note</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right min-w-0 break-words">{{ $expense->note ?: '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3 last:pb-0">
                        <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide w-28 shrink-0">Status</span>
                        <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium">{{ $expense->is_published ? 'Published' : 'Unpublished' }}</span>
                    </div>
                </div>
            </div>

            <div class="section-card mb-0">
                <div class="section-title">Record</div>
                <div class="space-y-3 mt-3">
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Created</p>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $expense->created_at ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Updated</p>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200">{{ $expense->updated_at ?? '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-4xl mx-auto flex items-center justify-end">
                <a href="{{ route('admin.accounting.expenses.index') }}"
                    class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium">
                    Back to expenses
                </a>
            </div>
        </div>
    </div>
@endsection

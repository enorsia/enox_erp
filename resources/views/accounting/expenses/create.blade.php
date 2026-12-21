@extends('layouts.app')

@section('title', 'Add Expense')

@section('content')
    @php
        $accountPayload = $accounts->map(fn ($account) => [
            'id' => $account->id,
            'name' => $account->name,
            'path' => $account->path ?? $account->name,
        ])->values();
    @endphp

    <div id="chart-expense-page-content"
        data-accounts='@json($accountPayload)'
        data-entries='@json(array_values(old('entries', [])))'
        data-today='{{ date('Y-m-d') }}'></div>

    <div class="px-5 py-6 pb-28">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Add Expense</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Record one or more expenses</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
                <p class="text-xs font-semibold text-red-600 dark:text-red-400 mb-1">Please fix the following errors:</p>
                <ul class="text-sm text-red-600 dark:text-red-400 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.chart-of-account.expenses.store') }}" id="expense-form">
            @csrf

            <div class="expense-sheet">
                <div class="expense-sheet-cols expense-sheet-cols-create">
                    <span>Date <span class="f-required">*</span></span>
                    <span>Posting Account <span class="f-required">*</span></span>
                    <span class="expense-sheet-amount-head">Amount <span class="f-required">*</span></span>
                    <span>Note</span>
                    <span>Published</span>
                    <span></span>
                </div>

                <div id="entries-container"></div>

                <div class="expense-sheet-foot">
                    <button type="button" id="add-more-btn" class="expense-sheet-add">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add More
                    </button>
                    <span class="text-xs text-slate-400 dark:text-slate-500" id="row-count-label"></span>
                </div>
            </div>

            <div class="sticky-footer mt-5 -mx-5 rounded-none">
                <div class="px-5 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                        Fields marked <span class="text-red-400">*</span> are required
                    </div>
                    <div class="flex gap-2.5">
                        <a href="{{ route('admin.chart-of-account.expenses.index') }}"
                            class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Cancel</a>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">Save Expenses</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

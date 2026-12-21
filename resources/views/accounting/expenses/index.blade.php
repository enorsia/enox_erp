@extends('layouts.app')

@section('title', 'Expense')

@section('content')
    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expense</h1>
            </div>
            @can('accounting.expenses.create')
                <a href="{{ route('admin.chart-of-account.expenses.create') }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add Expense
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('admin.chart-of-account.expenses.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2 mb-5">
            <input type="text" name="q" placeholder="Search expenses…" value="{{ $search }}"
                class="w-full sm:flex-1 pl-3 pr-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
            <button type="submit"
                class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Search</button>
            <a href="{{ route('admin.chart-of-account.expenses.index') }}"
                class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
        </form>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                        <th class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-32">Date</th>
                        <th class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Account</th>
                        <th class="px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-28">Amount</th>
                        <th class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Note</th>
                        <th class="px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-24">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr class="border-b border-slate-100 dark:border-slate-700/70">
                            <td class="px-4 py-2.5 text-slate-500">{{ $expense->expense_date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-2.5 text-slate-800 dark:text-slate-100">{{ $paths[$expense->account_id] ?? $expense->account?->name }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-800 dark:text-slate-100">{{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $expense->note ?: '-' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="flex justify-end gap-1">
                                    @can('accounting.expenses.edit')
                                        <a href="{{ route('admin.chart-of-account.expenses.edit', $expense->id) }}"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600"
                                            title="Edit">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('accounting.expenses.delete')
                                        <button type="button" onclick="deleteData({{ $expense->id }})"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500"
                                            title="Delete">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                        <form id="delete-form-{{ $expense->id }}" method="POST"
                                            action="{{ route('admin.chart-of-account.expenses.destroy', $expense->id) }}" style="display:none;">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">No expenses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('layouts.pagination', ['paginator' => $expenses])
        </div>
    </div>
@endsection

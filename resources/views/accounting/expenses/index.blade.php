@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <div class="acc-page p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-5 gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expenses</h1>
            </div>
            <div class="flex flex-col items-stretch sm:items-end gap-1">
            <div class="flex items-center gap-2 flex-wrap">
                @can('accounting.expenses.create')
                    <a href="{{ route('admin.accounting.expenses.create') }}"
                        class="inline-flex items-center gap-2 h-9 px-4 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Expense
                    </a>
                @endcan
                @can('accounting.expenses.export')
                <div class="flex items-center gap-1.5">
                    @if ($activeExport?->isDownloadReady())
                        <a href="{{ $activeExport->signedDownloadUrl() }}"
                            class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors font-medium">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Download Excel
                        </a>
                        <form method="POST" action="{{ route('admin.exports.dismiss', $activeExport) }}" class="inline-flex">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center h-9 w-9 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-400 hover:text-red-500"
                                title="Delete file">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                                </svg>
                            </button>
                        </form>
                    @elseif ($activeExport?->isActive())
                        <button type="button" disabled
                            class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-medium opacity-60 cursor-not-allowed">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            Export Excel
                        </button>
                    @else
                        <form method="POST" action="{{ route('admin.accounting.expenses.export', request()->except('page')) }}" class="inline-flex"
                            onsubmit="const b=this.querySelector('button'); b.disabled=true; b.querySelector('[data-icon]').classList.add('hidden'); b.querySelector('[data-spinner]').classList.remove('hidden');">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg data-icon class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <svg data-spinner class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                Export Excel
                            </button>
                        </form>
                    @endif
                </div>
                @endcan
            </div>
            @can('accounting.expenses.export')
            @if ($activeExport?->isActive())
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Reload after 1 min to check if download is ready.
                    <a href="#" onclick="location.reload(); return false;"
                        class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline">Refresh page</a>
                </p>
            @endif
            @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('admin.accounting.expenses.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 mb-5">
            <div class="w-full sm:w-64 shrink-0">
                <select name="account_id" class="tom-select account-parent-tree w-full"
                    data-placeholder="All accounts" data-max-options="500" data-tree-select="true" data-dropdown-parent="body">
                    <option value="">All accounts</option>
                    @foreach ($accountOptions as $account)
                        <option value="{{ $account->id }}"
                            data-name="{{ $account->name }}"
                            data-path="{{ $account->path ?? $account->name }}"
                            data-level="{{ $account->level }}"
                            @selected((string) $accountId === (string) $account->id)>
                            {{ $account->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex w-full sm:w-auto sm:shrink-0 items-center" data-etd-date-range-single>
                <input type="text"
                    class="etd-flatpickr-date-range w-full"
                    data-fp-input-class="f-input h-9 w-full sm:w-56 min-w-[14rem] px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"
                    data-default-from="{{ $dateFrom }}"
                    data-default-to="{{ $dateTo }}"
                    placeholder="Select date range"
                    readonly
                    aria-label="Expense date range">
                <input type="hidden" name="date_from" data-range="from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" data-range="to" value="{{ $dateTo }}">
            </div>
            <div class="w-full sm:w-40 shrink-0">
                <select name="published" class="tom-select w-full"
                    data-placeholder="All status" data-dropdown-parent="body">
                    <option value="">All status</option>
                    <option value="1" @selected($published === '1')>Published</option>
                    <option value="0" @selected($published === '0')>Unpublished</option>
                </select>
            </div>
            <input type="text" name="q" placeholder="Search expenses…" value="{{ $search }}"
                class="w-full sm:flex-1 sm:min-w-[180px] pl-3 pr-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
            <div class="flex items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Search</button>
                <a href="{{ route('admin.accounting.expenses.index') }}"
                    class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
            </div>
        </form>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
            <div class="md:hidden grid grid-cols-2 gap-2 p-2">
                @forelse ($expenses as $expense)
                    <article class="acc-expense-card min-w-0 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 p-2 flex flex-col gap-1.5">
                        <div class="flex items-start justify-between gap-1">
                            <span class="text-[10px] text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $expense->expense_date?->format('Y-m-d') }}</span>
                            @if ($expense->is_published)
                                <span class="badge-custom badge-green">Published</span>
                            @else
                                <span class="badge-custom badge-red">Unpublished</span>
                            @endif
                        </div>
                        <p class="text-[11px] leading-snug text-slate-800 dark:text-slate-100 break-words">{{ $paths[$expense->account_id] ?? '-' }}</p>
                        <p class="text-[12px] font-semibold tabular-nums text-slate-800 dark:text-slate-100">£{{ number_format((float) $expense->amount, 2) }}</p>
                        @if ($expense->note)
                            <p class="text-[10px] leading-snug text-slate-500 dark:text-slate-400 break-words">{{ Str::limit($expense->note, 40, '...') }}</p>
                        @endif
                        <div class="mt-auto flex justify-end gap-1 pt-0.5">
                            @can('accounting.expenses.show')
                                <a href="{{ route('admin.accounting.expenses.show', $expense->id) }}"
                                    class="w-6 h-6 rounded-md border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 flex items-center justify-center text-slate-400"
                                    title="View">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </a>
                            @endcan
                            @can('accounting.expenses.edit')
                                <a href="{{ route('admin.accounting.expenses.edit', $expense->id) }}"
                                    class="w-6 h-6 rounded-md border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 flex items-center justify-center text-slate-400"
                                    title="Edit">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>
                            @endcan
                            @can('accounting.expenses.delete')
                                <button type="button" onclick="deleteData({{ $expense->id }})"
                                    class="w-6 h-6 rounded-md border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 flex items-center justify-center text-slate-400"
                                    title="Delete">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            @endcan
                        </div>
                    </article>
                @empty
                    <p class="col-span-2 px-2 py-8 text-center text-[12px] text-slate-400 dark:text-slate-200">No expenses found.</p>
                @endforelse
            </div>
            <div class="hidden md:block overflow-x-auto">
            <table class="w-full xl:min-w-[820px] text-[13px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                        <th class="px-1.5 md:px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold md:w-32">Date</th>
                        <th class="px-1.5 md:px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold">Account</th>
                        <th class="hidden md:table-cell px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold w-28">Amount</th>
                        <th class="hidden xl:table-cell px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold">Note</th>
                        <th class="hidden xl:table-cell px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold w-32">Published</th>
                        <th class="acc-sticky-action px-1 md:px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-200 font-semibold md:w-32">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr class="border-b border-slate-100 dark:border-slate-700/70">
                            <td class="px-1.5 md:px-4 py-2.5 text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ $expense->expense_date?->format('Y-m-d') }}</td>
                            <td class="px-1.5 md:px-4 py-2.5 text-slate-800 dark:text-slate-100 break-words">
                                <div>{{ $paths[$expense->account_id] ?? '-' }}</div>
                                <div class="xl:hidden mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span class="md:hidden font-semibold tabular-nums">£{{ number_format((float) $expense->amount, 2) }}</span>
                                    @if ($expense->is_published)
                                        <span class="badge-custom badge-green">Published</span>
                                    @else
                                        <span class="badge-custom badge-red">Unpublished</span>
                                    @endif
                                </div>
                            </td>
                            <td class="hidden md:table-cell px-4 py-2.5 text-right text-slate-800 dark:text-slate-100">£{{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="hidden xl:table-cell px-4 py-2.5 text-slate-500 dark:text-slate-200 whitespace-nowrap">{{ $expense->note ? Str::limit($expense->note, 40, '...') : '-' }}</td>
                            <td class="hidden xl:table-cell px-4 py-2.5">
                                @if ($expense->is_published)
                                    <span class="badge-custom badge-green">Published</span>
                                @else
                                    <span class="badge-custom badge-red">Unpublished</span>
                                @endif
                            </td>
                            <td class="acc-sticky-action px-1 md:px-4 py-2.5">
                                <div class="flex justify-end gap-1">
                                    @can('accounting.expenses.show')
                                        <a href="{{ route('admin.accounting.expenses.show', $expense->id) }}"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-accent-500"
                                            title="View">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                <path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @can('accounting.expenses.edit')
                                        <a href="{{ route('admin.accounting.expenses.edit', $expense->id) }}"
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
                                            action="{{ route('admin.accounting.expenses.destroy', $expense->id) }}" style="display:none;">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-400 dark:text-slate-200">No expenses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="mt-4">
            @include('layouts.pagination', ['paginator' => $expenses])
        </div>
    </div>
@endsection

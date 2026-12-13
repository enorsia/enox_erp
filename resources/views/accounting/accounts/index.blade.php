@extends('layouts.app')

@section('title', 'Chart of Accounts')

@section('content')
    <div id="accounting-accounts-page" class="p-5 lg:p-6" x-data="{
        view: 'table',
        storageKey: 'accounting-accounts-view',
        init() {
            const saved = localStorage.getItem(this.storageKey);
            if (saved === 'table' || saved === 'cards') this.view = saved;
        },
        setView(mode) {
            this.view = mode;
            localStorage.setItem(this.storageKey, mode);
        }
    }">

        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Chart of Accounts</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Assets, liabilities, equity, income and expense accounts</p>
            </div>
            @can('accounting.accounts.create')
                <a href="{{ route('admin.accounting.accounts.create') }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add account
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('admin.accounting.accounts.index') }}">
            <div class="flex flex-wrap md:flex-nowrap items-center gap-2 mb-4 w-full min-w-0">
                <div class="relative flex-1 min-w-0 w-full basis-full md:basis-0 md:min-w-[7.5rem]">
                    <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none z-[1]"
                        fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input type="text" name="search" placeholder="Code or name…" value="{{ $search }}"
                        class="w-full pl-8 pr-2.5 h-9 text-[12px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
                </div>
                <div class="flex-1 min-w-0 w-[calc(50%-0.25rem)] basis-[calc(50%-0.25rem)] md:basis-0 md:min-w-[7rem] md:w-auto">
                    <select name="account_type" class="tom-select w-full h-9 f-input" data-placeholder="All types">
                        <option value="">All types</option>
                        @foreach (\App\Models\Accounting\AccAccount::typeOptions() as $value => $label)
                            <option value="{{ $value }}" @selected(request('account_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-0 w-[calc(50%-0.25rem)] basis-[calc(50%-0.25rem)] md:basis-0 md:min-w-[7rem] md:w-auto">
                    <select name="is_group" class="tom-select w-full h-9" data-placeholder="Group & posting">
                        <option value="">All</option>
                        <option value="1" @selected(request('is_group') === '1')>Groups only</option>
                        <option value="0" @selected(request('is_group') === '0')>Posting only</option>
                    </select>
                </div>
                <div class="flex-1 min-w-0 w-[calc(50%-0.25rem)] basis-[calc(50%-0.25rem)] md:basis-0 md:min-w-[7rem] md:w-auto">
                    <select name="office_id" class="tom-select w-full h-9" data-placeholder="All offices">
                        <option value="">All offices</option>
                        <option value="0" @selected(request('office_id') === '0')>Both offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected(request('office_id') == $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-0 w-[calc(50%-0.25rem)] basis-[calc(50%-0.25rem)] md:basis-0 md:min-w-[7rem] md:w-auto">
                    <select name="is_active" class="tom-select w-full h-9" data-placeholder="All status">
                        <option value="">All status</option>
                        <option value="1" @selected(request('is_active') === '1')>Active</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0 grow-0 w-full md:w-auto justify-end md:justify-start">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors whitespace-nowrap">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.accounts.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors whitespace-nowrap">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @php
            $resultsTotal = $accounts->total();
            $tableFrom = $accounts->firstItem() ?? 0;
            $tableTo = $accounts->lastItem() ?? 0;
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 mb-3">
            <p class="text-[12px] text-slate-500 dark:text-slate-400 min-w-0">
                @if ($resultsTotal > 0)
                    Showing {{ number_format($tableFrom) }} to {{ number_format($tableTo) }} of
                    {{ number_format($resultsTotal) }} results
                @else
                    No results
                @endif
            </p>
            <div class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 p-0.5 shrink-0"
                role="group" aria-label="Account list display mode">
                <button type="button" @click="setView('table')"
                    :class="view === 'table' ? 'bg-accent-400 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700'"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md transition-colors" title="Table view">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span class="sr-only">Table view</span>
                </button>
                <button type="button" @click="setView('cards')"
                    :class="view === 'cards' ? 'bg-accent-400 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700'"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md transition-colors" title="Card view">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                            d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                    </svg>
                    <span class="sr-only">Card view</span>
                </button>
            </div>
        </div>

        <div x-show="view === 'table'"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[900px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Code</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Name</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Type</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Normal</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Role</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Office</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle font-mono text-slate-800 dark:text-slate-100">{{ $account->account_code }}</td>
                            <td class="px-4 py-3 text-left align-middle text-slate-800 dark:text-slate-100">
                                <span class="block">{{ $account->account_name }}</span>
                                @if ($account->parent)
                                    <span class="text-[11px] text-slate-400">↳ {{ $account->parent->account_code }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle text-slate-600 dark:text-slate-300">{{ $account->typeLabel() }}</td>
                            <td class="px-4 py-3 text-center align-middle capitalize text-slate-600 dark:text-slate-300">{{ $account->normal_balance }}</td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($account->is_group)
                                    <span class="badge-custom badge-blue text-[10px]">Group</span>
                                @else
                                    <span class="badge-custom badge-amber text-[10px]">Posting</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle text-[12px] text-slate-600 dark:text-slate-300">
                                @if ($account->office)
                                    {{ $account->office->name }}
                                @elseif (! $account->is_group)
                                    Both
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($account->is_active)
                                    <span class="badge-custom badge-green">Active</span>
                                @else
                                    <span class="badge-custom badge-red">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @include('accounting.accounts.partials.actions', ['account' => $account])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-sm text-slate-400" colspan="8">No accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div x-show="view === 'cards'" x-cloak class="flex flex-col gap-3" style="display: none;">
            @include('accounting.accounts.partials.cards', ['accounts' => $accounts])
        </div>

        @if ($accounts->hasPages() || $resultsTotal > 0)
            <div class="mt-4">
                @include('layouts.pagination', ['paginator' => $accounts, 'showSummary' => false])
            </div>
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Offices')

@section('content')
    <div class="p-5 lg:p-6" x-data="{
        view: 'table',
        storageKey: 'accounting-offices-view',
        init() {
            const saved = localStorage.getItem(this.storageKey);
            if (saved === 'table' || saved === 'cards') {
                this.view = saved;
            }
        },
        setView(mode) {
            this.view = mode;
            localStorage.setItem(this.storageKey, mode);
        }
    }">

        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Offices</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">UK and Bangladesh operating offices for accounting</p>
            </div>
            @can('accounting.offices.create')
                <a href="{{ route('admin.accounting.offices.create') }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Add office
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('admin.accounting.offices.index') }}">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-4">
                <div class="flex-1 min-w-0 flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none z-[1]"
                            fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                        </svg>
                        <input type="text" name="search" placeholder="Search by name, code or country…"
                            value="{{ $search }}"
                            class="w-full pl-8 pr-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
                    </div>
                    <div class="flex-1 sm:flex-none sm:w-40 shrink-0 min-w-[8.5rem]">
                        <select name="is_active" class="tom-select w-full h-9" data-placeholder="All status">
                            <option value="">All status</option>
                            <option value="1" @selected(request('is_active') === '1')>Active</option>
                            <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.offices.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="flex items-center justify-end gap-2 mb-3">
            <span class="text-[12px] text-slate-400 dark:text-slate-500 hidden sm:inline">Display</span>
            <div class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 p-0.5"
                role="group" aria-label="Office list display mode">
                <button type="button" @click="setView('table')"
                    :class="view === 'table'
                        ? 'bg-accent-400 text-white shadow-sm'
                        : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700'"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md transition-colors"
                    title="Table view">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span class="sr-only">Table view</span>
                </button>
                <button type="button" @click="setView('cards')"
                    :class="view === 'cards'
                        ? 'bg-accent-400 text-white shadow-sm'
                        : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700'"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md transition-colors"
                    title="Card view">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                            d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                    </svg>
                    <span class="sr-only">Card view</span>
                </button>
            </div>
        </div>

        {{-- Table view (default) --}}
        <div x-show="view === 'table'"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[720px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Code</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Name</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Address</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Country</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Currency</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($offices as $office)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle font-mono text-slate-800 dark:text-slate-100">{{ $office->code }}</td>
                            <td class="px-4 py-3 text-left align-middle text-slate-800 dark:text-slate-100">{{ $office->name }}</td>
                            <td class="px-4 py-3 text-left align-middle text-slate-600 dark:text-slate-300 max-w-[220px]">
                                @if ($office->address)
                                    <span class="block truncate" title="{{ $office->address }}">{{ $office->address }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle text-slate-600 dark:text-slate-300">{{ $office->country_code }}</td>
                            <td class="px-4 py-3 text-center align-middle text-slate-600 dark:text-slate-300">{{ $office->default_currency_code }}</td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($office->is_active)
                                    <span class="badge-custom badge-green">Active</span>
                                @else
                                    <span class="badge-custom badge-red">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @include('accounting.offices.partials.actions', ['office' => $office])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-sm text-slate-400" colspan="7">
                                No offices found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Card view (mobile / tablet friendly) --}}
        <div x-show="view === 'cards'" x-cloak class="flex flex-col gap-3" style="display: none;">
            @include('accounting.offices.partials.cards', ['offices' => $offices])
        </div>

        @if ($offices->hasPages())
            <div class="mt-4">
                {{ $offices->links() }}
            </div>
        @endif
    </div>
@endsection
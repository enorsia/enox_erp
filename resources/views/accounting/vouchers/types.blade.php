@extends('layouts.app')

@section('title', 'Voucher types')

@section('content')
    <div id="accounting-vouchers-page" class="p-5 lg:p-6">
        <div class="mb-5">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Voucher types</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                Twelve system types (PREFIX-YEAR-0001). Managed by seeder; inactive types stay hidden when creating vouchers.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.accounting.vouchers.types') }}">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-4">
                <div class="flex-1 min-w-0 sm:max-w-xs">
                    <select name="group_code" class="tom-select w-full h-9" data-placeholder="All categories">
                        <option value="">All categories</option>
                        @foreach ($groupLabels as $value => $label)
                            <option value="{{ $value }}" @selected($group === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.vouchers.types') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <p class="text-[12px] text-slate-500 dark:text-slate-400 mb-3">
            {{ $types->count() }} {{ $types->count() === 1 ? 'type' : 'types' }}
        </p>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[720px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold w-12">#</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Name</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Code</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Category</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Prefix</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Example number</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        @can('accounting.vouchers.manage')
                            <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse ($types as $type)
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 text-left align-middle text-slate-500 font-mono">{{ $type->sort_order }}</td>
                            <td class="px-4 py-3 text-left align-middle font-medium text-slate-800 dark:text-slate-100">{{ $type->name }}</td>
                            <td class="px-4 py-3 text-left align-middle font-mono text-[12px] text-slate-600 dark:text-slate-300">{{ $type->code }}</td>
                            <td class="px-4 py-3 text-center align-middle">
                                <span class="badge-custom badge-blue text-[10px] capitalize">{{ $type->group_code }}</span>
                            </td>
                            <td class="px-4 py-3 text-center align-middle font-mono font-semibold text-slate-800 dark:text-slate-100">{{ $type->prefix }}</td>
                            <td class="px-4 py-3 text-center align-middle font-mono text-[12px] text-slate-500">{{ $type->prefix }}-2026-0001</td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($type->is_active)
                                    <span class="badge-custom badge-green text-[10px]">Active</span>
                                @else
                                    <span class="badge-custom badge-red text-[10px]">Inactive</span>
                                @endif
                            </td>
                            @can('accounting.vouchers.manage')
                                <td class="px-4 py-3 text-center align-middle">
                                    <form method="POST" action="{{ route('admin.accounting.vouchers.types.toggle-active', $type) }}" class="inline">
                                        @csrf
                                        @if (request('group_code'))
                                            <input type="hidden" name="group_code" value="{{ request('group_code') }}" />
                                        @endif
                                        @if ($type->is_active)
                                            <button type="submit"
                                                class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                                Deactivate
                                            </button>
                                        @else
                                            <button type="submit"
                                                class="px-2.5 py-1 text-[11px] font-semibold rounded-md border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors">
                                                Activate
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->can('accounting.vouchers.manage') ? 8 : 7 }}" class="px-4 py-8 text-center text-sm text-slate-400">No voucher types found. Run AccVoucherTypeSeeder.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
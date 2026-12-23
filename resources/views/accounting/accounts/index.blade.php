@extends('layouts.app')

@section('title', 'Accounts')

@section('content')
    <div id="chart-account-page-content"></div>
    <div class="acc-page p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-5 gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Accounts</h1>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                @can('accounting.accounts.create')
                    <a href="{{ route('admin.accounting.accounts.create') }}"
                        class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Add Account
                    </a>
                @endcan
                @can('accounting.accounts.export')
                    <a href="{{ route('admin.accounting.accounts.export', request()->except('page')) }}"
                        class="flex items-center gap-2 px-3.5 py-2 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Export All Excel
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('admin.accounting.accounts.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 mb-5">
            <input type="text" name="q" placeholder="Search accounts…" value="{{ $search }}"
                class="w-full sm:flex-1 sm:min-w-[180px] pl-3 pr-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
            <div class="w-full sm:w-40 shrink-0">
                <select name="is_posting" class="tom-select w-full" data-placeholder="All posting" data-dropdown-parent="body">
                    <option value="">All posting</option>
                    <option value="1" @selected($posting === '1')>Yes</option>
                    <option value="0" @selected($posting === '0')>No</option>
                </select>
            </div>
            <div class="w-full sm:w-40 shrink-0">
                <select name="is_active" class="tom-select w-full" data-placeholder="All status" data-dropdown-parent="body">
                    <option value="">All status</option>
                    <option value="1" @selected($status === '1')>Active</option>
                    <option value="0" @selected($status === '0')>Inactive</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Search</button>
                <a href="{{ route('admin.accounting.accounts.index') }}"
                    class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
            </div>
        </form>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden"
            x-data="{
                open: {},
                searching: {{ $filtering ? 'true' : 'false' }},
                toggle(id) { this.open[id] = !this.open[id] },
                isOpen(id) { return !!this.open[id] },
                isVisible(ancestorIds) {
                    if (this.searching) return true;
                    return ancestorIds.every(id => this.open[id]);
                }
            }">
            <div class="overflow-x-auto">
            <table class="w-full sm:min-w-[640px] text-[13px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                        <th class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Account</th>
                        <th class="hidden sm:table-cell px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-24">Level</th>
                        <th class="hidden sm:table-cell px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-28">Posting</th>
                        <th class="hidden sm:table-cell px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-28">Status</th>
                        <th class="acc-sticky-action px-2 sm:px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 font-semibold w-32">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr class="border-b border-slate-100 dark:border-slate-700/70"
                            data-account-id="{{ $account->id }}"
                            data-parent-id="{{ $account->parent_id }}"
                            data-child-count="{{ $account->child_count ?? 0 }}"
                            x-show="isVisible(@js($account->ancestor_ids ?? []))"
                            @if (!empty($account->ancestor_ids) && ! $filtering) style="display:none" @endif>
                            <td class="acc-tree-cell px-4 py-2.5 text-slate-800 dark:text-slate-100" style="--acc-depth: {{ (int) $account->depth }}">
                                @if ($account->has_children)
                                    <button type="button" data-account-toggle @click="toggle({{ $account->id }})"
                                        class="flex items-center gap-2 text-left max-w-full rounded-md -mx-1 px-1 py-0.5 hover:bg-slate-100/80 dark:hover:bg-slate-700/25 transition-colors cursor-pointer"
                                        title="Toggle">
                                        <span class="w-6 h-6 shrink-0 rounded-md border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-500">
                                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': isOpen({{ $account->id }}) }"
                                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </span>
                                        <span class="text-slate-800 dark:text-slate-100">
                                            {{ $filtering ? ($account->path ?? $account->name) : $account->name }}
                                            @if (($account->child_count ?? 0) > 0)
                                                <span data-child-count-label>({{ $account->child_count }})</span>
                                            @endif
                                        </span>
                                    </button>
                                @else
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 inline-block shrink-0" data-account-toggle-spacer></span>
                                        <span>
                                            {{ $filtering ? ($account->path ?? $account->name) : $account->name }}
                                            @if (($account->child_count ?? 0) > 0)
                                                <span data-child-count-label>({{ $account->child_count }})</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell px-4 py-2.5 text-slate-500">{{ $account->level }}</td>
                            <td class="hidden sm:table-cell px-4 py-2.5">
                                @if ($account->is_posting)
                                    <span class="badge-custom badge-green">Yes</span>
                                @else
                                    <span class="badge-custom badge-blue">No</span>
                                @endif
                            </td>
                            <td class="hidden sm:table-cell px-4 py-2.5">
                                @if ($account->is_active)
                                    <span class="badge-custom badge-green">Active</span>
                                @else
                                    <span class="badge-custom badge-red">Inactive</span>
                                @endif
                            </td>
                            <td class="acc-sticky-action px-2 sm:px-4 py-2.5">
                                <div class="flex justify-end gap-1">
                                    @can('accounting.accounts.show')
                                        <a href="{{ route('admin.accounting.accounts.show', $account->id) }}"
                                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-accent-500"
                                            title="View">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                <path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </a>
                                    @endcan
                                    @if ($account->parent_id)
                                        @can('accounting.accounts.edit')
                                            <a href="{{ route('admin.accounting.accounts.edit', $account->id) }}"
                                                class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600"
                                                title="Edit">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>
                                        @endcan
                                        @can('accounting.accounts.delete')
                                            <button type="button" onclick="deleteAccount({{ $account->id }})"
                                                class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500"
                                                title="Delete">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                            <form id="delete-form-{{ $account->id }}" method="POST"
                                                action="{{ route('admin.accounting.accounts.destroy', $account->id) }}" style="display:none;">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">No accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
@endsection

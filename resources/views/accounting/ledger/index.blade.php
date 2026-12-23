@extends('layouts.app')

@section('title', 'Ledger')

@section('content')
    <div class="acc-page p-4 sm:p-5 lg:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-5 gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Ledger</h1>
            </div>
            <div class="flex flex-col items-stretch sm:items-end gap-1" x-data="{ exportOpen: false }">
            @can('accounting.ledger.export')
            @php
                $exportQuery = array_filter(['period' => $period, 'date_from' => $period === 'custom' ? $dateFrom : null, 'date_to' => $period === 'custom' ? $dateTo : null, 'account_id' => $accountId, 'q' => $search], fn ($value) => $value !== null && $value !== '');
            @endphp
            <div class="flex items-center gap-1.5 flex-wrap justify-start sm:justify-end">
                @if ($activeSummaryExport?->isDownloadReady())
                    <div class="inline-flex h-9 rounded-lg border border-emerald-200 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 overflow-hidden">
                        <a href="{{ $activeSummaryExport->signedDownloadUrl() }}"
                            class="inline-flex items-center gap-2 px-3.5 text-[13px] border-r border-emerald-200 dark:border-emerald-700 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors font-medium">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Download Summary
                        </a>
                        <form method="POST" action="{{ route('admin.exports.dismiss', $activeSummaryExport) }}" class="inline-flex">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center h-full w-9 text-slate-400 hover:text-red-500 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors"
                                title="Delete file">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                                </svg>
                            </button>
                        </form>
                    </div>
                @elseif ($activeSummaryExport?->isActive())
                    <button type="button" disabled
                        class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-medium opacity-60 cursor-not-allowed">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        Summary
                    </button>
                @endif
                @if ($activeDetailsExport?->isDownloadReady())
                    <div class="inline-flex h-9 rounded-lg border border-emerald-200 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 overflow-hidden">
                        <a href="{{ $activeDetailsExport->signedDownloadUrl() }}"
                            class="inline-flex items-center gap-2 px-3.5 text-[13px] border-r border-emerald-200 dark:border-emerald-700 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors font-medium">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Download Details
                        </a>
                        <form method="POST" action="{{ route('admin.exports.dismiss', $activeDetailsExport) }}" class="inline-flex">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center h-full w-9 text-slate-400 hover:text-red-500 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors"
                                title="Delete file">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                                </svg>
                            </button>
                        </form>
                    </div>
                @elseif ($activeDetailsExport?->isActive())
                    <button type="button" disabled
                        class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-medium opacity-60 cursor-not-allowed">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        Summary with details
                    </button>
                @endif
                <button type="button" @click="exportOpen = true"
                    class="inline-flex items-center gap-2 h-9 px-3.5 text-[13px] border border-emerald-200 dark:border-emerald-700 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 transition-colors font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export
                </button>
            </div>
            @if ($activeSummaryExport?->isActive() || $activeDetailsExport?->isActive())
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Reload after 1 min to check if download is ready.
                    <a href="#" onclick="location.reload(); return false;"
                        class="font-medium text-emerald-600 dark:text-emerald-400 hover:underline">Refresh page</a>
                </p>
            @endif
            <div x-show="exportOpen" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog" aria-modal="true" aria-label="Export">
                <div class="absolute inset-0 bg-slate-900/50" @click="exportOpen = false"></div>
                <div class="relative w-full max-w-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 shadow-xl p-5">
                    <h3 class="text-[15px] font-semibold text-slate-800 dark:text-slate-100 mb-4">Export</h3>
                    <div class="flex flex-col gap-2">
                        <form method="POST" action="{{ route('admin.accounting.expenses.summary-export', $exportQuery) }}">
                            @csrf
                            <input type="hidden" name="export_mode" value="summary">
                            <button type="submit"
                                class="w-full text-left px-3.5 py-2.5 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/40 font-medium">
                                Summary
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.accounting.expenses.summary-export', $exportQuery) }}">
                            @csrf
                            <input type="hidden" name="export_mode" value="details">
                            <button type="submit"
                                class="w-full text-left px-3.5 py-2.5 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/40 font-medium">
                                Summary with details
                            </button>
                        </form>
                    </div>
                    <button type="button" @click="exportOpen = false"
                        class="mt-4 w-full px-3.5 py-2 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300">
                        Cancel
                    </button>
                </div>
            </div>
            @endcan
            </div>
        </div>

        @php
            $ledgerPresetUrl = fn (string $preset) => route('admin.accounting.ledger.index', array_filter([
                'period' => $preset,
                'date_from' => $preset === 'custom' ? $dateFrom : null,
                'date_to' => $preset === 'custom' ? $dateTo : null,
                'account_id' => $accountId,
                'q' => $search !== '' ? $search : null,
            ], fn ($value) => $value !== null && $value !== ''));
        @endphp

        <form method="GET" action="{{ route('admin.accounting.ledger.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 mb-5">
            <div class="etd-segmented etd-segmented--compact flex h-9 w-full sm:w-auto sm:shrink-0 items-center [&_.etd-segmented-btn]:flex [&_.etd-segmented-btn]:h-full [&_.etd-segmented-btn]:flex-1 sm:[&_.etd-segmented-btn]:flex-none [&_.etd-segmented-btn]:items-center [&_.etd-segmented-btn]:justify-center [&_.etd-segmented-btn]:px-3.5 [&_.etd-segmented-btn]:text-[13px]"
                role="group" aria-label="Date range">
                <a href="{{ $ledgerPresetUrl('year') }}"
                    class="etd-segmented-btn {{ $period === 'year' ? 'active' : '' }} no-underline">{{ $currentYear }}</a>
                <a href="{{ $ledgerPresetUrl('lifetime') }}"
                    class="etd-segmented-btn {{ $period === 'lifetime' ? 'active' : '' }} no-underline">Lifetime</a>
                <a href="{{ $ledgerPresetUrl('custom') }}"
                    class="etd-segmented-btn {{ $period === 'custom' ? 'active' : '' }} no-underline"
                    aria-label="Custom date range">Custom</a>
            </div>
            @if ($period === 'custom')
                <input type="hidden" name="period" value="custom">
                <div id="ledger-custom-dates" class="flex w-full sm:w-auto sm:shrink-0 items-center" data-etd-date-range-single>
                    <input type="text"
                        class="etd-flatpickr-date-range w-full"
                        data-fp-input-class="f-input h-9 w-full sm:w-56 min-w-[14rem] px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"
                        data-default-from="{{ $dateFrom }}"
                        data-default-to="{{ $dateTo }}"
                        placeholder="Select date range"
                        readonly
                        aria-label="Custom date range">
                    <input type="hidden" name="date_from" data-range="from" value="{{ $dateFrom }}">
                    <input type="hidden" name="date_to" data-range="to" value="{{ $dateTo }}">
                </div>
            @endif
            <div class="w-full sm:w-64 shrink-0">
                <select name="account_id" class="tom-select account-parent-tree w-full"
                    data-placeholder="All accounts" data-max-options="500" data-tree-select="true" data-dropdown-parent="body">
                    <option value="">All accounts</option>
                    @foreach ($filterAccounts as $account)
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
            <input type="text" name="q" placeholder="Search accounts…" value="{{ $search }}"
                class="w-full sm:flex-1 sm:min-w-[180px] pl-3 pr-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:border-accent-400 transition-colors" />
            <div class="flex items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Search</button>
                <a href="{{ route('admin.accounting.ledger.index') }}"
                    class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Reset</a>
            </div>
        </form>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden"
            x-data="{
                open: {},
                searching: {{ $filtering ? 'true' : 'false' }},
                toggle(id, descendantIds = []) {
                    const closing = !!this.open[id];
                    this.open[id] = !this.open[id];
                    if (closing) {
                        descendantIds.forEach((childId) => { delete this.open[childId]; });
                    }
                },
                isOpen(id) { return !!this.open[id] },
                isVisible(ancestorIds) {
                    if (this.searching) return true;
                    return ancestorIds.every(id => this.open[id]);
                }
            }">
            <div class="overflow-x-auto">
            <table class="ledger-table w-full text-[13px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                        <th class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 font-semibold">Account</th>
                        <th class="px-2 sm:px-6 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-400 font-semibold sm:w-44">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        @php
                            $collapseIds = $account->has_children
                                ? \App\Models\AccAccount::descendantIdsFrom($accounts, (int) $account->id)
                                : [];
                            $ledgerLevel = min(5, max(1, (int) $account->level));
                            $ledgerRowClass = 'ledger-row ledger-row--l' . $ledgerLevel . ($account->is_posting ? ' ledger-row--posting' : ' ledger-row--group');
                        @endphp
                        <tr class="border-b border-slate-100 dark:border-slate-700/70 {{ $ledgerRowClass }} {{ $account->has_children ? 'cursor-pointer hover:bg-slate-100/80 dark:hover:bg-slate-700/25' : '' }}"
                            x-show="isVisible(@js($account->ancestor_ids ?? []))"
                            @if ($account->has_children) @click="toggle({{ $account->id }}, @js($collapseIds))" @endif
                            @if (!empty($account->ancestor_ids) && ! $filtering) style="display:none" @endif>
                            <td class="acc-tree-cell px-4 py-2.5" style="--acc-depth: {{ (int) $account->depth }}">
                                <div class="flex items-center gap-2">
                                    @if ($account->has_children)
                                        <button type="button" @click.stop="toggle({{ $account->id }}, @js($collapseIds))"
                                            class="ledger-toggle w-6 h-6 shrink-0 rounded-md border flex items-center justify-center transition-colors"
                                            title="Toggle">
                                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': isOpen({{ $account->id }}) }"
                                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    @else
                                        <span class="w-6 h-6 inline-block"></span>
                                    @endif
                                    <span class="ledger-name">
                                        {{ $filtering ? ($account->path ?? $account->name) : $account->name }}
                                        @if (($account->child_count ?? 0) > 0)
                                            <span class="ledger-count">({{ $account->child_count }})</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td class="ledger-amount px-2 sm:px-6 py-3.5 text-right tabular-nums leading-relaxed whitespace-nowrap">£{{ number_format((float) ($totals[$account->id] ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-4 py-8 text-center text-sm text-slate-400">No accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($accounts->isNotEmpty())
                    <tfoot>
                        <tr class="border-t border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                            <td class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-slate-400 font-semibold">Total</td>
                            <td class="px-2 sm:px-6 py-3.5 text-right text-[15px] font-semibold tabular-nums leading-relaxed whitespace-nowrap text-slate-900 dark:text-slate-100">£{{ number_format((float) $grandTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
            </div>
        </div>
    </div>
@endsection

@if ($period === 'custom')
    @push('js')
        <script>
            (function () {
                const panel = document.getElementById('ledger-custom-dates');
                if (!panel) {
                    return;
                }

                const init = () => window.refreshEtdFilterControls?.(panel);

                if (typeof window.refreshEtdFilterControls === 'function') {
                    init();
                } else {
                    document.addEventListener('DOMContentLoaded', init, { once: true });
                }
            })();
        </script>
    @endpush
@endif

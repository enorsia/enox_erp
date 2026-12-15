@extends('layouts.app')

@section('title', 'Journals')

@section('content')
    <div id="accounting-journals-page" class="p-5 lg:p-6">
        <div class="mb-5">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Journals</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Posted vouchers copied into the ledger</p>
        </div>

        <form method="GET" action="{{ route('admin.accounting.journals.index') }}">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-4">
                <div class="flex-1 min-w-0 sm:max-w-xs">
                    <select name="office_id" class="tom-select w-full h-9" data-placeholder="All offices">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected($officeId === $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.journals.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @php
            $resultsTotal = $journals->total();
            $tableFrom = $journals->firstItem() ?? 0;
            $tableTo = $journals->lastItem() ?? 0;
        @endphp

        <div class="mb-3">
            <p class="text-[12px] text-slate-500 dark:text-slate-400 min-w-0">
                @if ($resultsTotal > 0)
                    Showing {{ number_format($tableFrom) }} to {{ number_format($tableTo) }} of
                    {{ number_format($resultsTotal) }} results
                @else
                    No results
                @endif
            </p>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[1100px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Date</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Office</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Number</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Period</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Currency</th>
                        <th class="px-4 py-3 text-right align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Rate</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Source</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Reference</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Narration</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Posted by</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journals as $journal)
                        @php
                            $narration = trim(preg_replace('/\s+/', ' ', strip_tags($journal->narration ?? '')));
                            $rate = rtrim(rtrim((string) $journal->exchange_rate_to_gbp, '0'), '.');
                        @endphp
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 align-middle text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                {{ $journal->journal_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 align-middle text-slate-700 dark:text-slate-200">
                                <span class="block font-medium">{{ $journal->office->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $journal->office->code }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="block font-mono font-medium text-slate-800 dark:text-slate-100">{{ $journal->journal_number }}</span>
                                @if ($journal->reversesJournal)
                                    <span class="block text-[11px] text-slate-400">Reverses {{ $journal->reversesJournal->journal_number }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-middle text-slate-700 dark:text-slate-200">
                                <span class="block font-medium">{{ $journal->fiscalPeriod->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $journal->financialYear->name }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle text-center font-mono text-slate-700 dark:text-slate-200">{{ $journal->currency_code }}</td>
                            <td class="px-4 py-3 align-middle text-right font-mono text-slate-700 dark:text-slate-200">{{ $rate !== '' ? $rate : '0' }}</td>
                            <td class="px-4 py-3 align-middle text-slate-700 dark:text-slate-200 capitalize">{{ str_replace('_', ' ', $journal->source_type) }}</td>
                            <td class="px-4 py-3 align-middle text-slate-600 dark:text-slate-300">{{ $journal->reference_number ?: '—' }}</td>
                            <td class="px-4 py-3 align-middle text-slate-600 dark:text-slate-300 max-w-[220px]">
                                <span class="block truncate" title="{{ $narration }}">{{ $narration !== '' ? $narration : '—' }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                <span class="block">{{ $journal->postedByUser->name ?? '—' }}</span>
                                <span class="text-[11px] text-slate-400">{{ $journal->posted_at?->format('d M Y H:i') }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle text-center">
                                <a href="{{ route('admin.accounting.journals.show', $journal) }}"
                                    class="inline-flex items-center px-2.5 h-8 text-[12px] rounded-lg bg-accent-50 dark:bg-accent-900/20 text-accent-700 dark:text-accent-300 hover:bg-accent-100 font-medium">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-sm text-slate-400">No journals yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($journals->hasPages() || $resultsTotal > 0)
            <div class="mt-4">
                @include('layouts.pagination', ['paginator' => $journals, 'showSummary' => false])
            </div>
        @endif
    </div>
@endsection

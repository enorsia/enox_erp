@extends('layouts.app')

@section('title', 'General ledger')

@section('content')
    @php
        $selectedIds = array_map('intval', (array) old('account_ids', $filters['account_ids']));
        $fromValue = old('from', $filters['from']);
        $toValue = old('to', $filters['to']);
        $officeValue = (string) old('office_id', $filters['office_id'] ?? '');
        $typeValue = (string) old('voucher_type_id', $filters['voucher_type_id'] ?? '');
        $currencyValue = (string) old('currency', $filters['currency'] ?? '');
        $keep = request()->except(['page', 'export']);
        $columns = 6;
    @endphp

    <div id="accounting-general-ledger" class="min-w-0 p-4 sm:p-5 lg:p-6"
        @if ($printMode && $report !== null)
            data-gl-print
            data-gl-return-url="{{ route('admin.accounting.journals.ledger', $keep) }}"
        @endif>
        <div class="mb-5 no-print flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">General ledger</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Posted lines with opening and running balance, in GBP</p>
            </div>
            @if ($report !== null)
                <div class="gl-export-actions flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('admin.accounting.journals.ledger', array_merge($keep, ['export' => 'csv'])) }}"
                        class="inline-flex items-center justify-center px-3 h-9 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-medium hover:bg-slate-50 dark:hover:bg-slate-700">
                        Export CSV
                    </a>
                    <a href="{{ route('admin.accounting.journals.ledger', array_merge($keep, ['export' => 'print'])) }}" target="_blank" rel="noopener"
                        title="Opens the full ledger. Choose Save as PDF in the print dialog."
                        data-gl-open-print
                        class="inline-flex items-center justify-center px-3 h-9 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-medium hover:bg-slate-50 dark:hover:bg-slate-700">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.accounting.journals.ledger', array_merge($keep, ['export' => 'print'])) }}" target="_blank" rel="noopener"
                        data-gl-open-print
                        class="inline-flex items-center justify-center px-3 h-9 text-[13px] rounded-lg bg-slate-800 text-white font-semibold hover:bg-slate-700 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                        Print
                    </a>
                </div>
            @endif
        </div>

        @unless ($printMode)
            <form method="GET" action="{{ route('admin.accounting.journals.ledger') }}" class="no-print mb-4">
                @if (isset($errors) && $errors->any())
                    <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="gl-filters flex flex-col gap-3">
                    <div class="gl-filter-row-1 flex flex-row gap-2 items-end min-w-0">
                        <label class="flex flex-col gap-1 w-[38%] min-w-[9rem] max-w-[11rem] shrink-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Office</span>
                            <select name="office_id" class="tom-select w-full h-9" data-placeholder="All offices">
                                <option value="">All offices</option>
                                @foreach ($offices as $office)
                                    <option value="{{ $office->id }}" @selected($officeValue === (string) $office->id)>{{ $office->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="gl-filter-field--account flex flex-col gap-1 flex-1 min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Account</span>
                            <select name="account_ids[]" class="tom-select w-full" data-placeholder="Code or name" data-max-options="400" multiple>
                                @foreach ($postingAccounts as $account)
                                    @php
                                        $place = $account->office_id
                                            ? ($account->office?->country_code === 'GB' ? 'UK' : ($account->office?->country_code === 'BD' ? 'BD' : $account->office?->country_code))
                                            : 'Shared';
                                    @endphp
                                    <option value="{{ $account->id }}" @selected(in_array((int) $account->id, $selectedIds, true))>
                                        {{ $account->account_code }} · {{ $account->account_name }} · {{ $place }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="gl-filter-fields-actions flex flex-col gap-3 min-w-0">
                    <div class="gl-filter-row-2 flex flex-wrap items-end gap-2">
                        <label class="flex flex-col gap-1 w-[calc(50%-0.25rem)] sm:w-36">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">From</span>
                            <input type="date" name="from" id="gl-from" value="{{ $fromValue }}" class="f-input gl-date-input h-9 min-h-9">
                        </label>

                        <label class="flex flex-col gap-1 w-[calc(50%-0.25rem)] sm:w-36">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">To</span>
                            <input type="date" name="to" id="gl-to" value="{{ $toValue }}" class="f-input gl-date-input h-9 min-h-9">
                        </label>

                        <label class="flex flex-col gap-1 w-full sm:w-40 shrink-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Voucher type</span>
                            <select name="voucher_type_id" class="tom-select w-full h-9" data-placeholder="All types">
                                <option value="">All types</option>
                                @foreach ($voucherTypes as $type)
                                    <option value="{{ $type->id }}" @selected($typeValue === (string) $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="gl-filter-currency flex flex-col gap-1 w-[calc(50%-0.25rem)] sm:w-28 shrink-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Currency</span>
                            <select name="currency" class="tom-select w-full h-9" data-placeholder="All">
                                <option value="">All</option>
                                <option value="GBP" @selected($currencyValue === 'GBP')>GBP</option>
                                <option value="BDT" @selected($currencyValue === 'BDT')>BDT</option>
                            </select>
                        </label>

                        <label class="gl-fiscal-period flex flex-col gap-1 w-[calc(50%-0.25rem)] sm:w-28 md:w-32 lg:w-36 max-w-[9.5rem] min-w-[7rem] shrink-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500">Fiscal period</span>
                            <select id="gl-period" class="tom-select w-full h-9" data-placeholder="Period">
                                <option value="">Pick a period</option>
                                @foreach ($periods as $period)
                                    @php
                                        $periodFrom = $period->start_date->toDateString();
                                        $periodTo = $period->end_date->toDateString();
                                    @endphp
                                    <option value="{{ $period->id }}" data-from="{{ $periodFrom }}" data-to="{{ $periodTo }}" @selected($fromValue === $periodFrom && $toValue === $periodTo)>
                                        {{ $period->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="gl-filter-row-3 gl-filter-toolbar flex flex-wrap items-center justify-start gap-2 min-w-0">
                        <div class="gl-filter-primary-actions flex items-center gap-2 shrink-0">
                            <button type="submit" class="inline-flex items-center justify-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors shrink-0">
                                Apply
                            </button>
                            <a href="{{ route('admin.accounting.journals.ledger') }}" class="inline-flex items-center justify-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors shrink-0">
                                Reset
                            </a>
                        </div>

                        <span class="gl-filter-toolbar-spacer" aria-hidden="true"></span>

                        @if ($ranges !== [])
                            <div class="gl-quick-ranges flex flex-wrap items-center justify-start gap-2 min-w-0">
                                @foreach ($ranges as $range)
                                    @php $rangeOn = $fromValue === $range['from'] && $toValue === $range['to']; @endphp
                                    <a href="{{ route('admin.accounting.journals.ledger', array_merge($keep, ['from' => $range['from'], 'to' => $range['to']])) }}"
                                        class="gl-quick-range inline-flex items-center justify-center px-2.5 sm:px-3 h-9 text-[12px] sm:text-[13px] rounded-lg border font-medium transition-colors shrink-0 {{ $rangeOn ? 'bg-accent-400 border-accent-400 text-white' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                                        {{ $range['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    </div>
                </div>
            </form>
        @endunless

        @if ($report === null)
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-5 py-10 text-center">
                <p class="text-sm text-slate-500 dark:text-slate-400">Select at least one posting account, then Apply.</p>
            </div>
        @else
            @if ($printMode)
                <section class="gl-print-report-header mb-4 text-[12px] text-slate-800">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $header['company'] }}</p>
                    <h2 class="text-lg font-semibold mt-1">General ledger</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1">
                        <div class="flex gap-2"><dt class="text-slate-500 w-24 shrink-0">Office</dt><dd>{{ $header['office'] }}</dd></div>
                        <div class="flex gap-2"><dt class="text-slate-500 w-24 shrink-0">Period</dt><dd>{{ $header['period'] }}</dd></div>
                        <div class="flex gap-2"><dt class="text-slate-500 w-24 shrink-0">Currency</dt><dd>{{ $header['currency'] }}</dd></div>
                        <div class="flex gap-2"><dt class="text-slate-500 w-24 shrink-0">Origin</dt><dd>{{ $header['origin'] }}</dd></div>
                        <div class="flex gap-2"><dt class="text-slate-500 w-24 shrink-0">Voucher type</dt><dd>{{ $header['voucher_type'] }}</dd></div>
                        <div class="flex gap-2 col-span-2"><dt class="text-slate-500 w-24 shrink-0">Generated</dt><dd>{{ $header['generated_by'] }} · {{ $header['generated_at'] }}</dd></div>
                    </dl>
                </section>
            @endif

            <p class="text-[12px] text-slate-500 dark:text-slate-400 mb-3 no-print">
                {{ number_format($report['line_total']) }} posted {{ $report['line_total'] === 1 ? 'line' : 'lines' }} in this range.
                Amounts are GBP. A blank debit or credit is zero.
            </p>

            <div class="space-y-4">
                @foreach ($report['sections'] as $section)
                    <section class="gl-sheet bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
                        <div class="px-4 sm:px-5 py-3 border-b border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-2 min-w-0">
                            <div>
                                <h3 class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">
                                    <span class="font-mono font-medium text-slate-500 dark:text-slate-400">{{ $section['code'] }}</span>
                                    {{ $section['name'] }}
                                </h3>
                                <p class="text-[12px] text-slate-400 dark:text-slate-500 mt-0.5 break-words">{{ $section['meta'] }}</p>
                            </div>
                            @if ($section['partial'])
                                <p class="text-[12px] text-slate-500 dark:text-slate-400">
                                    Lines {{ number_format($section['shown_from']) }}–{{ number_format($section['shown_to']) }}
                                    of {{ number_format($section['line_count']) }}.
                                    Totals cover the full range.
                                </p>
                            @endif
                        </div>

                        <div class="gl-table-wrap overflow-x-auto">
                            <table class="w-full text-[13px] border-collapse min-w-[640px] sm:min-w-[760px]">
                                <caption class="sr-only">{{ $section['code'] }} {{ $section['name'] }}</caption>
                                <thead class="gl-table-head sticky top-0 z-10 bg-white dark:bg-slate-800">
                                    <tr class="border-b border-slate-200 dark:border-slate-700">
                                        <th scope="col" class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Date</th>
                                        <th scope="col" class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Journal</th>
                                        <th scope="col" class="px-4 py-2.5 text-left text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Description</th>
                                        <th scope="col" class="px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Debit</th>
                                        <th scope="col" class="px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Credit</th>
                                        <th scope="col" class="px-4 py-2.5 text-right text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="gl-summary-row bg-slate-50 dark:bg-slate-700/30 text-slate-600 dark:text-slate-200">
                                        <td class="px-4 py-2.5" colspan="2"></td>
                                        <td class="px-4 py-2.5 font-medium">{{ $section['brought_forward'] ? 'Balance brought forward' : 'Opening balance' }}</td>
                                        <td class="px-4 py-2.5"></td>
                                        <td class="px-4 py-2.5"></td>
                                        <td class="px-4 py-2.5 text-right font-mono tabular-nums font-medium whitespace-nowrap">
                                            {{ $section['brought_forward'] ?? $section['opening'] }}
                                        </td>
                                    </tr>

                                    @forelse ($section['lines'] as $line)
                                        <tr class="border-t border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/40">
                                            <td class="px-3 sm:px-4 py-2.5 whitespace-nowrap text-slate-700 dark:text-slate-200">{{ $line['date'] }}</td>
                                            <td class="px-3 sm:px-4 py-2.5 whitespace-nowrap">
                                                <a href="{{ $line['url'] }}" class="font-mono text-[12px] font-medium text-accent-600 hover:text-accent-700 dark:text-accent-300 dark:hover:text-accent-200">
                                                    {{ $line['journal_number'] }}
                                                </a>
                                            </td>
                                            <td class="px-3 sm:px-4 py-2.5 text-slate-600 dark:text-slate-300 min-w-[8rem] max-w-[14rem] sm:max-w-none break-words">{{ $line['description'] }}</td>
                                            <td class="px-3 sm:px-4 py-2.5 text-right font-mono tabular-nums text-slate-800 dark:text-slate-100 whitespace-nowrap align-top">
                                                {{ $line['debit'] }}
                                                @if ($line['debit_origin'])
                                                    <span class="block text-[11px] font-sans text-slate-400 dark:text-slate-500 font-normal">{{ $line['debit_origin'] }}</span>
                                                @endif
                                            </td>
                                            <td class="px-3 sm:px-4 py-2.5 text-right font-mono tabular-nums text-slate-800 dark:text-slate-100 whitespace-nowrap align-top">
                                                {{ $line['credit'] }}
                                                @if ($line['credit_origin'])
                                                    <span class="block text-[11px] font-sans text-slate-400 dark:text-slate-500 font-normal">{{ $line['credit_origin'] }}</span>
                                                @endif
                                            </td>
                                            <td class="px-3 sm:px-4 py-2.5 text-right font-mono tabular-nums font-medium text-slate-900 dark:text-slate-100 whitespace-nowrap">{{ $line['balance'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ $columns }}" class="px-4 py-8 text-center text-sm text-slate-400 dark:text-slate-500">
                                                No posted entries for this account in this period.
                                            </td>
                                        </tr>
                                    @endforelse

                                    <tr class="gl-summary-row border-t-2 border-slate-300 dark:border-slate-500 bg-slate-50 dark:bg-slate-700/30 font-semibold text-slate-900 dark:text-slate-100">
                                        <td class="px-4 py-3" colspan="2"></td>
                                        <td class="px-4 py-3">Totals / Closing balance</td>
                                        <td class="px-4 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $section['period_debit'] }}</td>
                                        <td class="px-4 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $section['period_credit'] }}</td>
                                        <td class="px-4 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $section['closing'] }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>

            @if ($report['paginator']?->hasPages())
                <div class="mt-4 no-print">
                    {{ $report['paginator']->links('pagination::tailwind') }}
                </div>
            @endif
        @endif
    </div>
@endsection

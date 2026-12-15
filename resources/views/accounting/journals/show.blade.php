@extends('layouts.app')

@section('title', $journal->journal_number)

@section('content')
    @php
        $rate = rtrim(rtrim((string) $journal->exchange_rate_to_gbp, '0'), '.');
        $debit = '0.0000';
        $credit = '0.0000';
        $debitBase = '0.0000';
        $creditBase = '0.0000';
        foreach ($journal->lines as $line) {
            $debit = bcadd($debit, (string) $line->debit_amount, 4);
            $credit = bcadd($credit, (string) $line->credit_amount, 4);
            $debitBase = bcadd($debitBase, (string) $line->debit_base_amount, 4);
            $creditBase = bcadd($creditBase, (string) $line->credit_base_amount, 4);
        }
    @endphp

    <div id="accounting-journal-show" class="max-w-4xl mx-auto p-4 lg:p-6 pb-10">
        <h1 class="text-lg font-semibold text-slate-800 dark:text-slate-100 mb-1">{{ $journal->journal_number }}</h1>
        <p class="text-[13px] text-slate-600 dark:text-slate-400 mb-5">
            {{ $journal->office->name }} · {{ $journal->fiscalPeriod->name }}
        </p>

        <div class="section-card space-y-3 text-[13px]">
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Office</span>
                <span class="font-medium">{{ $journal->office->name }} ({{ $journal->office->code }})</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Date</span>
                <span>{{ $journal->journal_date?->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Period</span>
                <span>{{ $journal->fiscalPeriod->name }} · {{ $journal->financialYear->name }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Currency / rate</span>
                <span class="font-mono">{{ $journal->currency_code }} · {{ $rate !== '' ? $rate : '0' }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Source</span>
                <span class="capitalize">{{ str_replace('_', ' ', $journal->source_type) }}</span>
            </div>
            @if ($journal->reference_number)
                <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                    <span class="text-slate-500">Reference</span>
                    <span>{{ $journal->reference_number }}</span>
                </div>
            @endif
            @if ($journal->reversesJournal)
                <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                    <span class="text-slate-500">Reverses</span>
                    <a href="{{ route('admin.accounting.journals.show', $journal->reversesJournal) }}"
                        class="font-mono text-accent-600 hover:text-accent-700">{{ $journal->reversesJournal->journal_number }}</a>
                </div>
            @endif
            <div class="border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500 block mb-1">Narration</span>
                <div class="prose prose-sm dark:prose-invert max-w-none">{!! $journal->narration ?: '—' !!}</div>
            </div>
            <div class="pt-1">
                <span class="text-slate-500 block mb-2">Lines</span>
                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-600">
                    <table class="w-full voucher-lines-table text-[12px]">
                        <thead>
                            <tr>
                                <th class="text-left">#</th>
                                <th class="text-left">Account</th>
                                <th class="text-right">Debit</th>
                                <th class="text-right">Credit</th>
                                <th class="text-right">Debit GBP</th>
                                <th class="text-right">Credit GBP</th>
                                <th class="text-left">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($journal->lines as $line)
                                <tr>
                                    <td>{{ $line->line_number }}</td>
                                    <td>
                                        <span class="block">{{ $line->account?->account_name ?? '—' }}</span>
                                        <span class="text-[10px] font-mono text-slate-400">{{ $line->account?->account_code }}</span>
                                    </td>
                                    <td class="text-right font-mono">{{ bccomp((string) $line->debit_amount, '0', 4) === 1 ? $line->debit_amount : '' }}</td>
                                    <td class="text-right font-mono">{{ bccomp((string) $line->credit_amount, '0', 4) === 1 ? $line->credit_amount : '' }}</td>
                                    <td class="text-right font-mono">{{ bccomp((string) $line->debit_base_amount, '0', 4) === 1 ? $line->debit_base_amount : '' }}</td>
                                    <td class="text-right font-mono">{{ bccomp((string) $line->credit_base_amount, '0', 4) === 1 ? $line->credit_base_amount : '' }}</td>
                                    <td>{{ $line->description }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold">
                                <td colspan="2">Total</td>
                                <td class="text-right font-mono">{{ $debit }}</td>
                                <td class="text-right font-mono">{{ $credit }}</td>
                                <td class="text-right font-mono">{{ $debitBase }}</td>
                                <td class="text-right font-mono">{{ $creditBase }}</td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex justify-between pt-1 text-slate-500 text-[12px]">
                <span>Posted by</span>
                <span>{{ $journal->postedByUser->name ?? '—' }} · {{ $journal->posted_at?->format('d M Y H:i') }}</span>
            </div>
        </div>

        <div class="mt-6">
            <a href="{{ route('admin.accounting.journals.index') }}"
                class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 inline-flex">
                Back to journals
            </a>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Review voucher')

@section('content')
    <div id="accounting-voucher-create-wizard" class="max-w-4xl mx-auto p-4 lg:p-6 pb-10">
        @include('accounting.vouchers.partials.create-steps', ['current' => 4])

        <h1 class="text-lg font-semibold text-slate-800 dark:text-slate-100 mb-1">Review draft</h1>
        <p class="text-[13px] text-slate-600 dark:text-slate-400 mb-5">Loaded from database — draft #{{ $voucher->id }}</p>

        <div class="section-card space-y-3 text-[13px]">
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Office</span>
                <span class="font-medium">{{ $voucher->office->name }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Type</span>
                <span>{{ $voucher->voucherType->name }} ({{ $voucher->voucherType->prefix }})</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Date</span>
                <span>{{ $voucher->voucher_date?->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Currency / rate</span>
                <span class="font-mono">{{ $voucher->currency_code }} · {{ $voucher->exchange_rate_to_gbp }}</span>
            </div>
            @if ($voucher->reference_number)
                <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                    <span class="text-slate-500">Reference</span>
                    <span>{{ $voucher->reference_number }}</span>
                </div>
            @endif
            <div class="border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500 block mb-1">Narration</span>
                <div class="prose prose-sm dark:prose-invert max-w-none">{!! $voucher->narration ?: '—' !!}</div>
            </div>
            <div class="border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500 block mb-2">Attachments</span>
                @if ($voucher->attachments->isEmpty())
                    <p class="text-[12px] text-slate-400 italic">None</p>
                @else
                    <ul class="space-y-1.5 text-[12px]">
                        @foreach ($voucher->attachments as $file)
                            <li class="flex justify-between gap-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 px-3 py-2">
                                <span class="font-medium text-slate-700 dark:text-slate-200 truncate" title="{{ $file->file_name }}">{{ $file->file_name }}</span>
                                <span class="shrink-0 text-slate-500 font-mono">{{ number_format($file->file_size / 1024, 1) }} KB</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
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
                                <th class="text-left">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($voucher->lines as $line)
                                <tr class="{{ $line->is_system_generated ? 'bg-slate-50/80 dark:bg-slate-800/40' : '' }}">
                                    <td>{{ $line->line_number }} @if ($line->is_system_generated)<span class="text-[10px] uppercase text-slate-400">auto</span>@endif</td>
                                    <td>{{ $line->account?->account_name ?? '—' }}</td>
                                    <td class="text-right font-mono">{{ $line->debit_amount > 0 ? $line->debit_amount : '' }}</td>
                                    <td class="text-right font-mono">{{ $line->credit_amount > 0 ? $line->credit_amount : '' }}</td>
                                    <td>{{ $line->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($voucher->statusLogs->isNotEmpty())
                <div class="border-b border-slate-100 dark:border-slate-700 pb-2">
                    <span class="text-slate-500 block mb-2">Status remarks</span>
                    <ul class="space-y-2">
                        @foreach ($voucher->statusLogs as $log)
                            <li class="rounded-lg bg-slate-50 dark:bg-slate-800/50 px-3 py-2">
                                <p class="text-[12px] text-slate-500">
                                    <span class="capitalize">{{ $log->from_status }}</span>
                                    →
                                    <span class="capitalize">{{ $log->to_status }}</span>
                                    · {{ $log->changedBy->name ?? '—' }}
                                    · {{ $log->created_at }}
                                </p>
                                @if ($log->reason)
                                    <p class="text-[13px] text-slate-700 dark:text-slate-200 mt-1">{{ $log->reason }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="flex justify-between pt-1 font-semibold">
                <span>Status</span>
                <span class="badge-custom badge-amber text-[10px]">{{ $voucher->status }}</span>
            </div>
            <div class="flex justify-between text-slate-500 text-[12px]">
                <span>Voucher number</span>
                <span class="italic">{{ $voucher->voucher_number ?? 'Assigned when posted' }}</span>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.accounting.vouchers.create.form', $voucher) }}"
                class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200">
                Edit draft
            </a>
            <a href="{{ route('admin.accounting.vouchers.create') }}"
                class="px-5 py-2.5 text-sm rounded-xl text-slate-500">New voucher</a>
        </div>
    </div>
@endsection
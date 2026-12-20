@extends('layouts.app')

@section('title', 'Review voucher')

@section('content')
    @php
        $statusBadge = match ($voucher->status) {
            'draft' => 'badge-amber',
            'posted' => 'badge-green',
            'rejected', 'cancelled' => 'badge-red',
            default => 'badge-blue',
        };
        $isDraft = $voucher->status === 'draft';
        $displayNumber = $voucher->voucher_number ?: 'Draft #'.$voucher->id;
    @endphp

    <div id="accounting-voucher-create-wizard" class="max-w-6xl mx-auto p-4 lg:p-6 pb-10">
        @if ($isDraft)
            @include('accounting.vouchers.partials.create-steps', ['current' => 4])
        @else
            <div class="mb-5">
                <a href="{{ route('admin.accounting.vouchers.index') }}"
                    class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M15 18l-6-6 6-6" />
                    </svg>
                    All vouchers
                </a>
            </div>
        @endif

        <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-6">
            <div class="min-w-0">
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">
                    {{ $isDraft ? 'Review before submit' : 'Voucher review' }}
                </h1>
                <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="font-mono font-medium text-slate-700 dark:text-slate-200">{{ $displayNumber }}</span>
                    <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
                    <span>{{ $voucher->voucherType->name }}</span>
                    <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
                    <span>{{ $voucher->office->name }}</span>
                </p>
            </div>
            <span class="badge-custom {{ $statusBadge }} text-[11px] capitalize self-start">{{ $voucher->status }}</span>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6 items-start">
            <div class="lg:col-span-1 lg:sticky lg:top-6">
                @include('accounting.vouchers.partials.status-workflow', ['voucher' => $voucher])
            </div>

            <div class="lg:col-span-2 space-y-5">
                <section class="section-card">
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100 mb-4">Voucher details</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Office</dt>
                            <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $voucher->office->name }}</dd>
                            <dd class="text-[11px] text-slate-400 font-mono">{{ $voucher->office->code }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Type</dt>
                            <dd class="font-medium text-slate-800 dark:text-slate-100">{{ $voucher->voucherType->name }}</dd>
                            <dd class="text-[11px] text-slate-400 font-mono">{{ $voucher->voucherType->prefix }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Voucher date</dt>
                            <dd class="text-slate-800 dark:text-slate-100">{{ $voucher->voucher_date?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Currency / rate</dt>
                            <dd class="font-mono text-slate-800 dark:text-slate-100">{{ $voucher->currency_code }} · {{ $voucher->exchange_rate_to_gbp }}</dd>
                        </div>
                        @if ($voucher->reference_number)
                            <div class="sm:col-span-2">
                                <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Reference</dt>
                                <dd class="text-slate-800 dark:text-slate-100">{{ $voucher->reference_number }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Voucher number</dt>
                            <dd class="text-slate-800 dark:text-slate-100 font-mono">{{ $voucher->voucher_number ?? 'Assigned when posted' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400 text-[12px] mb-0.5">Created by</dt>
                            <dd class="text-slate-800 dark:text-slate-100">{{ $voucher->createdByUser->name ?? '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="section-card">
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100 mb-2">Narration</h2>
                    <div class="prose prose-sm dark:prose-invert max-w-none text-[13px]">{!! $voucher->narration ?: '<p class="text-slate-400 italic not-prose">None</p>' !!}</div>
                </section>

                <section class="section-card">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Lines</h2>
                        <span class="text-[12px] text-slate-400">{{ $voucher->lines->count() }} line(s)</span>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-600">
                        <table class="w-full voucher-lines-table voucher-lines-table--review text-[12px]">
                            <colgroup>
                                <col class="w-14" />
                                <col />
                                <col class="w-24" />
                                <col class="w-24" />
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="text-left">#</th>
                                    <th class="text-left">Account</th>
                                    <th class="text-right">Debit</th>
                                    <th class="text-right">Credit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($voucher->lines as $line)
                                    @php
                                        $lineDescription = trim((string) ($line->description ?? ''));
                                        $accountLabel = $line->account?->account_name ?? '—';
                                    @endphp
                                    <tr class="voucher-lines-table__main-row {{ $line->is_system_generated ? 'bg-slate-50/80 dark:bg-slate-800/40' : '' }} {{ $lineDescription !== '' ? 'voucher-lines-table__main-row--has-desc' : '' }}">
                                        <td class="align-top">
                                            {{ $line->line_number }}
                                            @if ($line->is_system_generated)
                                                <span class="block text-[10px] uppercase text-slate-400">auto</span>
                                            @endif
                                        </td>
                                        <td class="align-top min-w-0">
                                            <span class="voucher-lines-table__account" title="{{ $accountLabel }}">{{ $accountLabel }}</span>
                                        </td>
                                        <td class="text-right font-mono align-top whitespace-nowrap">{{ $line->debit_amount > 0 ? $line->debit_amount : '' }}</td>
                                        <td class="text-right font-mono align-top whitespace-nowrap">{{ $line->credit_amount > 0 ? $line->credit_amount : '' }}</td>
                                    </tr>
                                    @if ($lineDescription !== '')
                                        <tr class="voucher-lines-table__desc-row {{ $line->is_system_generated ? 'bg-slate-50/80 dark:bg-slate-800/40' : '' }}">
                                            <td colspan="4" class="!pt-0">
                                                @include('accounting.vouchers.partials.review-line-description', ['text' => $lineDescription])
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-400 leading-relaxed">
                        Long line descriptions appear under each row (full width). Text over ~320 characters can be expanded with
                        <span class="font-medium text-slate-500">Show full description</span>.
                    </p>
                </section>

                <section class="section-card">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Attachments</h2>
                        @if ($voucher->attachments->isNotEmpty())
                            <a href="{{ route('admin.accounting.vouchers.attachments.download-all', $voucher) }}"
                                class="inline-flex items-center px-3 h-8 text-[12px] rounded-lg border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-semibold">
                                Download all (ZIP)
                            </a>
                        @endif
                    </div>
                    @if ($voucher->attachments->isEmpty())
                        <p class="text-[13px] text-slate-400 italic">No attachments</p>
                    @else
                        <ul class="space-y-2 text-[13px]">
                            @foreach ($voucher->attachments as $file)
                                <li class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 px-3 py-2.5 border border-slate-100 dark:border-slate-700">
                                    <span class="font-medium text-slate-700 dark:text-slate-200 truncate min-w-0" title="{{ $file->file_name }}">{{ $file->file_name }}</span>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span class="text-slate-500 font-mono text-[12px]">{{ number_format($file->file_size / 1024, 1) }} KB</span>
                                        <a href="{{ route('admin.accounting.vouchers.attachments.download', [$voucher, $file]) }}"
                                            class="inline-flex items-center px-2.5 h-7 text-[12px] rounded-lg bg-accent-50 dark:bg-accent-900/25 text-accent-700 dark:text-accent-300 hover:bg-accent-100 dark:hover:bg-accent-900/40 font-semibold">
                                            Download
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        <footer class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-700 flex flex-wrap gap-3">
            @if ($isDraft)
                <a href="{{ route('admin.accounting.vouchers.create.form', $voucher) }}"
                    class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 font-medium hover:bg-slate-50 dark:hover:bg-slate-700">
                    Back to edit
                </a>
            @endif
            <a href="{{ route('admin.accounting.vouchers.index') }}"
                class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 font-medium hover:bg-slate-50 dark:hover:bg-slate-700">
                Voucher list
            </a>
            @if ($voucher->journal_id)
                <a href="{{ route('admin.accounting.journals.show', $voucher->journal_id) }}"
                    class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">
                    View journal
                </a>
            @elseif ($isDraft)
                <a href="{{ route('admin.accounting.vouchers.create') }}"
                    class="px-5 py-2.5 text-sm rounded-xl text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">
                    New voucher
                </a>
            @endif
        </footer>
    </div>
@endsection
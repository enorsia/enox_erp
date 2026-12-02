@extends('layouts.app')

@section('title', 'Expense #'.$expense->id)

@section('content')
    @php
        $typeBadge = match ($expense->category->type) {
            'capex' => 'badge-purple',
            'deposit' => 'badge-orange',
            'tax' => 'badge-red',
            'transfer' => 'badge-teal',
            'advance' => 'badge-blue',
            default => 'badge-blue',
        };
        $settlementBadge = $expense->settlement === 'netted_from_payout' ? 'badge-orange' : 'badge-green';
        $currencyBadge = match ($expense->currency) {
            'BDT' => 'badge-orange',
            'GBP' => 'badge-blue',
            default => 'badge-teal',
        };
        $isNegative = (float) $expense->original_amount < 0;
        $conversion = $expense->conversionSummary();
    @endphp

    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.expenses.index') }}" class="text-slate-400 hover:text-accent-500">Expenses</a>
            <svg class="w-3 h-3 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium">#{{ $expense->id }}</span>
        </nav>

        <div class="flex items-start gap-3 mb-6 flex-wrap">
            <div class="w-12 h-12 rounded-xl {{ $isNegative ? 'bg-red-50 ring-2 ring-red-200/70' : 'bg-emerald-50 dark:bg-emerald-900/20 ring-2 ring-emerald-200/80' }} flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 {{ $isNegative ? 'text-red-500' : 'text-emerald-600' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M2.25 18.75a5.25 5.25 0 1010.5 0v-7.5M6.75 6.75h.008v.008H6.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold font-mono tabular-nums text-slate-800 dark:text-slate-100 {{ $isNegative ? 'text-red-600' : '' }}">
                    {{ number_format((float) $expense->original_amount, 2) }} {{ $expense->currency }}
                </h1>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="badge-custom {{ $currencyBadge }} text-[10px]">{{ $expense->currency }}</span>
                    <span class="badge-custom {{ $settlementBadge }} text-[10px]">{{ $settlements[$expense->settlement] ?? $expense->settlement }}</span>
                    <span class="badge-custom {{ $typeBadge }} text-[10px]">{{ $expenseTypes[$expense->category->type] ?? $expense->category->type }}</span>
                    <span class="badge-custom badge-teal text-[10px]">CD:{{ $expense->category->office->code ?? '—' }}</span>
                    <span class="badge-custom badge-blue text-[10px]">{{ ucfirst($expense->source) }}</span>
                </div>
                <p class="text-[12px] text-slate-400 mt-2">
                    {{ $expense->expense_date->format('d M Y') }}
                    @if ($expense->payment_method)
                        · Paid via <span class="text-slate-500">{{ $paymentMethodLabel }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-5">
            <div class="space-y-5">
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-600 bg-gradient-to-br from-white via-white to-slate-50 dark:from-slate-800 dark:via-slate-800 dark:to-slate-800 p-6">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-3">Converted amounts</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-blue-200/60 dark:border-blue-800/50 bg-blue-50/50 dark:bg-blue-950/30 p-4">
                            <p class="text-[10px] uppercase text-blue-600 dark:text-blue-400 font-semibold mb-1">GBP</p>
                            <p class="text-2xl font-bold font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $expense->amount_gbp, 4) }}</p>
                        </div>
                        <div class="rounded-xl border border-amber-200/60 dark:border-amber-800/50 bg-amber-50/50 dark:bg-amber-950/30 p-4">
                            <p class="text-[10px] uppercase text-amber-700 dark:text-amber-400 font-semibold mb-1">BDT</p>
                            <p class="text-2xl font-bold font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $expense->amount_bdt, 4) }}</p>
                        </div>
                    </div>
                    <div class="mt-4 rounded-xl border border-slate-200/80 dark:border-slate-600/80 bg-white/60 dark:bg-slate-900/30 px-4 py-3.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2">Conversion rate — {{ $conversion['period_label'] }}</p>
                        @if ($conversion['rate_line'])
                            <p class="text-[14px] font-semibold text-slate-800 dark:text-slate-100 font-mono tabular-nums">{{ $conversion['rate_line'] }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Same convention as <strong class="font-medium text-slate-600 dark:text-slate-300">Conversion rates</strong>: BDT units per 1 British pound for that month.</p>
                        @else
                            <p class="text-[13px] text-slate-600 dark:text-slate-300">No BDT rate could be shown for this row.</p>
                        @endif
                        @if ($conversion['formula_line'])
                            <p class="text-[12px] text-slate-600 dark:text-slate-300 mt-2.5 font-mono tabular-nums bg-slate-50 dark:bg-slate-800/80 rounded-lg px-3 py-2 border border-slate-100 dark:border-slate-700">
                                {{ $conversion['formula_line'] }}
                            </p>
                        @endif
                        <p class="text-[12px] text-slate-500 dark:text-slate-400 mt-2.5 leading-relaxed">{{ $conversion['note'] }}</p>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-title">Line item</div>
                    <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100 mt-2 leading-relaxed">{{ $categoryLabel }}</p>
                    <p class="text-[11px] font-mono text-slate-400 mt-1">Code {{ $expense->category->code }}</p>
                    @if ($expense->is_capitalized && $expense->asset)
                        <p class="mt-3 text-[12px]">
                            <span class="badge-custom badge-purple text-[10px]">Capitalized</span>
                            <a href="{{ route('admin.accounting.assets.show', $expense->asset) }}" class="text-accent-600 hover:underline ml-2">Asset: {{ $expense->asset->name }}</a>
                        </p>
                    @endif
                </div>

                @if ($expense->category->type === 'capex' && ! $expense->is_capitalized && (float) $expense->original_amount > 0 && $expense->source === 'manual')
                    @can('accounting.expenses.capitalize')
                        @php
                            $depreciationStartDefault = old('depreciation_start', $expense->expense_date->format('Y-m'));
                        @endphp
                        <div id="accounting-expense-capitalize-content" class="hidden" aria-hidden="true"></div>
                        <div class="section-card border border-purple-200 dark:border-purple-800">
                            <div class="section-title">Capitalize asset</div>
                            <p class="text-[12px] text-slate-500 mt-1 mb-4">Move this payment to the balance sheet and spread cost over monthly depreciation (opex).</p>
                            <div class="rounded-xl border border-amber-200/70 dark:border-amber-800/45 bg-amber-50/60 dark:bg-amber-950/25 px-3.5 py-3 flex gap-2.5 mb-4">
                                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                                </svg>
                                <p class="text-[12px] text-amber-900/90 dark:text-amber-100/90 leading-relaxed">
                                    <strong class="font-semibold">Review before you capitalize.</strong>
                                    After you create the asset and depreciation schedule, this expense cannot be edited or deleted — changes are made from <strong class="font-medium">Fixed assets</strong>.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('admin.accounting.expenses.capitalize', $expense) }}" class="grid sm:grid-cols-2 gap-4">
                                @csrf
                                <div class="sm:col-span-2">
                                    <label class="f-label">Asset name <span class="f-required">*</span></label>
                                    <input type="text" name="name" required maxlength="255" class="f-input w-full"
                                           value="{{ old('name', $expense->asset_reference ?: $expense->reference ?: 'Office asset') }}"/>
                                </div>
                                <div>
                                    <label class="f-label">Useful life (months) <span class="f-required">*</span></label>
                                    <input type="number" name="useful_life_months" required min="1" max="600" class="f-input w-full"
                                           value="{{ old('useful_life_months', 60) }}"/>
                                </div>
                                <div>
                                    <label for="depreciation_start" class="f-label">Depreciation start month</label>
                                    <div class="acc-flatpickr-field">
                                        <input type="text" name="depreciation_start" id="depreciation_start" autocomplete="off"
                                               value="{{ $depreciationStartDefault }}"
                                               data-placeholder="Select start month"
                                               aria-label="Depreciation start month"
                                               class="acc-flatpickr-month f-input w-full @error('depreciation_start') border-red-400 @enderror"/>
                                    </div>
                                    @error('depreciation_start')
                                        <p class="f-error">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-semibold text-sm">Create asset &amp; schedule</button>
                                </div>
                            </form>
                        </div>
                    @endcan
                @endif

                @php
                    $payoutChannels = config('accounting.payout_channels', []);
                    $hasTypeDetails = $expense->tax_period
                        || $expense->po_number
                        || $expense->asset_reference
                        || $expense->counterparty
                        || $expense->transfer_from_office_id
                        || $expense->related_expense_id
                        || $expense->payout_channel;
                @endphp
                @if ($hasTypeDetails)
                    <div class="section-card">
                        <div class="section-title">Transaction details</div>
                        <dl class="mt-3 space-y-2 text-[13px]">
                            @if ($expense->tax_period)
                                <div class="flex gap-2"><dt class="text-slate-400 shrink-0">Tax period</dt><dd class="font-medium">{{ $expense->tax_period->format('F Y') }}</dd></div>
                            @endif
                            @if ($expense->po_number)
                                <div class="flex gap-2"><dt class="text-slate-400 shrink-0">PO number</dt><dd class="font-mono">{{ $expense->po_number }}</dd></div>
                            @endif
                            @if ($expense->asset_reference)
                                <div class="flex gap-2"><dt class="text-slate-400 shrink-0">Asset ref</dt><dd class="font-mono">{{ $expense->asset_reference }}</dd></div>
                            @endif
                            @if ($expense->counterparty)
                                <div class="flex gap-2"><dt class="text-slate-400 shrink-0">Counterparty</dt><dd>{{ $expense->counterparty }}</dd></div>
                            @endif
                            @if ($expense->transferFromOffice && $expense->transferToOffice)
                                <div class="flex gap-2"><dt class="text-slate-400 shrink-0">Transfer</dt><dd>{{ $expense->transferFromOffice->name }} → {{ $expense->transferToOffice->name }}</dd></div>
                            @endif
                            @if ($expense->payout_channel)
                                <div class="flex gap-2 flex-wrap gap-y-1">
                                    <dt class="text-slate-400 shrink-0">Netted payout</dt>
                                    <dd>
                                        <span class="font-medium">{{ $payoutChannels[$expense->payout_channel] ?? $expense->payout_channel }}</span>
                                        @if ($expense->payout_period)
                                            <span class="text-slate-500"> · {{ $expense->payout_period->format('F Y') }}</span>
                                        @endif
                                        @if ($expense->payout_reference)
                                            <span class="text-slate-500"> · <code class="font-mono text-[12px]">{{ $expense->payout_reference }}</code></span>
                                        @endif
                                    </dd>
                                </div>
                            @endif
                            @if ($expense->relatedExpense)
                                <div class="flex gap-2 items-center flex-wrap gap-y-1">
                                    <dt class="text-slate-400 shrink-0">Linked payment</dt>
                                    <dd>
                                        <a href="{{ route('admin.accounting.expenses.show', $expense->relatedExpense) }}" class="text-accent-600 hover:underline font-medium">#{{ $expense->relatedExpense->id }}</a>
                                        <span class="text-slate-500">({{ $expense->relatedExpense->expense_date->format('d M Y') }})</span>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endif

                @if ($expense->recoveries->isNotEmpty())
                    <div class="section-card">
                        <div class="section-title">Recoveries</div>
                        <ul class="mt-2 space-y-1 text-[13px]">
                            @foreach ($expense->recoveries as $recovery)
                                <li>
                                    <a href="{{ route('admin.accounting.expenses.show', $recovery) }}" class="text-accent-600 hover:underline">#{{ $recovery->id }}</a>
                                    <span class="text-slate-500">{{ number_format((float) $recovery->original_amount, 2) }} {{ $recovery->currency }} · {{ $recovery->expense_date->format('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($expense->reference || $expense->notes)
                    <div class="section-card">
                        <div class="section-title">Reference &amp; notes</div>
                        @if ($expense->reference)
                            <div class="mt-3 flex items-start gap-2">
                                <span class="badge-custom badge-blue text-[10px] shrink-0 mt-0.5">Ref</span>
                                <p class="text-[13px] text-slate-700 dark:text-slate-200">
                                    @if ($expense->isDepreciationReference())
                                        Depreciation ·
                                        @can('accounting.assets.show')
                                            <a href="{{ route('admin.accounting.assets.show', $expense->linkedAssetId()) }}"
                                               class="text-accent-600 dark:text-accent-400 hover:underline font-mono">
                                                Asset #{{ $expense->linkedAssetId() }}
                                            </a>
                                        @else
                                            <span class="font-mono">Asset #{{ $expense->linkedAssetId() }}</span>
                                        @endcan
                                    @else
                                        {{ $expense->reference }}
                                    @endif
                                </p>
                            </div>
                        @endif
                        @if ($expense->notes)
                            <div class="mt-3 p-3 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700 text-[13px] text-slate-600 dark:text-slate-300 whitespace-pre-wrap">{{ $expense->notes }}</div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title flex items-center justify-between gap-2">
                        <span>Attachments</span>
                        <span class="badge-custom badge-blue text-[10px]">{{ $expense->attachments->count() }}</span>
                    </div>
                    @if ($expense->attachments->isEmpty())
                        <p class="text-[12px] text-slate-400 mt-3 text-center py-6">No files attached.</p>
                    @else
                        <ul class="mt-3 space-y-2">
                            @foreach ($expense->attachments as $file)
                                @php
                                    $ext = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
                                    $extBadge = match ($ext) {
                                        'xlsx', 'xls', 'csv' => 'badge-green',
                                        'pdf' => 'badge-red',
                                        'doc', 'docx' => 'badge-blue',
                                        'jpg', 'jpeg', 'png', 'gif', 'webp' => 'badge-purple',
                                        default => 'badge-teal',
                                    };
                                @endphp
                                <li class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/50">
                                    <span class="badge-custom {{ $extBadge }} text-[9px] uppercase shrink-0 w-10 justify-center">{{ $ext ?: 'file' }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[12px] font-medium text-slate-800 dark:text-slate-100 truncate" title="{{ $file->original_name }}">{{ $file->original_name }}</p>
                                        @if ($file->size)
                                            <p class="text-[10px] text-slate-400">{{ number_format($file->size / 1024, 1) }} KB</p>
                                        @endif
                                    </div>
                                    <a href="{{ route('admin.accounting.expenses.attachments.download', [$expense, $file]) }}"
                                       class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold rounded-lg bg-accent-400 hover:bg-accent-600 text-white transition-colors"
                                       title="Download">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Download
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="section-card text-[12px] text-slate-500">
                    @if ($expense->creator)
                        <p>Recorded by <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $expense->creator->name }}</span></p>
                    @endif
                    <p class="mt-1">Created {{ $expense->created_at?->format('d M Y, H:i') }}</p>
                    <p class="mt-0.5">Updated {{ $expense->updated_at?->format('d M Y, H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <span>ID: <code class="font-mono">{{ $expense->id }}</code></span>
                </div>
                <div class="flex gap-2.5 flex-wrap justify-end">
                    <a href="{{ route('admin.accounting.expenses.index') }}"
                       class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 font-medium">
                        Back to list
                    </a>
                    @can('accounting.expenses.edit')
                        <a href="{{ route('admin.accounting.expenses.edit', $expense) }}"
                           class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Edit expense
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection

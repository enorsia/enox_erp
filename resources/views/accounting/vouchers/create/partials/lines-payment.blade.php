@php
    $postingAccounts = $postingAccounts ?? collect();
    $userLines = $userLines ?? collect();
    if ($userLines->isEmpty()) {
        $userLines = collect([(object) ['account_id' => null, 'description' => '', 'debit_amount' => '']]);
    }
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
    $totalDebit = $userLines->sum(fn ($l) => (float) ($l->debit_amount ?? 0));
@endphp

<div class="section-card">
    <div class="section-title">Payment lines (debit)</div>
    <p class="section-desc">Enter expenses or payables below. Saving writes lines to the draft and regenerates the bank credit.</p>

    <div class="space-y-3">
        @foreach ($userLines as $index => $line)
            <div class="voucher-line-card space-y-3">
                <span class="voucher-line-card__index">Line {{ $index + 1 }}</span>
                <div class="grid grid-cols-1 sm:grid-cols-[1fr_9rem] gap-3 items-start">
                    <div>
                        <label class="f-label text-[12px] mb-1.5">Account</label>
                        <select name="lines[{{ $index }}][account_id]" class="tom-select w-full" data-placeholder="Select account">
                            <option value=""></option>
                            @foreach ($postingAccounts as $account)
                                <option value="{{ $account->id }}" @selected((string) old("lines.{$index}.account_id", $line->account_id ?? '') === (string) $account->id)>
                                    {{ $account->tree_path ?? $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="f-label text-[12px] mb-1.5">Debit</label>
                        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][debit_amount]"
                            class="f-input text-right font-mono"
                            value="{{ old("lines.{$index}.debit_amount", (float) ($line->debit_amount ?? 0) > 0 ? $line->debit_amount : '') }}" />
                    </div>
                </div>
                @include('accounting.vouchers.create.partials.line-description-field', [
                    'inputName' => "lines[{$index}][description]",
                    'inputId' => 'line_desc_' . $index,
                    'editorId' => 'line_desc_editor_' . $index,
                    'value' => old("lines.{$index}.description", $line->description ?? ''),
                ])
            </div>
        @endforeach

        @if ($systemLine)
            <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/90 dark:bg-slate-800/40 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[12px] text-slate-600 dark:text-slate-400">
                    <span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>
                    {{ $systemLine->account?->account_name ?? 'Bank account' }} (credit)
                </span>
                <span class="font-mono text-[13px] font-semibold">{{ number_format((float) $systemLine->credit_amount, 2) }} CR</span>
            </div>
        @endif

        <div class="flex justify-end items-center gap-3 pt-1 border-t border-slate-100 dark:border-slate-700">
            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total debit</span>
            <span class="font-mono text-[15px] font-semibold text-slate-800 dark:text-slate-100">{{ number_format($totalDebit, 2) }}</span>
        </div>
    </div>
</div>
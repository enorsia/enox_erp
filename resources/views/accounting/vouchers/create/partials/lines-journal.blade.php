@php
    $postingAccounts = $postingAccounts ?? collect();
    $userLines = isset($voucher) ? $voucher->lines->where('is_system_generated', false)->values() : collect();
    if ($userLines->isEmpty()) {
        $userLines = collect([(object) ['account_id' => null, 'description' => '', 'debit_amount' => '0', 'credit_amount' => '0']]);
    }
    $totalDebit = $userLines->sum(fn ($l) => (float) ($l->debit_amount ?? 0));
    $totalCredit = $userLines->sum(fn ($l) => (float) ($l->credit_amount ?? 0));
@endphp

<div class="section-card">
    <div class="section-title">Journal lines</div>
    <p class="section-desc">All debits and credits — no cash or bank accounts.</p>

    <div class="space-y-3">
        @foreach ($userLines as $index => $line)
            <div class="voucher-line-card space-y-3">
                <span class="voucher-line-card__index">Line {{ $index + 1 }}</span>
                <div class="grid grid-cols-1 sm:grid-cols-[1fr_7rem_7rem] gap-3">
                    <div>
                        <label class="f-label text-[12px] mb-1.5">Account</label>
                        <select name="lines[{{ $index }}][account_id]" class="tom-select w-full">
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
                        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][debit_amount]" class="f-input text-right font-mono"
                            value="{{ old("lines.{$index}.debit_amount", (float) ($line->debit_amount ?? 0) > 0 ? $line->debit_amount : '') }}" />
                    </div>
                    <div>
                        <label class="f-label text-[12px] mb-1.5">Credit</label>
                        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][credit_amount]" class="f-input text-right font-mono"
                            value="{{ old("lines.{$index}.credit_amount", (float) ($line->credit_amount ?? 0) > 0 ? $line->credit_amount : '') }}" />
                    </div>
                </div>
                @include('accounting.vouchers.create.partials.line-description-field', [
                    'inputName' => "lines[{$index}][description]",
                    'inputId' => 'journal_line_desc_' . $index,
                    'editorId' => 'journal_line_desc_editor_' . $index,
                    'value' => old("lines.{$index}.description", $line->description ?? ''),
                ])
            </div>
        @endforeach

        <div class="flex flex-wrap justify-end gap-6 pt-2 border-t border-slate-100 dark:border-slate-700 text-[13px]">
            <span><span class="text-slate-500">Debit</span> <span class="font-mono font-semibold">{{ number_format($totalDebit, 2) }}</span></span>
            <span><span class="text-slate-500">Credit</span> <span class="font-mono font-semibold">{{ number_format($totalCredit, 2) }}</span></span>
        </div>
    </div>

    <button type="button" class="mt-3 text-[12px] font-semibold text-accent-600">+ Add line (UI next)</button>
</div>
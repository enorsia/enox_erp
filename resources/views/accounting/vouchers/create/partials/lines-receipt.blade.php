@php
    $postingAccounts = $postingAccounts ?? collect();
    $userLines = isset($voucher) ? $voucher->lines->where('is_system_generated', false)->values() : collect();
    if ($userLines->isEmpty()) {
        $userLines = collect([
            (object) ['account_id' => null, 'description' => '', 'debit_amount' => '0', 'credit_amount' => '0'],
            (object) ['account_id' => null, 'description' => '', 'debit_amount' => '0', 'credit_amount' => '0'],
        ]);
    }
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
@endphp

<div class="section-card">
    <div class="section-title">Receipt lines</div>
    <p class="section-desc">Credits and fee debits; bank line is regenerated when you save.</p>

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
                    'inputId' => 'recv_line_desc_' . $index,
                    'editorId' => 'recv_line_desc_editor_' . $index,
                    'value' => old("lines.{$index}.description", $line->description ?? ''),
                ])
            </div>
        @endforeach

        @if ($systemLine)
            <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/90 dark:bg-slate-800/40 px-4 py-3 flex justify-between gap-2">
                <span class="text-[12px] text-slate-600"><span class="uppercase text-[10px] font-bold mr-2">Auto</span>{{ $systemLine->account?->account_name }} (debit)</span>
                <span class="font-mono font-semibold">{{ number_format((float) $systemLine->debit_amount, 2) }}</span>
            </div>
        @endif
    </div>
</div>
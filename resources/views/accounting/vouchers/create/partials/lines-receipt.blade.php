@php
    $postingAccounts = $postingAccounts ?? collect();
    $userLines = isset($voucher) ? $voucher->lines->where('is_system_generated', false)->values() : collect();
    $line = $userLines->first() ?? (object) ['account_id' => null, 'description' => '', 'credit_amount' => ''];
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
    $amount = old('lines.0.amount');
    if ($amount === null && (float) ($line->credit_amount ?? 0) > 0) {
        $amount = $line->credit_amount;
    }
@endphp

<div class="section-card">
    <div class="section-title">Receipt line</div>
    <p class="section-desc">
        Choose the account you are receiving from (for example PKCL repaying a receivable). Enter the
        <span class="font-medium text-slate-700 dark:text-slate-200">amount received</span>. The bank account in the header is debited automatically when you save.
    </p>

    <div class="voucher-line-card space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_9rem] gap-3 items-start">
            <div>
                <label class="f-label text-[12px] mb-1.5">Account</label>
                <select name="lines[0][account_id]" class="tom-select w-full" data-placeholder="Select account">
                    <option value=""></option>
                    @foreach ($postingAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) old('lines.0.account_id', $line->account_id ?? '') === (string) $account->id)>
                            {{ $account->tree_path ?? $account->account_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="f-label text-[12px] mb-1.5">Amount received</label>
                <input type="number" step="0.01" min="0" name="lines[0][amount]"
                    class="f-input text-right font-mono"
                    value="{{ $amount }}" />
            </div>
        </div>
        @include('accounting.vouchers.create.partials.line-description-field', [
            'inputName' => 'lines[0][description]',
            'inputId' => 'recv_line_desc_0',
            'editorId' => 'recv_line_desc_editor_0',
            'value' => old('lines.0.description', $line->description ?? ''),
        ])
    </div>

    @if ($systemLine)
        <div class="mt-3 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/90 dark:bg-slate-800/40 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[12px] text-slate-600 dark:text-slate-400">
                <span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>
                {{ $systemLine->account?->account_name ?? 'Bank account' }} (debit)
            </span>
            <span class="font-mono text-[13px] font-semibold">{{ number_format((float) $systemLine->debit_amount, 2) }} DR</span>
        </div>
    @else
        <p class="mt-3 text-[12px] text-slate-500 dark:text-slate-400 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 px-4 py-3">
            <span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>
            Bank debit line is created when you save.
        </p>
    @endif
</div>
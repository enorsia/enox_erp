@php
    $postingAccounts = $postingAccounts ?? collect();
    $userLines = $userLines ?? (isset($voucher)
        ? $voucher->lines->where('is_system_generated', false)->values()
        : collect());
    $sectionTitle = $sectionTitle ?? 'Lines';
    $sectionDesc = $sectionDesc ?? '';
    $amountLabel = $amountLabel ?? 'Amount';
    $systemLine = $systemLine ?? (isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null);

    $rows = old('lines');
    if (! is_array($rows) || $rows === []) {
        $rows = [];
        foreach ($userLines as $line) {
            $amt = (float) ($line->debit_amount ?? 0) > 0 ? $line->debit_amount : ((float) ($line->credit_amount ?? 0) > 0 ? $line->credit_amount : '');
            $rows[] = [
                'account_id' => $line->account_id ?? '',
                'amount' => $amt,
                'description' => $line->description ?? '',
            ];
        }
    }
    if ($rows === []) {
        $rows = [['account_id' => '', 'amount' => '', 'description' => '']];
    }

    $accountOptions = '';
    foreach ($postingAccounts as $account) {
        $accountOptions .= '<option value="'.e($account->id).'">'.e($account->tree_path ?? $account->account_name).'</option>';
    }
@endphp

<div class="section-card" data-voucher-lines>
    <div class="section-title">{{ $sectionTitle }}</div>
    @if ($sectionDesc !== '')
        <p class="section-desc">{!! $sectionDesc !!}</p>
    @endif

    <div class="space-y-3" data-voucher-lines-list>
        @foreach ($rows as $index => $row)
            <div class="voucher-line-card space-y-3 relative" data-voucher-line-row>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] font-semibold text-slate-500">Line <span data-line-index>{{ $index + 1 }}</span></span>
                    <button type="button" data-voucher-line-remove
                        class="text-[12px] font-medium text-red-600 hover:text-red-700 dark:text-red-400 {{ count($rows) <= 1 ? 'hidden' : '' }}">
                        Remove
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_9rem] gap-3 items-start">
                    <div class="min-w-0">
                        <label class="f-label text-[12px] mb-1.5">Account</label>
                        <select name="lines[{{ $index }}][account_id]" class="tom-select w-full max-w-full" data-placeholder="Select account">
                            <option value=""></option>
                            @foreach ($postingAccounts as $account)
                                <option value="{{ $account->id }}" @selected((string) ($row['account_id'] ?? '') === (string) $account->id)>
                                    {{ $account->tree_path ?? $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:w-36 shrink-0">
                        <label class="f-label text-[12px] mb-1.5">{{ $amountLabel }}</label>
                        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][amount]"
                            class="f-input text-right font-mono w-full" value="{{ $row['amount'] ?? '' }}" />
                    </div>
                </div>
                <div>
                    <label class="f-label text-[12px] mb-1.5">Description</label>
                    <textarea name="lines[{{ $index }}][description]" rows="2" maxlength="2000"
                        class="f-input text-[13px] w-full" placeholder="Optional">{{ $row['description'] ?? '' }}</textarea>
                </div>
            </div>
        @endforeach
    </div>

    <button type="button" data-voucher-line-add
        class="mt-3 text-[13px] font-semibold text-accent-600 hover:text-accent-700 dark:text-accent-300">
        + Add line
    </button>

    <template data-voucher-line-template>
        <div class="voucher-line-card space-y-3 relative" data-voucher-line-row>
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12px] font-semibold text-slate-500">Line <span data-line-index>1</span></span>
                <button type="button" data-voucher-line-remove class="text-[12px] font-medium text-red-600 hover:text-red-700 dark:text-red-400">Remove</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_9rem] gap-3 items-start">
                <div class="min-w-0">
                    <label class="f-label text-[12px] mb-1.5">Account</label>
                    <select name="lines[0][account_id]" class="tom-select w-full max-w-full" data-placeholder="Select account">
                        <option value=""></option>
                        {!! $accountOptions !!}
                    </select>
                </div>
                <div class="sm:w-36 shrink-0">
                    <label class="f-label text-[12px] mb-1.5">{{ $amountLabel }}</label>
                    <input type="number" step="0.01" min="0" name="lines[0][amount]" class="f-input text-right font-mono w-full" value="" />
                </div>
            </div>
            <div>
                <label class="f-label text-[12px] mb-1.5">Description</label>
                <textarea name="lines[0][description]" rows="2" maxlength="2000" class="f-input text-[13px] w-full" placeholder="Optional"></textarea>
            </div>
        </div>
    </template>

    @if (! empty($systemLineSlot))
        {!! $systemLineSlot !!}
    @endif
</div>
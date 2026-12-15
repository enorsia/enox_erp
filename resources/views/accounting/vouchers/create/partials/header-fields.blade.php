@php
    $showPayFrom = $showPayFrom ?? false;
    $payFromLabel = $payFromLabel ?? 'Cash / bank account';
    $showContra = $showContra ?? false;
    $bankAccounts = $bankAccounts ?? collect();
    $voucherDate = old('voucher_date', isset($voucher) && $voucher->voucher_date ? $voucher->voucher_date->format('Y-m-d') : now()->format('Y-m-d'));
    $effectiveCurrency = $currencyLocked ? $lockedCurrency : old('currency_code', isset($voucher) ? $voucher->currency_code : $defaultCurrency);
    $bdtPerGbp = old('bdt_per_gbp');
    if ($bdtPerGbp === null && isset($voucher) && $voucher->currency_code === 'BDT' && (float) $voucher->exchange_rate_to_gbp > 0) {
        $bdtPerGbp = round(1 / (float) $voucher->exchange_rate_to_gbp, 2);
    }
    $selectedBank = old('cash_bank_account_id', isset($voucher) ? $voucher->cash_bank_account_id : null);
    $selectedToBank = old('to_cash_bank_account_id', isset($voucher) ? $voucher->to_cash_bank_account_id : null);
    $contraAmount = old('contra_amount');
    if ($contraAmount === null && $showContra && isset($voucher)) {
        $contraAmount = $voucher->lines->where('is_system_generated', true)->max('debit_amount');
    }
@endphp

<div class="section-card" x-data="{ currency: @js($effectiveCurrency) }">
    <div class="section-title">
        <svg class="w-4 h-4 text-accent-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        Voucher header
    </div>
    <p class="section-desc">Date and currency drive fiscal period and exchange rate. Reference is optional (invoice, bank ref).</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="f-label" for="voucher_date">Voucher date <span class="f-required">*</span></label>
            <input type="date" name="voucher_date" id="voucher_date" required value="{{ $voucherDate }}" class="f-input" />
            <p class="f-hint">Financial year and period are set from this date when saved.</p>
        </div>

        <div>
            <label class="f-label" for="currency_code">Currency</label>
            @if ($currencyLocked)
                <input type="hidden" name="currency_code" value="{{ $lockedCurrency }}" />
                <div class="f-input bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-between">
                    <span>British pound sterling</span>
                    <span class="font-mono text-[12px] font-semibold">{{ $lockedCurrency }}</span>
                </div>
                <p class="f-hint">Cash, bank and contra vouchers are always {{ $lockedCurrency }}.</p>
            @else
                <select name="currency_code" id="currency_code" class="f-input" x-model="currency" required>
                    <option value="GBP" @selected($effectiveCurrency === 'GBP')>British pound sterling (GBP)</option>
                    <option value="BDT" @selected($effectiveCurrency === 'BDT')>Bangladeshi taka (BDT)</option>
                </select>
                <p class="f-hint">Defaults from office ({{ $office->default_currency_code }}); you can change per voucher.</p>
            @endif
        </div>

        <div class="sm:col-span-2" x-show="currency === 'BDT' && {{ $currencyLocked ? 'false' : 'true' }}" x-cloak>
            <label class="f-label" for="bdt_per_gbp">BDT per £1</label>
            <input type="number" step="0.01" min="0" name="bdt_per_gbp" id="bdt_per_gbp"
                class="f-input max-w-xs" placeholder="e.g. 166.66" value="{{ $bdtPerGbp }}" />
            <p class="f-hint">Stored on the voucher as <span class="font-mono">exchange_rate_to_gbp</span> when saved.</p>
        </div>

        <div>
            <label class="f-label" for="reference_number">Reference</label>
            <input type="text" name="reference_number" id="reference_number" maxlength="100"
                class="f-input" placeholder="INV-2026-1045"
                value="{{ old('reference_number', isset($voucher) ? $voucher->reference_number : '') }}" />
        </div>

        @if ($showPayFrom)
            <div class="{{ $showContra ? '' : 'sm:col-span-2' }}">
                <label class="f-label" for="cash_bank_account_id">{{ $payFromLabel }} <span class="f-required">*</span></label>
                <select name="cash_bank_account_id" id="cash_bank_account_id" class="tom-select w-full" data-placeholder="Select account" required>
                    <option value=""></option>
                    @foreach ($bankAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) $selectedBank === (string) $account->id)>
                            {{ $account->tree_path ?? $account->account_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($showContra)
            <div>
                <label class="f-label" for="to_cash_bank_account_id">To account <span class="f-required">*</span></label>
                <select name="to_cash_bank_account_id" id="to_cash_bank_account_id" class="tom-select w-full" data-placeholder="Destination" required>
                    <option value=""></option>
                    @foreach ($bankAccounts as $account)
                        <option value="{{ $account->id }}" @selected((string) $selectedToBank === (string) $account->id)>
                            {{ $account->tree_path ?? $account->account_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="f-label" for="contra_amount">Amount ({{ $lockedCurrency }}) <span class="f-required">*</span></label>
                <input type="number" step="0.01" min="0" name="contra_amount" id="contra_amount"
                    class="f-input text-right font-mono" placeholder="0.00" value="{{ $contraAmount }}" />
            </div>
        @endif
    </div>
</div>
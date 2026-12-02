@php
    $expense = $expense ?? null;
    $formOfficeReloadUrl = $formOfficeReloadUrl ?? route('admin.accounting.expenses.create');
    $loadedOfficeId = $loadedOfficeId ?? ($officeFilter !== null ? (string) $officeFilter : '');
    $selectedCategory = (int) old('category_id', $expense?->category_id ?? 0);
    $selectedSettlement = old('settlement', $expense?->settlement ?? 'cash_out');
    $typeBadges = [
        'opex' => 'badge-blue',
        'capex' => 'badge-purple',
        'deposit' => 'badge-orange',
        'tax' => 'badge-red',
        'transfer' => 'badge-teal',
        'advance' => 'badge-blue',
    ];
@endphp

<div class="section-card">
    <div class="section-title">Expense details</div>
    <p class="section-desc">Amounts in GBP and BDT are calculated from conversion rates for the expense month.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2">
            <label for="acc_office_id" class="f-label">Office <span class="f-required">*</span></label>
            <select id="acc_office_id" class="tom-select f-input w-full" required
                    data-placeholder="Select office"
                    data-office-reload-url="{{ $formOfficeReloadUrl }}"
                    data-loaded-office-id="{{ $loadedOfficeId }}">
                <option value="">Select office</option>
                @foreach ($offices as $office)
                    <option value="{{ $office->id }}" @selected($officeFilter !== null && (int) $officeFilter === (int) $office->id)>{{ $office->name }} ({{ $office->code }})</option>
                @endforeach
            </select>
            <p class="f-hint">Bangladesh or United Kingdom only. Pick an office to load line items and payment methods.</p>
        </div>

        <div class="sm:col-span-2">
            <label for="category_id" class="f-label">Line item (category) <span class="f-required">*</span></label>
            <select name="category_id" id="category_id" class="tom-select f-input @error('category_id') border-red-400 @enderror" data-placeholder="Select line item" required
                    @disabled($officeFilter === null)
                    @change="typeof window.applyExpenseCategoryMeta === 'function' && window.applyExpenseCategoryMeta()">
                <option value="">{{ $officeFilter === null ? 'Select office first' : 'Select line item' }}</option>
                @foreach ($leafCategories as $item)
                    <option value="{{ $item['id'] }}"
                            data-settlement="{{ $item['default_settlement'] }}"
                            data-office-id="{{ $item['acc_office_id'] }}"
                            data-type="{{ $item['type'] }}"
                            @selected($selectedCategory === $item['id'])>{{ $item['label'] }}</option>
                @endforeach
            </select>
            @error('category_id')
                <p class="f-error">{{ $message }}</p>
            @enderror
            @if ($officeFilter !== null && count($leafCategories) === 0)
                <p class="f-hint text-amber-600 dark:text-amber-400">No active line items for this office.</p>
            @endif
            <div class="mt-2 flex items-center gap-2" x-show="categoryType" x-cloak>
                <span class="text-[11px] uppercase tracking-wider text-slate-400">Transaction type</span>
                <span class="badge-custom text-[10px]"
                      :class="{
                        'badge-blue': categoryType === 'opex' || categoryType === 'advance',
                        'badge-purple': categoryType === 'capex',
                        'badge-orange': categoryType === 'deposit',
                        'badge-red': categoryType === 'tax',
                        'badge-teal': categoryType === 'transfer',
                      }"
                      x-text="expenseTypes[categoryType] || categoryType"></span>
            </div>
        </div>

        <div>
            <label for="expense_date" class="f-label">Expense date <span class="f-required">*</span></label>
            <div class="acc-flatpickr-field">
                <input type="text" name="expense_date" id="expense_date" required autocomplete="off"
                       value="{{ old('expense_date', $expense?->expense_date?->toDateString() ?? now()->toDateString()) }}"
                       data-placeholder="Select expense date"
                       aria-label="Expense date"
                       class="acc-flatpickr-date f-input @error('expense_date') border-red-400 @enderror"/>
            </div>
            @error('expense_date')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="categoryType === 'tax'" x-cloak>
            <label for="tax_period" class="f-label">Tax period <span class="f-required">*</span></label>
            <div class="acc-flatpickr-field">
                <input type="text" name="tax_period" id="tax_period" autocomplete="off"
                       value="{{ old('tax_period', $expense?->tax_period?->format('Y-m')) }}"
                       data-placeholder="Select tax period"
                       aria-label="Tax period"
                       class="acc-flatpickr-month f-input @error('tax_period') border-red-400 @enderror"/>
            </div>
            @error('tax_period')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="currency" class="f-label">Currency <span class="f-required">*</span></label>
            <select name="currency" id="currency" class="tom-select f-input @error('currency') border-red-400 @enderror" data-placeholder="Select currency" required>
                @foreach ($currencies as $code => $label)
                    <option value="{{ $code }}" @selected(old('currency', $expense?->currency ?? 'GBP') === $code)>{{ $label }}</option>
                @endforeach
            </select>
            @error('currency')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="original_amount" class="f-label">Original amount <span class="f-required">*</span></label>
            <input type="number" name="original_amount" id="original_amount" step="0.01" required
                   value="{{ old('original_amount', $expense?->original_amount) }}"
                   x-on:input="originalAmount = $event.target.value; $nextTick(() => syncRecoveryLinkSelect())"
                   class="f-input font-mono @error('original_amount') border-red-400 @enderror"/>
            <p class="f-hint" x-show="['deposit', 'advance', 'opex'].includes(categoryType)">Use a negative amount for refund or credit; link the original expense below.</p>
            <p class="f-hint" x-show="!['deposit', 'advance', 'opex'].includes(categoryType)">Negative values allowed for refunds or credits where applicable.</p>
            @error('original_amount')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="categoryType === 'transfer'" x-cloak class="sm:col-span-2 grid sm:grid-cols-2 gap-4">
            <div>
                <label for="transfer_from_office_id" class="f-label">Transfer from <span class="f-required">*</span></label>
                <select name="transfer_from_office_id" id="transfer_from_office_id"
                        :disabled="!isTransfer()"
                        class="tom-select f-input @error('transfer_from_office_id') border-red-400 @enderror"
                        data-placeholder="Select office">
                    <option value="">Select office</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}" @selected((int) old('transfer_from_office_id', $expense?->transfer_from_office_id) === (int) $office->id)>{{ $office->name }}</option>
                    @endforeach
                </select>
                @error('transfer_from_office_id')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="transfer_to_office_id" class="f-label">Transfer to <span class="f-required">*</span></label>
                <select name="transfer_to_office_id" id="transfer_to_office_id"
                        :disabled="!isTransfer()"
                        class="tom-select f-input @error('transfer_to_office_id') border-red-400 @enderror"
                        data-placeholder="Select office">
                    <option value="">Select office</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}" @selected((int) old('transfer_to_office_id', $expense?->transfer_to_office_id) === (int) $office->id)>{{ $office->name }}</option>
                    @endforeach
                </select>
                @error('transfer_to_office_id')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
            <p class="sm:col-span-2 text-[11px] text-slate-400">Internal transfers do not use payment method — specify from and to office.</p>
        </div>

        <div x-show="!isTransfer()" x-cloak>
            <label for="settlement" class="f-label">Settlement <span class="f-required">*</span></label>
            <select name="settlement" id="settlement" class="tom-select f-input @error('settlement') border-red-400 @enderror" data-placeholder="Select settlement" required
                    :disabled="isTransfer()"
                    @change="syncSettlementFromControl()">
                @foreach ($settlements as $value => $label)
                    <option value="{{ $value }}" @selected($selectedSettlement === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="f-hint" x-show="settlementLockedToNetted()">This line item is netted from payout only — marketplace fields below are required.</p>
            <p class="f-hint" x-show="categoryType && !allowsNetted() && !settlementLockedToNetted()">Netted from payout applies only to operating expenses.</p>
            <p class="f-hint" x-show="allowsNetted() && categoryDefaultSettlement === 'cash_out' && categoryType === 'opex'">You can choose cash out or netted from payout. Most bank-paid bills use cash out.</p>
            @error('settlement')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>
        <div x-show="isTransfer()" x-cloak>
            <label class="f-label">Settlement</label>
            <p class="f-input bg-slate-50 dark:bg-slate-800 text-slate-600">Cash out (fixed for transfers)</p>
            <input type="hidden" name="settlement" value="cash_out" :disabled="!isTransfer()">
        </div>

        <div x-show="isNettedOpex()" x-cloak class="sm:col-span-2 grid sm:grid-cols-2 gap-4 rounded-xl border border-accent-200/60 dark:border-accent-800/40 bg-accent-50/40 dark:bg-accent-900/10 p-4">
            <p class="sm:col-span-2 text-[12px] font-medium text-accent-700 dark:text-accent-300">Netted from marketplace payout</p>
            <div>
                <label for="payout_channel" class="f-label">Marketplace / processor <span class="f-required">*</span></label>
                <select name="payout_channel" id="payout_channel"
                        class="tom-select f-input @error('payout_channel') border-red-400 @enderror"
                        data-placeholder="Select marketplace">
                    <option value="">— Select —</option>
                    @foreach (($payoutChannels ?? []) as $code => $label)
                        <option value="{{ $code }}" @selected(old('payout_channel', $expense?->payout_channel) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payout_channel')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="payout_period" class="f-label">Settlement period <span class="f-required">*</span></label>
                <div class="acc-flatpickr-field">
                    <input type="text" name="payout_period" id="payout_period" autocomplete="off"
                           value="{{ old('payout_period', $expense?->payout_period?->format('Y-m')) }}"
                           data-placeholder="Select settlement month"
                           aria-label="Settlement period"
                           class="acc-flatpickr-month f-input @error('payout_period') border-red-400 @enderror"/>
                </div>
                @error('payout_period')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="payout_reference" class="f-label">Settlement / statement ref <span class="f-required">*</span></label>
                <input type="text" name="payout_reference" id="payout_reference" maxlength="255"
                       :disabled="!isNettedOpex()"
                       value="{{ old('payout_reference', $expense?->payout_reference) }}"
                       placeholder="Statement ID, payout ref, settlement batch"
                       class="f-input @error('payout_reference') border-red-400 @enderror"/>
                @error('payout_reference')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div x-show="!isTransfer()" x-cloak>
            <label for="payment_method" class="f-label">
                Payment method
                <span class="f-required" x-show="paymentRequired()">*</span>
            </label>
            <select name="payment_method" id="payment_method"
                    class="tom-select f-input @error('payment_method') border-red-400 @enderror"
                    data-placeholder="Select method"
                    :disabled="!officeId || isTransfer() || isNettedOpex()"
                    :required="paymentRequired()">
                <option value="">— Select method —</option>
                <template x-for="[code, label] in Object.entries(methodsForOffice())" :key="code">
                    <option :value="code" x-text="label" :selected="code === savedPaymentMethod"></option>
                </template>
            </select>
            <p class="f-hint" x-show="isNettedOpex()">Not used when netted from payout — use marketplace fields above.</p>
            <p class="f-hint" x-show="!officeId && !isNettedOpex()">Select an office first to see payment methods.</p>
            @error('payment_method')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="categoryType === 'capex'" x-cloak>
            <label for="po_number" class="f-label">PO number</label>
            <input type="text" name="po_number" id="po_number" maxlength="100"
                   :disabled="categoryType !== 'capex'"
                   value="{{ old('po_number', $expense?->po_number) }}"
                   class="f-input @error('po_number') border-red-400 @enderror"/>
            @error('po_number')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="categoryType === 'capex'" x-cloak>
            <label for="asset_reference" class="f-label">Asset reference</label>
            <input type="text" name="asset_reference" id="asset_reference" maxlength="100"
                   :disabled="categoryType !== 'capex'"
                   value="{{ old('asset_reference', $expense?->asset_reference) }}"
                   placeholder="Asset tag or register ID"
                   class="f-input @error('asset_reference') border-red-400 @enderror"/>
            @error('asset_reference')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="['deposit', 'advance'].includes(categoryType)" x-cloak class="sm:col-span-2">
            <label for="counterparty" class="f-label">Counterparty</label>
            <input type="text" name="counterparty" id="counterparty" maxlength="255"
                   :disabled="!['deposit', 'advance'].includes(categoryType)"
                   value="{{ old('counterparty', $expense?->counterparty) }}"
                   placeholder="Landlord, supplier, or other party"
                   class="f-input @error('counterparty') border-red-400 @enderror"/>
            @error('counterparty')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="isRecovery()" x-cloak class="sm:col-span-2">
            <label for="related_expense_id" class="f-label">Link to original expense <span class="f-required">*</span></label>
            <select name="related_expense_id" id="related_expense_id"
                    class="tom-select f-input @error('related_expense_id') border-red-400 @enderror"
                    data-placeholder="Select original payment"
                    :required="isRecovery()">
                <option value="">— Select original payment —</option>
                @php $linkedId = (int) old('related_expense_id', $expense?->related_expense_id ?? 0); @endphp
                @foreach ($recoveryCandidates as $candidate)
                    <option value="{{ $candidate['id'] }}" @selected($linkedId === (int) $candidate['id'])>{{ $candidate['label'] }}</option>
                @endforeach
            </select>
            @error('related_expense_id')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="reference" class="f-label">
                Reference
                <span class="f-required" x-show="referenceRequired()">*</span>
            </label>
            <input type="text" name="reference" id="reference"
                   value="{{ old('reference', $expense?->reference) }}"
                   placeholder="Invoice / voucher / PO number"
                   :required="referenceRequired()"
                   class="f-input @error('reference') border-red-400 @enderror"/>
            @error('reference')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="notes" class="f-label">Notes</label>
            <textarea name="notes" id="notes" rows="3" class="f-input @error('notes') border-red-400 @enderror">{{ old('notes', $expense?->notes) }}</textarea>
            @error('notes')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
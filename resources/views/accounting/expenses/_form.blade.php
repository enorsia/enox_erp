@php
    $expense = $expense ?? null;
    $selectedCategory = (int) old('category_id', $expense?->category_id ?? 0);
    $selectedSettlement = old('settlement', $expense?->settlement ?? 'cash_out');
@endphp

<div class="section-card">
    <div class="section-title">Expense details</div>
    <p class="section-desc">Amounts in GBP and BDT are calculated from conversion rates for the expense month.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2">
            <label for="acc_office_id" class="f-label">Office <span class="f-required">*</span></label>
            <select id="acc_office_id" class="tom-select f-input" x-model="officeId" required @change="changeOffice()">
                <option value="">Select office</option>
                @foreach ($offices as $office)
                    <option value="{{ $office->id }}" @selected($officeFilter !== null && (int) $officeFilter === (int) $office->id)>{{ $office->name }} ({{ $office->code }})</option>
                @endforeach
            </select>
            <p class="f-hint">Bangladesh or United Kingdom only. Pick an office to load line items and payment methods.</p>
        </div>

        <div class="sm:col-span-2">
            <label for="category_id" class="f-label">Line item (category) <span class="f-required">*</span></label>
            <select name="category_id" id="category_id" class="tom-select f-input @error('category_id') border-red-400 @enderror" required
                    @disabled($officeFilter === null)
                    @change="applyCategoryMeta($event.target)">
                <option value="">Select line item</option>
                @foreach ($leafCategories as $item)
                    <option value="{{ $item['id'] }}"
                            data-settlement="{{ $item['default_settlement'] }}"
                            data-office-id="{{ $item['acc_office_id'] }}"
                            @selected($selectedCategory === $item['id'])>{{ $item['label'] }}</option>
                @endforeach
            </select>
            @error('category_id')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="expense_date" class="f-label">Expense date <span class="f-required">*</span></label>
            <input type="date" name="expense_date" id="expense_date" required
                   value="{{ old('expense_date', $expense?->expense_date?->toDateString() ?? now()->toDateString()) }}"
                   class="f-input @error('expense_date') border-red-400 @enderror"/>
            @error('expense_date')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="currency" class="f-label">Currency <span class="f-required">*</span></label>
            <select name="currency" id="currency" class="tom-select f-input @error('currency') border-red-400 @enderror" required>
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
                   class="f-input font-mono @error('original_amount') border-red-400 @enderror"/>
            <p class="f-hint">Negative values allowed for refunds or credits.</p>
            @error('original_amount')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="settlement" class="f-label">Settlement <span class="f-required">*</span></label>
            <select name="settlement" id="settlement" class="f-input @error('settlement') border-red-400 @enderror" required>
                @foreach ($settlements as $value => $label)
                    <option value="{{ $value }}" @selected($selectedSettlement === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('settlement')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="payment_method" class="f-label">Payment method</label>
            <select name="payment_method" id="payment_method"
                    class="f-input @error('payment_method') border-red-400 @enderror"
                    :disabled="!officeId">
                <option value="">— Select method —</option>
                <template x-for="[code, label] in Object.entries(methodsForOffice())" :key="code">
                    <option :value="code" x-text="label" :selected="code === savedPaymentMethod"></option>
                </template>
            </select>
            <p class="f-hint" x-show="!officeId">Select an office first to see payment methods.</p>
            @error('payment_method')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="reference" class="f-label">Reference</label>
            <input type="text" name="reference" id="reference"
                   value="{{ old('reference', $expense?->reference) }}"
                   placeholder="Invoice / voucher / PO number"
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
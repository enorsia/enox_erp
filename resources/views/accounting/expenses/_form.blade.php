<div class="section-card">
    <div class="section-title">Expense Details</div>
    <p class="section-desc">Select a posting account.</p>

    <div class="grid grid-cols-1 gap-4">
        <div>
            <label class="f-label">Posting Account <span class="f-required">*</span></label>
            <select name="account_id" class="tom-select @error('account_id') border-red-400 @enderror"
                data-placeholder="Select posting account" data-max-options="500" required>
                <option value="">Select posting account</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}"
                        @selected((string) old('account_id', $expense->account_id ?? '') === (string) $account->id)>
                        {{ $account->path ?? $account->name }}
                    </option>
                @endforeach
            </select>
            @error('account_id') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label">Date <span class="f-required">*</span></label>
            <input type="date" name="expense_date" class="f-input @error('expense_date') border-red-400 @enderror"
                value="{{ old('expense_date', isset($expense) ? $expense->expense_date?->format('Y-m-d') : date('Y-m-d')) }}" required />
            @error('expense_date') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label">Amount <span class="f-required">*</span></label>
            <input type="number" name="amount" step="0.01" min="0.01" class="f-input @error('amount') border-red-400 @enderror"
                value="{{ old('amount', $expense->amount ?? '') }}" required />
            @error('amount') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label">Note</label>
            <input type="text" name="note" class="f-input @error('note') border-red-400 @enderror"
                value="{{ old('note', $expense->note ?? '') }}" />
            @error('note') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

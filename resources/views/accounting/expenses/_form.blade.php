<div class="expense-sheet">
    <div class="expense-sheet-cols expense-sheet-cols-edit">
        <span>Date <span class="f-required">*</span></span>
        <span>Posting Account <span class="f-required">*</span></span>
        <span class="expense-sheet-amount-head">Amount <span class="f-required">*</span></span>
        <span>Note</span>
        <span>Published</span>
    </div>

    <div class="expense-sheet-row expense-sheet-row-edit">
        <div>
            <label class="f-label expense-sheet-mobile-label">Date <span class="f-required">*</span></label>
            <input type="date" name="expense_date" class="f-input @error('expense_date') border-red-400 @enderror"
                value="{{ old('expense_date', isset($expense) ? $expense->expense_date?->format('Y-m-d') : date('Y-m-d')) }}" required />
            @error('expense_date') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label expense-sheet-mobile-label">Posting Account <span class="f-required">*</span></label>
            <select name="account_id" class="tom-select @error('account_id') border-red-400 @enderror"
                data-placeholder="Select posting account" data-clear-on-focus="true" data-dropdown-parent="body" required>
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
            <label class="f-label expense-sheet-mobile-label">Amount <span class="f-required">*</span></label>
            <input type="number" name="amount" step="0.01" min="0.01" placeholder="£0.00"
                class="f-input expense-sheet-amount @error('amount') border-red-400 @enderror"
                value="{{ old('amount', $expense->amount ?? '') }}" required />
            @error('amount') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label expense-sheet-mobile-label">Note</label>
            <input type="text" name="note" class="f-input @error('note') border-red-400 @enderror"
                value="{{ old('note', $expense->note ?? '') }}" placeholder="Optional" />
            @error('note') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div class="expense-sheet-published">
            <label class="f-label expense-sheet-mobile-label">Published</label>
            <input type="hidden" name="is_published" value="0" />
            <label class="expense-sheet-check">
                <input type="checkbox" name="is_published" value="1" class="w-4 h-4 rounded text-accent-400"
                    @checked(old('is_published', $expense->is_published ?? true)) />
                <span>Published</span>
            </label>
            @error('is_published') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

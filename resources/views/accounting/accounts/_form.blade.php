@php
    $account = $account ?? null;
    $structureLocked = $structureLocked ?? false;
    $systemAccount = $systemAccount ?? false;
    $isPostableDefault = old('is_postable', $account ? ($account->is_group ? '0' : '1') : '1');
    $accountTypeDefault = old('account_type', $account->account_type ?? 'asset');
    $isPostable = $isPostableDefault === '1' || $isPostableDefault === true || $isPostableDefault === 1;
@endphp

<div x-data="{
    isPostable: {{ $isPostable ? 'true' : 'false' }},
    accountType: @js($accountTypeDefault),
}" class="space-y-4">

    @if ($systemAccount)
        <div class="rounded-lg border border-amber-200 dark:border-amber-800/50 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-[13px] text-amber-800 dark:text-amber-200">
            This is a system account. Only name, description and active status can be changed.
        </div>
    @elseif ($structureLocked)
        <div class="rounded-lg border border-blue-200 dark:border-blue-800/50 bg-blue-50 dark:bg-blue-900/20 px-4 py-3 text-[13px] text-blue-800 dark:text-blue-200">
            This account has posted journal lines. Account type, parent, group/posting, normal balance and cash/bank settings are locked.
        </div>
    @endif

    @if (! $account && ! $systemAccount)
        <p class="text-[13px] text-slate-500 dark:text-slate-400 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 px-4 py-3">
            Account code is assigned automatically when you save (format <span class="font-mono">XXX-XXX-XXX-XXX</span> per chart rules).
            The first account for each type must have no parent (type root); all others must sit under a group parent.
        </p>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="{{ $systemAccount ? 'md:col-span-2' : '' }}">
            <label class="f-label" for="account_name">Account name <span class="f-required">*</span></label>
            <input type="text" name="account_name" id="account_name" maxlength="150" required
                class="f-input @error('account_name') border-red-400 @enderror"
                value="{{ old('account_name', $account->account_name ?? '') }}" />
            @error('account_name')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        @unless ($systemAccount)
            <div>
                <label class="f-label" for="account_type">Account type <span class="f-required">*</span></label>
                <select name="account_type" id="account_type" required x-model="accountType"
                    @disabled($structureLocked)
                    class="tom-select f-input w-full @error('account_type') border-red-400 @enderror"
                    data-placeholder="Select type">
                    @foreach (\App\Models\Accounting\AccAccount::typeOptions() as $value => $label)
                        <option value="{{ $value }}" @selected(old('account_type', $account->account_type ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('account_type')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label class="f-label" for="parent_id">Parent group account</label>
                <select name="parent_id" id="parent_id" @disabled($structureLocked)
                    class="tom-select f-input w-full @error('parent_id') border-red-400 @enderror"
                    data-placeholder="None (root level)">
                    <option value=""></option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" data-type="{{ $parent->account_type }}"
                            @selected((string) old('parent_id', $account->parent_id ?? '') === (string) $parent->id)>
                            {{ $parent->parentOptionLabel() }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2 flex flex-wrap items-center gap-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="is_postable" value="0" />
                    <input type="checkbox" name="is_postable" value="1"
                        @disabled($structureLocked)
                        class="w-4 h-4 rounded border-slate-300 text-accent-400 focus:ring-accent-400"
                        @checked($isPostable)
                        @change="isPostable = $event.target.checked" />
                    <span class="text-sm text-slate-700 dark:text-slate-200">Is postable? (can receive voucher lines)</span>
                </label>
            </div>

            <div x-show="isPostable" x-cloak>
                <label class="f-label" for="office_id">Office</label>
                <select name="office_id" id="office_id"
                    class="tom-select f-input w-full @error('office_id') border-red-400 @enderror"
                    data-placeholder="Both offices (shared)">
                    <option value=""></option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}"
                            @selected((string) old('office_id', $account->office_id ?? '') === (string) $office->id)>
                            {{ $office->name }} ({{ $office->code }})
                        </option>
                    @endforeach
                </select>
                <p class="f-hint">Leave empty for accounts shared by UK and BD. Required for cash and bank accounts.</p>
                @error('office_id')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="isPostable && accountType === 'asset'" x-cloak>
                <label class="f-label" for="cash_bank_type">Cash / bank type</label>
                <select name="cash_bank_type" id="cash_bank_type" @disabled($structureLocked)
                    class="tom-select f-input w-full @error('cash_bank_type') border-red-400 @enderror"
                    data-placeholder="Not a cash or bank account">
                    <option value=""></option>
                    <option value="cash" @selected(old('cash_bank_type', $account->cash_bank_type ?? '') === 'cash')>Cash</option>
                    <option value="bank" @selected(old('cash_bank_type', $account->cash_bank_type ?? '') === 'bank')>Bank</option>
                </select>
                @error('cash_bank_type')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
        @endunless

        <div class="md:col-span-2">
            <label class="f-label" for="description">Description</label>
            <textarea name="description" id="description" rows="3"
                class="f-input @error('description') border-red-400 @enderror"
                placeholder="Optional notes">{{ old('description', $account->description ?? '') }}</textarea>
            @error('description')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="md:col-span-2">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="hidden" name="is_active" value="0" />
                <input type="checkbox" name="is_active" value="1"
                    class="w-4 h-4 rounded border-slate-300 text-accent-400 focus:ring-accent-400"
                    @checked(old('is_active', isset($account) ? ($account->is_active ? '1' : '0') : '1') == '1') />
                <span class="text-sm text-slate-700 dark:text-slate-200">Active (available for new voucher lines)</span>
            </label>
        </div>
    </div>
</div>
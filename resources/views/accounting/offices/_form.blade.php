@php
    $isEdit = isset($office);
    $codeLocked = $codeLocked ?? false;
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="f-label" for="code">Office code <span class="f-required">*</span></label>
        <input type="number" name="code" id="code" min="10001" max="99999" required
            class="f-input @error('code') border-red-400 @enderror"
            value="{{ old('code', $office->code ?? ($nextCode ?? '')) }}"
            @if($codeLocked) readonly @endif />
        @if($codeLocked)
            <p class="f-hint">Code is locked because this office has transactions.</p>
        @else
            <p class="f-hint">Unique internal code (e.g. 10001). Do not change after transactions exist.</p>
        @endif
        @error('code')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="f-label" for="name">Name <span class="f-required">*</span></label>
        <input type="text" name="name" id="name" maxlength="100" required
            class="f-input @error('name') border-red-400 @enderror"
            value="{{ old('name', $office->name ?? '') }}" placeholder="e.g. UK Office" />
        @error('name')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label class="f-label" for="address">Address</label>
        <textarea name="address" id="address" rows="3"
            class="f-input @error('address') border-red-400 @enderror"
            placeholder="Optional office address">{{ old('address', $office->address ?? '') }}</textarea>
        @error('address')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="f-label" for="country_code">Country <span class="f-required">*</span></label>
        <select name="country_code" id="country_code" required
            class="tom-select f-input @error('country_code') border-red-400 @enderror"
            data-placeholder="Select country">
            <option value=""></option>
            @foreach (['GB' => 'GB — United Kingdom', 'BD' => 'BD — Bangladesh'] as $code => $label)
                <option value="{{ $code }}"
                    @selected(old('country_code', $office->country_code ?? '') === $code)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        <p class="f-hint">ISO 3166-1 alpha-2 country code.</p>
        @error('country_code')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="f-label" for="default_currency_code">Default currency <span class="f-required">*</span></label>
        <select name="default_currency_code" id="default_currency_code" required
            class="tom-select f-input @error('default_currency_code') border-red-400 @enderror"
            data-placeholder="Select currency">
            <option value=""></option>
            @foreach (['GBP' => 'GBP — Pound sterling', 'BDT' => 'BDT — Bangladeshi taka'] as $code => $label)
                <option value="{{ $code }}"
                    {{ old('default_currency_code', $office->default_currency_code ?? '') === $code ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        <p class="f-hint">Pre-selected on new vouchers; users can still choose GBP or BDT per voucher.</p>
        @error('default_currency_code')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="f-label" for="sort_order">Sort order</label>
        <input type="number" name="sort_order" id="sort_order" min="0" max="65535"
            class="f-input @error('sort_order') border-red-400 @enderror"
            value="{{ old('sort_order', $office->sort_order ?? 0) }}" />
        @error('sort_order')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-end">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="is_active" value="0" />
            <input type="checkbox" name="is_active" value="1"
                class="w-4 h-4 rounded border-slate-300 text-accent-400 focus:ring-accent-400"
                @checked(old('is_active', isset($office) ? ($office->is_active ? '1' : '0') : '1') == '1') />
            <span class="text-sm text-slate-700 dark:text-slate-200">Active (allows new vouchers)</span>
        </label>
    </div>
</div>
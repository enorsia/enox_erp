@php
    $readOnly = $readOnly ?? false;
@endphp

<div class="section-card">
    <div class="section-title">
        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M2.25 21h19.5M3.75 9v12m16.5-12v12M5.25 5.25h13.5a1.5 1.5 0 011.5 1.5v1.5H3.75V6.75a1.5 1.5 0 011.5-1.5z"/>
        </svg>
        Office Details
    </div>
    @if ($readOnly)
        <p class="section-desc text-amber-600 dark:text-amber-400">This is a system office. You can view it but not change it without the manage system permission.</p>
    @else
        <p class="section-desc">Define the office name, code, currency, and parent in the hierarchy.</p>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2">
            <label for="name" class="f-label">Name <span class="f-required">*</span></label>
            <input type="text" name="name" id="name"
                   class="f-input @error('name') border-red-400 @enderror"
                   value="{{ old('name', $office->name ?? '') }}"
                   maxlength="50" placeholder="Office name" required @disabled($readOnly) />
            @error('name') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="code" class="f-label">Code <span class="f-required">*</span></label>
            <input type="text" name="code" id="code"
                   class="f-input font-mono @error('code') border-red-400 @enderror"
                   value="{{ old('code', $office->code ?? '') }}"
                   maxlength="6" minlength="6" pattern="\d{6}" placeholder="000000" required @disabled($readOnly) />
            <p class="f-hint">Six digits; leading zeros are preserved.</p>
            @error('code') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="country_code" class="f-label">Country code <span class="f-required">*</span></label>
            <input type="text" name="country_code" id="country_code"
                   class="f-input uppercase @error('country_code') border-red-400 @enderror"
                   value="{{ old('country_code', $office->country_code ?? '') }}"
                   maxlength="4" placeholder="e.g. UK, BD" required @disabled($readOnly) />
            @error('country_code') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="currency" class="f-label">Currency <span class="f-required">*</span></label>
            <select name="currency" id="currency" class="tom-select f-input @error('currency') border-red-400 @enderror" required @disabled($readOnly)>
                @foreach ($currencies as $code => $label)
                    <option value="{{ $code }}" @selected(old('currency', $office->currency ?? 'GBP') === $code)>{{ $label }}</option>
                @endforeach
            </select>
            @error('currency') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="parent_id" class="f-label">Parent office</label>
            <select name="parent_id" id="parent_id" class="tom-select f-input @error('parent_id') border-red-400 @enderror"
                    data-placeholder="None (root)" @disabled($readOnly)>
                <option value="">None (root)</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option['id'] }}" @selected((string) old('parent_id', $office->parent_id ?? '') === (string) $option['id'])>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @error('parent_id') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
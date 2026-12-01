@php
    $fxRate = $fxRate ?? null;
    $selectedCurrency = old('currency', $fxRate?->currency ?? array_key_first($currencies));
    $period = $fxRate?->period_month;
    $selectedYear = (int) old('year', $period ? $period->year : now()->year);
    $selectedMonth = (int) old('month', $period ? $period->month : now()->month);
@endphp

<div class="section-card">
    <div class="section-title">
        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5a3 3 0 001.95-5.303M21 7.5L16.5 3m0 0L12 7.5M16.5 3v13.5" />
        </svg>
        Rate details
    </div>
    <p class="section-desc">GBP is always 1. Enter how many units of the selected currency equal 1 GBP.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2">
            <label for="currency" class="f-label">Currency <span class="f-required">*</span></label>
            <select name="currency" id="currency" class="tom-select f-input @error('currency') border-red-400 @enderror" required>
                @foreach ($currencies as $code => $label)
                    <option value="{{ $code }}" @selected($selectedCurrency === $code)>{{ $label }}</option>
                @endforeach
            </select>
            @error('currency')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="month" class="f-label">Month <span class="f-required">*</span></label>
            <select name="month" id="month" class="tom-select f-input @error('month') border-red-400 @enderror" required>
                @foreach ($months as $num => $name)
                    <option value="{{ $num }}" @selected($selectedMonth === (int) $num)>{{ $name }}</option>
                @endforeach
            </select>
            @error('month')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="year" class="f-label">Year <span class="f-required">*</span></label>
            <select name="year" id="year" class="tom-select f-input @error('year') border-red-400 @enderror" required>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                @endforeach
            </select>
            @error('year')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="units_per_gbp" class="f-label">Units per 1 GBP <span class="f-required">*</span></label>
            <input type="number" name="units_per_gbp" id="units_per_gbp" step="0.000001" min="0.000001" required
                   value="{{ old('units_per_gbp', $fxRate?->units_per_gbp) }}"
                   placeholder="e.g. 166.000000"
                   class="f-input font-mono @error('units_per_gbp') border-red-400 @enderror"/>
            @error('units_per_gbp')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="source" class="f-label">Source</label>
            <input type="text" name="source" id="source" maxlength="50"
                   value="{{ old('source', $fxRate?->source) }}"
                   placeholder="e.g. finance team, tracker sheet"
                   class="f-input @error('source') border-red-400 @enderror"/>
            <p class="f-hint">Optional — where this rate came from.</p>
            @error('source')
                <p class="f-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
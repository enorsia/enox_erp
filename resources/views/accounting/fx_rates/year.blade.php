@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="max-w-4xl mx-auto px-5 py-6 pb-28"
         x-data="{
             fillValue: '',
             applyFill() {
                 if (this.fillValue === '' || parseFloat(this.fillValue) <= 0) return;
                 document.querySelectorAll('[data-rate-input]').forEach(el => {
                     if (el.value === '' || el.value === null) el.value = this.fillValue;
                 });
             }
         }">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $pageTitle }}</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">{{ $pageDescription }}</p>
            </div>
            @if ($mode === 'edit')
                <p class="text-[12px] text-slate-500 max-w-xs text-right">
                    Need one month only?
                    <a href="{{ route('admin.accounting.fx-rates.index') }}" class="text-accent-600 hover:underline">Pick a row</a>
                    and use row edit.
                </p>
            @endif
        </div>

        @error('rates')
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-700 dark:text-red-300">
                {{ $message }}
            </div>
        @enderror

        <form method="get" action="{{ $loadRoute }}" class="section-card mb-5">
            <div class="section-title">Currency &amp; year</div>
            <p class="section-desc">Choose the period, then load saved rates for that year.</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 items-end">
                <div>
                    <label for="pick_currency" class="f-label">Currency <span class="f-required">*</span></label>
                    <select name="currency" id="pick_currency" class="tom-select f-input" required>
                        @foreach ($currencies as $code => $label)
                            <option value="{{ $code }}" @selected($selectedCurrency === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pick_year" class="f-label">Year <span class="f-required">*</span></label>
                    <select name="year" id="pick_year" class="tom-select f-input" required>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full py-2.5 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 font-semibold text-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Load year
                    </button>
                </div>
            </div>
            @if ($existingRates->isNotEmpty())
                <p class="text-[12px] text-emerald-600 dark:text-emerald-400 mt-3">
                    {{ $existingRates->count() }} month(s) on file for {{ $selectedCurrency }} {{ $selectedYear }}.
                </p>
            @endif
        </form>

        <form method="POST" action="{{ $saveRoute }}">
            @csrf
            <input type="hidden" name="currency" value="{{ $selectedCurrency }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">

            <div class="section-card">
                <div class="section-title">Optional defaults</div>
                <div class="mt-4 max-w-md">
                    <label for="source" class="f-label">Source</label>
                    <input type="text" name="source" id="source" maxlength="50"
                           value="{{ old('source', $existingRates->first()?->source) }}"
                           placeholder="e.g. Management, tracker sheet"
                           class="f-input @error('source') border-red-400 @enderror"/>
                    <p class="f-hint">Applied to every month you save in this batch.</p>
                    @error('source')
                        <p class="f-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-5 flex flex-wrap items-end gap-3 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="flex-1 min-w-[160px] max-w-xs">
                        <label class="f-label">Quick fill empty months</label>
                        <input type="number" x-model="fillValue" step="0.000001" min="0.000001"
                               placeholder="e.g. 166.00"
                               class="f-input font-mono"/>
                    </div>
                    <button type="button" @click="applyFill()"
                            class="px-4 py-2.5 text-[13px] rounded-lg border border-slate-200 dark:border-slate-600 font-medium text-slate-600 hover:bg-white dark:hover:bg-slate-700">
                        Fill empty rows
                    </button>
                </div>
            </div>

            <div class="section-card mt-5">
                <div class="section-title">Monthly rates — {{ $selectedCurrency }} {{ $selectedYear }}</div>
                <p class="section-desc">Units of {{ $selectedCurrency }} per 1 GBP. Leave blank to skip a month.</p>

                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                    <table class="w-full text-[13px]">
                        <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold w-40">Month</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Units per 1 GBP</th>
                                <th class="px-4 py-2.5 text-left font-semibold w-28 hidden sm:table-cell">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700 bg-white dark:bg-slate-800">
                            @foreach ($months as $num => $name)
                                @php
                                    $existing = $existingRates->get((int) $num);
                                    $oldVal = old('rates.' . $num, $existing?->units_per_gbp);
                                @endphp
                                <tr class="{{ $existing ? 'bg-emerald-50/40 dark:bg-emerald-900/10' : '' }}">
                                    <td class="px-4 py-2.5 font-medium text-slate-700 dark:text-slate-200">
                                        {{ $name }}
                                        <span class="text-slate-400 font-normal text-[11px] ml-1">{{ $selectedYear }}-{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</span>
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="number" name="rates[{{ $num }}]" data-rate-input
                                               step="0.000001" min="0.000001"
                                               value="{{ $oldVal !== null && $oldVal !== '' ? $oldVal : '' }}"
                                               placeholder="—"
                                               class="w-full max-w-[220px] px-3 py-2 font-mono text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 focus:border-accent-400 focus:outline-none @error('rates.' . $num) border-red-400 @enderror"/>
                                        @error('rates.' . $num)
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="px-4 py-2.5 hidden sm:table-cell">
                                        @if ($existing)
                                            <span class="badge-custom badge-green text-[10px]">Saved</span>
                                        @else
                                            <span class="text-[11px] text-slate-400">New</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.accounting.fx-rates.index') }}"
                   class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                    Cancel
                </a>
                <button type="submit"
                        class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    {{ $submitLabel }}
                </button>
            </div>
        </form>
    </div>
@endsection
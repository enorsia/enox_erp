@php
    $readOnly = $readOnly ?? false;
    $isEdit = isset($category) && $category;
    $types = config('accounting.expense_types', []);
    $settlements = config('accounting.expense_settlements', []);
    $currencies = config('accounting.currencies', []);
    $parentDefaults = $parent ?? null;
@endphp

<div class="section-card">
    <div class="section-title">
        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Category details
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        @if ($isEdit)
            <div class="sm:col-span-2">
                <label class="f-label">Office</label>
                <p class="text-[13px] font-medium text-slate-800 dark:text-slate-100">{{ $category->office?->name }} <span class="font-mono text-slate-400">({{ $category->office?->code }})</span></p>
            </div>
        @else
            @if ($parentDefaults)
                <input type="hidden" name="acc_office_id" value="{{ $parentDefaults->acc_office_id }}" />
            @endif
            <div class="sm:col-span-2">
                <label for="acc_office_id" class="f-label">Office <span class="f-required">*</span></label>
                <select name="acc_office_id" id="acc_office_id" class="tom-select f-input @error('acc_office_id') border-red-400 @enderror" required @disabled($readOnly || $parentDefaults)>
                    <option value="">Select office</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}" @selected((int) old('acc_office_id', $selectedOfficeId ?? null) === $office->id)>
                            {{ $office->name }} ({{ $office->code }})
                        </option>
                    @endforeach
                </select>
                @error('acc_office_id') <p class="f-error">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="sm:col-span-2">
            <label for="name" class="f-label">Name <span class="f-required">*</span></label>
            <input type="text" name="name" id="name" class="f-input @error('name') border-red-400 @enderror"
                   value="{{ old('name', $category->name ?? '') }}" maxlength="255" required @disabled($readOnly) />
            @error('name') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="f-label">Code</label>
            @if ($isEdit)
                <code class="inline-block text-[13px] font-mono font-semibold text-accent-600 bg-accent-50 dark:bg-accent-900/30 px-2.5 py-1.5 rounded-lg border border-accent-100 dark:border-accent-800/40">{{ $category->code }}</code>
                <p class="f-hint">Codes are assigned automatically and cannot be changed.</p>
            @else
                <code id="category-code-preview" class="inline-block text-[13px] font-mono font-semibold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-700 px-2.5 py-1.5 rounded-lg">
                    {{ $nextCode ?? '—' }}
                </code>
                <p class="f-hint">Auto-generated per office (BD from 20001, UK from 30001). Saved on create.</p>
                @if (! ($nextCode ?? null) && ! ($parentDefaults ?? null))
                    <p class="f-hint text-amber-600 dark:text-amber-400">Select an office to preview the next code.</p>
                @endif
            @endif
        </div>

        <div>
            <label for="sort" class="f-label">Sort order</label>
            <input type="number" name="sort" id="sort" class="f-input @error('sort') border-red-400 @enderror"
                   value="{{ old('sort', $category->sort ?? 0) }}" min="0" max="65535" @disabled($readOnly) />
            @error('sort') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="parent_id" class="f-label">Parent category</label>
            <select name="parent_id" id="parent_id" class="tom-select f-input @error('parent_id') border-red-400 @enderror" data-placeholder="None (root)" @disabled($readOnly)>
                <option value="">None (root)</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option['id'] }}" @selected((string) old('parent_id', $category->parent_id ?? $parentDefaults?->id) === (string) $option['id'])>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @error('parent_id') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

<div class="section-card mt-5">
    <div class="section-title">
        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
        Type &amp; default settlement
    </div>
    <p class="section-desc">Inherited from parent on create when a parent is selected; you can override any field.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div>
            <label for="type" class="f-label">Type <span class="f-required">*</span></label>
            <select name="type" id="type" class="tom-select f-input @error('type') border-red-400 @enderror" required @disabled($readOnly)>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $category->type ?? $parentDefaults?->type ?? 'opex') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="default_settlement" class="f-label">Default settlement <span class="f-required">*</span></label>
            <select name="default_settlement" id="default_settlement" class="tom-select f-input @error('default_settlement') border-red-400 @enderror" required @disabled($readOnly)>
                @foreach ($settlements as $key => $label)
                    <option value="{{ $key }}" @selected(old('default_settlement', $category->default_settlement ?? $parentDefaults?->default_settlement ?? 'cash_out') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('default_settlement') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        @php
            $restoreCheckboxFlags = session()->hasOldInput();
            $activeDefault = $restoreCheckboxFlags
                ? old('is_active') === 'on'
                : (bool) ($category->is_active ?? $parentDefaults?->is_active ?? true);
            $recurringDefault = $restoreCheckboxFlags
                ? old('is_recurring') === 'on'
                : (bool) ($category->is_recurring ?? $parentDefaults?->is_recurring ?? false);
            $systemFedDefault = $restoreCheckboxFlags
                ? old('is_system_fed') === 'on'
                : (bool) ($category->is_system_fed ?? $parentDefaults?->is_system_fed ?? false);
        @endphp

        @php
            $optionCardActive = 'group flex items-start gap-3.5 p-4 rounded-xl border-2 cursor-pointer select-none transition-all duration-200 border-slate-200/90 dark:border-slate-600/90 bg-gradient-to-br from-white to-slate-50/80 dark:from-slate-800/60 dark:to-slate-800/30 shadow-sm shadow-slate-300/25 dark:shadow-none hover:border-emerald-300 hover:shadow-md hover:shadow-emerald-100/40 dark:hover:border-emerald-700/60 dark:hover:from-slate-800/80 has-[:checked]:border-emerald-400 has-[:checked]:from-emerald-50 has-[:checked]:to-emerald-50/40 dark:has-[:checked]:from-emerald-950/35 dark:has-[:checked]:to-emerald-950/15 dark:has-[:checked]:border-emerald-500/70 has-[:checked]:shadow-md has-[:checked]:shadow-emerald-400/15 has-[:checked]:ring-2 has-[:checked]:ring-emerald-400/25';
            $optionCardRecurring = 'group flex items-start gap-3.5 p-4 rounded-xl border-2 cursor-pointer select-none transition-all duration-200 border-slate-200/90 dark:border-slate-600/90 bg-gradient-to-br from-white to-slate-50/80 dark:from-slate-800/60 dark:to-slate-800/30 shadow-sm shadow-slate-300/25 dark:shadow-none hover:border-sky-300 hover:shadow-md hover:shadow-sky-100/50 dark:hover:border-sky-600/60 dark:hover:from-slate-800/80 has-[:checked]:border-sky-400 has-[:checked]:from-sky-50 has-[:checked]:to-sky-50/50 dark:has-[:checked]:from-sky-950/35 dark:has-[:checked]:to-sky-950/15 dark:has-[:checked]:border-sky-500/70 has-[:checked]:shadow-md has-[:checked]:shadow-sky-400/15 has-[:checked]:ring-2 has-[:checked]:ring-sky-400/25';
            $optionCardViolet = 'group flex items-start gap-3.5 p-4 rounded-xl border-2 cursor-pointer select-none transition-all duration-200 border-slate-200/90 dark:border-slate-600/90 bg-gradient-to-br from-white to-slate-50/80 dark:from-slate-800/60 dark:to-slate-800/30 shadow-sm shadow-slate-300/25 dark:shadow-none hover:border-violet-300 hover:shadow-md hover:shadow-violet-200/30 dark:hover:border-violet-600/70 dark:hover:from-slate-800/80 has-[:checked]:border-violet-400 has-[:checked]:from-violet-50 has-[:checked]:to-violet-50/50 dark:has-[:checked]:from-violet-950/35 dark:has-[:checked]:to-violet-950/15 dark:has-[:checked]:border-violet-500/70 has-[:checked]:shadow-md has-[:checked]:shadow-violet-400/15 has-[:checked]:ring-2 has-[:checked]:ring-violet-400/25';
            $optionCheckWrap = 'relative mt-0.5 flex size-[1.25rem] shrink-0 items-center justify-center';
            $optionCheckInput = 'peer absolute inset-0 z-10 m-0 size-full cursor-pointer opacity-0 disabled:cursor-not-allowed';
            $optionCheckFace = 'pointer-events-none flex size-full items-center justify-center rounded-[7px] border-2 border-slate-300/95 bg-white shadow-sm shadow-slate-300/45 transition-all duration-150 dark:border-slate-500 dark:bg-slate-900 dark:shadow-none peer-disabled:opacity-45';
            $optionCheckTick = '[&_svg]:opacity-0 [&_svg]:scale-75 peer-checked:[&_svg]:opacity-100 peer-checked:[&_svg]:scale-100';
            $optionCheckFaceEmerald = $optionCheckFace.' '.$optionCheckTick.' group-hover:border-emerald-300 dark:group-hover:border-emerald-600 peer-checked:border-emerald-600 peer-checked:bg-emerald-500 peer-checked:shadow-md peer-checked:shadow-emerald-500/25 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400/50 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-white dark:peer-focus-visible:ring-offset-slate-800';
            $optionCheckFaceSky = $optionCheckFace.' '.$optionCheckTick.' group-hover:border-sky-300 dark:group-hover:border-sky-600 peer-checked:border-sky-600 peer-checked:bg-sky-500 peer-checked:shadow-md peer-checked:shadow-sky-500/25 peer-focus-visible:ring-2 peer-focus-visible:ring-sky-400/50 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-white dark:peer-focus-visible:ring-offset-slate-800';
            $optionCheckFaceViolet = $optionCheckFace.' '.$optionCheckTick.' group-hover:border-violet-300 dark:group-hover:border-violet-500 peer-checked:border-violet-600 peer-checked:bg-violet-500 peer-checked:shadow-md peer-checked:shadow-violet-500/25 peer-focus-visible:ring-2 peer-focus-visible:ring-violet-400/50 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-white dark:peer-focus-visible:ring-offset-slate-800';
            $optionCheckIcon = 'size-3 stroke-[2.75] text-white transition-all duration-150';
        @endphp

        <div class="sm:col-span-2">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label @class([$optionCardActive, 'opacity-60 pointer-events-none' => $readOnly])>
                    <span class="{{ $optionCheckWrap }}">
                        <input type="checkbox" name="is_active" value="on" class="{{ $optionCheckInput }}"
                               @checked($activeDefault) @disabled($readOnly) />
                        <span class="{{ $optionCheckFaceEmerald }}" aria-hidden="true">
                            <svg class="{{ $optionCheckIcon }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </span>
                    <span class="min-w-0 pt-px">
                        <span class="block text-[13px] font-semibold text-slate-800 dark:text-slate-100">Active</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">Available when recording expenses</span>
                    </span>
                </label>
                <label @class([$optionCardRecurring, 'opacity-60 pointer-events-none' => $readOnly])>
                    <span class="{{ $optionCheckWrap }}">
                        <input type="checkbox" name="is_recurring" id="is_recurring" value="on" class="{{ $optionCheckInput }}"
                               @checked($recurringDefault) @disabled($readOnly) />
                        <span class="{{ $optionCheckFaceSky }}" aria-hidden="true">
                            <svg class="{{ $optionCheckIcon }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </span>
                    <span class="min-w-0 pt-px">
                        <span class="block text-[13px] font-semibold text-slate-800 dark:text-slate-100">Recurring</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">Repeats on a schedule</span>
                    </span>
                </label>
                <label @class([$optionCardViolet, 'opacity-60 pointer-events-none' => $readOnly])>
                    <span class="{{ $optionCheckWrap }}">
                        <input type="checkbox" name="is_system_fed" value="on" class="{{ $optionCheckInput }}"
                               @checked($systemFedDefault) @disabled($readOnly) />
                        <span class="{{ $optionCheckFaceViolet }}" aria-hidden="true">
                            <svg class="{{ $optionCheckIcon }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </span>
                    <span class="min-w-0 pt-px">
                        <span class="block text-[13px] font-semibold text-slate-800 dark:text-slate-100">System fed</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">Populated by system integration</span>
                    </span>
                </label>
            </div>
        </div>

        <div>
            <label for="recurring_amount" class="f-label">Recurring amount</label>
            <input type="number" name="recurring_amount" id="recurring_amount" step="0.01" min="0"
                   class="f-input @error('recurring_amount') border-red-400 @enderror"
                   value="{{ old('recurring_amount', $category->recurring_amount ?? $parentDefaults?->recurring_amount) }}"
                   @disabled($readOnly) />
            @error('recurring_amount') <p class="f-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="recurring_currency" class="f-label">Recurring currency</label>
            <select name="recurring_currency" id="recurring_currency" class="tom-select f-input @error('recurring_currency') border-red-400 @enderror" data-placeholder="None" @disabled($readOnly)>
                <option value="">None</option>
                @foreach ($currencies as $code => $label)
                    <option value="{{ $code }}" @selected(old('recurring_currency', $category->recurring_currency ?? $parentDefaults?->recurring_currency) === $code)>{{ $label }}</option>
                @endforeach
            </select>
            @error('recurring_currency') <p class="f-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

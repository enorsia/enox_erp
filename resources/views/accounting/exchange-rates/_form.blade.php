@php
    $rate = $rate ?? null;
    $periods = $periods ?? collect();
    $bdtPerGbp = old('bdt_per_gbp', $bdtPerGbp ?? '');
@endphp

<div class="space-y-4">
    @if ($rate === null)
        <div>
            <label for="fiscal_period_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Fiscal period</label>
            <select name="fiscal_period_id" id="fiscal_period_id" class="tom-select w-full" required data-placeholder="Select month">
                <option value=""></option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) old('fiscal_period_id') === (string) $period->id)>
                        {{ $period->financialYear->name }} — {{ $period->name }}
                    </option>
                @endforeach
            </select>
            @error('fiscal_period_id')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>
    @else
        <div>
            <span class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Fiscal period</span>
            <p class="text-[13px] text-slate-800 dark:text-slate-100">
                {{ $rate->fiscalPeriod->financialYear->name }} — {{ $rate->fiscalPeriod->name }}
            </p>
        </div>
    @endif

    <div>
        <label for="bdt_per_gbp" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">BDT per £1</label>
        <input type="number" name="bdt_per_gbp" id="bdt_per_gbp" step="0.0001" min="0.0001" required
            value="{{ $bdtPerGbp }}"
            class="w-full h-10 px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400" />
        @error('bdt_per_gbp')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
        @enderror
        <p id="exchange-rate-preview" class="text-xs text-slate-400 mt-1">
            Stored as GBP per 1 BDT (<span data-rate-preview>—</span>).
        </p>
    </div>

    <div>
        <label for="note" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Note</label>
        <input type="text" name="note" id="note" maxlength="255" value="{{ old('note', $rate->note ?? '') }}"
            placeholder="e.g. Month-end rate from bank"
            class="w-full h-10 px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400" />
        @error('note')
            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
        @enderror
    </div>

  @can('accounting.exchange_rates.approve')
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="approve_now" value="1" @checked(old('approve_now'))
                class="rounded border-slate-300 text-accent-500 focus:ring-accent-400" />
            <span class="text-sm text-slate-600 dark:text-slate-300">Approve now (suggested on BDT vouchers)</span>
        </label>
    @endcan
</div>
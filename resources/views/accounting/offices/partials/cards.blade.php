@forelse ($offices as $office)
    <div
        class="order-card bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 flex flex-col sm:flex-row sm:items-start gap-3">
        <div class="flex-1 min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $office->name }}</span>
                <span class="badge-custom badge-blue font-mono text-[11px]">{{ $office->code }}</span>
                @if ($office->is_active)
                    <span class="badge-custom badge-green">Active</span>
                @else
                    <span class="badge-custom badge-red">Inactive</span>
                @endif
            </div>

            @if ($office->address)
                <p class="text-[12px] text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ $office->address }}</p>
            @endif

            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[12px] text-slate-500 dark:text-slate-400">
                <span><span class="font-medium text-slate-400 dark:text-slate-500">Country:</span> {{ $office->country_code }}</span>
                <span><span class="font-medium text-slate-400 dark:text-slate-500">Currency:</span> {{ $office->default_currency_code }}</span>
            </div>
        </div>

        <div class="flex sm:flex-col sm:items-end justify-end shrink-0">
            @include('accounting.offices.partials.actions', ['office' => $office])
        </div>
    </div>
@empty
    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8 text-center">
        <p class="text-sm text-slate-400 dark:text-slate-500">No offices found.</p>
    </div>
@endforelse
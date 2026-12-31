@php
    /** @var array<string, mixed> $fob */
    $fob = $fob ?? [];
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $platformFobBreakdowns */
    $platformFobBreakdowns = $platformFobBreakdowns ?? collect();
    $fobTiers = $fob['tiers'] ?? [];
    $hasPlatformNet = $platformFobBreakdowns->isNotEmpty();
@endphp
@if ($fobTiers !== [] || $hasPlatformNet)
    <details class="group mt-4 w-full min-w-0 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm dark:border-slate-600 dark:bg-slate-800/80">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 text-left transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/90 [&::-webkit-details-marker]:hidden">
            <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-slate-700 dark:text-slate-200">
                <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:border-slate-600 dark:bg-slate-900/50 dark:text-slate-300">Note</span>
                <span class="hidden font-normal text-slate-500 sm:inline dark:text-slate-400">Production batch &amp; platform net FOB</span>
            </span>
            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-open:rotate-90 dark:text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" d="M9 5l7 7-7 7"/>
            </svg>
        </summary>
        <div class="space-y-4 border-t border-slate-200 p-3 sm:p-3.5 dark:border-slate-600">
            <div>
                <p class="m-0 text-[12px] font-semibold tracking-tight text-slate-700 dark:text-slate-200">FOB Cost by Production Batch</p>
                <p class="m-0 mb-1.5 mt-0.5 text-[11px] leading-snug text-slate-500 dark:text-slate-400">
                    Each batch shows manufactured stock and FOB in USD; the GBP figure uses the latest expense-year rate for reference. Net lines list every FIFO (First In, First Out) slice as qty × (USD/GBP per unit) with the conversion rate applied on each sale date.
                </p>
                @if ($fobTiers === [])
                    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">No production FOB batches on record for this SKU.</p>
                @else
                    @include('ecommerce.style_profit.partials.fob-inline', [
                        'fobTiers' => $fobTiers,
                        'fobAllocation' => $fob['allocation'] ?? [],
                    ])
                @endif
            </div>

            @if ($hasPlatformNet)
                <div class="border-t border-slate-200/80 pt-3 dark:border-slate-700/80">
                    @include('ecommerce.style_profit.partials.fob-platform-net-caption')
                    @include('ecommerce.style_profit.partials.fob-platforms-net-inline', [
                        'platforms' => $platformFobBreakdowns,
                    ])
                </div>
            @endif
        </div>
    </details>
@endif

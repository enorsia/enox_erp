@php
    $fobTiers = $fobTiers ?? [];
    $fobAllocation = $fobAllocation ?? [];
    $chipTier = 'inline-flex max-w-full flex-wrap items-center gap-x-1 gap-y-0.5 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] text-slate-700 sm:flex-nowrap sm:gap-1.5 sm:py-0.5 sm:text-[12px] dark:border-slate-600 dark:bg-slate-800/55 dark:text-slate-200';
    $chipAlloc = 'inline-flex max-w-full flex-wrap items-center gap-x-1 gap-y-0.5 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] text-slate-700 sm:flex-nowrap sm:gap-1.5 sm:py-0.5 sm:text-[12px] dark:border-sky-900/50 dark:bg-sky-950/35 dark:text-slate-200';
@endphp
@if ($fobTiers === [])
    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">No FOB tiers found.</p>
@else
    <div class="flex w-full max-w-full min-w-0 flex-wrap items-center gap-1.5 text-[11px] leading-snug text-slate-700 sm:gap-2 sm:text-[12px] dark:text-slate-200" role="list" aria-label="FOB cost by production batch and net FIFO allocation">
        @foreach ($fobTiers as $tier)
            <span class="{{ $chipTier }}" role="listitem">
                <span class="font-medium tabular-nums">Qty {{ $tier['range_label'] }}</span>
                <span class="text-slate-400 dark:text-slate-500" aria-hidden="true">→</span>
                <span class="tabular-nums">({{ $tier['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $tier['display_gbp'] }})</span>
            </span>
        @endforeach
        @if ($fobAllocation !== [])
            <span class="hidden select-none text-slate-300 sm:inline dark:text-slate-600" aria-hidden="true">|</span>
            <span class="w-full basis-full text-[10px] font-bold uppercase tracking-wide text-slate-500 sm:w-auto sm:basis-auto dark:text-slate-400" title="Net sold qty costed from production batches (FIFO)">Net</span>
            @foreach ($fobAllocation as $line)
                <span class="{{ $chipAlloc }}" role="listitem">
                    <span class="font-semibold tabular-nums">{{ $line['qty'] }}×</span>
                    <span class="tabular-nums">({{ $line['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $line['display_gbp'] }})</span>
                </span>
            @endforeach
        @endif
    </div>
@endif

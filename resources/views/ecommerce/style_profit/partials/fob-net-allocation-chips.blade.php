@php
    $lines = $lines ?? [];
    $chipClass = $chipClass ?? 'inline-flex max-w-full flex-wrap items-center gap-x-1 gap-y-0.5 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] text-slate-700 sm:flex-nowrap sm:gap-1.5 sm:py-0.5 sm:text-[12px] dark:border-sky-900/50 dark:bg-sky-950/35 dark:text-slate-200';
@endphp
@foreach ($lines as $line)
    <span class="{{ $chipClass }}" role="listitem">
        <span class="font-semibold tabular-nums">{{ $line['qty'] }}×</span>
        <span class="tabular-nums">({{ $line['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $line['display_gbp'] }})</span>
        @if (filled($line['conversion_rate_display'] ?? null))
            <span class="text-slate-500 dark:text-slate-400" title="Selling-chart expense conversion for the sale year">CR: {{ $line['conversion_rate_display'] }}</span>
        @endif
    </span>
@endforeach

@php
    $side = $side ?? 'credit';
    $amount = $side === 'credit' ? (float) ($systemLine->credit_amount ?? 0) : (float) ($systemLine->debit_amount ?? 0);
    $suffix = $side === 'credit' ? 'CR' : 'DR';
@endphp

@if ($systemLine ?? null)
    <div class="mt-3 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/90 dark:bg-slate-800/40 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
        <span class="text-[12px] text-slate-600 dark:text-slate-400">
            <span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>
            {{ $systemLine->account?->account_name ?? 'Bank account' }} ({{ $side }})
        </span>
        <span class="font-mono text-[13px] font-semibold">{{ number_format($amount, 2) }} {{ $suffix }}</span>
    </div>
@else
    <p class="mt-3 text-[12px] text-slate-500 dark:text-slate-400 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 px-4 py-3">
        <span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>
        {{ $emptyText ?? '' }}
    </p>
@endif
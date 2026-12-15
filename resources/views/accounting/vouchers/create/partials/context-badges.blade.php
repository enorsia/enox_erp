<div class="flex flex-wrap gap-2 mb-3">
    <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-700 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:text-slate-200">
        {{ $office->name }}
    </span>
    <span class="inline-flex items-center gap-1.5 rounded-lg bg-accent-50 dark:bg-accent-900/25 px-2.5 py-1 text-[11px] font-semibold text-accent-800 dark:text-accent-200">
        {{ $voucherType->name }}
        <span class="font-mono text-[10px] font-bold opacity-80">{{ $voucherType->prefix }}</span>
    </span>
</div>
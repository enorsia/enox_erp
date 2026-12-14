@php
    $classes = match ($status) {
        'open' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
        'closed' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        'locked' => 'bg-slate-200 text-slate-700 dark:bg-slate-600 dark:text-slate-200',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp
<span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase tracking-wide {{ $classes }}">
    {{ $status }}
</span>
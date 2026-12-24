@php
    $statusKey = $statusKey ?? 'break_even';
    $label = $label ?? 'Break-even';
    $variant = $variant ?? 'default';
@endphp
<span @class([
    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold leading-tight',
    'bg-sky-100 text-sky-800 dark:bg-sky-950/45 dark:text-sky-200' => $variant === 'platform' && $statusKey === 'profit',
    'bg-amber-100 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200' => $variant === 'platform' && $statusKey === 'loss',
    'bg-slate-100 text-slate-600 dark:bg-slate-700/55 dark:text-slate-300' => $statusKey === 'break_even',
    'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' => $variant === 'default' && $statusKey === 'profit',
    'bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' => $variant === 'default' && $statusKey === 'loss',
])>{{ $label }}</span>
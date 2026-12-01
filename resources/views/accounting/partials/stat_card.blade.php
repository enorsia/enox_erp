@php
    $tone = $tone ?? 'slate';
    $tones = [
        'slate' => [
            'card' => 'bg-white border-slate-200 dark:bg-slate-800 dark:border-slate-600',
            'icon' => 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400',
            'label' => 'text-slate-500 dark:text-slate-400',
            'value' => 'text-slate-800 dark:text-slate-100',
        ],
        'sky' => [
            'card' => 'bg-sky-50 border-sky-200/90 dark:bg-sky-950/35 dark:border-sky-800/55',
            'icon' => 'bg-sky-100/95 text-sky-600 dark:bg-sky-900/45 dark:text-sky-400',
            'label' => 'text-sky-600 dark:text-sky-400',
            'value' => 'text-sky-800 dark:text-sky-200',
        ],
        'emerald' => [
            'card' => 'bg-emerald-50 border-emerald-200/90 dark:bg-emerald-950/35 dark:border-emerald-800/60',
            'icon' => 'bg-emerald-100/90 text-emerald-600 dark:bg-emerald-900/45 dark:text-emerald-400',
            'label' => 'text-emerald-600 dark:text-emerald-400',
            'value' => 'text-emerald-700 dark:text-emerald-300',
        ],
        'muted' => [
            'card' => 'bg-slate-50 border-slate-200 dark:bg-slate-800/90 dark:border-slate-600',
            'icon' => 'bg-slate-200/70 text-slate-500 dark:bg-slate-700 dark:text-slate-400',
            'label' => 'text-slate-500 dark:text-slate-400',
            'value' => 'text-slate-700 dark:text-slate-200',
        ],
        'amber' => [
            'card' => 'bg-amber-50 border-amber-200/90 dark:bg-amber-950/30 dark:border-amber-800/50',
            'icon' => 'bg-amber-100/90 text-amber-600 dark:bg-amber-900/40 dark:text-amber-400',
            'label' => 'text-amber-600 dark:text-amber-400',
            'value' => 'text-amber-700 dark:text-amber-300',
        ],
        'accent' => [
            'card' => 'bg-accent-50 border-accent-200/90 dark:bg-accent-950/30 dark:border-accent-700/50',
            'icon' => 'bg-accent-100/90 text-accent-600 dark:bg-accent-900/40 dark:text-accent-400',
            'label' => 'text-accent-600 dark:text-accent-400',
            'value' => 'text-accent-700 dark:text-accent-300',
        ],
        'blue' => [
            'card' => 'bg-blue-50 border-blue-200/90 dark:bg-blue-950/30 dark:border-blue-800/50',
            'icon' => 'bg-blue-100/90 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400',
            'label' => 'text-blue-600 dark:text-blue-400',
            'value' => 'text-blue-700 dark:text-blue-300',
        ],
        'violet' => [
            'card' => 'bg-violet-50 border-violet-200/90 dark:bg-violet-950/30 dark:border-violet-800/50',
            'icon' => 'bg-violet-100/90 text-violet-600 dark:bg-violet-900/40 dark:text-violet-400',
            'label' => 'text-violet-600 dark:text-violet-400',
            'value' => 'text-violet-700 dark:text-violet-300',
        ],
        'red' => [
            'card' => 'bg-red-50 border-red-200/90 dark:bg-red-950/30 dark:border-red-800/50',
            'icon' => 'bg-red-100/90 text-red-500 dark:bg-red-900/40 dark:text-red-400',
            'label' => 'text-red-500 dark:text-red-400',
            'value' => 'text-red-600 dark:text-red-300',
        ],
    ];
    $t = $tones[$tone] ?? $tones['slate'];
@endphp
<div class="flex items-center gap-3 p-3.5 rounded-xl border {{ $t['card'] }}">
    <div class="shrink-0 w-9 h-9 rounded-lg flex items-center justify-center {{ $t['icon'] }}" aria-hidden="true">
        <span class="inline-flex [&_svg]:w-[18px] [&_svg]:h-[18px]">{!! $icon !!}</span>
    </div>
    <div class="min-w-0 flex-1">
        <p class="text-[10px] font-bold uppercase tracking-wider {{ $t['label'] }} mb-0.5">{{ $label }}</p>
        <p class="text-2xl font-bold leading-none tabular-nums {{ $t['value'] }}">{{ $value }}</p>
    </div>
</div>
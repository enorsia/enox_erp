@props(['current' => 1])

@php
    $steps = [
        1 => 'Office & type',
        2 => 'Header & lines',
        3 => 'Attachments',
        4 => 'Review',
    ];
@endphp

<nav aria-label="Voucher steps" class="mb-8">
    <ol class="flex flex-wrap items-center gap-y-2 text-[12px]">
        @foreach ($steps as $num => $label)
            @php
                $done = $num < $current;
                $active = $num === $current;
            @endphp
            <li class="flex items-center {{ $loop->last ? '' : 'flex-1 min-w-[140px]' }}">
                <span class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border transition-colors
                    {{ $active ? 'border-accent-400 bg-accent-50 dark:bg-accent-900/25 text-accent-800 dark:text-accent-100 shadow-sm shadow-accent-400/10' : '' }}
                    {{ $done ? 'border-emerald-200 dark:border-emerald-800/50 bg-emerald-50/80 dark:bg-emerald-900/15 text-emerald-800 dark:text-emerald-200' : '' }}
                    {{ ! $active && ! $done ? 'border-slate-200 dark:border-slate-600 text-slate-500' : '' }}">
                    <span class="w-6 h-6 shrink-0 rounded-full flex items-center justify-center text-[11px] font-bold
                        {{ $active ? 'bg-accent-400 text-white' : '' }}
                        {{ $done ? 'bg-emerald-500 text-white' : '' }}
                        {{ ! $active && ! $done ? 'bg-slate-200 dark:bg-slate-600 text-slate-600 dark:text-slate-300' : '' }}">
                        @if ($done)
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>
                        @else
                            {{ $num }}
                        @endif
                    </span>
                    <span class="font-semibold whitespace-nowrap">{{ $label }}</span>
                </span>
                @if (! $loop->last)
                    <span class="hidden sm:block flex-1 h-px mx-2 min-w-[24px] {{ $done ? 'bg-emerald-300 dark:bg-emerald-700' : 'bg-slate-200 dark:bg-slate-600' }}"></span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
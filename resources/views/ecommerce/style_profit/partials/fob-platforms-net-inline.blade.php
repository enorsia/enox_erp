@php
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $platforms */
    $platforms = $platforms ?? collect();
    $groupClass = 'flex w-full flex-col gap-1.5 rounded-lg border border-slate-200 bg-gradient-to-b from-white to-slate-50 p-2.5 text-[11px] leading-snug text-slate-700 shadow-sm sm:inline-flex sm:w-auto sm:shrink-0 sm:flex-row sm:items-center sm:gap-2 sm:px-2.5 sm:py-1.5 dark:border-slate-600 dark:from-slate-800/90 dark:to-slate-900/60 dark:text-slate-200';
@endphp
@if ($platforms->isEmpty())
    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">No platform FOB breakdown.</p>
@else
    <div
        class="flex w-full max-w-full min-w-0 flex-col gap-2 sm:flex-row sm:flex-nowrap sm:gap-2 sm:overflow-x-auto sm:pb-1 [-ms-overflow-style:none] [scrollbar-width:thin] [&::-webkit-scrollbar]:h-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300 dark:[&::-webkit-scrollbar-thumb]:bg-slate-600"
        role="list"
        aria-label="Platform net FOB by sales channel and production batch">
        @foreach ($platforms as $platform)
            <div class="{{ $groupClass }}" role="listitem">
                <span class="shrink-0 border-b border-slate-200 pb-1 text-[11px] font-semibold whitespace-nowrap text-slate-600 sm:w-[8.25rem] sm:border-b-0 sm:border-r sm:pb-0 sm:pr-2 dark:border-slate-600 dark:text-slate-200">
                    {{ $platform['label'] }}
                </span>
                <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
                    @forelse ($platform['fob']['allocation'] ?? [] as $line)
                        @if (! $loop->first)
                            <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">·</span>
                        @endif
                        <span class="break-all whitespace-normal tabular-nums sm:whitespace-nowrap">
                            <span class="mr-0.5 font-semibold text-slate-800 dark:text-slate-100">{{ $line['qty'] }}×</span>({{ $line['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $line['display_gbp'] }})
                        </span>
                    @empty
                        <span class="text-slate-400 dark:text-slate-500">—</span>
                    @endforelse
                </span>
            </div>
        @endforeach
    </div>
@endif

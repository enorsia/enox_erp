@php
    /** @var \Illuminate\Support\Collection<int, array<string, mixed>> $platforms */
    $platforms = $platforms ?? collect();
    $groupClass = 'flex w-full flex-col gap-1.5 rounded-lg border border-slate-200 bg-gradient-to-b from-white to-slate-50 p-2.5 text-[11px] leading-snug text-slate-700 shadow-sm sm:inline-flex sm:w-auto sm:shrink-0 sm:flex-row sm:items-center sm:gap-2 sm:px-2.5 sm:py-1.5 dark:border-slate-600 dark:from-slate-800/90 dark:to-slate-900/60 dark:text-slate-200';
@endphp
@if ($platforms->isEmpty())
    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">No platform FOB breakdown.</p>
@else
    <div
        class="flex max-w-full min-w-0  gap-2 flex-wrap sm:gap-2 sm:overflow-x-auto sm:pb-1 [-ms-overflow-style:none] [scrollbar-width:thin] [&::-webkit-scrollbar]:h-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300 dark:[&::-webkit-scrollbar-thumb]:bg-slate-600"
        role="list"
        aria-label="Platform net FOB by sales channel and production batch">
        @foreach ($platforms as $platform)
            <div class="{{ $groupClass }}" role="listitem">
                <span class="shrink-0 border-b border-slate-200 pb-1 text-[11px] font-semibold whitespace-nowrap text-slate-600 sm:border-b-0 sm:border-r sm:pb-0 sm:pr-2 dark:border-slate-600 dark:text-slate-200">
                    {{ $platform['label'] }}
                </span>
                <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
                    @php $platformAllocLines = $platform['fob']['allocation'] ?? []; @endphp
                    @if ($platformAllocLines === [])
                        <span class="text-slate-400 dark:text-slate-500">—</span>
                    @else
                        <span class="inline-flex flex-wrap items-center gap-1.5" role="list">
                            @include('ecommerce.style_profit.partials.fob-net-allocation-chips', [
                                'lines' => $platformAllocLines,
                                'chipClass' => 'inline-flex flex-wrap items-center gap-x-1 rounded-md border border-sky-200 bg-sky-50 px-1.5 py-0.5 tabular-nums text-[11px] text-slate-700 dark:border-sky-900/50 dark:bg-sky-950/35 dark:text-slate-200',
                            ])
                        </span>
                    @endif
                </span>
            </div>
        @endforeach
    </div>
@endif

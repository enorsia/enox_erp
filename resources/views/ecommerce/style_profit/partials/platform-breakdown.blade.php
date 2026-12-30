@php
  /** @var list<array<string, mixed>> $platforms */
  $platforms = $platforms ?? [];
  $showPlatformNetFobCaption = collect($platforms)->contains(
      fn (array $platform): bool => (int) ($platform['net_qty'] ?? 0) !== 0
          && (bool) (($platform['fob']['show_breakdown'] ?? false))
          && ($platform['fob']['allocation'] ?? []) !== [],
  );
@endphp
@if ($platforms === [])
    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">No platform breakdown for this style.</p>
@else
    <p class="m-0 mb-2 text-[12px] font-semibold tracking-tight text-slate-700 dark:text-slate-200 sm:hidden">By platform</p>

    @if ($showPlatformNetFobCaption)
        <div class="mb-2.5 sm:hidden">
            @include('ecommerce.style_profit.partials.fob-platform-net-caption', ['captionMargin' => 'mb-0'])
        </div>
    @endif

    {{-- Mobile: stacked cards --}}
    <div class="flex flex-col gap-2.5 sm:hidden">
        @foreach ($platforms as $platform)
            @php $platformFob = $platform['fob'] ?? []; @endphp
            <article class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-600 dark:bg-slate-800/80">
                <h4 class="m-0 mb-2.5 text-[13px] font-semibold leading-snug text-slate-800 dark:text-slate-100">{{ $platform['label'] }}</h4>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-2 border-b border-slate-100 pb-2.5 text-[11px] dark:border-slate-700">
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Sold qty</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-medium text-slate-800 dark:text-slate-100">{{ number_format((int) $platform['sold_qty']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Sold amount</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-medium text-slate-800 dark:text-slate-100">£{{ number_format((float) $platform['sold_amount'], 2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Refund qty</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-medium text-slate-800 dark:text-slate-100">{{ number_format((int) $platform['refund_qty']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Refund amount</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-medium text-slate-800 dark:text-slate-100">£{{ number_format((float) $platform['refund_amount'], 2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Net qty</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-semibold text-slate-900 dark:text-white">{{ number_format((int) $platform['net_qty']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Net amount</dt>
                        <dd class="m-0 mt-0.5 tabular-nums font-semibold text-slate-900 dark:text-white">£{{ number_format((float) $platform['net_amount'], 2) }}</dd>
                    </div>
                </dl>
                <div class="mt-2.5 flex items-end justify-between gap-3 text-[11px]">
                    <div class="min-w-0">
                        <p class="m-0 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">FOB</p>
                        <p class="m-0 mt-0.5 tabular-nums leading-snug text-slate-800 dark:text-slate-100">{{ $platformFob['current_fob_usd'] ?? '—' }}</p>
                        <p class="m-0 tabular-nums text-slate-500 dark:text-slate-400">{{ $platformFob['current_fob_gbp'] ?? '—' }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="m-0 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Gross Amount</p>
                        <p @class([
                            'm-0 mt-0.5 tabular-nums text-[13px] font-semibold',
                            'text-emerald-700 dark:text-emerald-300' => ($platformFob['status'] ?? '') === 'profit',
                            'text-rose-700 dark:text-rose-300' => ($platformFob['status'] ?? '') === 'loss',
                            'text-slate-700 dark:text-slate-200' => ($platformFob['status'] ?? '') === 'break_even',
                        ])>{{ $platformFob['profit_amount_formatted'] ?? '£0.00' }}</p>
                    </div>
                </div>
                @if ((int) ($platform['net_qty'] ?? 0) !== 0 && ($platformFob['show_breakdown'] ?? false) && ($platformFob['allocation'] ?? []) !== [])
                    <div class="mt-2.5 border-t border-slate-100 pt-2 dark:border-slate-700">
                        <p class="m-0 mb-1 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Net FOB allocation</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($platformFob['allocation'] as $line)
                                <span class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 tabular-nums text-[11px] text-slate-700 dark:border-sky-900/50 dark:bg-sky-950/35 dark:text-slate-200">
                                    <span class="font-semibold">{{ $line['qty'] }}×</span>
                                    {{ $line['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $line['display_gbp'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    {{-- Desktop: table --}}
    <div class="style-profit-platform-table-wrap hidden w-full min-w-0 sm:block">
        <div class="w-full max-w-full overflow-x-auto [-ms-overflow-style:auto] [scrollbar-width:thin]">
            <table class="style-profit-platform-table border-collapse text-[12px]">
                <colgroup>
                    <col class="style-profit-platform-table__col-platform">
                    <col class="style-profit-platform-table__col-qty">
                    <col class="style-profit-platform-table__col-amount">
                    <col class="style-profit-platform-table__col-qty">
                    <col class="style-profit-platform-table__col-amount">
                    <col class="style-profit-platform-table__col-qty">
                    <col class="style-profit-platform-table__col-amount">
                    <col class="style-profit-platform-table__col-fob">
                    <col class="style-profit-platform-table__col-gross">
                </colgroup>
                <thead>
                    <tr>
                        <th class="style-profit-platform-table__platform text-left">Platform</th>
                        <th class="text-right">Sold Qty</th>
                        <th class="text-right">Sold Amount</th>
                        <th class="text-right">Refund Qty</th>
                        <th class="text-right">Refund Amount</th>
                        <th class="text-right">Net Qty</th>
                        <th class="text-right">Net Amount</th>
                        <th class="text-right">FOB Amount</th>
                        <th class="text-right">Gross Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($platforms as $platform)
                        @php $platformFob = $platform['fob'] ?? []; @endphp
                        <tr>
                            <td class="style-profit-platform-table__platform font-medium text-slate-800 dark:text-slate-100">{{ $platform['label'] }}</td>
                            <td class="tabular-nums text-right">{{ number_format((int) $platform['sold_qty']) }}</td>
                            <td class="tabular-nums text-right">£{{ number_format((float) $platform['sold_amount'], 2) }}</td>
                            <td class="tabular-nums text-right">{{ number_format((int) $platform['refund_qty']) }}</td>
                            <td class="tabular-nums text-right">£{{ number_format((float) $platform['refund_amount'], 2) }}</td>
                            <td class="tabular-nums text-right">{{ number_format((int) $platform['net_qty']) }}</td>
                            <td class="tabular-nums text-right">£{{ number_format((float) $platform['net_amount'], 2) }}</td>
                            <td class="tabular-nums text-right text-[11px] leading-snug">
                                <span class="block">{{ $platformFob['current_fob_usd'] ?? '—' }}</span>
                                <span class="block text-slate-500 dark:text-slate-400">{{ $platformFob['current_fob_gbp'] ?? '—' }}</span>
                            </td>
                            <td class="tabular-nums text-right">
                                <span @class([
                                    'font-semibold',
                                    'text-emerald-700 dark:text-emerald-300' => ($platformFob['status'] ?? '') === 'profit',
                                    'text-rose-700 dark:text-rose-300' => ($platformFob['status'] ?? '') === 'loss',
                                    'text-slate-700 dark:text-slate-200' => ($platformFob['status'] ?? '') === 'break_even',
                                ])>{{ $platformFob['profit_amount_formatted'] ?? '£0.00' }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
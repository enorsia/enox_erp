@extends('layouts.app')

@section('title', 'Style Performance')

@section('content')
    @php
        $defaultPeriod = \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD;
        $labelOnlyColumns = ['po_style_number', 'ecom_sku'];
        $metricSortColumns = [
            'po_style_number' => 'Style Number',
            'ecom_sku' => 'Ecom SKU',
            'sold_qty' => 'Sold Qty',
            'sold_amount' => 'Sold Amount',
            'refund_qty' => 'Refund Qty',
            'refund_amount' => 'Refund Amount',
            'net_qty' => 'Net Qty',
            'net_amount' => 'Net Amount',
        ];
        $activePeriod = $data['period'] ?? $defaultPeriod;
        $rowTotal = $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? (int) $rows->total() : 0;
        $periodLabel = $data['periodLabel'] ?? 'Lifetime';
        $sortUrl = function (string $column) use ($sortBy, $sortDir, $data): string {
            $nextDir = ($sortBy === $column && $sortDir === 'desc') ? 'asc' : 'desc';

            return request()->fullUrlWithQuery(array_filter([
                ...($data['filterQuery'] ?? []),
                'sort' => $column,
                'dir' => $nextDir,
                'page' => null,
            ], fn ($value) => $value !== null && $value !== []));
        };
    @endphp

    <div id="ecom-tracker-dashboard-content" class="etd-page etd-page--product-performance-list etd-page--ctr-summary etd-page--ctr-summary-index etd-page--style-sold etd-page--style-profit">

        <header class="etd-page-header">
            <div class="etd-page-header-bar">
                <div class="etd-page-header-main">
                    <div class="etd-page-header-left-stack etd-ctr-summary-header">
                        <h1 class="etd-ctr-summary-page-title text-xl font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2 m-0">
                            <span class="w-8 h-8 bg-accent-400/15 rounded-lg flex items-center justify-center shrink-0" aria-hidden="true">
                                <svg class="w-4 h-4 text-accent-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            Style Performance
                        </h1>
                        <p class="etd-ctr-summary-page-caption text-[12px] leading-snug text-slate-500 dark:text-slate-400 mt-0.5 mb-0 pl-10">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ $periodLabel }}</span>
                            <span class="text-slate-400 dark:text-slate-500">({{ $data['rangeLabel'] ?? '' }})</span>
                            <span class="text-slate-300 dark:text-slate-600" aria-hidden="true"> · </span>
                            {{ number_format($rowTotal) }} {{ $rowTotal === 1 ? 'style' : 'styles' }}
                            <span class="text-slate-300 dark:text-slate-600" aria-hidden="true"> · </span>
                            <span class="text-slate-500">Enorsia replica</span>
                        </p>
                    </div>
                </div>
                <div class="etd-page-header-toolbar">
                    <div class="etd-header-toolbar-row !overflow-visible">
                        <div class="etd-header-period-nav etd-print-hide min-w-0 max-w-full overflow-x-auto overflow-y-visible">
                            @if ($data['prevUrl'] ?? null)
                                <a href="{{ $data['prevUrl'] }}" class="etd-segmented-btn etd-date-nav-btn no-underline" aria-label="Previous period"><svg class="etd-date-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 19l-7-7 7-7"/></svg></a>
                            @endif
                            <div class="etd-segmented etd-segmented--compact" role="group" aria-label="Date range">
                                @foreach ($data['periodPresets'] ?? \App\Http\Controllers\EcommerceStyleProfitController::PERIOD_PRESETS as $periodKey => $periodLabelBtn)
                                    <a href="{{ ($data['periodPresetUrl'] ?? fn (string $key) => '#')($periodKey) }}"
                                       class="etd-segmented-btn {{ $activePeriod === $periodKey ? 'active' : '' }} no-underline">{{ $periodLabelBtn }}</a>
                                @endforeach
                                <button type="button"
                                        class="etd-segmented-btn js-ecom-dashboard-period-custom-toggle {{ $activePeriod === 'custom' ? 'active' : '' }}"
                                        aria-label="Custom date range">Custom</button>
                            </div>
                            <div id="ecom-dashboard-header-custom-dates"
                                 class="etd-custom-dates etd-custom-dates--header @if($activePeriod !== 'custom') etd-custom-dates--closed @endif"
                                 data-etd-date-range-single>
                                <input type="text"
                                       class="etd-flatpickr-date-range f-input etd-date-input etd-date-input--range"
                                       data-default-from="{{ $data['dateFrom'] ?? '' }}"
                                       data-default-to="{{ $data['dateTo'] ?? '' }}"
                                       placeholder="Select date range"
                                       readonly
                                       aria-label="Custom date range">
                                <input type="hidden" data-range="from" id="ecom-dashboard-header-date-from" value="{{ $data['dateFrom'] ?? '' }}">
                                <input type="hidden" data-range="to" id="ecom-dashboard-header-date-to" value="{{ $data['dateTo'] ?? '' }}">
                                <button type="button" class="etd-header-btn etd-header-btn--primary etd-pill-apply js-ecom-dashboard-header-custom-apply">Apply</button>
                            </div>
                            @if ($data['nextUrl'] ?? null)
                                <a href="{{ $data['nextUrl'] }}" class="etd-segmented-btn etd-date-nav-btn no-underline" aria-label="Next period"><svg class="etd-date-nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg></a>
                            @endif
                        </div>
                        <div class="etd-header-toolbar-icon-group etd-header-toolbar-icon-group--actions">
                            @can('ecommerce.style_profit.export')
                                <div class="group relative inline-flex etd-print-hide js-style-profit-export-dropdown">
                                    <button type="button"
                                            class="etd-header-btn etd-topbar-btn--export js-style-profit-export-dropdown-toggle max-md:!min-w-0 max-md:px-2.5"
                                            aria-haspopup="menu"
                                            aria-expanded="false"
                                            aria-controls="style-profit-export-menu">
                                        <svg class="etd-header-btn-icon max-md:mr-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span class="etd-header-btn-text max-md:!inline">Export</span>
                                        <svg class="ml-0.5 h-3.5 w-3.5 shrink-0 opacity-85 transition-transform duration-150 group-[.is-export-menu-open]:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div id="style-profit-export-menu"
                                         class="js-style-profit-export-menu fixed z-50 min-w-[11.5rem] rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-600 dark:bg-slate-800 dark:shadow-black/35"
                                         role="menu"
                                         hidden>
                                        <a href="{{ $data['exportSummaryUrl'] ?? '#' }}"
                                           class="block rounded-md px-2.5 py-2 text-[13px] font-medium leading-snug text-slate-700 no-underline hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700"
                                           role="menuitem"
                                           title="One row per style (totals only)">
                                            Export summary
                                        </a>
                                        <a href="{{ $data['exportGroupedUrl'] ?? '#' }}"
                                           class="block rounded-md px-2.5 py-2 text-[13px] font-medium leading-snug text-slate-700 no-underline hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700"
                                           role="menuitem"
                                           title="Excel: total per style; platform rows hidden until you click + on the left">
                                            Export by platform
                                        </a>
                                    </div>
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </header>

        @if (filled($connectionError ?? null))
            <div class="mx-4 mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-100">
                {{ $connectionError }}
            </div>
        @endif

        @include('ecommerce.style_profit.filter-bar')

        <div class="etd-panel etd-print-unit etd-ctr-summary-list">
            <div class="etd-ctr-summary-table-scroll overflow-x-auto" tabindex="0">
                <table class="etd-table etd-table--ctr-summary etd-table--style-profit w-full text-[13px] border-collapse">
                    <thead>
                        <tr>
                            <th class="whitespace-nowrap etd-ctr-summary-col--expand" scope="col" aria-label="Row details">
                                <span class="style-profit-expand-col-heading text-slate-400 dark:text-slate-500" aria-hidden="true" title="Details">
                                    <svg class="h-[1.125rem] w-[1.125rem] shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/>
                                    </svg>
                                </span>
                            </th>
                            @foreach ($metricSortColumns as $sortKey => $sortLabel)
                                @php $isActiveSort = ($sortBy ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT) === $sortKey; @endphp
                                <th @class([
                                    'whitespace-nowrap',
                                    'etd-ctr-summary-col--label' => in_array($sortKey, ['po_style_number', 'ecom_sku'], true),
                                    'etd-ctr-summary-col--num' => ! in_array($sortKey, ['po_style_number', 'ecom_sku'], true),
                                ])>
                                    @if (in_array($sortKey, $labelOnlyColumns, true))
                                        <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $sortLabel }}</span>
                                    @else
                                        <span class="inline-flex items-center justify-center gap-0.5 w-full min-w-0">
                                            <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $sortLabel }}</span>
                                            <a href="{{ $sortUrl($sortKey) }}"
                                               class="inline-flex flex-col items-center justify-center leading-none gap-px shrink-0 p-0.5 rounded transition-colors
                                                    {{ $isActiveSort
                                                        ? 'text-slate-700 dark:text-slate-200'
                                                        : 'text-slate-400/90 dark:text-slate-500 hover:text-slate-500 dark:hover:text-slate-400' }}"
                                               aria-label="Sort by {{ $sortLabel }}"
                                               @if ($isActiveSort) aria-sort="{{ $sortDir === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                                <svg @class([
                                                    'w-3 h-3 transition-colors',
                                                    'text-accent-600 dark:text-accent-300' => $isActiveSort && $sortDir === 'asc',
                                                    'text-slate-300/80 dark:text-slate-600' => ! $isActiveSort || $sortDir !== 'asc',
                                                ]) viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 2.5 10 8H2L6 2.5z"/></svg>
                                                <svg @class([
                                                    'w-3 h-3 transition-colors',
                                                    'text-accent-600 dark:text-accent-300' => $isActiveSort && $sortDir === 'desc',
                                                    'text-slate-300/80 dark:text-slate-600' => ! $isActiveSort || $sortDir !== 'desc',
                                                ]) viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 9.5 2 4h8L6 9.5z"/></svg>
                                            </a>
                                        </span>
                                    @endif
                                </th>
                            @endforeach
                            <th class="whitespace-nowrap etd-ctr-summary-col--num">FOB Amount</th>
                            @php $isActiveProfitSort = ($sortBy ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT) === 'profit_amount'; @endphp
                            <th class="whitespace-nowrap etd-ctr-summary-col--num">
                                <span class="inline-flex items-center justify-center gap-0.5 w-full min-w-0">
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">Gross Amount</span>
                                    <a href="{{ $sortUrl('profit_amount') }}"
                                       class="inline-flex flex-col items-center justify-center leading-none gap-px shrink-0 p-0.5 rounded transition-colors
                                            {{ $isActiveProfitSort
                                                ? 'text-slate-700 dark:text-slate-200'
                                                : 'text-slate-400/90 dark:text-slate-500 hover:text-slate-500 dark:hover:text-slate-400' }}"
                                       aria-label="Sort by Gross Amount"
                                       @if ($isActiveProfitSort) aria-sort="{{ $sortDir === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                        <svg @class([
                                            'w-3 h-3 transition-colors',
                                            'text-accent-600 dark:text-accent-300' => $isActiveProfitSort && $sortDir === 'asc',
                                            'text-slate-300/80 dark:text-slate-600' => ! $isActiveProfitSort || $sortDir !== 'asc',
                                        ]) viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 2.5 10 8H2L6 2.5z"/></svg>
                                        <svg @class([
                                            'w-3 h-3 transition-colors',
                                            'text-accent-600 dark:text-accent-300' => $isActiveProfitSort && $sortDir === 'desc',
                                            'text-slate-300/80 dark:text-slate-600' => ! $isActiveProfitSort || $sortDir !== 'desc',
                                        ]) viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M6 9.5 2 4h8L6 9.5z"/></svg>
                                    </a>
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows ?? [] as $row)
                            @php
                                $rowKey = 'style-profit-' . md5((string) $row['ecom_sku']);
                                $fob = $row['fob'] ?? [];
                            @endphp
                            <tr class="etd-ctr-summary-row style-profit-row style-profit-row-card" data-style-profit-row="{{ $rowKey }}">
                                <td class="style-profit-mobile-expand etd-ctr-summary-col etd-ctr-summary-col--expand" data-label="Expand">
                                    <button type="button"
                                            class="style-profit-expand-btn"
                                            data-target="{{ $rowKey }}"
                                            aria-expanded="false"
                                            aria-controls="{{ $rowKey }}-detail"
                                            title="Show details">
                                        <svg class="style-profit-expand-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </td>
                                <td class="style-profit-mobile-style etd-ctr-summary-col etd-ctr-summary-col--label text-[12px] font-semibold leading-snug text-slate-800 dark:text-slate-100" data-label="Style Number">{{ $row['po_style_number'] }}</td>
                                <td class="style-profit-mobile-sku etd-ctr-summary-col etd-ctr-summary-col--label font-mono text-[12px] text-slate-600 dark:text-slate-300" data-label="Ecom SKU">{{ $row['ecom_sku'] }}</td>
                                <td class="style-profit-mobile-metric etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Sold Qty">{{ number_format((int) $row['sold_qty']) }}</td>
                                <td class="style-profit-mobile-metric etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Sold Amount">£{{ number_format((float) $row['sold_amount'], 2) }}</td>
                                <td class="style-profit-mobile-metric etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Refund Qty">{{ number_format((int) $row['refund_qty']) }}</td>
                                <td class="style-profit-mobile-metric etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Refund Amount">£{{ number_format((float) $row['refund_amount'], 2) }}</td>
                                <td class="style-profit-mobile-highlight etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums font-semibold" data-label="Net Qty">{{ number_format((int) $row['net_qty']) }}</td>
                                <td class="style-profit-mobile-highlight etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums font-semibold" data-label="Net Amount">£{{ number_format((float) $row['net_amount'], 2) }}</td>
                                <td class="style-profit-mobile-highlight etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums text-[12px] leading-snug" data-label="FOB Amount">
                                    <span class="block">{{ $fob['current_fob_usd'] ?? '—' }}</span>
                                    <span class="block text-slate-500 dark:text-slate-400">{{ $fob['current_fob_gbp'] ?? '—' }}</span>
                                </td>
                                <td class="style-profit-mobile-highlight style-profit-mobile-gross etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums font-semibold" data-label="Gross Amount">
                                    <span @class([
                                        'font-semibold',
                                        'text-emerald-700 dark:text-emerald-300' => ($fob['status'] ?? '') === 'profit',
                                        'text-rose-700 dark:text-rose-300' => ($fob['status'] ?? '') === 'loss',
                                    ])>{{ $fob['profit_amount_formatted'] ?? '£0.00' }}</span>
                                </td>
                            </tr>
                            <tr id="{{ $rowKey }}-detail" class="style-profit-detail style-profit-detail-row hidden" data-style-profit-detail="{{ $rowKey }}">
                                <td colspan="11" class="style-profit-detail__td w-full max-w-full min-w-0 overflow-hidden border-t border-slate-200 bg-slate-50 p-3 sm:p-4 dark:border-slate-700 dark:bg-slate-900/80">
                                    <div class="style-profit-detail__inner box-border flex w-full max-w-full min-w-0 flex-col items-start gap-3 sm:flex-row sm:items-start sm:gap-4">
                                        <div class="h-28 w-28 shrink-0">
                                            @if (!empty($row['image_url']))
                                                <a href="{{ $row['image_url_full'] ?? $row['image_url'] }}"
                                                   data-fancybox="gallery-style-profit-{{ $rowKey }}"
                                                   data-caption="{{ $row['po_style_number'] }} · {{ $row['ecom_sku'] }}"
                                                   class="style-profit-product-image-link block h-28 w-28 overflow-hidden rounded-lg border border-slate-200 bg-white transition-all duration-150 hover:scale-105 hover:shadow-md dark:border-slate-600 dark:bg-slate-800"
                                                   title="View larger image">
                                                    <img src="{{ $row['image_url'] }}"
                                                         alt="{{ $row['po_style_number'] }}"
                                                         class="style-profit-product-image h-full w-full object-cover"
                                                         loading="lazy">
                                                </a>
                                            @else
                                                <div class="flex h-28 w-28 items-center justify-center rounded-lg border border-slate-200 bg-white text-xl text-slate-400 dark:border-slate-600 dark:bg-slate-800" aria-hidden="true">—</div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 w-full flex-1">
                                            <p class="m-0 mb-2 break-words text-[13px] font-medium leading-snug sm:text-sm">
                                                @if (!empty($row['product_url']) && filled($row['product_name'] ?? null))
                                                    <a href="{{ $row['product_url'] }}" target="_blank" rel="noopener noreferrer" class="text-accent-600 dark:text-accent-300 hover:underline font-semibold">{{ $row['product_name'] }}</a>
                                                @elseif (filled($row['product_name'] ?? null))
                                                    {{ $row['product_name'] }}
                                                @else
                                                    <span class="text-slate-500">Product name unavailable</span>
                                                @endif
                                            </p>

                                            <div class="mb-4">
                                                <p class="m-0 text-[12px] font-semibold tracking-tight text-slate-700 dark:text-slate-200">FOB Cost by Production Batch</p>
                                                <p class="m-0 mb-1.5 mt-0.5 text-[11px] leading-snug text-slate-500 dark:text-slate-400">
                                                    Each batch represents the available manufactured stock at its respective FOB unit cost. Net sold quantities are calculated using FIFO (oldest production batch first).
                                                </p>
                                                @if (($fob['tiers'] ?? []) === [])
                                                    <p class="text-[12px] text-slate-500 m-0">No production FOB batches on record for this SKU.</p>
                                                @else
                                                    @include('ecommerce.style_profit.partials.fob-inline', [
                                                        'fobTiers' => $fob['tiers'] ?? [],
                                                        'fobAllocation' => $fob['allocation'] ?? [],
                                                    ])
                                                @endif
                                            </div>

                                            @php
                                                $platformFobBreakdowns = collect($row['platforms'] ?? [])->filter(
                                                    fn (array $platform): bool => (int) ($platform['net_qty'] ?? 0) !== 0
                                                        && (bool) (($platform['fob']['show_breakdown'] ?? false))
                                                        && ($platform['fob']['allocation'] ?? []) !== [],
                                                );
                                            @endphp
                                            @include('ecommerce.style_profit.partials.platform-breakdown', [
                                                'platforms' => $row['platforms'] ?? [],
                                            ])

                                            @if (($fob['has_multiple_fob_rates'] ?? false) && $platformFobBreakdowns->isNotEmpty())
                                                <div class="mt-4 hidden border-t border-slate-200/80 pt-3 sm:block dark:border-slate-700/80">
                                                    @include('ecommerce.style_profit.partials.fob-platform-net-caption')
                                                    @include('ecommerce.style_profit.partials.fob-platforms-net-inline', [
                                                        'platforms' => $platformFobBreakdowns,
                                                    ])
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="etd-ctr-summary-empty">
                                <td colspan="11" class="etd-ctr-summary-empty__cell">
                                    No styles match this date range or search.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="etd-product-performance-list__pager etd-print-hide">
                @if ($rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                    @include('ecom_activity.partials.pagination', [
                        'paginator' => $rows,
                        'itemLabel' => 'styles',
                    ])
                @endif
            </div>
        </div>
    </div>
@endsection

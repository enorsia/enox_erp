@extends('layouts.app')

@section('title', 'Style Profit')

@section('content')
    @php
        $defaultPeriod = \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD;
        $labelOnlyColumns = ['po_style_number', 'ecom_sku'];
        $metricSortColumns = [
            'po_style_number' => 'PO Style Number',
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

        @include('ecommerce.style_profit.filter-drawer')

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
                            Style Profit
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
                    <div class="etd-header-toolbar-row">
                        <div class="etd-header-period-nav etd-print-hide">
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
                            @include('ecom_tracker.partials.header-reset-button', [
                                'url' => $data['resetUrl'],
                                'active' => $filtersActive ?? false,
                            ])
                            <button type="button"
                                id="ecom-dashboard-filter-open"
                                class="etd-header-btn etd-header-btn--icon-only js-ecom-dashboard-filter-open {{ ($filtersActive ?? false) ? 'etd-header-btn--filtered' : '' }}"
                                aria-label="Filters">
                                <svg class="etd-header-btn-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                            </button>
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

        <div class="etd-panel etd-print-unit etd-ctr-summary-list">
            <div class="etd-ctr-summary-table-scroll overflow-x-auto" tabindex="0">
                <table class="etd-table etd-table--ctr-summary etd-table--style-profit w-full text-[13px] border-collapse">
                    <thead>
                        <tr>
                            <th class="whitespace-nowrap etd-ctr-summary-col--expand" aria-label="Expand"></th>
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
                            <th class="whitespace-nowrap etd-ctr-summary-col--num">Current FOB</th>
                            <th class="whitespace-nowrap etd-ctr-summary-col--label">Status</th>
                            @php $isActiveProfitSort = ($sortBy ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT) === 'profit_amount'; @endphp
                            <th class="whitespace-nowrap etd-ctr-summary-col--num">
                                <span class="inline-flex items-center justify-center gap-0.5 w-full min-w-0">
                                    <span class="text-slate-600 dark:text-slate-300 font-medium" title="Profit / Loss">P/L</span>
                                    <a href="{{ $sortUrl('profit_amount') }}"
                                       class="inline-flex flex-col items-center justify-center leading-none gap-px shrink-0 p-0.5 rounded transition-colors
                                            {{ $isActiveProfitSort
                                                ? 'text-slate-700 dark:text-slate-200'
                                                : 'text-slate-400/90 dark:text-slate-500 hover:text-slate-500 dark:hover:text-slate-400' }}"
                                       aria-label="Sort by Profit / Loss"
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
                            <tr class="etd-ctr-summary-row style-profit-row" data-style-profit-row="{{ $rowKey }}">
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--expand" data-label="Expand">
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
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--label font-mono text-[12px]" data-label="PO Style Number">{{ $row['po_style_number'] }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--label font-mono text-[12px]" data-label="Ecom SKU">{{ $row['ecom_sku'] }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Sold Qty">{{ number_format((int) $row['sold_qty']) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Sold Amount">£{{ number_format((float) $row['sold_amount'], 2) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Refund Qty">{{ number_format((int) $row['refund_qty']) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Refund Amount">£{{ number_format((float) $row['refund_amount'], 2) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Net Qty">{{ number_format((int) $row['net_qty']) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="Net Amount">£{{ number_format((float) $row['net_amount'], 2) }}</td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums text-[12px] leading-snug" data-label="Current FOB">
                                    <span class="block">{{ $fob['current_fob_usd'] ?? '—' }}</span>
                                    <span class="block text-slate-500 dark:text-slate-400">{{ $fob['current_fob_gbp'] ?? '—' }}</span>
                                </td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--label" data-label="Status">
                                    @include('ecommerce.style_profit.partials.profit-status', [
                                        'statusKey' => $fob['status'] ?? 'break_even',
                                        'label' => $fob['status_label'] ?? 'Break-even',
                                    ])
                                </td>
                                <td class="etd-ctr-summary-col etd-ctr-summary-col--num tabular-nums" data-label="P/L">
                                    <span @class([
                                        'font-medium',
                                        'text-emerald-700 dark:text-emerald-300' => ($fob['status'] ?? '') === 'profit',
                                        'text-rose-700 dark:text-rose-300' => ($fob['status'] ?? '') === 'loss',
                                    ])>{{ $fob['profit_amount_formatted'] ?? '£0.00' }}</span>
                                </td>
                            </tr>
                            <tr id="{{ $rowKey }}-detail" class="style-profit-detail hidden" data-style-profit-detail="{{ $rowKey }}">
                                <td colspan="12" class="style-profit-detail__cell">
                                    <div class="style-profit-detail__layout">
                                        <div class="style-profit-detail__media">
                                            @if (!empty($row['image_url']))
                                                <img src="{{ $row['image_url'] }}" alt="" class="style-profit-detail__image" loading="lazy">
                                            @else
                                                <div class="style-profit-detail__image style-profit-detail__image--placeholder" aria-hidden="true">—</div>
                                            @endif
                                        </div>
                                        <div class="style-profit-detail__body min-w-0 flex-1">
                                            <p class="style-profit-detail__title m-0 mb-2">
                                                @if (!empty($row['product_url']) && filled($row['product_name'] ?? null))
                                                    <a href="{{ $row['product_url'] }}" target="_blank" rel="noopener noreferrer" class="text-accent-600 dark:text-accent-300 hover:underline font-semibold">{{ $row['product_name'] }}</a>
                                                @elseif (filled($row['product_name'] ?? null))
                                                    {{ $row['product_name'] }}
                                                @else
                                                    <span class="text-slate-500">Product name unavailable</span>
                                                @endif
                                            </p>

                                            <div class="style-profit-detail__section mb-4">
                                                <p class="style-profit-detail__section-title m-0 mb-1.5 text-[12px] font-semibold text-slate-700 dark:text-slate-200">FOB tiers (FIFO stock)</p>
                                                @if (($fob['tiers'] ?? []) === [])
                                                    <p class="text-[12px] text-slate-500 m-0">No FOB tiers found for this SKU.</p>
                                                @else
                                                    <div class="style-profit-fob-inline" role="list" aria-label="FOB tiers and net allocation">
                                                        @foreach ($fob['tiers'] as $tier)
                                                            <span class="style-profit-fob-inline__chip style-profit-fob-inline__chip--tier" role="listitem">
                                                                <span class="style-profit-fob-inline__range tabular-nums">Qty {{ $tier['range_label'] }}</span>
                                                                <span class="style-profit-fob-inline__arrow" aria-hidden="true">→</span>
                                                                <span class="style-profit-fob-inline__rates">{{ $tier['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $tier['display_gbp'] }}</span>
                                                            </span>
                                                        @endforeach
                                                        @if (($fob['allocation'] ?? []) !== [])
                                                            <span class="style-profit-fob-inline__divider" aria-hidden="true">|</span>
                                                            <span class="style-profit-fob-inline__net-label">Net</span>
                                                            @foreach ($fob['allocation'] as $line)
                                                                <span class="style-profit-fob-inline__chip style-profit-fob-inline__chip--alloc" role="listitem">
                                                                    <span class="font-medium tabular-nums">{{ $line['qty'] }}×</span>
                                                                    <span class="style-profit-fob-inline__rates">{{ $line['display_usd'] }}<span class="text-slate-400 dark:text-slate-500">/</span>{{ $line['display_gbp'] }}</span>
                                                                </span>
                                                            @endforeach
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            @if (($row['platforms'] ?? []) === [])
                                                <p class="text-[12px] text-slate-500 m-0">No platform breakdown for this style.</p>
                                            @else
                                                <div class="overflow-x-auto">
                                                    <table class="style-profit-platform-table w-full text-[12px] border-collapse">
                                                        <thead>
                                                            <tr>
                                                                <th class="text-left">Platform</th>
                                                                <th class="text-right">Sold Qty</th>
                                                                <th class="text-right">Sold Amount</th>
                                                                <th class="text-right">Refund Qty</th>
                                                                <th class="text-right">Refund Amount</th>
                                                                <th class="text-right">Net Qty</th>
                                                                <th class="text-right">Net Amount</th>
                                                                <th class="text-right">FOB</th>
                                                                <th class="text-left">Status</th>
                                                                <th class="text-right" title="Profit / Loss">P/L</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($row['platforms'] as $platform)
                                                                @php $platformFob = $platform['fob'] ?? []; @endphp
                                                                <tr>
                                                                    <td>{{ $platform['label'] }}</td>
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
                                                                    <td>
                                                                        @include('ecommerce.style_profit.partials.profit-status', [
                                                                            'statusKey' => $platformFob['status'] ?? 'break_even',
                                                                            'label' => $platformFob['status_label'] ?? 'Break-even',
                                                                        ])
                                                                    </td>
                                                                    <td class="tabular-nums text-right">
                                                                        <span @class([
                                                                            'font-medium',
                                                                            'text-emerald-700 dark:text-emerald-300' => ($platformFob['status'] ?? '') === 'profit',
                                                                            'text-rose-700 dark:text-rose-300' => ($platformFob['status'] ?? '') === 'loss',
                                                                        ])>{{ $platformFob['profit_amount_formatted'] ?? '£0.00' }}</span>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="etd-ctr-summary-empty">
                                <td colspan="12" class="etd-ctr-summary-empty__cell">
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

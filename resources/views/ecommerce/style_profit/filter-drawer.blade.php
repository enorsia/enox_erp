@php
    $activePeriod = $data['period'] ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD;
    $defaultPeriod = \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD;
    $drawerResetUrl = $data['drawerResetUrl'] ?? ($data['resetUrl'] ?? route('admin.ecommerce.style-profit.index'));
    $periodPresetUrl = $data['periodPresetUrl'] ?? null;
    $periodLabels = \App\Http\Controllers\EcommerceStyleProfitController::PERIOD_PRESETS;
@endphp

<div id="ecom-dashboard-filter-backdrop" class="etd-filter-panel__backdrop etd-filter-panel--closed js-ecom-dashboard-filter-close" aria-hidden="true"></div>

<div id="ecom-dashboard-filter-drawer"
     role="dialog" aria-modal="true" aria-label="Filters" aria-hidden="true"
     class="etd-filter-panel etd-filter-drawer etd-filter-panel--wide etd-filter-drawer--wide etd-filter-panel--closed">
    <div class="etd-filter-panel__handle" aria-hidden="true"></div>
    <div class="etd-filter-panel__header">
        <div class="etd-filter-panel__title-wrap">
            <span class="etd-filter-panel__icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
            </span>
            <div>
                <p class="etd-filter-panel__title">Filters</p>
                <p class="etd-filter-panel__subtitle">Date range and PO style / Ecom SKU search</p>
            </div>
        </div>
        <button type="button" class="etd-filter-panel__close js-ecom-dashboard-filter-close" aria-label="Close filters">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <form method="GET" action="{{ $data['filterFormAction'] ?? route('admin.ecommerce.style-profit.index') }}" class="etd-filter-panel__form">
        <input type="hidden" name="sort" value="{{ $sortBy ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT }}">
        <input type="hidden" name="dir" value="{{ $sortDir ?? 'desc' }}">
        <input type="hidden" name="period" id="ecom-dashboard-filter-period" value="{{ $activePeriod }}">
        <div class="etd-filter-panel__body etd-filter-drawer__body">
            <section class="etd-filter-period etd-filter-period--drawer-mobile etd-activity-filter-section etd-activity-filter-section--full">
                <p class="etd-activity-filter-section-title">Date range</p>
                <div class="etd-filter-period__nav">
                    @if (filled($data['prevUrl'] ?? null))
                        <a href="{{ $data['prevUrl'] }}" class="etd-filter-period__nav-btn no-underline" aria-label="Previous period">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                    @else
                        <span class="etd-filter-period__nav-btn is-disabled" aria-disabled="true">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 19l-7-7 7-7"/></svg>
                        </span>
                    @endif
                    <span class="etd-filter-period__nav-label">{{ $data['periodLabel'] ?? 'Date range' }} · {{ $data['rangeLabel'] ?? '' }}</span>
                    @if (filled($data['nextUrl'] ?? null))
                        <a href="{{ $data['nextUrl'] }}" class="etd-filter-period__nav-btn no-underline" aria-label="Next period">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <span class="etd-filter-period__nav-btn is-disabled" aria-disabled="true">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    @endif
                </div>
                <div class="etd-filter-period__presets" role="group" aria-label="Date presets">
                    @foreach ($periodLabels as $periodKey => $periodLabel)
                        @if ($periodPresetUrl)
                            <a href="{{ $periodPresetUrl($periodKey) }}"
                               class="etd-filter-period__preset no-underline {{ $activePeriod === $periodKey ? 'is-active' : '' }}">{{ $periodLabel }}</a>
                        @endif
                    @endforeach
                    <button type="button"
                            class="etd-filter-period__preset js-ecom-dashboard-drawer-custom-preset {{ $activePeriod === 'custom' ? 'is-active' : '' }}"
                            data-period="custom">Custom range</button>
                </div>
                <div id="ecom-dashboard-drawer-custom-dates"
                     class="etd-date-range etd-filter-period__custom etd-activity-filter-grid @if($activePeriod !== 'custom') etd-filter-period__custom--closed @endif"
                     data-etd-date-range>
                    <label class="etd-filter-compact-field" for="style-profit-filter-date-from">
                        <span class="etd-filter-compact-label">From</span>
                        <input type="text"
                               id="style-profit-filter-date-from"
                               name="date_from"
                               value="{{ $data['dateFrom'] ?? '' }}"
                               data-range="from"
                               data-default="{{ $data['dateFrom'] ?? '' }}"
                               placeholder="Select date"
                               readonly
                               @disabled($activePeriod !== 'custom')
                               class="etd-flatpickr-date etd-filter-input etd-filter-input--sm w-full">
                    </label>
                    <label class="etd-filter-compact-field" for="style-profit-filter-date-to">
                        <span class="etd-filter-compact-label">To</span>
                        <input type="text"
                               id="style-profit-filter-date-to"
                               name="date_to"
                               value="{{ $data['dateTo'] ?? '' }}"
                               data-range="to"
                               data-default="{{ $data['dateTo'] ?? '' }}"
                               placeholder="Select date"
                               readonly
                               @disabled($activePeriod !== 'custom')
                               class="etd-flatpickr-date etd-filter-input etd-filter-input--sm w-full">
                    </label>
                </div>
            </section>

            <hr class="etd-filter-divider"/>

            <section class="etd-activity-filter-section etd-activity-filter-section--full">
                <p class="etd-activity-filter-section-title">Search</p>
                <label class="etd-filter-compact-field block" for="style-profit-filter-search">
                    <span class="etd-filter-compact-label">PO style or Ecom SKU</span>
                    <input type="search"
                           id="style-profit-filter-search"
                           name="search"
                           value="{{ $search ?? '' }}"
                           maxlength="200"
                           placeholder="Search PO style / SKU"
                           autocomplete="off"
                           spellcheck="false"
                           class="etd-filter-input etd-filter-input--sm w-full">
                </label>
            </section>
        </div>
        <div class="etd-filter-panel__footer">
            <a href="{{ $drawerResetUrl }}" class="etd-filter-panel__reset">Reset</a>
            <button type="submit" class="etd-filter-panel__apply">Apply filters</button>
        </div>
    </form>
</div>
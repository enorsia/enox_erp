@php
    $activePeriod = $data['period'] ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD;
    $searchResetUrl = route('admin.ecommerce.style-performance.index', array_filter([
        'period' => $activePeriod !== \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_PERIOD ? $activePeriod : null,
        'date_from' => $activePeriod === 'custom' ? ($data['dateFrom'] ?? null) : null,
        'date_to' => $activePeriod === 'custom' ? ($data['dateTo'] ?? null) : null,
        'sort' => ($sortBy ?? '') !== \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT ? ($sortBy ?? null) : null,
        'dir' => ($sortDir ?? 'desc') !== 'desc' ? ($sortDir ?? null) : null,
    ]));
@endphp
<div class="etd-style-profit-search-card etd-print-hide mb-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
    <form method="GET"
          action="{{ $data['filterFormAction'] ?? route('admin.ecommerce.style-performance.index') }}"
          class="flex flex-col gap-3 sm:flex-row sm:items-end sm:gap-3">
        <input type="hidden" name="sort" value="{{ $sortBy ?? \App\Http\Controllers\EcommerceStyleProfitController::DEFAULT_SORT }}">
        <input type="hidden" name="dir" value="{{ $sortDir ?? 'desc' }}">
        <input type="hidden" name="period" value="{{ $activePeriod }}">
        @if ($activePeriod === 'custom')
            <input type="hidden" name="date_from" value="{{ $data['dateFrom'] ?? '' }}">
            <input type="hidden" name="date_to" value="{{ $data['dateTo'] ?? '' }}">
        @endif
        <div class="min-w-0 flex-1">
            <p class="mb-2 text-[10px] font-semibold uppercase tracking-[1.2px] text-slate-400 dark:text-slate-500">Search</p>
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/>
                </svg>
                <input type="search"
                       id="style-profit-filter-search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       maxlength="200"
                       placeholder="Search Style or Ecom SKU…"
                       autocomplete="off"
                       spellcheck="false"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-[13px] text-slate-700 placeholder-slate-400 transition-colors focus:border-accent-400 focus:outline-none dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200 dark:placeholder-slate-500">
            </div>
        </div>
        <div class="flex w-full shrink-0 gap-2.5 sm:w-auto">
            <a href="{{ $searchResetUrl }}"
               class="flex-1 rounded-lg border border-slate-200 bg-slate-50 py-2.5 text-center text-[13px] font-medium text-slate-500 transition-colors no-underline hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 dark:hover:bg-slate-600 sm:flex-initial sm:px-5">
                Reset
            </a>
            <button type="submit"
                    class="flex-[2] rounded-lg bg-accent-400 py-2.5 text-[13px] font-semibold text-white transition-colors hover:bg-accent-600 sm:flex-initial sm:px-6">
                Search
            </button>
        </div>
    </form>
</div>

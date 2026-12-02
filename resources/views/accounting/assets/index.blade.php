@extends('layouts.app')

@section('title', 'Fixed assets')

@section('content')
@php
    $activeFilters = collect([request('acc_office_id'), request('category_id'), request('status'), request('q')])->filter(fn ($v) => $v !== null && $v !== '')->count();
    $chipQuery = fn (array $except) => array_filter([
        'acc_office_id' => in_array('acc_office_id', $except, true) ? null : request('acc_office_id'),
        'category_id' => in_array('category_id', $except, true) ? null : request('category_id'),
        'status' => in_array('status', $except, true) ? null : request('status'),
        'q' => in_array('q', $except, true) ? null : request('q'),
    ], fn ($v) => $v !== null && $v !== '');
    $officeName = $offices->firstWhere('id', (int) request('acc_office_id'))?->name;
    $categoryLabel = null;
    if (request('acc_office_id') && request('category_id') && isset($categoryTreesByOffice[(int) request('acc_office_id')])) {
        $categoryMatch = collect($categoryTreesByOffice[(int) request('acc_office_id')])->firstWhere('id', (int) request('category_id'));
        $categoryLabel = is_array($categoryMatch) ? ($categoryMatch['label'] ?? null) : null;
    }
    $statusLabels = [
        'active' => 'Active',
        'fully_depreciated' => 'Fully depreciated',
        'disposed' => 'Disposed',
    ];
@endphp

<div
    x-data="{
        drawerOpen: false,
        categoriesByOffice: @js($categoryTreesByOffice),
        officeId: @js(request('acc_office_id') ? (string) request('acc_office_id') : ''),
        categoryId: @js(request('category_id') ? (string) request('category_id') : ''),
        onOfficeChange() {
            const opts = this.categoriesByOffice[this.officeId] || [];
            const valid = opts.some(o => String(o.id) === String(this.categoryId));
            if (! valid) {
                this.categoryId = '';
            }
            this.rebuildCategorySelect();
        },
        rebuildCategorySelect() {
            const el = this.$refs.categorySelect;
            if (! el) {
                return;
            }
            if (el.tomselect) {
                el.tomselect.destroy();
                el.tomselect = null;
            }
            el.innerHTML = '';
            const hasOffice = Boolean(this.officeId);
            el.dataset.placeholder = hasOffice ? 'All categories' : 'Select office first';
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = hasOffice ? 'All categories' : 'Select office first';
            el.appendChild(placeholder);
            if (hasOffice && this.categoriesByOffice[this.officeId]) {
                this.categoriesByOffice[this.officeId].forEach((o) => {
                    const opt = document.createElement('option');
                    opt.value = o.id;
                    opt.textContent = o.label;
                    if (String(o.id) === String(this.categoryId)) {
                        opt.selected = true;
                    }
                    el.appendChild(opt);
                });
            } else {
                this.categoryId = '';
            }
            el.disabled = false;
            if (typeof window.initTomSelectElements === 'function') {
                window.initTomSelectElements(el);
            }
            if (el.tomselect) {
                if (hasOffice) {
                    el.tomselect.enable();
                } else {
                    el.tomselect.disable();
                }
                el.tomselect.on('change', (val) => {
                    this.categoryId = val || '';
                });
                if (this.categoryId && hasOffice) {
                    el.tomselect.setValue(this.categoryId, true);
                } else {
                    el.tomselect.clear(true);
                }
            }
        },
        initFilterSelects() {
            this.$nextTick(() => {
                const officeEl = this.$refs.officeSelect;
                if (officeEl?.tomselect) {
                    officeEl.tomselect.on('change', (val) => {
                        this.officeId = val || '';
                        this.onOfficeChange();
                    });
                } else if (officeEl) {
                    officeEl.addEventListener('change', (e) => {
                        this.officeId = e.target.value;
                        this.onOfficeChange();
                    });
                }
                this.rebuildCategorySelect();
            });
        },
    }"
    x-init="initFilterSelects()"
    @keydown.escape.window="drawerOpen = false">

    <div x-show="drawerOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="drawerOpen = false"
         class="fixed inset-0 bg-black/25 dark:bg-black/50 z-[200]" style="display:none;"></div>

    <div x-show="drawerOpen"
         x-transition:enter="transition ease-out duration-250" x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
         class="fixed top-0 right-0 bottom-0 w-full sm:w-[340px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 flex flex-col z-[201] shadow-2xl"
         style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
            <div class="flex items-center gap-2 text-[15px] font-semibold text-slate-800 dark:text-slate-100">
                <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                Filters
            </div>
            <button type="button" @click="drawerOpen = false" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="get" action="{{ route('admin.accounting.assets.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5 text-[13px]">
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Office</p>
                    <select name="acc_office_id" x-ref="officeSelect" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All offices">
                        <option value="">All</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected((int) request('acc_office_id') === $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Category</p>
                    <select name="category_id" x-ref="categorySelect" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700"
                            data-placeholder="{{ request('acc_office_id') ? 'All categories' : 'Select office first' }}">
                        <option value="">{{ request('acc_office_id') ? 'All categories' : 'Select office first' }}</option>
                        @if (request('acc_office_id') && isset($categoryTreesByOffice[(int) request('acc_office_id')]))
                            @foreach ($categoryTreesByOffice[(int) request('acc_office_id')] as $option)
                                <option value="{{ $option['id'] }}" @selected((int) request('category_id') === (int) $option['id'])>{{ $option['label'] }}</option>
                            @endforeach
                        @endif
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1.5">Filters by the source capex expense category (tree includes child items).</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Status</p>
                    <select name="status" class="tom-select w-full text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700" data-placeholder="All statuses">
                        <option value="">All</option>
                        @foreach ($statusLabels as $val => $label)
                            <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] font-semibold tracking-[1.2px] uppercase text-slate-400 dark:text-slate-500 mb-2">Search</p>
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Asset name, reference, category…"
                               class="w-full pl-8 pr-3 py-2 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400 transition-colors"/>
                    </div>
                </div>
            </div>
            <div class="flex gap-2.5 px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex-shrink-0">
                <a href="{{ route('admin.accounting.assets.index') }}" class="flex-1 py-2.5 text-[13px] text-center border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-600 transition-colors font-medium">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Fixed assets</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Capitalized capex payments and depreciation schedules.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap justify-end">
                <button type="button" @click="drawerOpen = true"
                        class="flex items-center gap-2 px-3.5 py-2 text-[13px] border rounded-lg transition-colors {{ $activeFilters > 0 ? 'border-accent-200 bg-accent-400/10 text-accent-600 dark:text-accent-200' : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 4h18M7 8h10M11 12h2"/></svg>
                    Filters
                    @if ($activeFilters > 0)
                        <span class="bg-accent-400 text-white text-[9px] font-semibold min-w-[16px] h-4 rounded-full flex items-center justify-center px-1">{{ $activeFilters }}</span>
                    @endif
                </button>
                @can('accounting.assets.post_depreciation')
                    <a href="{{ route('admin.accounting.assets.post-depreciation.form') }}"
                       class="flex items-center gap-2 px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Post depreciation
                    </a>
                @endcan
            </div>
        </div>

        @if ($activeFilters > 0)
            <div class="flex flex-wrap gap-2 mb-4">
                @if (request('acc_office_id') && $officeName)
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Office:</span> {{ $officeName }}
                        <a href="{{ route('admin.accounting.assets.index', $chipQuery(['acc_office_id', 'category_id'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('category_id') && $categoryLabel)
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700 max-w-[280px]">
                        <span class="font-semibold shrink-0">Category:</span>
                        <span class="truncate">{{ $categoryLabel }}</span>
                        <a href="{{ route('admin.accounting.assets.index', $chipQuery(['category_id'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none shrink-0">&times;</a>
                    </div>
                @endif
                @if (request('status'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Status:</span> {{ $statusLabels[request('status')] ?? request('status') }}
                        <a href="{{ route('admin.accounting.assets.index', $chipQuery(['status'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
                @if (request('q'))
                    <div class="flex items-center gap-1.5 bg-accent-50 dark:bg-accent-800/40 text-accent-600 dark:text-accent-200 text-[11px] font-medium px-3 py-1 rounded-full border border-accent-100 dark:border-accent-700">
                        <span class="font-semibold">Search:</span> {{ request('q') }}
                        <a href="{{ route('admin.accounting.assets.index', $chipQuery(['q'])) }}" class="ml-0.5 opacity-60 hover:opacity-100 text-[13px] leading-none">&times;</a>
                    </div>
                @endif
            </div>
        @endif

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Created</th>
                            <th class="px-4 py-3 min-w-[160px]">Asset</th>
                            <th class="px-4 py-3">Office</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-left">Cost GBP</th>
                            <th class="px-4 py-3 text-left">NBV GBP</th>
                            <th class="px-4 py-3 text-left min-w-[220px] lg:min-w-[28rem] xl:min-w-[34rem]">Depreciation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($assets as $i => $asset)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition-colors">
                                <td class="px-4 py-3 text-slate-400 dark:text-slate-500">{{ $start + $i }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-800 dark:text-slate-100">{{ $asset->created_at?->format('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-baseline gap-1.5 min-w-0 max-w-[260px]">
                                        <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 shrink-0 whitespace-nowrap"
                                              title="Asset status">
                                            {{ $statusLabels[$asset->status] ?? ucfirst(str_replace('_', ' ', $asset->status)) }}
                                        </span>
                                        <span class="text-slate-300 dark:text-slate-600 shrink-0" aria-hidden="true">·</span>
                                        <span class="font-medium leading-snug min-w-0 truncate">
                                            @can('accounting.assets.show')
                                                <a href="{{ route('admin.accounting.assets.show', $asset) }}"
                                                   class="text-accent-600 dark:text-accent-400 hover:text-accent-700 dark:hover:text-accent-300 hover:underline"
                                                   title="{{ $asset->name }}">
                                                    {{ $asset->name }}
                                                </a>
                                            @else
                                                <span class="text-slate-800 dark:text-slate-100">{{ $asset->name }}</span>
                                            @endcan
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-700 dark:text-slate-200">{{ $asset->office->name ?? '—' }}</td>
                                <td class="px-4 py-3 max-w-[240px] text-slate-700 dark:text-slate-200">
                                    @php
                                        $catPath = $categoryPaths[$asset->id] ?? $asset->sourceExpense?->category?->name;
                                    @endphp
                                    <span class="line-clamp-2" title="{{ $catPath ?? '—' }}">{{ $catPath ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3 text-left font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $asset->capitalized_amount_gbp, 4) }}</td>
                                <td class="px-4 py-3 text-left font-mono text-slate-800 dark:text-slate-100">{{ number_format((float) $asset->nbv_gbp, 4) }}</td>
                                <td class="px-4 py-3 text-left text-slate-700 dark:text-slate-200 min-w-[220px] lg:min-w-[28rem] xl:min-w-[34rem]">
                                    @php
                                        $lifeMonths = (int) $asset->useful_life_months;
                                        $paidMonths = $asset->paidDepreciationMonthsCount();
                                        $leftMonths = $asset->depreciationMonthsRemaining();
                                        $lastLine = $asset->lastPostedDepreciationLine;
                                    @endphp
                                    <div class="flex flex-col gap-1 text-[11px] text-slate-500 dark:text-slate-400 lg:flex-row lg:flex-nowrap lg:items-center lg:gap-x-2 lg:whitespace-nowrap lg:text-[12px]">
                                        <span class="text-[13px] font-medium text-slate-800 dark:text-slate-100 shrink-0">{{ $lifeMonths }} months life</span>
                                        <span class="hidden lg:inline text-slate-300 dark:text-slate-600 shrink-0" aria-hidden="true">·</span>
                                        <span class="shrink-0">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ $paidMonths }} paid</span>
                                            <span class="text-slate-300 dark:text-slate-600 mx-1">·</span>
                                            <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $leftMonths }} left</span>
                                        </span>
                                        @if ($lastLine?->acc_expense_id)
                                            <span class="hidden lg:inline text-slate-300 dark:text-slate-600 shrink-0" aria-hidden="true">·</span>
                                            <span class="shrink-0 lg:inline">
                                                <span class="text-slate-400">Last paid:</span>
                                                @can('accounting.expenses.show')
                                                    <a href="{{ route('admin.accounting.expenses.show', $lastLine->acc_expense_id) }}"
                                                       class="text-accent-600 dark:text-accent-400 hover:underline font-mono">
                                                        #{{ $lastLine->acc_expense_id }}
                                                    </a>
                                                @else
                                                    <span class="font-mono text-slate-600 dark:text-slate-300">#{{ $lastLine->acc_expense_id }}</span>
                                                @endcan
                                                <span class="text-slate-400">({{ $lastLine->period_month->format('M Y') }})</span>
                                            </span>
                                        @elseif ($paidMonths === 0)
                                            <span class="hidden lg:inline text-slate-300 dark:text-slate-600 shrink-0" aria-hidden="true">·</span>
                                            <span class="text-slate-400 shrink-0 lg:inline">No depreciation posted yet</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-slate-400 dark:text-slate-500">
                                    No assets yet. Capitalize a capex payment from its expense page.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($assets->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-700">{{ $assets->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
@php
    $activeFilters = collect([request('acc_office_id'), request('category_id'), request('year'), request('month'), request('currency'), request('settlement'), request('q')])->filter(fn ($v) => $v !== null && $v !== '')->count();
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
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = this.officeId ? 'All' : 'Select office first';
            el.appendChild(placeholder);
            if (this.officeId && this.categoriesByOffice[this.officeId]) {
                el.disabled = false;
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
                el.disabled = true;
                this.categoryId = '';
            }
            if (this.officeId && typeof window.initTomSelectElements === 'function') {
                window.initTomSelectElements(el);
                if (el.tomselect) {
                    el.tomselect.on('change', (val) => {
                        this.categoryId = val || '';
                    });
                    if (this.categoryId) {
                        el.tomselect.setValue(this.categoryId, true);
                    }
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
    <div x-show="drawerOpen" @click="drawerOpen = false" class="fixed inset-0 bg-black/25 dark:bg-black/50 z-[200]" style="display:none;"></div>
    <div x-show="drawerOpen" class="fixed top-0 right-0 bottom-0 w-full sm:w-[340px] bg-white dark:bg-slate-800 border-l border-slate-200 dark:border-slate-700 flex flex-col z-[201] shadow-2xl" style="display:none;">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <span class="text-[15px] font-semibold">Filters</span>
            <button type="button" @click="drawerOpen = false" class="w-8 h-8 rounded-lg border flex items-center justify-center">×</button>
        </div>
        <form method="get" action="{{ route('admin.accounting.expenses.index') }}" class="flex-1 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4 text-[13px]">
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Office</p>
                    <select name="acc_office_id" x-ref="officeSelect" class="tom-select w-full f-input" data-placeholder="All offices">
                        <option value="">All</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected((int) request('acc_office_id') === $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Category</p>
                    <select name="category_id" x-ref="categorySelect" class="tom-select w-full f-input"
                            @disabled(! request('acc_office_id'))
                            data-placeholder="Select office first">
                        <option value="">{{ request('acc_office_id') ? 'All' : 'Select office first' }}</option>
                        @if (request('acc_office_id') && isset($categoryTreesByOffice[(int) request('acc_office_id')]))
                            @foreach ($categoryTreesByOffice[(int) request('acc_office_id')] as $option)
                                <option value="{{ $option['id'] }}" @selected((int) request('category_id') === (int) $option['id'])>{{ $option['label'] }}</option>
                            @endforeach
                        @endif
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1.5">Choose an office to load its category tree. Groups include all line items underneath.</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Year</p>
                    <select name="year" class="tom-select w-full f-input">
                        <option value="">All</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) request('year') === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Month</p>
                    <select name="month" class="tom-select w-full f-input">
                        <option value="">All</option>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected((int) request('month') === (int) $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Currency</p>
                    <select name="currency" class="tom-select w-full f-input">
                        <option value="">All</option>
                        @foreach ($currencies as $code)
                            <option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Settlement</p>
                    <select name="settlement" class="tom-select w-full f-input">
                        <option value="">All</option>
                        @foreach ($settlements as $val => $label)
                            <option value="{{ $val }}" @selected(request('settlement') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="text-[10px] uppercase text-slate-400 mb-2">Search</p>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Reference, notes, category…" class="w-full f-input"/>
                </div>
            </div>
            <div class="flex gap-2 px-5 py-4 border-t">
                <a href="{{ route('admin.accounting.expenses.index') }}" class="flex-1 py-2.5 text-center border rounded-lg text-slate-500">Reset</a>
                <button type="submit" class="flex-[2] py-2.5 rounded-lg bg-accent-400 text-white font-semibold">Apply</button>
            </div>
        </form>
    </div>

    <div class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Expenses</h1>
                <p class="text-sm text-slate-400">Recorded payments with GBP and BDT conversion.</p>
            </div>
            <div class="flex gap-2">
                <button type="button" @click="drawerOpen = true" class="px-3.5 py-2 text-[13px] border rounded-lg font-medium {{ $activeFilters ? 'border-accent-200 bg-accent-400/10 text-accent-600' : '' }}">Filters</button>
                @can('accounting.expenses.create')
                    <a href="{{ route('admin.accounting.expenses.create') }}" class="px-4 py-2 text-sm rounded-xl bg-accent-400 text-white font-semibold">Record expense</a>
                @endcan
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3 mb-5">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4">
                <p class="text-[10px] uppercase text-slate-400">Total GBP (filtered)</p>
                <p class="text-xl font-mono font-bold">{{ number_format($totalGbp ?? 0, 4) }}</p>
                <p class="text-[11px] text-slate-400 mt-1">All rows including capitalized capex</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-emerald-200/60 dark:border-emerald-800 rounded-xl p-4">
                <p class="text-[10px] uppercase text-emerald-600">Operating GBP (filtered)</p>
                <p class="text-xl font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($operatingGbp ?? 0, 4) }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Excludes capitalized capex; includes depreciation</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Office</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-right">Original</th>
                            <th class="px-4 py-3 text-right">GBP</th>
                            <th class="px-4 py-3 text-right">BDT</th>
                            <th class="px-4 py-3 w-32 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse ($expenses as $i => $row)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 text-slate-400">{{ $start + $i }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row->expense_date->format('d M Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $row->category->office->name ?? '—' }}</td>
                                <td class="px-4 py-3 max-w-[280px]">
                                    <span class="line-clamp-2" title="{{ $categoryPaths[$row->id] ?? $row->category?->name ?? '—' }}">{{ $categoryPaths[$row->id] ?? $row->category?->name ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $row->original_amount, 2) }} {{ $row->currency }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $row->amount_gbp, 4) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $row->amount_bdt, 4) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('accounting.expenses.show')
                                            <a href="{{ route('admin.accounting.expenses.show', $row) }}" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600" title="View">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </a>
                                        @endcan
                                        @can('accounting.expenses.edit')
                                            <a href="{{ route('admin.accounting.expenses.edit', $row) }}" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-slate-600" title="Edit">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                        @endcan
                                        @can('accounting.expenses.delete')
                                            <form method="POST" action="{{ route('admin.accounting.expenses.destroy', $row) }}" class="inline" onsubmit="return confirm('Delete this expense? It can be restored from the database if needed.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 flex items-center justify-center text-slate-400 hover:text-red-500" title="Delete">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-slate-400">No expenses yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($expenses->hasPages())
                <div class="px-4 py-3 border-t">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
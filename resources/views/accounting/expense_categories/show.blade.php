@extends('layouts.app')

@section('title', 'Category — ' . $category->name)

@section('content')
    @php
        $types = config('accounting.expense_types', []);
        $settlements = config('accounting.expense_settlements', []);
        $typeBadge = match ($category->type) {
            'capex' => 'badge-purple',
            'deposit' => 'badge-orange',
            'tax' => 'badge-red',
            'transfer' => 'badge-teal',
            'advance' => 'badge-blue',
            default => 'badge-blue',
        };
    @endphp

    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.expense-categories.index') }}" class="text-slate-400 hover:text-accent-500">Expense categories</a>
            @foreach ($breadcrumbs as $ancestor)
                <svg class="w-3 h-3 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                <a href="{{ route('admin.accounting.expense-categories.show', $ancestor) }}" class="text-slate-400 hover:text-accent-500 truncate max-w-[160px]">{{ $ancestor->name }}</a>
            @endforeach
            <svg class="w-3 h-3 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium truncate">{{ $category->name }}</span>
        </nav>

        <div class="flex items-start gap-3 mb-6 flex-wrap">
            <div class="w-12 h-12 rounded-xl bg-accent-50 dark:bg-accent-900/30 ring-2 ring-accent-200/60 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-accent-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12"/></svg>
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">{{ $category->name }}</h1>
                <div class="flex flex-wrap gap-2 mt-1.5">
                    <span class="badge-custom badge-blue font-mono text-[10px]">{{ $category->code }}</span>
                    <span class="badge-custom {{ $typeBadge }} text-[10px]">{{ $types[$category->type] ?? $category->type }}</span>
                    <span class="badge-custom badge-teal text-[10px]">{{ $settlements[$category->default_settlement] ?? $category->default_settlement }}</span>
                    @if ($category->is_active)
                        <span class="badge-custom badge-green text-[10px]">Active</span>
                    @else
                        <span class="badge-custom badge-red text-[10px]">Inactive</span>
                    @endif
                    @if ($category->is_recurring)
                        <span class="badge-custom badge-orange text-[10px]">Recurring</span>
                    @endif
                    @if ($category->isSystemFed())
                        <span class="badge-custom badge-purple text-[10px]">System fed</span>
                    @endif
                </div>
                <p class="text-[12px] text-slate-400 mt-1">
                    Office:
                    <a href="{{ route('admin.accounting.offices.show', $category->office) }}" class="text-accent-600 hover:underline">{{ $category->office->name }}</a>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5">
            <div class="space-y-5">
                <div class="section-card">
                    <div class="section-title">Category information</div>
                    <dl class="divide-y divide-slate-100 dark:divide-slate-700 text-[13px] mt-3">
                        <div class="flex justify-between py-2.5"><dt class="text-slate-500">Sort</dt><dd class="font-mono">{{ $category->sort }}</dd></div>
                        <div class="flex justify-between py-2.5"><dt class="text-slate-500">Type</dt><dd><span class="badge-custom {{ $typeBadge }}">{{ $types[$category->type] ?? $category->type }}</span></dd></div>
                        <div class="flex justify-between py-2.5"><dt class="text-slate-500">Settlement</dt><dd>{{ $settlements[$category->default_settlement] ?? $category->default_settlement }}</dd></div>
                        @if ($category->is_recurring)
                            <div class="flex justify-between py-2.5"><dt class="text-slate-500">Recurring</dt><dd>{{ number_format((float) $category->recurring_amount, 2) }} {{ $category->recurring_currency }}</dd></div>
                        @endif
                    </dl>
                </div>

                @if ($category->children->isNotEmpty())
                    <div class="section-card">
                        <div class="section-title">Child categories <span class="ml-auto text-[11px] font-normal text-slate-400">{{ $category->children->count() }}</span></div>
                        <div class="flex flex-col gap-2 mt-2">
                            @foreach ($category->children as $child)
                                <a href="{{ route('admin.accounting.expense-categories.show', $child) }}" class="flex items-center justify-between p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-accent-300 hover:bg-accent-50/50 transition-colors">
                                    <span class="text-[13px] font-medium text-slate-700">{{ $child->name }}</span>
                                    <span class="font-mono text-[11px] text-slate-400">{{ $child->code }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                @if ($category->parent)
                    <div class="section-card">
                        <div class="section-title">Parent</div>
                        <a href="{{ route('admin.accounting.expense-categories.show', $category->parent) }}" class="mt-2 flex items-center gap-2 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 transition-colors">
                            <span class="text-[13px] font-medium">{{ $category->parent->name }}</span>
                            <span class="text-[11px] font-mono text-slate-400 ml-auto">{{ $category->parent->code }}</span>
                        </a>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-slate-200 p-3 text-center">
                        <p class="text-[10px] uppercase text-slate-400">Children</p>
                        <p class="text-2xl font-bold text-accent-600">{{ $category->children->count() }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 text-center">
                        <p class="text-[10px] uppercase text-slate-400">Siblings</p>
                        <p class="text-2xl font-bold text-slate-800">{{ $siblingsCount }}</p>
                    </div>
                </div>

                <div class="section-card text-[12px] text-slate-500">
                    <p>Created {{ $category->created_at?->diffForHumans() }}</p>
                    <p class="mt-1">Updated {{ $category->updated_at?->diffForHumans() }}</p>
                </div>
            </div>
        </div>

        <div class="sticky-footer mt-5 -mx-5">
            <div class="max-w-5xl mx-auto flex justify-between gap-3 flex-wrap">
                <span class="text-xs text-slate-400">ID: {{ $category->id }}</span>
                <div class="flex gap-2">
                    <a href="{{ route('admin.accounting.expense-categories.index', ['acc_office_id' => $category->acc_office_id]) }}" class="px-4 py-2.5 text-sm border rounded-xl text-slate-600 font-medium">Back</a>
                    @can('accounting.expense_categories.edit')
                        <a href="{{ route('admin.accounting.expense-categories.edit', $category) }}" class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 text-white font-semibold">Edit</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'New voucher')

@section('content')
    @php
        $groupHints = [
            'cash' => 'Petty cash payments and receipts.',
            'bank' => 'Supplier payments and customer receipts via bank.',
            'journal' => 'Adjustments, payables, receivables, and income without cash movement.',
            'contra' => 'Move funds between cash and bank (or bank to bank).',
        ];
        $groupStyles = [
            'cash' => [
                'header' => 'bg-emerald-50/80 dark:bg-emerald-950/25',
                'icon' => 'border-emerald-200 dark:border-emerald-800/50 text-emerald-600 dark:text-emerald-400',
                'card' => 'hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:ring-emerald-400/30',
            ],
            'bank' => [
                'header' => 'bg-sky-50/80 dark:bg-sky-950/25',
                'icon' => 'border-sky-200 dark:border-sky-800/50 text-sky-600 dark:text-sky-400',
                'card' => 'hover:border-sky-300 has-[:checked]:border-sky-500 has-[:checked]:ring-sky-400/30',
            ],
            'journal' => [
                'header' => 'bg-violet-50/80 dark:bg-violet-950/25',
                'icon' => 'border-violet-200 dark:border-violet-800/50 text-violet-600 dark:text-violet-400',
                'card' => 'hover:border-violet-300 has-[:checked]:border-violet-500 has-[:checked]:ring-violet-400/30',
            ],
            'contra' => [
                'header' => 'bg-amber-50/80 dark:bg-amber-950/25',
                'icon' => 'border-amber-200 dark:border-amber-800/50 text-amber-600 dark:text-amber-400',
                'card' => 'hover:border-amber-300 has-[:checked]:border-amber-500 has-[:checked]:ring-amber-400/30',
            ],
        ];
    @endphp

    <div class="p-5 lg:p-8 max-w-5xl mx-auto">
        @include('accounting.vouchers.partials.create-steps', ['current' => 1])

        <header class="mb-8">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-accent-600 dark:text-accent-300 mb-1">Accounting · Vouchers</p>
            <h1 class="text-2xl font-semibold text-slate-800 dark:text-slate-100 tracking-tight">New voucher</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-2xl">
                Choose the office that will own this transaction, then pick the voucher type. Layout in the next step depends on the type you select.
            </p>
        </header>

        <form method="GET" action="{{ route('admin.accounting.vouchers.create.form') }}" class="space-y-8">
            <section class="section-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/60">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-accent-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Office</h2>
                            <p class="text-[12px] text-slate-500">Currency and reporting follow the office you select.</p>
                        </div>
                    </div>
                </div>
                <div class="p-5">
                    @if ($offices->isEmpty())
                        <p class="text-sm text-slate-400">No active offices configured.</p>
                    @else
                        <div class="grid sm:grid-cols-2 gap-3">
                            @foreach ($offices as $office)
                                <label
                                    class="group relative flex cursor-pointer rounded-xl border-2 border-slate-200 dark:border-slate-600 p-4 transition-all
                                    hover:border-accent-300 hover:shadow-md hover:shadow-slate-200/50 dark:hover:shadow-none
                                    has-[:checked]:border-accent-400 has-[:checked]:bg-accent-50/60 dark:has-[:checked]:bg-accent-900/15 has-[:checked]:shadow-md has-[:checked]:shadow-accent-400/10">
                                    <input type="radio" name="office_id" value="{{ $office->id }}" class="peer sr-only" required
                                        @checked(old('office_id', $offices->count() === 1 ? $office->id : null) == $office->id) />
                                    <span class="flex w-full items-start justify-between gap-3">
                                        <span>
                                            <span class="block font-semibold text-slate-800 dark:text-slate-100 group-has-[:checked]:text-accent-900 dark:group-has-[:checked]:text-accent-100">
                                                {{ $office->name }}
                                            </span>
                                            @if ($office->code)
                                                <span class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $office->code }}</span>
                                            @endif
                                        </span>
                                        <span class="shrink-0 rounded-lg bg-slate-100 dark:bg-slate-700 px-2 py-1 text-[11px] font-bold text-slate-600 dark:text-slate-200
                                            group-has-[:checked]:bg-accent-400 group-has-[:checked]:text-white">
                                            {{ $office->default_currency_code }}
                                        </span>
                                    </span>
                                    <span class="absolute top-3 right-3 h-2 w-2 rounded-full bg-accent-400 opacity-0 scale-0 transition-all peer-checked:opacity-100 peer-checked:scale-100" aria-hidden="true"></span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section>
                <div class="flex items-end justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Voucher type</h2>
                        <p class="text-[12px] text-slate-500 mt-0.5">Grouped by category — only active types are shown.</p>
                    </div>
                    @can('accounting.vouchers.types')
                        <a href="{{ route('admin.accounting.vouchers.types') }}"
                            class="text-[12px] font-medium text-accent-600 hover:text-accent-700 dark:text-accent-300 shrink-0">
                            Manage types →
                        </a>
                    @endcan
                </div>

                @if ($types->isEmpty())
                    <div class="section-card p-6 text-center text-sm text-slate-400">
                        No active voucher types. Activate types under
                        <a href="{{ route('admin.accounting.vouchers.types') }}" class="text-accent-600 font-medium">Voucher types</a>.
                    </div>
                @else
                    <div class="space-y-5">
                        @foreach ($groupOrder as $groupCode)
                            @php
                                $groupTypes = $typesByGroup->get($groupCode, collect());
                                $style = $groupStyles[$groupCode] ?? $groupStyles['journal'];
                            @endphp
                            @if ($groupTypes->isNotEmpty())
                                <div class="section-card overflow-hidden">
                                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700/80 flex flex-wrap items-center gap-3 {{ $style['header'] }}">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border flex items-center justify-center {{ $style['icon'] }}">
                                                @if ($groupCode === 'cash')
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                                @elseif ($groupCode === 'bank')
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M5 21l1-10L12 3l6 8 1 10"/></svg>
                                                @elseif ($groupCode === 'journal')
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                                @endif
                                            </span>
                                            <span>
                                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">
                                                    {{ $groupLabels[$groupCode] ?? ucfirst($groupCode) }}
                                                </span>
                                                <span class="block text-[11px] text-slate-500">{{ $groupHints[$groupCode] ?? '' }}</span>
                                            </span>
                                        </span>
                                    </div>
                                    <div class="p-4 grid sm:grid-cols-2 gap-3">
                                        @foreach ($groupTypes as $type)
                                            <label
                                                class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 dark:border-slate-600 p-3.5 transition-all
                                                hover:bg-slate-50/80 dark:hover:bg-slate-800/50 has-[:checked]:ring-2 has-[:checked]:bg-white dark:has-[:checked]:bg-slate-800 {{ $style['card'] }}">
                                                <input type="radio" name="voucher_type_id" value="{{ $type->id }}" class="mt-1" required
                                                    @checked(old('voucher_type_id') == $type->id) />
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex flex-wrap items-center gap-2">
                                                        <span class="font-semibold text-[13px] text-slate-800 dark:text-slate-100">{{ $type->name }}</span>
                                                        <span class="rounded-md bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 text-[10px] font-bold font-mono text-slate-600 dark:text-slate-300">{{ $type->prefix }}</span>
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold shadow-sm shadow-accent-400/25 transition-colors">
                    Continue
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                </button>
                <a href="{{ route('admin.accounting.vouchers.index') }}"
                    class="px-5 py-2.5 text-sm rounded-xl text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
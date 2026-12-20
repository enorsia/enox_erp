@extends('layouts.app')

@section('title', 'New voucher')

@section('content')
    @php
        $groupStyles = [
            'cash' => [
                'stripe' => 'border-l-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/10',
                'pill' => 'hover:border-emerald-400/70 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/90 dark:has-[:checked]:bg-emerald-950/25',
            ],
            'bank' => [
                'stripe' => 'border-l-sky-500 bg-sky-50/40 dark:bg-sky-950/10',
                'pill' => 'hover:border-sky-400/70 has-[:checked]:border-sky-600 has-[:checked]:bg-sky-50/90 dark:has-[:checked]:bg-sky-950/25',
            ],
            'journal' => [
                'stripe' => 'border-l-violet-500 bg-violet-50/40 dark:bg-violet-950/10',
                'pill' => 'hover:border-violet-400/70 has-[:checked]:border-violet-600 has-[:checked]:bg-violet-50/90 dark:has-[:checked]:bg-violet-950/25',
            ],
            'contra' => [
                'stripe' => 'border-l-amber-500 bg-amber-50/40 dark:bg-amber-950/10',
                'pill' => 'hover:border-amber-400/70 has-[:checked]:border-amber-600 has-[:checked]:bg-amber-50/90 dark:has-[:checked]:bg-amber-950/25',
            ],
        ];
        $checkIcon = '<svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    @endphp

    <div id="accounting-voucher-create-wizard" class="max-w-4xl mx-auto p-4 lg:p-6 pb-10">
        @include('accounting.vouchers.partials.create-steps', ['current' => 1])

        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
            <div>
                <h1 class="text-lg font-semibold text-slate-800 dark:text-slate-100">New voucher</h1>
                <p class="text-[13px] text-slate-600 dark:text-slate-400">Choose office, then choose the voucher type.</p>
            </div>
            @can('accounting.vouchers.types')
                <a href="{{ route('admin.accounting.vouchers.types') }}" class="text-[12px] font-medium text-accent-600 hover:text-accent-700 dark:text-accent-300">
                    Manage types
                </a>
            @endcan
        </div>

        <form method="POST" action="{{ route('admin.accounting.vouchers.create.form.store') }}" class="space-y-4"
            x-data="{
                officeName: '',
                officeCurrency: '',
                typeName: '',
                typePrefix: '',
                init() { this.sync(); },
                sync() {
                    const office = this.$el.querySelector('input[name=office_id]:checked');
                    const type = this.$el.querySelector('input[name=voucher_type_id]:checked');
                    const officeLabel = office?.closest('label');
                    const typeLabel = type?.closest('label');
                    this.officeName = officeLabel?.dataset.officeName ?? '';
                    this.officeCurrency = officeLabel?.dataset.officeCurrency ?? '';
                    this.typeName = typeLabel?.dataset.typeName ?? '';
                    this.typePrefix = typeLabel?.dataset.typePrefix ?? '';
                },
            }"
            @change="sync()">
            @csrf
            @if (! empty($resumeVoucherId))
                <input type="hidden" name="voucher_id" value="{{ $resumeVoucherId }}" />
            @endif
            <div class="section-card overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-700/80">
                    <p class="text-[12px] font-medium text-slate-700 dark:text-slate-300 mb-2">1. Office</p>
                    @if ($offices->isEmpty())
                        <p class="text-[13px] text-slate-500">No active offices configured.</p>
                    @else
                        <div class="voucher-launcher-offices flex flex-wrap gap-2">
                            @foreach ($offices as $office)
                                <label
                                    data-office-name="{{ $office->name }}"
                                    data-office-currency="{{ $office->default_currency_code }}"
                                    class="voucher-launcher-choice voucher-launcher-choice--office inline-flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2.5 min-h-[44px] transition-colors hover:border-slate-300 dark:hover:border-slate-500">
                                    <input type="radio" name="office_id" value="{{ $office->id }}" class="sr-only" required
                                        @checked(old('office_id', $selectedOfficeId ?? ($offices->count() === 1 ? $office->id : null)) == $office->id) />
                                    <span class="voucher-launcher-choice__check">{!! $checkIcon !!}</span>
                                    <span class="min-w-0">
                                        <span class="voucher-launcher-choice__label block text-[13px] font-medium text-slate-800 dark:text-slate-100">{{ $office->name }}</span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $office->default_currency_code }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="px-4 py-3">
                    <p class="text-[12px] font-medium text-slate-700 dark:text-slate-300 mb-2">2. Voucher type</p>

                    @if ($types->isEmpty())
                        <p class="text-[13px] text-slate-500 text-center py-4">
                            No active types —
                            <a href="{{ route('admin.accounting.vouchers.types') }}" class="text-accent-600 font-medium">activate in types list</a>.
                        </p>
                    @else
                        <div class="space-y-2">
                            @foreach ($groupOrder as $groupCode)
                                @php
                                    $groupTypes = $typesByGroup->get($groupCode, collect());
                                    $style = $groupStyles[$groupCode] ?? $groupStyles['journal'];
                                @endphp
                                @if ($groupTypes->isNotEmpty())
                                    <div class="rounded-lg border border-slate-200 dark:border-slate-700 border-l-[3px] {{ $style['stripe'] }}">
                                        <p class="px-3 pt-2 pb-1 text-[12px] font-medium text-slate-800 dark:text-slate-100">
                                            {{ $groupLabels[$groupCode] ?? ucfirst($groupCode) }}
                                        </p>
                                        <div class="voucher-launcher-types px-3 pb-2 flex flex-wrap gap-2">
                                            @foreach ($groupTypes as $type)
                                                <label
                                                    data-type-name="{{ $type->name }}"
                                                    data-type-prefix="{{ $type->prefix }}"
                                                    class="voucher-launcher-choice inline-flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2.5 min-h-[44px] text-left transition-colors {{ $style['pill'] }}">
                                                    <input type="radio" name="voucher_type_id" value="{{ $type->id }}" class="sr-only" required
                                                        @checked(old('voucher_type_id', $selectedTypeId ?? null) == $type->id) />
                                                    <span class="voucher-launcher-choice__check">{!! $checkIcon !!}</span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="voucher-launcher-choice__label block text-[13px] font-medium leading-snug text-slate-800 dark:text-slate-100">{{ $type->name }}</span>
                                                        <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400" title="Voucher prefix">{{ $type->prefix }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/40 space-y-3">
                    <div x-show="officeName && typeName" x-cloak class="voucher-launcher-summary">
                        <p class="voucher-launcher-summary__eyebrow mb-1">Your selection</p>
                        <p class="text-[13px] text-slate-700 dark:text-slate-200 leading-snug">
                            <span class="text-slate-500 dark:text-slate-400">Office:</span>
                            <span class="voucher-launcher-summary__value" x-text="officeName"></span>
                            <span class="font-mono text-[12px] text-slate-500 dark:text-slate-400" x-show="officeCurrency" x-text="'(' + officeCurrency + ')'"></span>
                            <span class="text-slate-300 dark:text-slate-600 mx-1.5" aria-hidden="true">·</span>
                            <span class="text-slate-500 dark:text-slate-400">Type:</span>
                            <span class="voucher-launcher-summary__value" x-text="typeName"></span>
                            <span class="font-mono text-[12px] font-bold text-slate-600 dark:text-slate-300" x-show="typePrefix" x-text="' ' + typePrefix"></span>
                        </p>
                    </div>
                    <div x-show="officeName && !typeName" x-cloak class="voucher-launcher-summary voucher-launcher-summary--waiting">
                        <p class="text-[13px] text-slate-600 dark:text-slate-300">
                            Office <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="officeName"></span> selected —
                            <span class="text-slate-500 dark:text-slate-400">now choose a voucher type above.</span>
                        </p>
                    </div>
                    <div x-show="!officeName" x-cloak class="voucher-launcher-summary voucher-launcher-summary--waiting">
                        <p class="text-[13px] text-slate-500 dark:text-slate-400">Select an office, then a voucher type to continue.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Continue
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
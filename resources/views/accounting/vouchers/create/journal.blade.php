@extends('layouts.app')

@section('title', $voucherType->name)

@section('content')
    <div id="accounting-voucher-create-wizard" class="max-w-5xl mx-auto p-4 lg:p-6 pb-10"
        x-data="{ step: {{ (int) ($wizardStep ?? 1) }} }">
        @include('accounting.vouchers.partials.create-steps', ['current' => ($wizardStep ?? 1) === 2 ? 3 : 2])

        @include('accounting.vouchers.create.partials.context-badges')

        <h1 class="text-lg font-semibold text-slate-800 dark:text-slate-100 mb-1">Journal — {{ $voucherType->name }}</h1>
        <p class="text-[13px] text-slate-600 dark:text-slate-400 mb-5">Draft #{{ $voucher->id }} — each step saves to the database.</p>

        <div x-show="step === 1" class="space-y-4">
            <form method="POST" action="{{ route('admin.accounting.vouchers.create.form.header-lines', $voucher) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="next" value="attachments" />
                @include('accounting.vouchers.create.partials.header-fields')
                @if ($voucherType->code === 'journal_payable')
                    @include('accounting.vouchers.create.partials.lines-journal-payable', [
                        'journalPayableCounterAccount' => $journalPayableCounterAccount ?? null,
                    ])
                @else
                    @include('accounting.vouchers.create.partials.lines-journal')
                @endif
                <div class="section-card">
                    @include('accounting.vouchers.create.partials.narration-editor')
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">
                        Save &amp; continue to attachments
                    </button>
                    <a href="{{ route('admin.accounting.vouchers.create', ['voucher' => $voucher->id]) }}"
                        class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600">Change office / type</a>
                </div>
            </form>
        </div>

        <div x-show="step === 2" x-cloak class="space-y-4">
            <form method="POST" action="{{ route('admin.accounting.vouchers.create.form.attachments', $voucher) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @include('accounting.vouchers.create.partials.attachments-card')
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.accounting.vouchers.create.form', ['voucher' => $voucher->id, 'step' => 1]) }}"
                        class="px-4 py-2 text-sm rounded-lg border border-slate-200 dark:border-slate-600">Back</a>
                    <button type="submit" class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">Save &amp; review</button>
                </div>
            </form>
        </div>
    </div>
@endsection
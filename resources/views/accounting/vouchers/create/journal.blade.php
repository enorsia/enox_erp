@extends('layouts.app')

@section('title', $voucherType->name)

@section('content')
    <div id="accounting-voucher-create-wizard" class="max-w-5xl mx-auto p-4 lg:p-6 pb-10">
        @include('accounting.vouchers.partials.create-steps', ['current' => 2])

        @include('accounting.vouchers.create.partials.context-badges')

        <h1 class="text-lg font-semibold text-slate-800 dark:text-slate-100 mb-1">Journal — {{ $voucherType->name }}</h1>
        <p class="text-[13px] text-slate-600 dark:text-slate-400 mb-5">Draft #{{ $voucher->id }}</p>

        <form method="POST" action="{{ route('admin.accounting.vouchers.create.form.header-lines', $voucher) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="next" value="review" />
            @include('accounting.vouchers.create.partials.header-fields')
            @include('accounting.vouchers.create.partials.lines-journal')
            <div class="section-card">
                @include('accounting.vouchers.create.partials.narration-editor')
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">Save &amp; review</button>
                <a href="{{ route('admin.accounting.vouchers.create', ['voucher' => $voucher->id]) }}" class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600">Change office / type</a>
            </div>
        </form>
    </div>
@endsection
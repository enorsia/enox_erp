@extends('layouts.app')

@section('title', 'Review voucher (prototype)')

@section('content')
    <div class="p-5 lg:p-6 max-w-2xl mx-auto">
        @include('accounting.vouchers.partials.create-steps', ['current' => 4])

        <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 mb-1">Review before save</h1>
        <p class="text-sm text-slate-400 mb-6">In production: validate period, rate, accounts, double-entry → save <strong>draft</strong> (no number until post).</p>

        <div class="section-card p-5 space-y-3 text-[13px]">
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Office ID</span>
                <span class="font-mono">{{ $officeId ?: '—' }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Type ID</span>
                <span class="font-mono">{{ $typeId ?: '—' }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Date</span>
                <span>{{ $voucherDate }}</span>
            </div>
            <div class="flex justify-between border-b border-slate-100 dark:border-slate-700 pb-2">
                <span class="text-slate-500">Narration</span>
                <span class="text-right max-w-[60%]">{{ $narration }}</span>
            </div>
            <div class="flex justify-between pt-1 font-semibold">
                <span>After save</span>
                <span class="badge-custom badge-amber text-[10px]">draft</span>
            </div>
            <div class="flex justify-between text-slate-500 text-[12px]">
                <span>Voucher number</span>
                <span class="italic">At posting only (BPV-2026-0001)</span>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <button type="button" disabled
                class="px-5 py-2.5 text-sm rounded-xl bg-slate-300 dark:bg-slate-600 text-white font-semibold cursor-not-allowed">
                Save draft (not wired)
            </button>
            <button type="button" disabled
                class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 text-slate-400 cursor-not-allowed">
                Save &amp; add another
            </button>
            <a href="{{ route('admin.accounting.vouchers.create') }}"
                class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300">
                New voucher (prototype)
            </a>
        </div>
    </div>
@endsection
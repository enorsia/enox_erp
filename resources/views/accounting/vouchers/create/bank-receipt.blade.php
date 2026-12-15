@extends('layouts.app')

@section('title', 'Prototype — ' . $voucherType->name)

@section('content')
    <div class="p-5 lg:p-6 max-w-4xl mx-auto" x-data="{ step: 1 }">
        @include('accounting.vouchers.partials.create-steps', ['current' => 2])

        <span class="badge-custom badge-blue text-[10px]">{{ $office->name }}</span>
        <span class="badge-custom badge-blue text-[10px] ml-1">{{ $voucherType->name }}</span>

        <h1 class="text-xl font-semibold mt-3 mb-1">Bank / cash receipt</h1>
        <p class="text-sm text-slate-400 mb-6">You enter <strong>credit</strong> lines (+ fee debits e.g. Amex). System generates <strong>debit</strong> on bank for the balance.</p>

        <div x-show="step === 1" class="section-card p-5 space-y-4">
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="text-xs text-slate-500">Date</label><input type="date" class="w-full h-10 border rounded-lg px-3" value="2026-12-08" /></div>
                <div><label class="text-xs text-slate-500">Deposit to</label><select class="tom-select w-full"><option>Lloyds - Expense Account</option></select></div>
            </div>
            <button type="button" @click="step = 2" class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Next: lines</button>
        </div>

        <div x-show="step === 2" x-cloak class="section-card p-5">
            <p class="text-sm mb-3">Example: Worldpay settlement — gross sales, processing fee, net to bank.</p>
            <table class="w-full text-[13px]">
                <thead><tr class="border-b text-[11px] uppercase text-slate-400"><th>Account</th><th>Dr</th><th>Cr</th></tr></thead>
                <tbody>
                    <tr class="border-b"><td>Sales Revenue</td><td></td><td class="text-right">1,000.00</td></tr>
                    <tr class="border-b"><td>Payment Processing Fees</td><td class="text-right">20.00</td><td></td></tr>
                    <tr class="bg-slate-50 dark:bg-slate-800/50 text-slate-500"><td>↳ Generated: Lloyds (debit)</td><td class="text-right">980.00</td><td></td></tr>
                </tbody>
            </table>
            <div class="flex gap-2 mt-4">
                <button type="button" @click="step = 1" class="px-4 py-2 text-sm border rounded-lg">Back</button>
                <a href="{{ route('admin.accounting.vouchers.create.review', ['office_id' => $office->id, 'voucher_type_id' => $voucherType->id]) }}"
                    class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Review (mock)</a>
            </div>
        </div>
    </div>
@endsection
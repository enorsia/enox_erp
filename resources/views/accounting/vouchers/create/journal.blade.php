@extends('layouts.app')

@section('title', 'Prototype — ' . $voucherType->name)

@section('content')
    <div class="p-5 lg:p-6 max-w-5xl mx-auto" x-data="{ step: 1 }">
        @include('accounting.vouchers.partials.create-steps', ['current' => 2])

        <span class="badge-custom badge-blue text-[10px]">{{ $office->name }}</span>
        <span class="badge-custom badge-blue text-[10px] ml-1">{{ $voucherType->name }} ({{ $voucherType->prefix }})</span>

        <h1 class="text-xl font-semibold mt-3 mb-1">Journal voucher</h1>
        <p class="text-sm text-slate-400 mb-6">Enter <strong>all</strong> debit and credit lines. No cash/bank accounts. BD month-end JPV: many lines, one voucher per month.</p>

        <div x-show="step === 1" class="section-card p-5 space-y-4">
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="text-xs text-slate-500">Date</label><input type="date" class="w-full h-10 border rounded-lg px-3" /></div>
                <div>
                    <label class="text-xs text-slate-500">Currency</label>
                    <select class="tom-select w-full"><option>GBP</option><option>BDT</option></select>
                </div>
                <div>
                    <label class="text-xs text-slate-500">BDT per £1 (if BDT)</label>
                    <input type="text" class="w-full h-10 border rounded-lg px-3" placeholder="166.66" />
                </div>
            </div>
            <button type="button" @click="step = 2" class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Next: line grid</button>
        </div>

        <div x-show="step === 2" x-cloak class="section-card p-5 overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[640px]">
                <thead>
                    <tr class="border-b text-[11px] uppercase text-slate-400">
                        <th class="py-2 text-left">Account</th>
                        <th class="py-2 text-left">Description</th>
                        <th class="py-2 text-right">Debit</th>
                        <th class="py-2 text-right">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b"><td>Salaries Expense</td><td>BD costs</td><td class="text-right">300,000</td><td></td></tr>
                    <tr class="border-b"><td>Rent Expense</td><td></td><td class="text-right">60,000</td><td></td></tr>
                    <tr class="border-b"><td>Payable to PKCL</td><td></td><td></td><td class="text-right">375,000</td></tr>
                </tbody>
                <tfoot>
                    <tr class="font-semibold border-t"><td colspan="2">Totals (BDT)</td><td class="text-right">360,000</td><td class="text-right">375,000</td></tr>
                </tfoot>
            </table>
            <p class="text-xs text-amber-600 mt-2">Prototype shows imbalance on purpose — real UI blocks save until balanced.</p>
            <div class="flex gap-2 mt-4">
                <button type="button" @click="step = 1" class="px-4 py-2 text-sm border rounded-lg">Back</button>
                <a href="{{ route('admin.accounting.vouchers.create.review', ['office_id' => $office->id, 'voucher_type_id' => $voucherType->id]) }}"
                    class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Review (mock)</a>
            </div>
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Prototype — ' . $voucherType->name)

@section('content')
    <div id="accounting-voucher-create-wizard" class="p-5 lg:p-6 max-w-4xl mx-auto" x-data="{ step: 1 }">
        @include('accounting.vouchers.partials.create-steps', ['current' => 2])

        <div class="mb-4 text-sm">
            <span class="badge-custom badge-blue text-[10px]">{{ $office->name }}</span>
            <span class="badge-custom badge-blue text-[10px] ml-1">{{ $voucherType->name }} ({{ $voucherType->prefix }})</span>
        </div>

        <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 mb-1">Bank / cash payment</h1>
        <p class="text-sm text-slate-400 mb-6">You enter <strong>debit</strong> lines. System generates one <strong>credit</strong> on the bank/cash account.</p>

        <div x-show="step === 1" class="section-card p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Header</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Voucher date</label>
                    <input type="date" class="w-full h-10 px-3 border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800" value="2026-12-08" />
                    <p class="text-[11px] text-slate-400 mt-1">Period derived from date</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Currency</label>
                    <input type="text" class="w-full h-10 px-3 border rounded-lg bg-slate-50 dark:bg-slate-700" value="GBP" readonly />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pay from (bank/cash account)</label>
                    <select class="tom-select w-full"><option>Lloyds - Expense Account</option></select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Reference</label>
                    <input type="text" class="w-full h-10 px-3 border rounded-lg" placeholder="INV-2026-1045" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-500 mb-1">Narration</label>
                    <textarea rows="2" class="w-full px-3 py-2 border rounded-lg" placeholder="Office rent for December"></textarea>
                </div>
            </div>
            <button type="button" @click="step = 2" class="mt-2 px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Next: lines</button>
        </div>

        <div x-show="step === 2" x-cloak class="section-card p-5 space-y-4">
            <h2 class="text-sm font-semibold">Your lines (debit)</h2>
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="border-b text-[11px] uppercase text-slate-400">
                        <th class="py-2 text-left">Account</th>
                        <th class="py-2 text-left">Description</th>
                        <th class="py-2 text-right">Debit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b">
                        <td class="py-2"><select class="w-full text-[12px] border rounded px-2 py-1"><option>Rent Expense</option></select></td>
                        <td class="py-2"><input class="w-full border rounded px-2 py-1" value="December rent" /></td>
                        <td class="py-2 text-right"><input class="w-28 border rounded px-2 py-1 text-right" value="1000.00" /></td>
                    </tr>
                    <tr class="bg-slate-50 dark:bg-slate-800/50 text-slate-500">
                        <td class="py-2" colspan="2">↳ Generated: Lloyds - Expense Account (credit)</td>
                        <td class="py-2 text-right font-mono">1,000.00 CR</td>
                    </tr>
                </tbody>
            </table>
            <div class="flex gap-2">
                <button type="button" @click="step = 1" class="px-4 py-2 text-sm border rounded-lg">Back</button>
                <button type="button" @click="step = 3" class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Next: attachments</button>
            </div>
        </div>

        <div x-show="step === 3" x-cloak class="section-card p-5 space-y-4">
            <h2 class="text-sm font-semibold">Attachments (optional)</h2>
            <div class="border-2 border-dashed border-slate-200 dark:border-slate-600 rounded-xl p-8 text-center text-sm text-slate-400">
                Drop PDF / JPG (not wired in prototype)
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="step = 2" class="px-4 py-2 text-sm border rounded-lg">Back</button>
                <a href="{{ route('admin.accounting.vouchers.create.review', ['office_id' => $office->id, 'voucher_type_id' => $voucherType->id, 'voucher_date' => '2026-12-08', 'narration' => 'Office rent (prototype)']) }}"
                    class="px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Review (mock)</a>
                <span class="text-[12px] text-slate-400 self-center">Real build: Save draft · Save &amp; new</span>
            </div>
        </div>
    </div>
@endsection
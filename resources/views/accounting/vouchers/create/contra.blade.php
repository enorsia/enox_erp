@extends('layouts.app')

@section('title', 'Prototype — ' . $voucherType->name)

@section('content')
    <div class="p-5 lg:p-6 max-w-2xl mx-auto">
        @include('accounting.vouchers.partials.create-steps', ['current' => 2])

        <span class="badge-custom badge-blue text-[10px]">{{ $office->name }}</span>
        <span class="badge-custom badge-blue text-[10px] ml-1">{{ $voucherType->name }}</span>

        <h1 class="text-xl font-semibold mt-3 mb-1">Contra transfer</h1>
        <p class="text-sm text-slate-400 mb-6">Only source, destination, amount and date — system creates both lines (CBBV between Lloyds accounts).</p>

        <div class="section-card p-5 space-y-4">
            <div><label class="text-xs text-slate-500">Date</label><input type="date" class="w-full h-10 border rounded-lg px-3 mt-1" /></div>
            <div><label class="text-xs text-slate-500">From account</label><select class="tom-select w-full mt-1"><option>Lloyds - Expense</option></select></div>
            <div><label class="text-xs text-slate-500">To account</label><select class="tom-select w-full mt-1"><option>Lloyds - Revenue</option></select></div>
            <div><label class="text-xs text-slate-500">Amount (GBP)</label><input type="text" class="w-full h-10 border rounded-lg px-3 mt-1" value="5000.00" /></div>
            <div class="rounded-lg bg-slate-50 dark:bg-slate-800/50 p-3 text-[12px] font-mono text-slate-600 dark:text-slate-300">
                Preview: Dr Lloyds Revenue · Cr Lloyds Expense · £5,000
            </div>
            <a href="{{ route('admin.accounting.vouchers.create.review', ['office_id' => $office->id, 'voucher_type_id' => $voucherType->id]) }}"
                class="inline-block px-4 py-2 text-sm rounded-lg bg-accent-400 text-white font-semibold">Review (mock)</a>
        </div>
    </div>
@endsection
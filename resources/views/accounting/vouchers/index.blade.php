@extends('layouts.app')

@section('title', 'Vouchers')

@section('content')
    <div class="p-5 lg:p-6 max-w-3xl">
        <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 mb-1">Vouchers</h1>
        <p class="text-sm text-slate-400 dark:text-slate-500 mb-6">Creation flow template — list will show drafts and posted vouchers in the real module.</p>

        <div class="section-card p-5 mb-6">
            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100 mb-3">Intended flow</h2>
            <ol class="list-decimal list-inside space-y-2 text-[13px] text-slate-600 dark:text-slate-300">
                <li><strong>Voucher list</strong> — filter by office, type, period, status (draft → posted).</li>
                <li><strong>New voucher</strong> — pick office and type (only active types).</li>
                <li><strong>Entry screen</strong> — layout depends on type (bank payment, bank receipt, journal, contra).</li>
                <li><strong>Review</strong> — totals must balance; save as <em>draft</em> (no number until post).</li>
                <li><strong>Later</strong> — submit → approve → post → journal (not in this prototype).</li>
            </ol>
        </div>

        @can('accounting.vouchers.create')
            <div class="section-card p-5 mb-6 border-accent-200 dark:border-accent-800/40">
                <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100 mb-1">New voucher (wizard)</h3>
                <p class="text-[12px] text-slate-500 mb-4">Office &amp; type → header → lines → attachments → review. One voucher at a time — suits bank receipts, journals, and BD JPV with many lines.</p>
                <a href="{{ route('admin.accounting.vouchers.create') }}"
                    class="inline-flex px-4 py-2 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">
                    New voucher
                </a>
            </div>
        @endcan

        <div class="flex flex-wrap gap-3">
            @can('accounting.vouchers.create')
                <span class="sr-only">entry links above</span>
            @endcan
            @can('accounting.vouchers.types')
                <a href="{{ route('admin.accounting.vouchers.types') }}"
                    class="px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                    Voucher types
                </a>
            @endcan
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Vouchers')

@section('content')
    <div class="p-5 lg:p-6 max-w-3xl">
        <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 mb-1">Vouchers</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">Draft and posted vouchers will appear here once listing is implemented.</p>

        @can('accounting.vouchers.types')
            <a href="{{ route('admin.accounting.vouchers.types') }}"
                class="inline-flex px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                Voucher types
            </a>
        @endcan
    </div>
@endsection
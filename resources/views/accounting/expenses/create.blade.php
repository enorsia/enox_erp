@extends('layouts.app')

@section('title', 'Record expense')

@section('content')
    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Record expense</h1>
            <p class="text-sm text-slate-400 mt-0.5">Payment is stored with FX-derived GBP and BDT amounts.</p>
        </div>

        @include('accounting.expenses._form_shell', [
            'expense' => null,
            'formAction' => route('admin.accounting.expenses.store'),
            'formMethod' => 'POST',
            'submitLabel' => 'Save expense',
            'cancelUrl' => route('admin.accounting.expenses.index'),
        ])
    </div>
@endsection
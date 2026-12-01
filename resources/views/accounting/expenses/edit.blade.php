@extends('layouts.app')

@section('title', 'Edit expense')

@section('content')
    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Edit expense #{{ $expense->id }}</h1>
            <p class="text-sm text-slate-400 mt-0.5">Changing date, currency, or amount recalculates GBP and BDT.</p>
        </div>

        @include('accounting.expenses._form_shell', [
            'expense' => $expense,
            'formAction' => route('admin.accounting.expenses.update', $expense),
            'formMethod' => 'PUT',
            'submitLabel' => 'Update expense',
            'cancelUrl' => route('admin.accounting.expenses.show', $expense),
        ])
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Edit Conversion Rate')

@section('content')
    <div class="max-w-3xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Edit single month</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">{{ $fxRate->currency }} · {{ $fxRate->period_month->format('F Y') }}</p>
            <p class="text-[12px] text-slate-500 mt-2">
                Editing the full year?
                <a href="{{ route('admin.accounting.fx-rates.year.edit', ['currency' => $fxRate->currency, 'year' => $fxRate->period_month->year]) }}" class="text-accent-600 hover:underline">Open yearly editor</a>
            </p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.fx-rates.update', $fxRate) }}">
            @csrf
            @method('PUT')
            @include('accounting.fx_rates._form')

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.accounting.fx-rates.index') }}"
                   class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                    Cancel
                </a>
                <button type="submit"
                        class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    Update rate
                </button>
            </div>
        </form>
    </div>
@endsection
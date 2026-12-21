@extends('layouts.app')

@section('title', 'Add Account')

@section('content')
    <div class="max-w-3xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Add Account</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Create a nested chart account</p>
        </div>

        <form action="{{ route('admin.chart-of-account.accounts.store') }}" method="POST">
            @csrf
            @include('accounting.accounts._form')

            <div class="sticky-footer mt-5 -mx-5 rounded-none">
                <div class="max-w-3xl mx-auto flex items-center justify-end gap-2.5">
                    <a href="{{ route('admin.chart-of-account.accounts.index') }}"
                        class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Cancel</a>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold">Save Account</button>
                </div>
            </div>
        </form>
    </div>
@endsection

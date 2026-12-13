@extends('layouts.app')

@section('title', 'Edit account')

@section('content')
    <div class="max-w-3xl mx-auto p-5 lg:p-6">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Edit account</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5 font-mono">{{ $account->account_code }}</p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.accounts.update', $account) }}" class="section-card">
            @csrf
            @method('PUT')

            @include('accounting.accounts._form', [
                'account' => $account,
                'structureLocked' => $structureLocked,
                'systemAccount' => $systemAccount,
            ])

            <div class="flex items-center gap-3 mt-6 pt-5 border-t border-slate-200 dark:border-slate-700">
                <button type="submit"
                    class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    Update account
                </button>
                <a href="{{ route('admin.accounting.accounts.index') }}"
                    class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
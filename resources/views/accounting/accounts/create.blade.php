@extends('layouts.app')

@section('title', 'Add accounts')

@section('content')
    <div id="accounting-accounts-create" class="p-5 lg:p-6 pb-28"
        data-get-parent-url="{{ route('admin.accounting.accounts.create') }}">
        <div class="mb-5 max-w-4xl">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Add chart accounts</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">One row per account. Code and normal balance are assigned on save.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 max-w-4xl p-4 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800">
                <p class="text-xs font-semibold text-red-600 dark:text-red-400 mb-1">Please fix the following:</p>
                <ul class="text-sm text-red-600 dark:text-red-400 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.accounting.accounts.store') }}" id="coa-create-form">
            @csrf

            <div
                class="coa-create-table bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto shadow-sm">
                <table class="w-full text-[12px] border-collapse min-w-[980px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80">
                            <th class="px-2 py-2.5 w-8"></th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Type <span class="text-red-400">*</span></th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold min-w-[16rem]">Parent</th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Account name <span class="text-red-400">*</span></th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold">Description</th>
                            <th class="px-2 py-2.5 text-center text-[10px] uppercase tracking-wide text-slate-500 font-semibold w-14">Post</th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold w-[6.5rem]">Cash/Bank</th>
                            <th class="px-2 py-2.5 text-left text-[10px] uppercase tracking-wide text-slate-500 font-semibold w-[6.5rem]">Office</th>
                            <th class="px-2 py-2.5 text-center text-[10px] uppercase tracking-wide text-slate-500 font-semibold w-14">Active</th>
                            <th class="px-2 py-2.5 w-9"></th>
                        </tr>
                    </thead>
                    <tbody id="coa-rows">
                            @include('accounting.accounts.partials.create-row', [
                                'index' => 1,
                            ])
                    </tbody>
                </table>
            </div>

            <p class="mt-2 text-[11px] text-slate-400 dark:text-slate-500 max-w-3xl">
                Leave parent empty only for the first root of a type. Office and cash/bank apply to postable accounts only.
            </p>

            <template id="coa-row-template">
                {!! view('accounting.accounts.partials.create-row-template', ['parents' => $parent_account_with_tree, 'offices' => $offices, 'types' => $account_base_types])->render() !!}
            </template>

            <div class="mt-3 flex items-center gap-3">
                <button type="button" id="coa-add-row"
                    class="flex items-center gap-2 px-4 py-2 text-sm rounded-xl border border-dashed border-accent-400 text-accent-500 hover:bg-accent-50 dark:hover:bg-accent-900/20 transition-colors font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Add row
                </button>
            </div>

            <div class="sticky-footer mt-6 -mx-5 lg:-mx-6 rounded-none">
                <div class="px-5 lg:px-6 flex items-center justify-end gap-3 flex-wrap">
                    <a href="{{ route('admin.accounting.accounts.index') }}"
                        class="px-5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Cancel
                    </a>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Save accounts
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

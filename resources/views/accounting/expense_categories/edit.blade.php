@extends('layouts.app')

@section('title', 'Edit Expense Category')

@section('content')
    <div class="max-w-3xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Edit Expense Category</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ $category->name }} ({{ $category->code }})</p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.expense-categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('accounting.expense_categories._form')

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.accounting.expense-categories.index', ['acc_office_id' => $category->acc_office_id]) }}" class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 font-medium">Cancel</a>
                @if (! $readOnly)
                    <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold">Save changes</button>
                @endif
            </div>
        </form>
    </div>
@endsection
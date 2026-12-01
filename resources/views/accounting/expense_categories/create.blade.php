@extends('layouts.app')

@section('title', 'Create Expense Category')

@section('content')
    <div class="max-w-3xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Create Expense Category</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Add a category, sub-group, or line item under an office</p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.expense-categories.store') }}">
            @csrf
            @include('accounting.expense_categories._form', [
                'category' => null,
                'readOnly' => false,
                'parent' => $parent ?? null,
                'nextCode' => $nextCode ?? null,
            ])

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.accounting.expense-categories.index') }}" class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 font-medium">Cancel</a>
                <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold">Create category</button>
            </div>
        </form>
    </div>
@push('scripts')
<script>
    document.getElementById('acc_office_id')?.addEventListener('change', function () {
        if (!this.value) {
            return;
        }
        const url = new URL('{{ route('admin.accounting.expense-categories.create') }}', window.location.origin);
        url.searchParams.set('acc_office_id', this.value);
        window.location.href = url.toString();
    });
</script>
@endpush
@endsection
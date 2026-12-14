@extends('layouts.app')

@section('title', 'Add financial year')

@section('content')
    <div class="max-w-xl mx-auto p-5 lg:p-6">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Add financial year</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">
                The year runs 1 October to 30 September. Saving creates all 12 monthly periods automatically.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.financial-years.store') }}" class="section-card p-5 space-y-4">
            @csrf
            <div>
                <label for="start_date" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Start date</label>
                <input type="date" name="start_date" id="start_date" required
                    value="{{ old('start_date', $suggestedStart) }}"
                    class="w-full h-10 px-3 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:border-accent-400" />
                @error('start_date')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                <p class="text-xs text-slate-400 mt-1">Must be 1 October, with no gap after the previous year.</p>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                    class="px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                    Create year and periods
                </button>
                <a href="{{ route('admin.accounting.financial-years.index') }}"
                    class="px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
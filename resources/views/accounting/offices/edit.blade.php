@extends('layouts.app')

@section('title', 'Edit Office')

@section('content')
    <div class="max-w-3xl mx-auto px-5 py-6 pb-28">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Edit Office</h1>
            <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">{{ $office->name }} ({{ $office->code }})</p>
        </div>

        <form method="POST" action="{{ route('admin.accounting.offices.update', $office) }}">
            @csrf
            @method('PUT')
            @include('accounting.offices._form')

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.accounting.offices.index') }}"
                   class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                    Cancel
                </a>
                @if (! $readOnly)
                    <button type="submit"
                            class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Save Changes
                    </button>
                @endif
            </div>
        </form>
    </div>
@endsection
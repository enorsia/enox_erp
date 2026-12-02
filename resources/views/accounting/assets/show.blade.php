@extends('layouts.app')

@section('title', 'Asset — '.$asset->name)

@section('content')
<div class="max-w-4xl mx-auto p-5 lg:p-6">
    <nav class="text-[12px] text-slate-400 mb-4">
        <a href="{{ route('admin.accounting.assets.index') }}" class="hover:text-accent-500">Fixed assets</a>
        <span class="mx-1">›</span>
        <span class="text-slate-600 dark:text-slate-300">{{ $asset->name }}</span>
    </nav>

    <h1 class="text-xl font-semibold mb-2">{{ $asset->name }}</h1>
    <p class="text-sm text-slate-400 mb-6">{{ $asset->office->name ?? '' }} · Status: {{ str_replace('_', ' ', $asset->status) }}</p>

    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="section-card p-4">
            <p class="text-[10px] uppercase text-slate-400">Cost (GBP)</p>
            <p class="text-xl font-mono font-bold">{{ number_format((float) $asset->capitalized_amount_gbp, 4) }}</p>
        </div>
        <div class="section-card p-4">
            <p class="text-[10px] uppercase text-slate-400">Accumulated dep.</p>
            <p class="text-xl font-mono font-bold">{{ number_format((float) $asset->accumulated_depreciation_gbp, 4) }}</p>
        </div>
        <div class="section-card p-4">
            <p class="text-[10px] uppercase text-slate-400">NBV (GBP)</p>
            <p class="text-xl font-mono font-bold">{{ number_format((float) $asset->nbv_gbp, 4) }}</p>
        </div>
    </div>

    <div class="section-card mb-6">
        <div class="section-title">Schedule</div>
        <p class="text-[12px] text-slate-500 mt-1">
            Straight-line · {{ $asset->useful_life_months }} months from {{ $asset->depreciation_start->format('M Y') }}
            · {{ number_format((float) $asset->monthly_amount_gbp, 4) }} GBP / month (approx.)
        </p>
        <p class="text-[12px] mt-2">
            Capex payment:
            <a href="{{ route('admin.accounting.expenses.show', $asset->source_expense_id) }}" class="text-accent-600 hover:underline">#{{ $asset->source_expense_id }}</a>
        </p>
    </div>

    <div class="bg-white dark:bg-slate-800 border rounded-xl overflow-hidden">
        <table class="w-full text-[13px]">
            <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2 text-left">Period</th>
                    <th class="px-4 py-2 text-left">GBP</th>
                    <th class="px-4 py-2 text-left">Status</th>
                    <th class="px-4 py-2 text-left">Expense</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @foreach ($asset->depreciationLines as $line)
                    <tr>
                        <td class="px-4 py-2">{{ $line->period_month->format('F Y') }}</td>
                        <td class="px-4 py-2 text-left font-mono">{{ number_format((float) $line->amount_gbp, 4) }}</td>
                        <td class="px-4 py-2 capitalize">{{ $line->status }}</td>
                        <td class="px-4 py-2">
                            @if ($line->acc_expense_id)
                                <a href="{{ route('admin.accounting.expenses.show', $line->acc_expense_id) }}" class="text-accent-600 hover:underline">#{{ $line->acc_expense_id }}</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
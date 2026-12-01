@extends('layouts.app')

@section('title', 'Fixed assets')

@section('content')
<div class="p-5 lg:p-6">
    <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Fixed assets</h1>
            <p class="text-sm text-slate-400">Capitalized capex payments and depreciation schedules.</p>
        </div>
        <div class="flex gap-2">
            @can('accounting.assets.post_depreciation')
                <a href="{{ route('admin.accounting.assets.post-depreciation.form') }}" class="px-4 py-2 text-sm rounded-xl bg-accent-400 text-white font-semibold">Post depreciation</a>
            @endcan
        </div>
    </div>

    <form method="get" class="flex flex-wrap gap-3 mb-5 text-[13px]">
        <select name="acc_office_id" class="f-input tom-select">
            <option value="">All offices</option>
            @foreach ($offices as $office)
                <option value="{{ $office->id }}" @selected($officeFilter === $office->id)>{{ $office->name }}</option>
            @endforeach
        </select>
        <select name="status" class="f-input">
            <option value="">All statuses</option>
            <option value="active" @selected($statusFilter === 'active')>Active</option>
            <option value="fully_depreciated" @selected($statusFilter === 'fully_depreciated')>Fully depreciated</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg border font-medium">Filter</button>
    </form>

    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
        <table class="w-full text-left text-[13px]">
            <thead class="bg-slate-50 dark:bg-slate-700/50 text-[10px] uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Asset</th>
                    <th class="px-4 py-3">Office</th>
                    <th class="px-4 py-3 text-right">Cost GBP</th>
                    <th class="px-4 py-3 text-right">NBV GBP</th>
                    <th class="px-4 py-3">Life</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse ($assets as $asset)
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-4 py-3 font-medium">{{ $asset->name }}</td>
                        <td class="px-4 py-3">{{ $asset->office->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $asset->capitalized_amount_gbp, 4) }}</td>
                        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $asset->nbv_gbp, 4) }}</td>
                        <td class="px-4 py-3">{{ $asset->useful_life_months }} mo</td>
                        <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $asset->status) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.accounting.assets.show', $asset) }}" class="text-accent-600 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No assets yet. Capitalize a capex payment from its expense page.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($assets->hasPages())
            <div class="px-4 py-3 border-t">{{ $assets->links() }}</div>
        @endif
    </div>
</div>
@endsection
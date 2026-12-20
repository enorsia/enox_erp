@extends('layouts.app')

@section('title', 'Vouchers')

@section('content')
    <div id="accounting-vouchers-index-page" class="p-5 lg:p-6">
        <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100">Vouchers</h1>
                <p class="text-sm text-slate-400 dark:text-slate-500 mt-0.5">Draft and posted vouchers for all offices</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('accounting.vouchers.types')
                    <a href="{{ route('admin.accounting.vouchers.types') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-medium transition-colors">
                        Voucher types
                    </a>
                @endcan
                @can('accounting.vouchers.create')
                    <a href="{{ route('admin.accounting.vouchers.create') }}"
                        class="flex items-center gap-2 px-4 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Create voucher
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('admin.accounting.vouchers.index') }}">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-4">
                <div class="flex-1 min-w-0 sm:max-w-xs">
                    <select name="office_id" class="tom-select w-full h-9" data-placeholder="All offices">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office->id }}" @selected($officeId === $office->id)>{{ $office->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-0 sm:max-w-[200px]">
                    <select name="status" class="tom-select w-full h-9" data-placeholder="All statuses">
                        <option value="">All statuses</option>
                        @foreach (['draft', 'submitted', 'approved', 'posted', 'rejected', 'cancelled'] as $statusOption)
                            <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ ucfirst($statusOption) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center px-3 h-9 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors">
                        Filter
                    </button>
                    <a href="{{ route('admin.accounting.vouchers.index') }}"
                        class="inline-flex items-center px-3 h-9 text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @php
            $resultsTotal = $vouchers->total();
            $tableFrom = $vouchers->firstItem() ?? 0;
            $tableTo = $vouchers->lastItem() ?? 0;
        @endphp

        <div class="mb-3">
            <p class="text-[12px] text-slate-500 dark:text-slate-400 min-w-0">
                @if ($resultsTotal > 0)
                    Showing {{ number_format($tableFrom) }} to {{ number_format($tableTo) }} of
                    {{ number_format($resultsTotal) }} results
                @else
                    No results
                @endif
            </p>
        </div>

        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl overflow-x-auto">
            <table class="w-full text-[13px] border-collapse min-w-[1080px]">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-700">
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Date</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Office</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Type</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Number</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Currency</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Status</th>
                        <th class="px-4 py-3 text-left align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Created by</th>
                        <th class="px-4 py-3 text-center align-middle text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vouchers as $voucher)
                        @php
                            $statusBadge = match ($voucher->status) {
                                'draft' => 'badge-amber',
                                'posted' => 'badge-green',
                                'rejected', 'cancelled' => 'badge-red',
                                default => 'badge-blue',
                            };
                        @endphp
                        <tr class="border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/80 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-3 align-middle text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                {{ $voucher->voucher_date?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 align-middle text-slate-700 dark:text-slate-200">
                                <span class="block font-medium">{{ $voucher->office->name }}</span>
                                <span class="text-[11px] text-slate-400">{{ $voucher->office->code }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="block font-medium text-slate-800 dark:text-slate-100">{{ $voucher->voucherType->name }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $voucher->voucherType->prefix }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                @if ($voucher->voucher_number)
                                    <span class="font-mono font-medium text-slate-800 dark:text-slate-100">{{ $voucher->voucher_number }}</span>
                                @else
                                    <span class="text-slate-500 italic">Draft #{{ $voucher->id }}</span>
                                @endif
                                @if ($voucher->reference_number)
                                    <span class="block text-[11px] text-slate-400 truncate max-w-[140px]" title="{{ $voucher->reference_number }}">Ref: {{ $voucher->reference_number }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-middle text-center font-mono text-slate-700 dark:text-slate-200">{{ $voucher->currency_code }}</td>
                            <td class="px-4 py-3 align-middle text-center">
                                <span class="badge-custom {{ $statusBadge }} text-[10px] capitalize">{{ $voucher->status }}</span>
                            </td>
                            <td class="px-4 py-3 align-middle text-slate-600 dark:text-slate-300">
                                {{ $voucher->createdByUser->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 align-middle text-center">
                                @can('accounting.vouchers.create')
                                    @php
                                        $canDelete = in_array($voucher->status, ['draft', 'rejected', 'cancelled'], true);
                                        $showReview = $voucher->status === 'draft' || $voucher->statusChoices() !== [] || in_array($voucher->status, ['posted', 'cancelled'], true);
                                    @endphp
                                    @if ($showReview || $canDelete)
                                        <div class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                            @if ($voucher->status === 'draft')
                                                <a href="{{ route('admin.accounting.vouchers.create.form', $voucher) }}"
                                                    class="inline-flex items-center px-2.5 h-8 text-[12px] rounded-lg border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-medium"
                                                    title="Continue editing">
                                                    Edit
                                                </a>
                                            @endif
                                            @if ($showReview)
                                                <a href="{{ route('admin.accounting.vouchers.create.form.review', $voucher) }}"
                                                    class="inline-flex items-center px-2.5 h-8 text-[12px] rounded-lg {{ $voucher->status === 'draft' ? 'bg-accent-50 dark:bg-accent-900/20 text-accent-700 dark:text-accent-300 hover:bg-accent-100' : 'border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700' }} font-medium"
                                                    title="Review voucher and workflow actions">
                                                    Review
                                                </a>
                                            @endif
                                            @if ($canDelete)
                                                <form method="POST" action="{{ route('admin.accounting.vouchers.destroy', $voucher) }}" class="inline"
                                                    onsubmit="return confirm('Delete this voucher? It will be hidden from the list.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="inline-flex items-center px-2.5 h-8 text-[12px] rounded-lg border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-900/20 font-medium"
                                                        title="Soft delete">
                                                        Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">—</span>
                                    @endif
                                @else
                                    <span class="text-[11px] text-slate-400">—</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">
                                No vouchers yet.
                                @can('accounting.vouchers.create')
                                    <a href="{{ route('admin.accounting.vouchers.create') }}" class="text-accent-600 hover:text-accent-700 font-medium">Create one</a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vouchers->hasPages() || $resultsTotal > 0)
            <div class="mt-4">
                @include('layouts.pagination', ['paginator' => $vouchers, 'showSummary' => false])
            </div>
        @endif
    </div>
@endsection
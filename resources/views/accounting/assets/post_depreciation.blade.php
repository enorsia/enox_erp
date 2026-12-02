@extends('layouts.app')

@section('title', 'Post depreciation')

@section('content')
@php
    $selectedOfficeId = old('acc_office_id', '');
    $selectedYear = (int) old('year', (int) date('Y'));
    $selectedMonth = (int) old('month', (int) date('n'));
@endphp

<div class="max-w-xl mx-auto px-5 py-6 lg:py-8 pb-24">
    <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
        <a href="{{ route('admin.accounting.assets.index') }}" class="text-slate-400 hover:text-accent-500">Fixed assets</a>
        <svg class="w-3 h-3 text-slate-300 shrink-0 dark:text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <span class="text-slate-600 dark:text-slate-300 font-medium">Post depreciation</span>
    </nav>

    <div class="flex items-start gap-3 mb-6">
        <div class="w-12 h-12 rounded-xl bg-violet-50 dark:bg-violet-900/20 ring-2 ring-violet-200/80 dark:ring-violet-800/40 flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-6 h-6 text-violet-600 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
            </svg>
        </div>
        <div class="min-w-0 flex-1 pt-1">
            <h1 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-100">Post depreciation</h1>
            <p class="text-[12px] text-slate-400 dark:text-slate-500 mt-1.5 leading-relaxed max-w-prose">
                Creates system <span class="font-medium text-slate-600 dark:text-slate-300">opex</span> rows for every pending schedule line in the month you choose.
            </p>
        </div>
    </div>

    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2 px-0.5">Scheduled automation</p>
    <div class="mb-6 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800/80 shadow-sm shadow-slate-200/40 dark:shadow-none overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/60">
            <p class="text-[12px] text-slate-600 dark:text-slate-300 leading-relaxed">
                On the <strong class="font-semibold text-slate-800 dark:text-slate-100">1st of each month</strong> at <strong class="font-semibold text-slate-800 dark:text-slate-100">02:00 London</strong>, the system posts depreciation for the <strong class="font-semibold text-slate-800 dark:text-slate-100">month that just ended</strong>.
            </p>
        </div>
        <dl class="divide-y divide-slate-100 dark:divide-slate-700 text-[12px]">
            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4">
                <dt class="shrink-0 w-28 text-[10px] font-bold uppercase tracking-wider text-slate-400">Command</dt>
                <dd><code class="inline-block font-mono text-[11px] px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-600">accounting:post-depreciation --previous</code></dd>
            </div>
            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4">
                <dt class="shrink-0 w-28 text-[10px] font-bold uppercase tracking-wider text-slate-400">Cron</dt>
                <dd class="text-slate-600 dark:text-slate-300 leading-relaxed">
                    Run <code class="font-mono text-[11px] px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200">php artisan schedule:run</code> every minute (Task Scheduler / cron).
                </dd>
            </div>
            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4">
                <dt class="shrink-0 w-28 text-[10px] font-bold uppercase tracking-wider text-slate-400">Log file</dt>
                <dd><code class="font-mono text-[11px] text-slate-600 dark:text-slate-300 break-all">storage/logs/depreciation-post.log</code></dd>
            </div>
            <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4">
                <dt class="shrink-0 w-28 text-[10px] font-bold uppercase tracking-wider text-slate-400">Disable</dt>
                <dd>
                    Set <code class="font-mono text-[11px] px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200">ACCOUNTING_DEPRECIATION_SCHEDULE=false</code> in <span class="text-slate-500">.env</span>
                </dd>
            </div>
        </dl>
    </div>

    <form method="POST" action="{{ route('admin.accounting.assets.post-depreciation.store') }}" class="section-card">
        @csrf
        <div class="section-title">Manual post</div>
        <p class="section-desc">Pick office (optional), year, and month, then run posting for that period.</p>

        <div class="mt-4 space-y-4">
            <div>
                <label for="acc_office_id" class="f-label">Office (optional)</label>
                <select name="acc_office_id" id="acc_office_id"
                        class="tom-select f-input w-full @error('acc_office_id') border-red-400 @enderror"
                        data-placeholder="All offices">
                    <option value="">All offices</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}" @selected((string) $selectedOfficeId === (string) $office->id)>{{ $office->name }}</option>
                    @endforeach
                </select>
                @error('acc_office_id')
                    <p class="f-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="year" class="f-label">Year <span class="f-required">*</span></label>
                    <select name="year" id="year"
                            class="tom-select f-input w-full @error('year') border-red-400 @enderror"
                            data-placeholder="Select year"
                            required>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($selectedYear === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    @error('year')
                        <p class="f-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="month" class="f-label">Month <span class="f-required">*</span></label>
                    <select name="month" id="month"
                            class="tom-select f-input w-full @error('month') border-red-400 @enderror"
                            data-placeholder="Select month"
                            required>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($selectedMonth === (int) $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('month')
                        <p class="f-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-accent-400 hover:bg-accent-600 text-white text-[13px] font-semibold transition-colors">
                Post for this month
            </button>

            <div class="rounded-xl border border-amber-200/70 dark:border-amber-800/45 bg-amber-50/60 dark:bg-amber-950/25 px-3.5 py-3 flex gap-2.5">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
                <p class="text-[11px] text-amber-900/90 dark:text-amber-100/90 leading-relaxed">
                    A <span class="font-semibold">BDT</span> conversion rate must exist for the target month before posting succeeds.
                </p>
            </div>
        </div>
    </form>

    <p class="mt-4 text-center">
        <a href="{{ route('admin.accounting.assets.index') }}" class="text-[12px] text-slate-400 hover:text-accent-500 font-medium">← Back to fixed assets</a>
    </p>
</div>
@endsection

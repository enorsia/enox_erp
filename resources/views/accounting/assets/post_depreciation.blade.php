@extends('layouts.app')

@section('title', 'Post depreciation')

@section('content')
<div class="max-w-lg mx-auto p-5 lg:p-6">
    <h1 class="text-xl font-semibold mb-2">Post depreciation</h1>
    <p class="text-sm text-slate-400 mb-6">Creates system opex rows for all pending schedule lines in the selected month. Requires BDT conversion rate for that month.</p>
    <p class="text-[12px] text-slate-500 mb-6">Automatic run: <code class="font-mono text-[11px]">accounting:post-depreciation --previous</code> on the 1st of each month (02:00 London) — posts the month that just ended. Requires <code class="font-mono text-[11px]">php artisan schedule:run</code> every minute from cron/Task Scheduler. Log: <code class="font-mono text-[11px]">storage/logs/depreciation-post.log</code>. Disable with <code class="font-mono text-[11px]">ACCOUNTING_DEPRECIATION_SCHEDULE=false</code>.</p>

    <form method="POST" action="{{ route('admin.accounting.assets.post-depreciation.store') }}" class="section-card space-y-4">
        @csrf
        <div>
            <label class="f-label">Office (optional)</label>
            <select name="acc_office_id" class="f-input w-full">
                <option value="">All offices</option>
                @foreach ($offices as $office)
                    <option value="{{ $office->id }}">{{ $office->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="f-label">Year</label>
                <select name="year" class="f-input w-full" required>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected((int) date('Y') === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="f-label">Month</label>
                <select name="month" class="f-input w-full" required>
                    @foreach ($months as $num => $name)
                        <option value="{{ $num }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-lg bg-accent-400 text-white font-semibold">Post for this month</button>
    </form>
</div>
@endsection
@php
    $row = fn ($label) => 'text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wide w-36 shrink-0 pt-0.5';
@endphp

<div class="flex items-start justify-between gap-4 py-3 first:pt-0">
    <span class="{{ $row('') }}">Account code</span>
    <code class="text-[13px] font-mono text-slate-800 dark:text-slate-100 bg-slate-100 dark:bg-slate-700/80 px-2.5 py-1 rounded-lg">{{ $account->account_code }}</code>
</div>
<div class="flex items-start justify-between gap-4 py-3">
    <span class="{{ $row('') }}">Account type</span>
    <span class="text-[13px] font-medium text-slate-800 dark:text-slate-100 text-right">{{ $account->typeLabel() }}</span>
</div>
<div class="flex items-start justify-between gap-4 py-3">
    <span class="{{ $row('') }}">Normal balance</span>
    <span class="text-[13px] font-medium capitalize text-slate-800 dark:text-slate-100 text-right">{{ $account->normal_balance }}</span>
</div>
<div class="flex items-start justify-between gap-4 py-3">
    <span class="{{ $row('') }}">Account role</span>
    <span class="text-[13px] text-slate-800 dark:text-slate-100 text-right">
        {{ $account->is_group ? 'Group (no voucher lines)' : 'Posting (voucher lines allowed)' }}
    </span>
</div>
<div class="flex items-start justify-between gap-4 py-3">
    <span class="{{ $row('') }}">Office access</span>
    <span class="text-[13px] text-slate-800 dark:text-slate-100 text-right">
        @if ($account->is_group)
            N/A (groups are shared)
        @elseif ($account->office)
            {{ $account->office->name }} only
        @else
            Both offices
        @endif
    </span>
</div>
<div class="flex items-start justify-between gap-4 py-3 last:pb-0">
    <span class="{{ $row('') }}">Cash / bank</span>
    <span class="text-[13px] text-slate-800 dark:text-slate-100 text-right">
        @if ($account->cash_bank_type)
            {{ ucfirst($account->cash_bank_type) }}
        @else
            —
        @endif
    </span>
</div>
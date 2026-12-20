@php
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
    $counterAccountLabel = $journalPayableCounterAccount?->account_name ?? 'PKCL Payable - BD Expenses';
    $systemLineSlot = '';
    if ($systemLine) {
        $systemLineSlot = '<div class="mt-3 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/90 dark:bg-slate-800/40 px-4 py-3 flex flex-wrap items-center justify-between gap-2">'
            .'<span class="text-[12px] text-slate-600 dark:text-slate-400"><span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>'
            .e($systemLine->account?->account_name ?? $counterAccountLabel).' (credit)</span>'
            .'<span class="font-mono text-[13px] font-semibold">'.number_format((float) $systemLine->credit_amount, 2).' CR</span></div>';
    } else {
        $systemLineSlot = '<p class="mt-3 text-[12px] text-slate-500 dark:text-slate-400 rounded-xl border border-dashed border-slate-200 dark:border-slate-600 px-4 py-3">'
            .'<span class="rounded bg-slate-200 dark:bg-slate-600 px-1.5 py-0.5 text-[10px] font-semibold uppercase mr-2">Auto</span>'
            .e($counterAccountLabel).' (credit) — generated when you save</p>';
    }
@endphp

@include('accounting.vouchers.create.partials.lines-amount-list', [
    'postingAccounts' => $postingAccounts ?? collect(),
    'voucher' => $voucher ?? null,
    'sectionTitle' => 'Expense lines',
    'sectionDesc' => 'Debit each BD expense and amount. On save, the system credits <span class="font-medium text-slate-700 dark:text-slate-200">'.e($counterAccountLabel).'</span>.',
    'amountLabel' => 'Amount',
    'systemLineSlot' => $systemLineSlot,
])
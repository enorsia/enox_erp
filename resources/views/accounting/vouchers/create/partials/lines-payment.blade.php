@php
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
    $systemLineSlot = view('accounting.vouchers.create.partials.lines-auto-bank-hint', [
        'systemLine' => $systemLine,
        'side' => 'credit',
        'emptyText' => 'Bank credit line is created when you save.',
    ])->render();
@endphp

@include('accounting.vouchers.create.partials.lines-amount-list', [
    'postingAccounts' => $postingAccounts ?? collect(),
    'voucher' => $voucher ?? null,
    'sectionTitle' => 'Payment lines',
    'sectionDesc' => 'Enter what you are paying and the <span class="font-medium text-slate-700 dark:text-slate-200">amount paid</span> on each line. The bank account in the header is credited automatically.',
    'amountLabel' => 'Amount paid',
    'systemLineSlot' => $systemLineSlot,
])
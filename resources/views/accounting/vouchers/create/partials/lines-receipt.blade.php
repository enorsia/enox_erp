@php
    $systemLine = isset($voucher) ? $voucher->lines->where('is_system_generated', true)->first() : null;
    $systemLineSlot = view('accounting.vouchers.create.partials.lines-auto-bank-hint', [
        'systemLine' => $systemLine,
        'side' => 'debit',
        'emptyText' => 'Bank debit line is created when you save.',
    ])->render();
@endphp

@include('accounting.vouchers.create.partials.lines-amount-list', [
    'postingAccounts' => $postingAccounts ?? collect(),
    'voucher' => $voucher ?? null,
    'sectionTitle' => 'Receipt lines',
    'sectionDesc' => 'Enter the account and <span class="font-medium text-slate-700 dark:text-slate-200">amount received</span> on each line. The bank account in the header is debited automatically.',
    'amountLabel' => 'Amount received',
    'systemLineSlot' => $systemLineSlot,
])
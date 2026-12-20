# Voucher Account Control Rules

Controls which accounts can be selected on each voucher type. Based on `Chart_of_Accounts_5_Level_v2.xlsx` (301 accounts, 165 postable).

## 1. Scope

| Item | Decision |
|---|---|
| Offices | PFD Enorsia UK, PFD Enorsia BD |
| Equity accounts | Not used (no capital) |
| Contra voucher | Not used (management decision) |
| Cash voucher | Not used (no cash account anywhere) |
| BD office | No bank or cash. Journal Payables only |

| Code | Voucher | Office | Meaning |
|---|---|---|---|
| BPV | Bank Payment | UK | Money paid out of a Lloyds account |
| BRV | Bank Receipt | UK | Money received into a Lloyds account |
| JRV | Journal Receivables | UK | No bank movement. Sales and receivable entries |
| JPV | Journal Payables | UK, BD | No bank movement. Cost and payable entries |

## 2. Rules that apply to every voucher

1. Only **postable** accounts (`Postable = Yes`). Group accounts are never selectable.
2. **Office filter:** account office must equal the voucher office or `Both`.
3. Journal vouchers (JRV, JPV) never allow Cash & Bank accounts (`100-002-001`).
4. On BPV and BRV the bank account is chosen in the **voucher header** (Lloyds Bank - Expense or Revenue). Lines never allow a bank account (that would be a contra).
5. Debits equal credits, always.
6. The same rules run in the dropdown **and** in server-side validation.

## 3. Rules per voucher type

Prefixes are chart codes. A prefix matches that account and everything under it.

### BPV: Bank Payment (UK)

| Category | Rule | Prefix |
|---|---|---|
| Expenses | All, except Depreciation (non-cash) | allow `300`, deny `300-001-021` |
| Assets | All, except below | allow `100` |
|  - Cash & Bank | Deny | `100-002-001` |
|  - Receivables | Deny | `100-002-002` |
|  - Exception: Related Party Receivables (CEO card reimbursement) | Allow | `100-002-002-003` |
|  - Accumulated Depreciation (6 accounts) | Deny | exact codes, see config |
| Liabilities | All, except Related Party Payables | allow `500`, deny `500-001-001` |
|  - PKCL Payable - CEO Credit Card | **Inactive** — use receivable workflow | `500-001-001-001-002` |
| Income | No | |

### BRV: Bank Receipt (UK)

| Category | Rule | Prefix |
|---|---|---|
| Expenses | No | |
| Assets | All, except below | allow `100` |
|  - Fixed Assets | Deny | `100-001` |
|  - Cash & Bank | Deny | `100-002-001` |
|  - Inventory | Deny | `100-002-006` |
|  - Prepaid Rent | Deny | `100-002-004-003` |
| Liabilities | Only PKCL | allow `500-001-001-001` |
| Income | Other Income only (Exchange Gain, Miscellaneous Income). Sales Revenue is booked by JRV | allow `400-002` |

### JRV: Journal Receivables (UK)

For sales and receivable entries with no bank movement, for example Dr Worldpay Receivable, Cr Enorsia Net Sales.

| Category | Rule | Prefix |
|---|---|---|
| Assets | Receivables only | `100-002-002` |
| Income | All | `400` |
| Expenses | Marketplace charges, payment processing fees, exchange loss | `300-001-008`, `300-001-016-002`, `300-001-016-003` |
| Liabilities | VAT Due (Output VAT) only | `500-001-003-001` |

**Extra rule:** the voucher must contain at least one line on a Receivables account (`100-002-002`).

### JPV: Journal Payables (UK)

For cost and payable entries with no bank movement, for example Dr expense, Cr Suppliers Payable, and depreciation.

| Category | Rule | Prefix |
|---|---|---|
| Expenses | All | `300` |
| Assets | Fixed Assets (cost and accumulated depreciation), Advances/Deposits/Prepayments, VAT Recoverable, Inventory | `100-001`, `100-002-004`, `100-002-005`, `100-002-006` |
| Liabilities | All (including PKCL) | `500` |
| Income | Exchange Gain only | `400-002-001` |
| Not allowed | Cash & Bank, Receivables, Sales Revenue, Miscellaneous Income | |

### JPV: Journal Payables (BD)

BD has no bank or cash. PKCL pays every cost, so the credit side is always PKCL Payable - BD Expenses.

| Category | Rule | Prefix |
|---|---|---|
| Expenses | All (office filter leaves BD and Both accounts) | `300` |
| Assets | Fixed Assets (office filter leaves the Both accounts) | `100-001` |
| Liabilities | **PKCL Payable - BD Expenses only** | `500-001-001-001-001` |
| Income | Exchange Gain only | `400-002-001` |

On the BD Expense screen, the PKCL credit line is added by the backend, so the user only enters the debit rows.

## 4. Effective result (checked against your sheet)

| Voucher | Selectable accounts | Expense | Asset | Liability | Income |
|---|---|---|---|---|---|
| BPV (UK) | 92 | 75 | 12 | 5 | 0 |
| BRV (UK) | 15 | 0 | 11 | 2 | 2 |
| JRV (UK) | 30 | 12 | 8 | 1 | 9 |
| JPV (UK) | 106 | 81 | 18 | 6 | 1 |
| JPV (BD) | 60 | 50 | 8 | 1 | 1 |

BPV: CEO card paid from Lloyds uses **Dr** `100-002-002-003-*` PKCL Receivable (exception), **Cr** Lloyds.
BRV: PKCL repayment uses **Dr** Lloyds, **Cr** the same receivable (or PKCL UK Funding under `500-001-001-001` if treated as funding).
BPV liabilities (other): Suppliers Payable, Accrued Expenses, VAT Due, Income Tax Payable.

## 5. Config

```php
<?php
// config/voucher_rules.php
// Prefixes must be whole code segments, e.g. '100-002-001', never '100-002-00'.

$accumulatedDepreciation = [
    '100-001-001-001-002', '100-001-001-002-002', '100-001-001-003-002',
    '100-001-001-004-002', '100-001-001-005-002', '100-001-001-006-002',
];

return [
    'BPV' => [
        'office'  => 'UK',
        'bank_header' => '100-002-001',
        'allow'   => ['300', '100', '500'],
        'deny'    => array_merge(
            ['300-001-021', '100-002-001', '100-002-002', '500-001-001'],
            $accumulatedDepreciation
        ),
        'except'  => ['100-002-002-003'], // Related Party Receivables (PKCL CEO card)
    ],
    'BRV' => [
        'office'  => 'UK',
        'bank_header' => '100-002-001',
        'allow'   => ['100', '500-001-001-001', '400-002'],
        'deny'    => ['100-001', '100-002-001', '100-002-006', '100-002-004-003'],
        'except'  => [],
    ],
    'JRV' => [
        'office'  => 'UK',
        'allow'   => ['100-002-002', '400', '300-001-008', '300-001-016-002',
                      '300-001-016-003', '500-001-003-001'],
        'deny'    => [],
        'except'  => [],
        'require_one_of' => ['100-002-002'], // at least one Receivables line
    ],
    'JPV_UK' => [
        'office'  => 'UK',
        'allow'   => ['300', '100-001', '100-002-004', '100-002-005',
                      '100-002-006', '500', '400-002-001'],
        'deny'    => [],
        'except'  => [],
    ],
    'JPV_BD' => [
        'office'  => 'BD',
        'allow'   => ['300', '100-001', '500-001-001-001-001', '400-002-001'],
        'deny'    => [],
        'except'  => [],
        'auto_credit' => '500-001-001-001-001', // PKCL Payable - BD Expenses
    ],
];
```

Use the key `JPV_UK` or `JPV_BD` from the voucher type plus the voucher's office.

## 6. Checker

```php
<?php

class VoucherAccountRules
{
    public static function key(string $type, string $office): string
    {
        return $type === 'JPV' ? "JPV_{$office}" : $type;
    }

    public static function allows(string $key, Account $a): bool
    {
        $r = config("voucher_rules.$key");
        if (! $r || ! $a->is_postable) return false;
        if (! in_array($a->office, [$r['office'], 'Both'], true)) return false;

        $hit = fn (array $list) => collect($list)
            ->contains(fn ($p) => str_starts_with($a->code, $p));

        if ($hit($r['except'] ?? [])) return true;   // exceptions win
        if ($hit($r['deny']   ?? [])) return false;
        return $hit($r['allow']);
    }

    // Dropdown source
    public static function options(string $key): Collection
    {
        return Account::where('is_postable', true)->get()
            ->filter(fn ($a) => self::allows($key, $a))->values();
    }

    // Server-side validation for every line (do not trust the dropdown)
    public static function validate(string $key, array $lines): void
    {
        $r = config("voucher_rules.$key");

        foreach ($lines as $line) {
            $a = Account::findOrFail($line['account_id']);
            abort_unless(self::allows($key, $a), 422,
                "Account {$a->code} is not allowed on this voucher type.");
        }

        foreach ($r['require_one_of'] ?? [] as $prefix) {
            $found = collect($lines)->contains(fn ($l) =>
                str_starts_with(Account::find($l['account_id'])->code, $prefix));
            abort_unless($found, 422, "Voucher needs at least one line under {$prefix}.");
        }
    }
}
```

## 7. Test (important)

Prefixes break silently if management recodes a group. Add a test that every configured prefix matches at least one account, and that each voucher type has at least one selectable account.

```php
public function test_every_prefix_matches_an_account(): void
{
    foreach (config('voucher_rules') as $key => $r) {
        foreach (array_merge($r['allow'], $r['deny'], $r['except']) as $p) {
            $this->assertTrue(
                Account::where('code', 'like', "$p%")->exists(),
                "Rule $key: prefix $p matches no account"
            );
        }
        $this->assertGreaterThan(0, VoucherAccountRules::options($key)->count());
    }
}
```

## 8. Please confirm with management

1. **Depreciation on BPV:** I denied it, because depreciation has no bank movement. It stays on JPV. You asked for "Expenses: All", so remove `300-001-021` from the BPV deny list if you want it allowed.
2. **Income on BRV:** you did not specify it. I allowed Other Income only (Exchange Gain, Miscellaneous Income), so sales are booked through JRV first and the BRV clears the receivable.
3. **JRV scope:** you did not define what Journal Receivables covers. I limited it to receivables, income, marketplace and processor charges, and Output VAT. Tell me if it should be wider.
4. **BD liabilities:** only PKCL Payable - BD Expenses is allowed, because PKCL pays everything and BD has no accounts. Suppliers Payable and Accrued Expenses are marked "Both" in the chart, but are hidden from BD by this rule.
5. **Bank in header:** both Lloyds accounts are allowed on BPV and BRV. If Expense should be payments only and Revenue receipts only, add that to the header rule.

## 9. Problems found in the Excel sheet

| Row | Problem |
|---|---|
| `300-001-003-002-001` MD SIR SIM | No Level, Type, Normal Balance, Postable or Office. It will not be selectable (and may fail import) |
| `300-001-003-002-002` CEO SIR SIM | Same as above |
| `100-002-006-001-002` BD STOCK | Office is `UK`, so BD can never use it. If BD should post to it, change to `BD` or `Both` |
| Related Party Receivables | This group is gone from the chart, so no rule is needed for it |

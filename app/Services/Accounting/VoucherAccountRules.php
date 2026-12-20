<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherType;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class VoucherAccountRules
{
    private const TYPE_TO_KEY = [
        'bank_payment' => 'BPV',
        'bank_receipt' => 'BRV',
        'journal_receivable' => 'JRV',
    ];

    public static function ruleKey(AccVoucherType $type, AccOffice $office): ?string
    {
        if ($type->code === 'journal_payable') {
            return strtoupper((string) $office->country_code) === 'BD' ? 'JPV_BD' : 'JPV_UK';
        }

        return self::TYPE_TO_KEY[$type->code] ?? null;
    }

    /** @return Collection<int, AccAccount> */
    public static function lineAccounts(AccVoucherType $type, AccOffice $office): Collection
    {
        $key = self::ruleKey($type, $office);
        if ($key === null) {
            return self::fallbackLineAccounts($office);
        }

        return self::postableForOffice($office)->filter(
            fn (AccAccount $a) => self::allows($key, $a, $office) && $a->cash_bank_type === null
        )->values();
    }

    /** @return Collection<int, AccAccount> */
    public static function bankAccounts(AccVoucherType $type, AccOffice $office): Collection
    {
        $key = self::ruleKey($type, $office);
        $prefix = $key ? config("voucher_rules.{$key}.bank_header") : null;
        if (! $prefix) {
            return collect();
        }

        return self::postableForOffice($office)->filter(
            fn (AccAccount $a) => $a->cash_bank_type === 'bank' && self::codeMatchesPrefix($a->account_code, $prefix)
        )->values();
    }

    public static function autoCreditAccount(AccVoucherType $type, AccOffice $office): ?AccAccount
    {
        $key = self::ruleKey($type, $office);
        $prefix = $key ? config("voucher_rules.{$key}.auto_credit") : null;
        if (! $prefix) {
            return null;
        }

        return self::postableForOffice($office)->first(
            fn (AccAccount $a) => self::codeMatchesPrefix($a->account_code, $prefix)
        ) ?? AccAccount::bySystemKey(AccAccount::SYSTEM_KEY_PKCL_BD_EXPENSES_PAYABLE);
    }

    public static function assertVoucherAccounts(AccVoucher $voucher, bool $complete = false): void
    {
        $voucher->loadMissing(['voucherType', 'office', 'lines.account', 'cashBankAccount']);
        $type = $voucher->voucherType;
        $office = $voucher->office;
        $key = self::ruleKey($type, $office);

        if ($complete && $type->group_code === 'bank') {
            $bank = $voucher->cashBankAccount;
            if (! $bank) {
                throw new InvalidArgumentException('Select the bank account.');
            }
            $headerPrefix = $key ? config("voucher_rules.{$key}.bank_header") : null;
            if ($headerPrefix && ! self::codeMatchesPrefix($bank->account_code, $headerPrefix)) {
                throw new InvalidArgumentException('The bank account is not allowed for this voucher type.');
            }
        }

        if ($key === null) {
            return;
        }

        $userLines = $voucher->lines->where('is_system_generated', false);
        foreach ($userLines as $line) {
            $account = $line->account;
            if (! $account) {
                continue;
            }
            if (! self::allows($key, $account, $office)) {
                throw new InvalidArgumentException("Account {$account->account_code} is not allowed on this voucher type.");
            }
        }

        if (! $complete) {
            return;
        }

        foreach (config("voucher_rules.{$key}.require_one_of") ?? [] as $prefix) {
            $found = $userLines->contains(
                fn ($line) => $line->account && self::codeMatchesPrefix($line->account->account_code, $prefix)
            );
            if (! $found) {
                throw new InvalidArgumentException("This voucher needs at least one line under {$prefix}.");
            }
        }

        $autoPrefix = config("voucher_rules.{$key}.auto_credit");
        if ($autoPrefix) {
            $creditLine = $voucher->lines->where('is_system_generated', true)->first();
            if ($creditLine?->account && ! self::codeMatchesPrefix($creditLine->account->account_code, $autoPrefix)) {
                throw new InvalidArgumentException('The automatic payable line uses an invalid account.');
            }
        }
    }

    public static function codeMatchesPrefix(string $code, string $prefix): bool
    {
        return $code === $prefix || str_starts_with($code, $prefix.'-');
    }

    private static function allows(string $key, AccAccount $account, AccOffice $office): bool
    {
        if ($account->is_group || ! $account->is_active) {
            return false;
        }

        if ($account->office_id !== null && (int) $account->office_id !== (int) $office->id) {
            return false;
        }

        $rule = config("voucher_rules.{$key}");
        if (! $rule) {
            return false;
        }

        $hit = fn (array $list) => collect($list)->contains(
            fn ($p) => self::codeMatchesPrefix($account->account_code, $p)
        );

        if ($hit($rule['except'] ?? [])) {
            return true;
        }
        if ($hit($rule['deny'] ?? [])) {
            return false;
        }

        return $hit($rule['allow'] ?? []);
    }

    /** @return Collection<int, AccAccount> */
    private static function postableForOffice(AccOffice $office): Collection
    {
        return AccAccount::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->where(function ($q) use ($office) {
                $q->whereNull('office_id')->orWhere('office_id', $office->id);
            })
            ->orderBy('account_code')
            ->get();
    }

    /** @return Collection<int, AccAccount> */
    private static function fallbackLineAccounts(AccOffice $office): Collection
    {
        return self::postableForOffice($office)->filter(fn (AccAccount $a) => $a->cash_bank_type === null)->values();
    }
}
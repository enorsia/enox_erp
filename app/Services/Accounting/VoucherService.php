<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccExchangeRate;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\Accounting\AccJournal;
use App\Models\Accounting\AccJournalLine;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherAttachment;
use App\Models\Accounting\AccVoucherLine;
use App\Models\Accounting\AccVoucherSequence;
use App\Models\Accounting\AccVoucherStatusLog;
use App\Models\Accounting\AccVoucherType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class VoucherService
{
    /*
    |--------------------------------------------------------------------------
    | Public / Entry-Point Methods
    |--------------------------------------------------------------------------
    | Methods called directly by controllers or other external classes.
    | These methods serve as the main entry points of this service.
    */

    public function saveStepOfficeAndType(int $officeId, int $typeId, int $userId): AccVoucher
    {
        $office = AccOffice::query()->findOrFail($officeId);
        $type = AccVoucherType::query()->where('is_active', true)->findOrFail($typeId);
        $this->assertOfficeAllowsVoucherType($office, $type);

        $date = now()->toDateString();
        $period = AccFiscalPeriod::findForDate($date);
        if (! $period) {
            throw new InvalidArgumentException('No fiscal period exists for today. Set up the financial calendar first.');
        }

        $currency = $this->defaultCurrencyFor($office, $type);
        $rate = $this->exchangeRateFor($currency, $period->id);

        return AccVoucher::query()->create([
            'voucher_type_id' => $type->id,
            'office_id' => $office->id,
            'financial_year_id' => $period->financial_year_id,
            'fiscal_period_id' => $period->id,
            'voucher_date' => $date,
            'currency_code' => $currency,
            'exchange_rate_to_gbp' => $rate,
            'status' => 'draft',
            'created_by' => $userId,
        ]);
    }

    /** Reassign office / type on an existing draft (launcher “change” flow). */
    public function updateDraftOfficeAndType(AccVoucher $voucher, int $officeId, int $typeId): void
    {
        $office = AccOffice::query()->findOrFail($officeId);
        $type = AccVoucherType::query()->where('is_active', true)->findOrFail($typeId);
        $this->assertOfficeAllowsVoucherType($office, $type);

        $date = $voucher->voucher_date?->toDateString() ?? now()->toDateString();
        $period = AccFiscalPeriod::findForDate($date);
        if (! $period) {
            throw new InvalidArgumentException('Voucher date does not fall in any fiscal period.');
        }

        $currency = $this->defaultCurrencyFor($office, $type);
        $rate = $this->exchangeRateFor($currency, $period->id);

        $typeChanged = (int) $voucher->voucher_type_id !== (int) $type->id;

        $voucher->fill([
            'voucher_type_id' => $type->id,
            'office_id' => $office->id,
            'financial_year_id' => $period->financial_year_id,
            'fiscal_period_id' => $period->id,
            'currency_code' => $currency,
            'exchange_rate_to_gbp' => $rate,
        ]);

        if ($typeChanged) {
            $voucher->cash_bank_account_id = null;
            $voucher->to_cash_bank_account_id = null;
            $voucher->lines()->delete();
        }

        $voucher->save();
    }

    public function saveStepHeaderAndLines(AccVoucher $voucher, array $data): void
    {
        $voucher->loadMissing('voucherType');

        DB::transaction(function () use ($voucher, $data) {
            $date = $data['voucher_date'];
            $period = AccFiscalPeriod::findForDate($date);
            if (! $period) {
                throw new InvalidArgumentException('Voucher date does not fall in any fiscal period.');
            }

            $currency = $data['currency_code'];
            $rate = $currency === 'GBP'
                ? '1.0000000000'
                : $this->rateFromBdtPerGbp($data['bdt_per_gbp'] ?? null, $period->id);

            $voucher->fill([
                'voucher_date' => $date,
                'financial_year_id' => $period->financial_year_id,
                'fiscal_period_id' => $period->id,
                'currency_code' => $currency,
                'exchange_rate_to_gbp' => $rate,
                'reference_number' => $data['reference_number'] ?? null,
                'narration' => $data['narration'] ?? null,
                'cash_bank_account_id' => $data['cash_bank_account_id'] ?? null,
                'to_cash_bank_account_id' => $data['to_cash_bank_account_id'] ?? null,
            ]);
            $voucher->save();

            $this->syncUserLines($voucher, $data['lines'] ?? [], $rate);
            $this->regenerateSystemLines($voucher, $data, $rate);
            $voucher->load(['voucherType', 'office', 'lines.account', 'cashBankAccount']);
            VoucherAccountRules::assertVoucherAccounts($voucher);
        });
    }

    public function saveStepAttachments(AccVoucher $voucher, Request $request, int $userId): void
    {
        DB::transaction(function () use ($voucher, $request, $userId) {
            $removeIds = array_values(array_unique(array_map('intval', $request->input('remove_attachment_ids', []))));

            if ($removeIds !== []) {
                $toDelete = AccVoucherAttachment::query()
                    ->where('voucher_id', $voucher->id)
                    ->whereIn('id', $removeIds)
                    ->get();

                foreach ($toDelete as $attachment) {
                    Storage::disk('local')->delete($attachment->file_path);
                    $attachment->delete();
                }
            }

            foreach ($request->file('attachments', []) as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }

                $path = $file->store('accounting/vouchers/'.$voucher->id, 'local');

                AccVoucherAttachment::query()->create([
                    'voucher_id' => $voucher->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize(),
                    'uploaded_by' => $userId,
                ]);
            }
        });
    }

    public function layoutForType(AccVoucherType $type): string
    {
        if (in_array($type->code, ['cash_payment', 'bank_payment'], true)) {
            return 'accounting.vouchers.create.bank-payment';
        }
        if (in_array($type->code, ['cash_receipt', 'bank_receipt'], true)) {
            return 'accounting.vouchers.create.bank-receipt';
        }
        if ($type->group_code === 'journal') {
            return 'accounting.vouchers.create.journal';
        }

        return 'accounting.vouchers.create.contra';
    }

    public function changeStatus(AccVoucher $voucher, string $to, int $userId, ?string $reason = null): void
    {
        $reason = trim((string) $reason);

        DB::transaction(function () use ($voucher, $to, $userId, $reason) {
            $locked = AccVoucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            $allowed = array_column($locked->statusChoices(), 'status');

            if (! in_array($to, $allowed, true)) {
                throw new InvalidArgumentException('That status change is not allowed from '.str_replace('_', ' ', $from).'.');
            }

            if (in_array($to, ['rejected', 'cancelled'], true) && $reason === '') {
                throw new InvalidArgumentException('A reason is required to reject or cancel a voucher.');
            }

            if ($from === 'posted') {
                throw new InvalidArgumentException('A posted voucher cannot be changed. Use a reversal voucher.');
            }

            if ($to === 'posted') {
                $this->postToJournal($locked, $userId);
                $this->logStatusChange($locked, $from, 'posted', null, $userId);

                return;
            }

            if ($to === 'approved') {
                $locked->approved_by = $userId;
                $locked->approved_at = now();
                $this->logStatusChange($locked, $from, 'approved', null, $userId);
                $this->postToJournal($locked, $userId);
                $this->logStatusChange($locked, 'approved', 'posted', null, $userId);

                return;
            }

            if ($to === 'submitted') {
                $this->assertLinesReady($locked);
                $locked->submitted_by = $userId;
                $locked->submitted_at = now();
            }

            $locked->status = $to;
            $locked->save();

            $this->logStatusChange($locked, $from, $to, $reason !== '' ? $reason : null, $userId);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Internal / Reusable Methods
    |--------------------------------------------------------------------------
    | Methods used internally within this service class.
    | Keep reusable helper and supporting methods here.
    */

    private function assertOfficeAllowsVoucherType(AccOffice $office, AccVoucherType $type): void
    {
        $country = strtoupper((string) $office->country_code);

        if ($country === 'BD' && $type->code !== 'journal_payable') {
            throw new InvalidArgumentException(
                'The BD office can only use Journal Payables. Choose that voucher type.'
            );
        }

        $ukTypes = ['bank_payment', 'bank_receipt', 'journal_receivable', 'journal_payable'];
        if ($country === 'GB' && ! in_array($type->code, $ukTypes, true)) {
            throw new InvalidArgumentException(
                'This voucher type is not allowed for the UK office.'
            );
        }
    }

    private function logStatusChange(AccVoucher $voucher, string $from, string $to, ?string $reason, int $userId): void
    {
        AccVoucherStatusLog::query()->create([
            'voucher_id' => $voucher->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => $userId,
        ]);
    }

    private function defaultCurrencyFor(AccOffice $office, AccVoucherType $type): string
    {
        if (in_array($type->group_code, ['cash', 'bank', 'contra'], true)) {
            return 'GBP';
        }

        $code = $office->default_currency_code;

        return in_array($code, ['GBP', 'BDT'], true) ? $code : 'GBP';
    }

    private function exchangeRateFor(string $currency, int $fiscalPeriodId): string
    {
        if ($currency === 'GBP') {
            return '1.0000000000';
        }

        $approved = AccExchangeRate::approvedBdtForPeriod($fiscalPeriodId);

        return $approved?->rate_to_gbp ?? '0.0060000000';
    }

    private function rateFromBdtPerGbp(?string $bdtPerGbp, int $fiscalPeriodId): string
    {
        $bdt = $bdtPerGbp !== null && $bdtPerGbp !== '' ? (float) $bdtPerGbp : 0;
        if ($bdt > 0) {
            return number_format(1 / $bdt, 10, '.', '');
        }

        return $this->exchangeRateFor('BDT', $fiscalPeriodId);
    }

    private function syncUserLines(AccVoucher $voucher, array $lines, string $rate): void
    {
        $voucher->loadMissing('voucherType');
        $typeCode = (string) ($voucher->voucherType?->code ?? '');

        $voucher->lines()->where('is_system_generated', false)->delete();

        $lineNumber = 1;
        foreach ($lines as $row) {
            $accountId = $row['account_id'] ?? null;
            if (! $accountId) {
                continue;
            }

            $rawAmount = $row['amount'] ?? null;
            if ($typeCode === 'journal_payable' || $typeCode === 'bank_payment' || $typeCode === 'cash_payment') {
                $debit = $this->amount($rawAmount ?? $row['debit_amount'] ?? null);
                $credit = '0.0000';
            } elseif ($typeCode === 'bank_receipt' || $typeCode === 'cash_receipt') {
                $credit = $this->amount($rawAmount ?? $row['credit_amount'] ?? null);
                $debit = '0.0000';
            } else {
                $debit = $this->amount($row['debit_amount'] ?? null);
                $credit = $this->amount($row['credit_amount'] ?? null);
            }
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $description = Str::limit(trim(strip_tags((string) ($row['description'] ?? ''))), 255, '');

            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => $lineNumber++,
                'account_id' => $accountId,
                'description' => $description !== '' ? $description : null,
                'debit_amount' => $debit,
                'credit_amount' => $credit,
                'debit_base_amount' => $this->toBase($debit, $rate),
                'credit_base_amount' => $this->toBase($credit, $rate),
                'is_system_generated' => false,
            ]);
        }
    }

    private function regenerateSystemLines(AccVoucher $voucher, array $data, string $rate): void
    {
        $voucher->lines()->where('is_system_generated', true)->delete();

        $type = $voucher->voucherType;
        $group = $type->group_code;

        if ($group === 'journal') {
            if ($type->code === 'journal_payable') {
                $this->regenerateJournalPayableCreditLine($voucher, $rate);
            }

            return;
        }

        if ($group === 'contra') {
            $amount = $this->amount($data['contra_amount'] ?? null);
            $fromId = $data['cash_bank_account_id'] ?? null;
            $toId = $data['to_cash_bank_account_id'] ?? null;
            if ($amount <= 0 || ! $fromId || ! $toId) {
                return;
            }

            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => 1,
                'account_id' => $toId,
                'description' => null,
                'debit_amount' => $amount,
                'credit_amount' => 0,
                'debit_base_amount' => $this->toBase($amount, $rate),
                'credit_base_amount' => 0,
                'is_system_generated' => true,
            ]);
            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => 2,
                'account_id' => $fromId,
                'description' => null,
                'debit_amount' => 0,
                'credit_amount' => $amount,
                'debit_base_amount' => 0,
                'credit_base_amount' => $this->toBase($amount, $rate),
                'is_system_generated' => true,
            ]);

            return;
        }

        $bankId = $data['cash_bank_account_id'] ?? null;
        if (! $bankId) {
            return;
        }

        $userLines = $voucher->lines()->where('is_system_generated', false)->get();
        $totalDebit = $userLines->sum(fn ($l) => (float) $l->debit_amount);
        $totalCredit = $userLines->sum(fn ($l) => (float) $l->credit_amount);

        $isPayment = in_array($type->code, ['cash_payment', 'bank_payment'], true);
        $lineNumber = ($userLines->max('line_number') ?? 0) + 1;

        if ($isPayment && $totalDebit > 0) {
            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => $lineNumber,
                'account_id' => $bankId,
                'description' => null,
                'debit_amount' => 0,
                'credit_amount' => $totalDebit,
                'debit_base_amount' => 0,
                'credit_base_amount' => $this->toBase($totalDebit, $rate),
                'is_system_generated' => true,
            ]);

            return;
        }

        $netDebit = max(0, $totalCredit - $totalDebit);
        if ($netDebit > 0) {
            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => $lineNumber,
                'account_id' => $bankId,
                'description' => null,
                'debit_amount' => $netDebit,
                'credit_amount' => 0,
                'debit_base_amount' => $this->toBase($netDebit, $rate),
                'credit_base_amount' => 0,
                'is_system_generated' => true,
            ]);
        }
    }

    private function regenerateJournalPayableCreditLine(AccVoucher $voucher, string $rate): void
    {
        $voucher->loadMissing(['voucherType', 'office']);
        $payable = VoucherAccountRules::autoCreditAccount($voucher->voucherType, $voucher->office);
        if (! $payable) {
            throw new InvalidArgumentException('System account PKCL Payable - BD Expenses is missing. Re-seed the chart of accounts.');
        }

        $userLines = $voucher->lines()->where('is_system_generated', false)->get();
        $totalDebit = '0.0000';
        foreach ($userLines as $line) {
            $totalDebit = bcadd($totalDebit, $this->money($line->debit_amount), 4);
        }

        if (bccomp($totalDebit, '0', 4) !== 1) {
            return;
        }

        $lineNumber = (int) ($userLines->max('line_number') ?? 0) + 1;

        AccVoucherLine::query()->create([
            'voucher_id' => $voucher->id,
            'line_number' => $lineNumber,
            'account_id' => $payable->id,
            'description' => null,
            'debit_amount' => 0,
            'credit_amount' => $totalDebit,
            'debit_base_amount' => 0,
            'credit_base_amount' => $this->toBase($totalDebit, $rate),
            'is_system_generated' => true,
        ]);
    }

    private function amount(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.0000';
        }

        return number_format((float) $value, 4, '.', '');
    }

    private function toBase(string $amount, string $rate): string
    {
        $base = (float) $amount * (float) $rate;

        return number_format($base, 4, '.', '');
    }

    private function postToJournal(AccVoucher $voucher, int $userId): void
    {
        $voucher->load([
            'office',
            'financialYear',
            'fiscalPeriod',
            'voucherType',
            'lines.account',
            'cashBankAccount',
            'toCashBankAccount',
        ]);

        if ($voucher->journal_id !== null) {
            throw new InvalidArgumentException('This voucher is already posted.');
        }

        if (! $voucher->office || ! $voucher->office->is_active) {
            throw new InvalidArgumentException('The office is not active.');
        }

        $period = $voucher->fiscalPeriod;
        $year = $voucher->financialYear;
        $date = $voucher->voucher_date->toDateString();

        if (! $period || ! $year || (int) $period->financial_year_id !== (int) $voucher->financial_year_id) {
            throw new InvalidArgumentException('The voucher period does not belong to its financial year.');
        }

        if ($date < $period->start_date->toDateString() || $date > $period->end_date->toDateString()) {
            throw new InvalidArgumentException('The voucher date is outside its fiscal period.');
        }

        if ($period->status !== 'open' || $year->status !== 'open') {
            throw new InvalidArgumentException('Posting needs an open period and an open financial year.');
        }

        $this->assertRate($voucher);
        $this->assertLinesReady($voucher);

        $reversesJournalId = $this->reversesJournalId($voucher);
        $number = $this->nextVoucherNumber($voucher);

        $journal = AccJournal::query()->create([
            'journal_number' => $number,
            'office_id' => $voucher->office_id,
            'financial_year_id' => $voucher->financial_year_id,
            'fiscal_period_id' => $voucher->fiscal_period_id,
            'journal_date' => $date,
            'currency_code' => $voucher->currency_code,
            'exchange_rate_to_gbp' => $voucher->exchange_rate_to_gbp,
            'source_type' => 'voucher',
            'source_id' => $voucher->id,
            'narration' => $voucher->narration,
            'reference_number' => $voucher->reference_number,
            'reverses_journal_id' => $reversesJournalId,
            'posted_by' => $userId,
            'posted_at' => now(),
        ]);

        foreach ($voucher->lines as $line) {
            AccJournalLine::query()->create([
                'journal_id' => $journal->id,
                'line_number' => $line->line_number,
                'account_id' => $line->account_id,
                'office_id' => $voucher->office_id,
                'journal_date' => $date,
                'description' => $line->description,
                'debit_amount' => $line->debit_amount,
                'credit_amount' => $line->credit_amount,
                'debit_base_amount' => $line->debit_base_amount,
                'credit_base_amount' => $line->credit_base_amount,
            ]);
        }

        $this->assertJournalBalances($journal);

        $voucher->fill([
            'voucher_number' => $number,
            'status' => 'posted',
            'journal_id' => $journal->id,
            'posted_by' => $userId,
            'posted_at' => now(),
        ])->save();
    }

    private function assertLinesReady(AccVoucher $voucher): void
    {
        $voucher->loadMissing([
            'voucherType',
            'lines.account',
            'cashBankAccount',
            'toCashBankAccount',
        ]);

        $this->assertRate($voucher);
        $this->assertHeaderAccounts($voucher);
        VoucherAccountRules::assertVoucherAccounts($voucher, true);

        $lines = $voucher->lines;
        if ($lines->count() < 2) {
            throw new InvalidArgumentException('A voucher needs at least two lines.');
        }

        $group = $voucher->voucherType->group_code;
        $debit = '0.0000';
        $credit = '0.0000';
        $debitBase = '0.0000';
        $creditBase = '0.0000';

        foreach ($lines as $line) {
            $account = $line->account;
            if (! $account || ! $account->is_active || $account->is_group) {
                throw new InvalidArgumentException('Each line must use an active posting account.');
            }

            if ($account->office_id !== null && (int) $account->office_id !== (int) $voucher->office_id) {
                throw new InvalidArgumentException('A line account is not allowed for this office.');
            }

            $lineDebit = $this->money($line->debit_amount);
            $lineCredit = $this->money($line->credit_amount);
            $debitSide = bccomp($lineDebit, '0', 4) === 1;
            $creditSide = bccomp($lineCredit, '0', 4) === 1;
            if ($debitSide === $creditSide) {
                throw new InvalidArgumentException('Each line needs a debit or a credit, not both and not neither.');
            }

            $isCashBank = $account->cash_bank_type !== null;
            if ($group === 'journal' && $isCashBank) {
                throw new InvalidArgumentException('Journal vouchers cannot use cash or bank accounts.');
            }

            if (in_array($group, ['cash', 'bank'], true) && $isCashBank && ! $line->is_system_generated) {
                throw new InvalidArgumentException('Cash and bank lines on payment and receipt vouchers are generated by the system.');
            }

            $debit = bcadd($debit, $lineDebit, 4);
            $credit = bcadd($credit, $lineCredit, 4);
            $debitBase = bcadd($debitBase, $this->money($line->debit_base_amount), 4);
            $creditBase = bcadd($creditBase, $this->money($line->credit_base_amount), 4);
        }

        if (bccomp($debit, $credit, 4) !== 0) {
            throw new InvalidArgumentException('Total debit must equal total credit.');
        }

        if (bccomp($debitBase, $creditBase, 4) !== 0) {
            throw new InvalidArgumentException('Total GBP debit must equal total GBP credit.');
        }
    }

    private function assertRate(AccVoucher $voucher): void
    {
        $rate = $this->moneyRate($voucher->exchange_rate_to_gbp);
        $group = $voucher->voucherType->group_code;

        if (in_array($group, ['cash', 'bank', 'contra'], true) && $voucher->currency_code !== 'GBP') {
            throw new InvalidArgumentException('Cash, bank and contra vouchers must be GBP.');
        }

        if ($voucher->currency_code === 'GBP' && bccomp($rate, '1', 10) !== 0) {
            throw new InvalidArgumentException('A GBP voucher must use exchange rate 1.');
        }

        if (bccomp($rate, '0', 10) !== 1) {
            throw new InvalidArgumentException('The exchange rate is missing or zero.');
        }
    }

    private function assertHeaderAccounts(AccVoucher $voucher): void
    {
        $type = $voucher->voucherType;
        $group = $type->group_code;

        if ($group === 'journal') {
            if ($voucher->cash_bank_account_id || $voucher->to_cash_bank_account_id) {
                throw new InvalidArgumentException('Journal vouchers do not use a cash or bank account.');
            }

            return;
        }

        $from = $voucher->cashBankAccount;
        if (! $from) {
            throw new InvalidArgumentException('Select the cash or bank account.');
        }

        $this->assertCashBankAccount($voucher, $from, $this->expectedCashBankType($type->code, 'from'));

        if ($group !== 'contra') {
            if ($voucher->to_cash_bank_account_id) {
                throw new InvalidArgumentException('Only contra vouchers use a destination account.');
            }

            return;
        }

        $to = $voucher->toCashBankAccount;
        if (! $to) {
            throw new InvalidArgumentException('Select the destination account.');
        }

        if ((int) $to->id === (int) $from->id) {
            throw new InvalidArgumentException('Source and destination must be different accounts.');
        }

        $this->assertCashBankAccount($voucher, $to, $this->expectedCashBankType($type->code, 'to'));
    }

    private function assertCashBankAccount(AccVoucher $voucher, AccAccount $account, string $expectedType): void
    {
        if (! $account->is_active || $account->is_group || $account->cash_bank_type !== $expectedType) {
            throw new InvalidArgumentException('The cash or bank account does not match this voucher type.');
        }

        if ($account->office_id !== null && (int) $account->office_id !== (int) $voucher->office_id) {
            throw new InvalidArgumentException('The cash or bank account is not allowed for this office.');
        }
    }

    private function expectedCashBankType(string $code, string $side): string
    {
        return match ($code) {
            'cash_payment', 'cash_receipt', 'contra_cash_to_cash' => 'cash',
            'bank_payment', 'bank_receipt', 'contra_bank_to_bank' => 'bank',
            'contra_cash_to_bank' => $side === 'from' ? 'cash' : 'bank',
            'contra_bank_to_cash' => $side === 'from' ? 'bank' : 'cash',
            default => throw new InvalidArgumentException('This voucher type cannot be posted.'),
        };
    }

    private function reversesJournalId(AccVoucher $voucher): ?int
    {
        if (! $voucher->reverses_voucher_id) {
            return null;
        }

        $original = AccVoucher::query()->whereKey($voucher->reverses_voucher_id)->lockForUpdate()->first();
        if (! $original || $original->status !== 'posted' || ! $original->journal_id) {
            throw new InvalidArgumentException('The voucher being reversed is not posted.');
        }

        if ((int) $original->office_id !== (int) $voucher->office_id) {
            throw new InvalidArgumentException('A reversal must use the same office.');
        }

        if ($original->reverses_voucher_id) {
            throw new InvalidArgumentException('A reversal voucher cannot be reversed.');
        }

        $alreadyReversed = AccJournal::query()->where('reverses_journal_id', $original->journal_id)->exists();
        if ($alreadyReversed) {
            throw new InvalidArgumentException('That voucher is already reversed.');
        }

        return (int) $original->journal_id;
    }

    private function nextVoucherNumber(AccVoucher $voucher): string
    {
        $keys = [
            'office_id' => $voucher->office_id,
            'financial_year_id' => $voucher->financial_year_id,
            'voucher_type_id' => $voucher->voucher_type_id,
        ];

        $sequence = AccVoucherSequence::query()->where($keys)->lockForUpdate()->first();
        if (! $sequence) {
            $sequence = AccVoucherSequence::query()->create($keys + ['last_number' => 0]);
            $sequence = AccVoucherSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
        }

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf(
            '%s-%s-%04d',
            $voucher->voucherType->prefix,
            $voucher->financialYear->year_label,
            $sequence->last_number
        );
    }

    private function assertJournalBalances(AccJournal $journal): void
    {
        $lines = AccJournalLine::query()->where('journal_id', $journal->id)->get();
        if ($lines->count() < 2) {
            throw new InvalidArgumentException('The journal needs at least two lines.');
        }

        $debit = '0.0000';
        $credit = '0.0000';
        $debitBase = '0.0000';
        $creditBase = '0.0000';

        foreach ($lines as $line) {
            $debit = bcadd($debit, $this->money($line->debit_amount), 4);
            $credit = bcadd($credit, $this->money($line->credit_amount), 4);
            $debitBase = bcadd($debitBase, $this->money($line->debit_base_amount), 4);
            $creditBase = bcadd($creditBase, $this->money($line->credit_base_amount), 4);
        }

        if (bccomp($debit, $credit, 4) !== 0 || bccomp($debitBase, $creditBase, 4) !== 0) {
            throw new InvalidArgumentException('Journal debit and credit do not balance.');
        }
    }

    private function money(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.0000';
        }

        return bcadd((string) $value, '0', 4);
    }

    private function moneyRate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        return bcadd((string) $value, '0', 10);
    }
}

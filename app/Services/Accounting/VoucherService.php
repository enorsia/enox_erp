<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccExchangeRate;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherAttachment;
use App\Models\Accounting\AccVoucherLine;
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

    /*
    |--------------------------------------------------------------------------
    | Internal / Reusable Methods
    |--------------------------------------------------------------------------
    | Methods used internally within this service class.
    | Keep reusable helper and supporting methods here.
    */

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
        $voucher->lines()->where('is_system_generated', false)->delete();

        $lineNumber = 1;
        foreach ($lines as $row) {
            $accountId = $row['account_id'] ?? null;
            if (! $accountId) {
                continue;
            }

            $debit = $this->amount($row['debit_amount'] ?? null);
            $credit = $this->amount($row['credit_amount'] ?? null);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $description = Str::limit(strip_tags($row['description'] ?? ''), 255, '');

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
}

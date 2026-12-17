<?php

namespace Database\Seeders;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccExchangeRate;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\Accounting\AccJournal;
use App\Models\Accounting\AccJournalLine;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherLine;
use App\Models\Accounting\AccVoucherSequence;
use App\Models\Accounting\AccVoucherType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Posted sample vouchers for checking the general ledger.
 *
 * December 2026, Lloyds Bank - Revenue (all offices, all types, GBP):
 * opening 17,500.00 Dr, period debit 11,250.00, period credit 3,000.00, closing 25,750.00 Dr.
 * Page size is 100, so page 1 ends at 24,400.00 Dr and page 2 ends at 25,750.00 Dr.
 *
 * December 2026, Enorsia Net Sales:
 * opening 22,500.00 Cr, period debit 200.00, period credit 11,250.00, closing 33,550.00 Cr.
 */
class AccGeneralLedgerSampleSeeder extends Seeder
{
    private int $ref = 0;

    /** @var array<string, AccFiscalPeriod> */
    private array $periods = [];

    /** @var array<int, string> */
    private array $rates = [];

    public function run(): void
    {
        if (DB::table('acc_vouchers')->where('reference_number', 'like', 'GL-DEMO-%')->exists()) {
            $this->command?->info('General ledger sample already loaded.');

            return;
        }

        $userId = (int) DB::table('users')->orderBy('id')->value('id');
        if ($userId < 1) {
            $this->command?->error('General ledger sample skipped: no user to post with.');

            return;
        }

        $offices = [
            'uk' => AccOffice::query()->where('code', 10001)->first(),
            'bd' => AccOffice::query()->where('code', 10002)->first(),
        ];
        if (! $offices['uk'] || ! $offices['bd']) {
            $this->command?->error('General ledger sample skipped: offices are missing.');

            return;
        }

        $accounts = $this->accounts();
        $types = AccVoucherType::query()->get()->keyBy('code');
        $entries = $this->entries();

        DB::transaction(function () use ($entries, $offices, $accounts, $types, $userId) {
            foreach ($entries as $entry) {
                $this->post($entry, $offices, $accounts, $types, $userId);
            }
        });

        $this->command?->info('General ledger sample posted: '.count($entries).' vouchers.');
        $this->command?->info('Check Lloyds Bank - Revenue for December 2026: opening 17,500.00 Dr, debit 11,250.00, credit 3,000.00, closing 25,750.00 Dr.');
    }

    private function accounts(): array
    {
        $codes = [
            'lloyds_revenue' => '100-002-001-001-002',
            'lloyds_expense' => '100-002-001-001-001',
            'worldpay' => '100-002-002-001-001',
            'furniture' => '100-001-001-001-001',
            'rent' => '300-001-001-002-001',
            'sales' => '400-001-001-001-001',
            'rayman' => '300-001-018-004-001',
            'pkcl_bd' => '500-001-001-001-001',
            'pkcl_uk' => '500-001-001-001-003',
        ];

        $accounts = [];
        foreach ($codes as $key => $code) {
            $account = AccAccount::query()->where('account_code', $code)->where('is_group', false)->first();
            if (! $account) {
                throw new RuntimeException('Missing posting account '.$code);
            }
            $accounts[$key] = $account;
        }

        return $accounts;
    }

    private function entries(): array
    {
        $rows = [
            $this->entry('2025-10-15', 'uk', 'GBP', 'bank_receipt', 'Opening float', [
                $this->line('lloyds_revenue', '5000.0000', null, 'Opening float'),
                $this->line('sales', null, '5000.0000', 'Opening float'),
            ]),
            $this->entry('2026-09-01', 'uk', 'GBP', 'bank_payment', 'Premises rent', [
                $this->line('rent', '2000.0000', null, 'Premises rent'),
                $this->line('lloyds_expense', null, '2000.0000', 'Premises rent'),
            ]),
            $this->entry('2026-09-05', 'uk', 'GBP', 'bank_receipt', 'September settlement', [
                $this->line('lloyds_revenue', '2000.0000', null, 'September settlement'),
                $this->line('sales', null, '2000.0000', 'September settlement'),
            ]),
            $this->entry('2026-09-20', 'uk', 'GBP', 'bank_receipt', 'September settlement', [
                $this->line('lloyds_revenue', '1000.0000', null, 'September settlement'),
                $this->line('sales', null, '1000.0000', 'September settlement'),
            ]),
            $this->entry('2026-10-01', 'uk', 'GBP', 'bank_payment', 'Premises rent', [
                $this->line('rent', '2000.0000', null, 'Premises rent'),
                $this->line('lloyds_expense', null, '2000.0000', 'Premises rent'),
            ]),
            $this->entry('2026-10-03', 'uk', 'GBP', 'bank_receipt', 'October Worldpay payout', [
                $this->line('lloyds_revenue', '1000.0000', null, null),
                $this->line('sales', null, '1000.0000', null),
            ]),
            $this->entry('2026-10-17', 'uk', 'GBP', 'bank_receipt', 'Worldpay settlement & fees', [
                $this->line('lloyds_revenue', '1500.0000', null, 'Worldpay settlement & fees'),
                $this->line('sales', null, '1500.0000', 'Worldpay settlement & fees'),
            ]),
            $this->entry('2026-10-28', 'uk', 'GBP', 'bank_receipt', 'October settlement', [
                $this->line('lloyds_revenue', '500.0000', null, 'October settlement'),
                $this->line('sales', null, '500.0000', 'October settlement'),
            ]),
            $this->entry('2026-11-01', 'uk', 'GBP', 'bank_payment', 'Premises rent', [
                $this->line('rent', '2000.0000', null, 'Premises rent'),
                $this->line('lloyds_expense', null, '2000.0000', 'Premises rent'),
            ]),
            $this->entry('2026-11-02', 'uk', 'GBP', 'journal_adjustment', 'Furniture purchase', [
                $this->line('furniture', '1200.0000', null, 'Furniture purchase'),
                $this->line('pkcl_uk', null, '1200.0000', 'Furniture purchase'),
            ]),
            $this->entry('2026-11-04', 'uk', 'GBP', 'bank_receipt', 'November settlement', [
                $this->line('lloyds_revenue', '2000.0000', null, 'November settlement'),
                $this->line('sales', null, '2000.0000', 'November settlement'),
            ]),
            $this->entry('2026-11-10', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
                $this->line('rayman', '125000.0000', null, 'BD office cost'),
                $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
            ]),
            $this->entry('2026-11-12', 'uk', 'GBP', 'bank_receipt', 'November settlement', [
                $this->line('lloyds_revenue', '2500.0000', null, 'November settlement'),
                $this->line('sales', null, '2500.0000', 'November settlement'),
            ]),
            $this->entry('2026-11-18', 'uk', 'GBP', 'contra_bank_to_bank', 'Transfer to Lloyds Expense', [
                $this->line('lloyds_expense', '1000.0000', null, 'Transfer to Lloyds Expense'),
                $this->line('lloyds_revenue', null, '1000.0000', 'Transfer to Lloyds Expense'),
            ]),
            $this->entry('2026-11-20', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
                $this->line('rayman', '125000.0000', null, 'BD office cost'),
                $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
            ]),
            $this->entry('2026-11-25', 'uk', 'GBP', 'bank_receipt', 'November settlement', [
                $this->line('lloyds_revenue', '3000.0000', null, 'November settlement'),
                $this->line('sales', null, '3000.0000', 'November settlement'),
            ]),
            $this->entry('2026-11-30', 'uk', 'GBP', 'journal_income', 'November sales recognised', [
                $this->line('worldpay', '4000.0000', null, 'November sales recognised'),
                $this->line('sales', null, '4000.0000', 'November sales recognised'),
            ]),
        ];

        $rows = array_merge($rows, $this->receipts('2026-12-01', 20, '100.0000'));
        $rows[] = $this->entry('2026-12-01', 'uk', 'GBP', 'bank_payment', 'Premises rent', [
            $this->line('rent', '2000.0000', null, 'Premises rent'),
            $this->line('lloyds_expense', null, '2000.0000', 'Premises rent'),
        ]);
        $rows = array_merge($rows, $this->receipts('2026-12-03', 20, '100.0000'));
        $rows = array_merge($rows, $this->receipts('2026-12-05', 20, '100.0000'));
        $rows = array_merge($rows, $this->receipts('2026-12-08', 20, '100.0000'));
        $rows[] = $this->entry('2026-12-10', 'uk', 'GBP', 'contra_bank_to_bank', 'Transfer to Lloyds Expense', [
            $this->line('lloyds_expense', '3000.0000', null, 'Transfer to Lloyds Expense'),
            $this->line('lloyds_revenue', null, '3000.0000', 'Transfer to Lloyds Expense'),
        ]);
        $rows = array_merge($rows, $this->receipts('2026-12-12', 20, '100.0000'));
        $rows[] = $this->entry('2026-12-15', 'uk', 'GBP', 'journal_adjustment', 'Rent accrual reversal', [
            $this->line('pkcl_uk', '500.0000', null, 'Rent accrual reversal'),
            $this->line('rent', null, '500.0000', 'Rent accrual reversal'),
        ]);
        $rows[] = $this->entry('2026-12-18', 'uk', 'GBP', 'journal_adjustment', 'Rent and furniture recharge', [
            $this->line('rent', '300.0000', null, 'Rent and furniture recharge'),
            $this->line('furniture', '200.0000', null, 'Rent and furniture recharge'),
            $this->line('pkcl_uk', null, '500.0000', 'Rent and furniture recharge'),
        ]);
        $rows[] = $this->entry('2026-12-18', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
            $this->line('rayman', '125000.0000', null, 'BD office cost'),
            $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
        ]);
        $rows = array_merge($rows, $this->receipts('2026-12-20', 5, '250.0000'));
        $rows[] = $this->entry('2026-12-04', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
            $this->line('rayman', '125000.0000', null, 'BD office cost'),
            $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
        ]);
        $rows[] = $this->entry('2026-12-11', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
            $this->line('rayman', '125000.0000', null, 'BD office cost'),
            $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
        ]);
        $rows[] = $this->entry('2026-12-24', 'bd', 'BDT', 'journal_payable', 'BD office cost', [
            $this->line('rayman', '125000.0000', null, 'BD office cost'),
            $this->line('pkcl_bd', null, '125000.0000', 'BD office cost'),
        ]);
        $rows[] = $this->entry('2026-12-31', 'uk', 'GBP', 'journal_adjustment', 'Sales refund', [
            $this->line('sales', '200.0000', null, 'Sales refund'),
            $this->line('worldpay', null, '200.0000', 'Sales refund'),
        ]);

        return $rows;
    }

    private function receipts(string $date, int $count, string $amount): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = $this->entry($date, 'uk', 'GBP', 'bank_receipt', 'Worldpay settlement', [
                $this->line('lloyds_revenue', $amount, null, 'Worldpay settlement'),
                $this->line('sales', null, $amount, 'Worldpay settlement'),
            ]);
        }

        return $rows;
    }

    private function entry(string $date, string $office, string $currency, string $type, string $narration, array $lines): array
    {
        return compact('date', 'office', 'currency', 'type', 'narration', 'lines');
    }

    private function line(string $key, ?string $debit, ?string $credit, ?string $description): array
    {
        return compact('key', 'debit', 'credit', 'description');
    }

    private function post(array $entry, array $offices, array $accounts, $types, int $userId): void
    {
        $type = $types->get($entry['type']);
        $office = $offices[$entry['office']] ?? null;
        if (! $type || ! $office) {
            throw new RuntimeException('Sample voucher is missing a type or office.');
        }

        $period = $this->periodFor($entry['date']);
        $year = $period->financialYear;
        $rate = $this->rateFor((int) $period->id, $entry['currency']);
        $number = $this->nextNumber((int) $office->id, (int) $year->id, (int) $type->id, $type->prefix, (string) $year->year_label);

        $built = [];
        $debit = '0.0000';
        $credit = '0.0000';
        $debitBase = '0.0000';
        $creditBase = '0.0000';
        $lineNumber = 1;

        foreach ($entry['lines'] as $line) {
            $account = $accounts[$line['key']] ?? null;
            if (! $account) {
                throw new RuntimeException('Sample line is missing an account.');
            }

            $lineDebit = $this->amount($line['debit']);
            $lineCredit = $this->amount($line['credit']);
            $hasDebit = bccomp($lineDebit, '0', 4) === 1;
            $hasCredit = bccomp($lineCredit, '0', 4) === 1;
            if ($hasDebit === $hasCredit) {
                throw new RuntimeException('Sample line must be a debit or a credit.');
            }

            $baseDebit = $hasDebit ? $this->base($lineDebit, $rate) : '0.0000';
            $baseCredit = $hasCredit ? $this->base($lineCredit, $rate) : '0.0000';
            $built[] = [
                'line_number' => $lineNumber,
                'account_id' => (int) $account->id,
                'description' => $line['description'],
                'debit_amount' => $lineDebit,
                'credit_amount' => $lineCredit,
                'debit_base_amount' => $baseDebit,
                'credit_base_amount' => $baseCredit,
                'is_system_generated' => $account->cash_bank_type !== null,
                'cash_bank' => $account->cash_bank_type !== null,
            ];
            $debit = bcadd($debit, $lineDebit, 4);
            $credit = bcadd($credit, $lineCredit, 4);
            $debitBase = bcadd($debitBase, $baseDebit, 4);
            $creditBase = bcadd($creditBase, $baseCredit, 4);
            $lineNumber++;
        }

        if (count($built) < 2 || bccomp($debit, $credit, 4) !== 0 || bccomp($debitBase, $creditBase, 4) !== 0) {
            throw new RuntimeException('Sample journal does not balance: '.$entry['narration']);
        }

        $cashBankId = null;
        $toCashBankId = null;
        if ($type->group_code === 'contra') {
            foreach ($built as $line) {
                if (bccomp($line['credit_amount'], '0', 4) === 1) {
                    $cashBankId = $line['account_id'];
                }
                if (bccomp($line['debit_amount'], '0', 4) === 1) {
                    $toCashBankId = $line['account_id'];
                }
            }
        } elseif (in_array($type->group_code, ['bank', 'cash'], true)) {
            foreach ($built as $line) {
                if ($line['cash_bank']) {
                    $cashBankId = $line['account_id'];
                }
            }
        }

        $now = now();
        $voucher = AccVoucher::query()->create([
            'voucher_type_id' => $type->id,
            'office_id' => $office->id,
            'financial_year_id' => $year->id,
            'fiscal_period_id' => $period->id,
            'voucher_number' => $number,
            'voucher_date' => $entry['date'],
            'currency_code' => $entry['currency'],
            'exchange_rate_to_gbp' => $rate,
            'cash_bank_account_id' => $cashBankId,
            'to_cash_bank_account_id' => $toCashBankId,
            'narration' => $entry['narration'],
            'reference_number' => $this->reference(),
            'status' => 'posted',
            'created_by' => $userId,
            'submitted_by' => $userId,
            'approved_by' => $userId,
            'posted_by' => $userId,
            'submitted_at' => $now,
            'approved_at' => $now,
            'posted_at' => $now,
        ]);

        foreach ($built as $line) {
            AccVoucherLine::query()->create([
                'voucher_id' => $voucher->id,
                'line_number' => $line['line_number'],
                'account_id' => $line['account_id'],
                'description' => $line['description'],
                'debit_amount' => $line['debit_amount'],
                'credit_amount' => $line['credit_amount'],
                'debit_base_amount' => $line['debit_base_amount'],
                'credit_base_amount' => $line['credit_base_amount'],
                'is_system_generated' => $line['is_system_generated'],
            ]);
        }

        $journal = AccJournal::query()->create([
            'journal_number' => $number,
            'office_id' => $office->id,
            'financial_year_id' => $year->id,
            'fiscal_period_id' => $period->id,
            'journal_date' => $entry['date'],
            'currency_code' => $entry['currency'],
            'exchange_rate_to_gbp' => $rate,
            'source_type' => 'voucher',
            'source_id' => $voucher->id,
            'narration' => $entry['narration'],
            'reference_number' => $voucher->reference_number,
            'posted_by' => $userId,
            'posted_at' => $now,
        ]);

        foreach ($built as $line) {
            AccJournalLine::query()->create([
                'journal_id' => $journal->id,
                'line_number' => $line['line_number'],
                'account_id' => $line['account_id'],
                'office_id' => $office->id,
                'journal_date' => $entry['date'],
                'description' => $line['description'],
                'debit_amount' => $line['debit_amount'],
                'credit_amount' => $line['credit_amount'],
                'debit_base_amount' => $line['debit_base_amount'],
                'credit_base_amount' => $line['credit_base_amount'],
            ]);
        }

        $voucher->journal_id = $journal->id;
        $voucher->save();
    }

    private function periodFor(string $date): AccFiscalPeriod
    {
        if (! isset($this->periods[$date])) {
            $period = AccFiscalPeriod::findForDate($date);
            if (! $period) {
                throw new RuntimeException('No fiscal period for '.$date);
            }
            $period->load('financialYear');
            $this->periods[$date] = $period;
        }

        return $this->periods[$date];
    }

    private function rateFor(int $periodId, string $currency): string
    {
        if ($currency === 'GBP') {
            return '1.0000000000';
        }

        if (! isset($this->rates[$periodId])) {
            $rate = AccExchangeRate::approvedBdtForPeriod($periodId);
            if (! $rate) {
                throw new RuntimeException('No approved BDT rate for period '.$periodId);
            }
            $this->rates[$periodId] = bcadd((string) $rate->rate_to_gbp, '0', 10);
        }

        return $this->rates[$periodId];
    }

    private function nextNumber(int $officeId, int $yearId, int $typeId, string $prefix, string $yearLabel): string
    {
        $keys = [
            'office_id' => $officeId,
            'financial_year_id' => $yearId,
            'voucher_type_id' => $typeId,
        ];

        $sequence = AccVoucherSequence::query()->where($keys)->lockForUpdate()->first();
        if (! $sequence) {
            $sequence = AccVoucherSequence::query()->create($keys + ['last_number' => 0]);
            $sequence = AccVoucherSequence::query()->whereKey($sequence->id)->lockForUpdate()->first();
        }

        $sequence->last_number = $sequence->last_number + 1;
        $sequence->save();

        return sprintf('%s-%s-%04d', $prefix, $yearLabel, $sequence->last_number);
    }

    private function reference(): string
    {
        $this->ref++;

        return sprintf('GL-DEMO-%04d', $this->ref);
    }

    private function amount(?string $value): string
    {
        if ($value === null || $value === '') {
            return '0.0000';
        }

        return bcadd($value, '0', 4);
    }

    private function base(string $amount, string $rate): string
    {
        return bcmul($amount, $rate, 4);
    }
}

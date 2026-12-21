<?php

namespace App\Services\Accounting\Reports;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccFiscalPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GeneralLedgerReportService
{
    public function validate(Request $request, bool $requireAccounts = false): array
    {
        $rawIds = $request->input('account_ids', []);
        $request->merge([
            'account_ids' => array_values(array_filter(is_array($rawIds) ? $rawIds : [], fn ($id) => $id !== null && $id !== '')),
        ]);

        $validated = $request->validate([
            'office_id' => ['nullable', 'integer', 'exists:acc_offices,id'],
            'account_ids' => ['array', 'max:20'],
            'account_ids.*' => ['integer', 'distinct', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'voucher_type_id' => ['nullable', 'integer', 'exists:acc_voucher_types,id'],
            'currency' => ['nullable', 'in:GBP,BDT'],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        if (($from && ! $to) || ($to && ! $from)) {
            throw ValidationException::withMessages(['from' => 'Choose both a from date and a to date.']);
        }
        if ($from && $to && $from > $to) {
            throw ValidationException::withMessages(['to' => 'The to date must be on or after the from date.']);
        }
        if (! $from || ! $to) {
            $current = AccFiscalPeriod::findForDate(now());
            $from = $current ? $current->start_date->toDateString() : now()->startOfMonth()->toDateString();
            $to = $current ? $current->end_date->toDateString() : now()->endOfMonth()->toDateString();
        }

        $accountIds = array_map('intval', $validated['account_ids'] ?? []);
        if ($requireAccounts && $accountIds === []) {
            throw ValidationException::withMessages(['account_ids' => 'Select at least one posting account.']);
        }

        return [
            'office_id' => isset($validated['office_id']) ? (int) $validated['office_id'] : null,
            'account_ids' => $accountIds,
            'from' => $from,
            'to' => $to,
            'voucher_type_id' => isset($validated['voucher_type_id']) ? (int) $validated['voucher_type_id'] : null,
            'currency' => $validated['currency'] ?? null,
        ];
    }

    public function query(array $filters)
    {
        $query = DB::table('acc_journal_lines as l')
            ->join('acc_journals as j', 'j.id', '=', 'l.journal_id')
            ->whereIn('l.account_id', $filters['account_ids']);

        if ($filters['office_id']) {
            $query->where('l.office_id', $filters['office_id']);
        }
        if ($filters['currency']) {
            $query->where('j.currency_code', $filters['currency']);
        }
        if ($filters['voucher_type_id']) {
            $typeId = $filters['voucher_type_id'];
            $query->where('j.source_type', 'voucher')->whereExists(function ($sub) use ($typeId) {
                $sub->selectRaw('1')->from('acc_vouchers as v')
                    ->whereColumn('v.id', 'j.source_id')
                    ->where('v.voucher_type_id', $typeId);
            });
        }

        return $query;
    }

    public function ledger(array $filters): array
    {
        $accounts = AccAccount::query()
            ->whereIn('id', $filters['account_ids'])
            ->where('is_group', false)
            ->orderBy('account_code')
            ->get();

        $sections = [];
        foreach ($accounts as $account) {
            $rows = $this->query($filters)
                ->where('l.account_id', $account->id)
                ->whereBetween('j.journal_date', [$filters['from'], $filters['to']])
                ->orderBy('j.journal_date')
                ->orderBy('j.id')
                ->orderBy('l.id')
                ->select([
                    'j.journal_date',
                    'j.journal_number',
                    'j.id as journal_id',
                    'j.source_type',
                    'j.source_id',
                    'j.currency_code',
                    'j.exchange_rate_to_gbp',
                    DB::raw('COALESCE(l.description, j.narration) as description'),
                    'l.debit_base_amount',
                    'l.credit_base_amount',
                    'l.debit_amount',
                    'l.credit_amount',
                ])
                ->get();

            $running = 0;
            $periodDebit = 0;
            $periodCredit = 0;
            foreach ($rows as $row) {
                $debit = (float) $row->debit_base_amount;
                $credit = (float) $row->credit_base_amount;
                $running += $debit - $credit;
                $periodDebit += $debit;
                $periodCredit += $credit;
                $row->balance = $running;
            }

            $sections[] = [
                'account' => $account,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing' => $periodDebit - $periodCredit,
                'lines' => $rows,
            ];
        }

        return $sections;
    }
}

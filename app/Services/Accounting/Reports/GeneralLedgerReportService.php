<?php

namespace App\Services\Accounting\Reports;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucherType;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GeneralLedgerReportService
{
    public function build(Request $request): array
    {
        $export = $request->query('export');
        if ($export !== null && ! in_array($export, ['csv', 'print'], true)) {
            abort(404);
        }

        $money = function (mixed $value): string {
            if ($value === null || $value === '') {
                return '0.0000';
            }
            if (is_float($value)) {
                return number_format($value, 4, '.', '');
            }

            return bcadd((string) $value, '0', 4);
        };
        $pounds = function (string $amount) use ($money): string {
            $amount = $money($amount);
            if (bccomp($amount, '0', 4) === 0) {
                return '';
            }
            $negative = bccomp($amount, '0', 4) < 0;
            $abs = $negative ? bcsub('0', $amount, 4) : $amount;

            return number_format((float) bcadd($abs, '0.005', 2), 2, '.', ',');
        };
        $side = function (string $net): string {
            $cmp = bccomp($net, '0', 4);

            return $cmp === 0 ? '' : ($cmp > 0 ? 'Dr' : 'Cr');
        };
        $balance = function (string $net) use ($side, $pounds): string {
            $label = $side($net);
            if ($label === '') {
                return '0.00';
            }
            $abs = bccomp($net, '0', 4) < 0 ? bcsub('0', $net, 4) : $net;

            return $pounds($abs).' '.$label;
        };
        $plain = function (?string $value): string {
            return trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)) ?? '');
        };
        $add = function (string $net, string $debit, string $credit): string {
            return bcsub(bcadd($net, $debit, 4), $credit, 4);
        };
        $base = function (array $filters) {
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
        };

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

        $filters = [
            'office_id' => isset($validated['office_id']) ? (int) $validated['office_id'] : null,
            'account_ids' => array_map('intval', $validated['account_ids'] ?? []),
            'from' => $from,
            'to' => $to,
            'voucher_type_id' => isset($validated['voucher_type_id']) ? (int) $validated['voucher_type_id'] : null,
            'currency' => $validated['currency'] ?? null,
        ];

        $accounts = collect();
        if ($filters['account_ids'] !== []) {
            $accounts = AccAccount::query()
                ->with('office:id,country_code')
                ->whereIn('id', $filters['account_ids'])
                ->where('is_group', false)
                ->orderBy('account_code')
                ->get();
            if ($accounts->count() !== count($filters['account_ids'])) {
                throw ValidationException::withMessages(['account_ids' => 'Choose posting accounts only.']);
            }
        }
        if ($accounts->isEmpty() && $export !== null) {
            throw ValidationException::withMessages(['account_ids' => 'Select at least one posting account.']);
        }

        $report = null;
        if ($accounts->isNotEmpty()) {
            $allRows = $export !== null;
            $total = (int) $base($filters)->whereBetween('l.journal_date', [$from, $to])->count();
            $pageSize = 100;
            $page = $allRows ? 1 : min($total === 0 ? 1 : (int) ceil($total / $pageSize), max(1, (int) $request->query('page', 1)));
            $offset = $allRows ? 0 : ($page - 1) * $pageSize;

            $linesQuery = $base($filters)
                ->join('acc_accounts as a', 'a.id', '=', 'l.account_id')
                ->whereBetween('l.journal_date', [$from, $to])
                ->orderBy('a.account_code')
                ->orderBy('l.journal_date')
                ->orderBy('j.id')
                ->orderBy('l.id')
                ->select([
                    'l.id', 'l.account_id', 'l.journal_date', 'l.description as line_description',
                    'l.debit_base_amount', 'l.credit_base_amount', 'l.debit_amount', 'l.credit_amount',
                    'j.id as journal_id', 'j.journal_number', 'j.narration', 'j.currency_code',
                    'j.exchange_rate_to_gbp', 'j.source_type', 'j.source_id', 'a.account_code',
                ]);
            if (! $allRows) {
                $linesQuery->offset($offset)->limit($pageSize);
            }
            $rows = $linesQuery->get();

            $sum = function (string $which) use ($base, $filters, $from, $to, $money) {
                $query = $base($filters);
                $which === 'opening'
                    ? $query->where('l.journal_date', '<', $from)
                    : $query->whereBetween('l.journal_date', [$from, $to]);
                $out = [];
                foreach ($query->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.debit_base_amount) as debit, SUM(l.credit_base_amount) as credit, COUNT(*) as line_count')->get() as $row) {
                    $out[(int) $row->account_id] = [
                        'debit' => $money($row->debit),
                        'credit' => $money($row->credit),
                        'count' => (int) $row->line_count,
                    ];
                }

                return $out;
            };
            $openings = $sum('opening');
            $period = $sum('period');

            $prior = collect();
            if ($offset > 0 && $rows->isNotEmpty()) {
                $first = $rows->first();
                $code = (string) $first->account_code;
                $date = Carbon::parse($first->journal_date)->toDateString();
                $journalId = (int) $first->journal_id;
                $lineId = (int) $first->id;
                $prior = $base($filters)
                    ->join('acc_accounts as a', 'a.id', '=', 'l.account_id')
                    ->whereBetween('l.journal_date', [$from, $to])
                    ->where(function ($query) use ($code, $date, $journalId, $lineId) {
                        $query->where('a.account_code', '<', $code)
                            ->orWhere(function ($query) use ($code, $date, $journalId, $lineId) {
                                $query->where('a.account_code', $code)->where(function ($query) use ($date, $journalId, $lineId) {
                                    $query->where('l.journal_date', '<', $date)
                                        ->orWhere(fn ($query) => $query->where('l.journal_date', $date)->where('j.id', '<', $journalId))
                                        ->orWhere(fn ($query) => $query->where('l.journal_date', $date)->where('j.id', $journalId)->where('l.id', '<', $lineId));
                                });
                            });
                    })
                    ->groupBy('l.account_id')
                    ->selectRaw('l.account_id, SUM(l.debit_base_amount) as debit, SUM(l.credit_base_amount) as credit, COUNT(*) as line_count')
                    ->get()
                    ->keyBy(fn ($row) => (int) $row->account_id);
            }

            $grouped = [];
            foreach ($rows as $row) {
                $grouped[(int) $row->account_id][] = $row;
            }

            $canOpenVoucher = Gate::allows('accounting.vouchers.create');
            $sections = [];
            foreach ($accounts as $account) {
                $id = (int) $account->id;
                $pageLines = $grouped[$id] ?? [];
                $lineCount = (int) ($period[$id]['count'] ?? 0);
                if ($pageLines === [] && ! ($lineCount === 0 && $page === 1)) {
                    continue;
                }

                $openingNet = bcsub($openings[$id]['debit'] ?? '0.0000', $openings[$id]['credit'] ?? '0.0000', 4);
                $periodDebit = $period[$id]['debit'] ?? '0.0000';
                $periodCredit = $period[$id]['credit'] ?? '0.0000';
                $closingNet = $add($openingNet, $periodDebit, $periodCredit);
                $priorRow = $prior->get($id);
                $priorCount = (int) ($priorRow?->line_count ?? 0);
                $broughtNet = $priorCount > 0
                    ? $add($openingNet, $money($priorRow->debit ?? '0'), $money($priorRow->credit ?? '0'))
                    : null;

                $running = $broughtNet ?? $openingNet;
                $lines = [];
                foreach ($pageLines as $row) {
                    $debit = $money($row->debit_base_amount);
                    $credit = $money($row->credit_base_amount);
                    $running = $add($running, $debit, $credit);
                    $description = $plain($row->line_description);
                    if ($description === '') {
                        $description = $plain($row->narration);
                    }
                    $rate = rtrim(rtrim((string) $row->exchange_rate_to_gbp, '0'), '.');
                    $url = route('admin.accounting.journals.show', $row->journal_id);
                    if ($canOpenVoucher && $row->source_type === 'voucher' && $row->source_id) {
                        $url = route('admin.accounting.vouchers.create.form.review', $row->source_id);
                    }
                    $origin = function (string $which) use ($row, $money, $pounds, $rate) {
                        if ($row->currency_code === 'GBP') {
                            return null;
                        }
                        $original = $money($which === 'debit' ? $row->debit_amount : $row->credit_amount);
                        if (bccomp($original, '0', 4) !== 1) {
                            return null;
                        }

                        return $row->currency_code.' '.$pounds($original).' @ '.($rate !== '' ? $rate : '0');
                    };
                    $lines[] = [
                        'date' => Carbon::parse($row->journal_date)->format('d M Y'),
                        'date_iso' => Carbon::parse($row->journal_date)->toDateString(),
                        'journal_number' => $row->journal_number,
                        'url' => $url,
                        'description' => $description !== '' ? $description : '—',
                        'debit' => $pounds($debit),
                        'credit' => $pounds($credit),
                        'balance' => $balance($running),
                        'debit_raw' => $debit,
                        'credit_raw' => $credit,
                        'balance_raw' => $running,
                        'currency' => $row->currency_code,
                        'original_debit' => $money($row->debit_amount),
                        'original_credit' => $money($row->credit_amount),
                        'rate' => $rate !== '' ? $rate : '0',
                        'debit_origin' => $origin('debit'),
                        'credit_origin' => $origin('credit'),
                    ];
                }

                $shownFrom = $lineCount === 0 ? 0 : $priorCount + 1;
                $shownTo = $priorCount + count($lines);
                $accountPlace = $account->office_id
                    ? match ($account->office?->country_code) {
                        'GB' => 'UK',
                        'BD' => 'BD',
                        default => $account->office?->country_code ?: '—',
                    }
                    : 'Shared';
                $sections[] = [
                    'code' => $account->account_code,
                    'name' => $account->account_name,
                    'meta' => (AccAccount::TYPES[$account->account_type] ?? ucfirst((string) $account->account_type))
                        .' · '.ucfirst((string) $account->normal_balance).' normal · '.$accountPlace,
                    'opening' => $balance($openingNet),
                    'opening_raw' => $openingNet,
                    'brought_forward' => $broughtNet === null ? null : $balance($broughtNet),
                    'period_debit' => $pounds($periodDebit),
                    'period_credit' => $pounds($periodCredit),
                    'period_debit_raw' => $periodDebit,
                    'period_credit_raw' => $periodCredit,
                    'closing' => $balance($closingNet),
                    'closing_raw' => $closingNet,
                    'line_count' => $lineCount,
                    'shown_from' => $shownFrom,
                    'shown_to' => $shownTo,
                    'partial' => $lineCount > 0 && ($shownFrom !== 1 || $shownTo !== $lineCount),
                    'lines' => $lines,
                ];
            }

            $report = [
                'sections' => $sections,
                'paginator' => $allRows ? null : new LengthAwarePaginator($rows, $total, $pageSize, $page, [
                    'path' => route('admin.accounting.journals.ledger'),
                    'query' => $request->query(),
                ]),
                'line_total' => $total,
            ];
        }

        $csv = null;
        $filename = null;
        if ($export === 'csv') {
            $safe = function (string $value): string {
                return ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) ? "'".$value : $value;
            };
            $cell = function (string $amount) use ($money): string {
                return bccomp($money($amount), '0', 4) === 0 ? '' : $money($amount);
            };
            $out = fopen('php://temp', 'r+');
            fwrite($out, "\xEF\xBB\xBF");
            $put = function (array $fields) use ($out) {
                fputcsv($out, $fields, ',', '"', '\\');
            };
            $put(['Account code', 'Account', 'Row', 'Date', 'Journal', 'Description', 'Debit', 'Credit', 'Balance', 'Balance side', 'Currency', 'Original debit', 'Original credit', 'Rate']);
            foreach ($report['sections'] as $section) {
                $row = function (string $label, string $debit, string $credit, string $net) use ($put, $section, $safe, $cell, $side) {
                    $put([$section['code'], $safe($section['name']), $label, '', '', $label, $cell($debit), $cell($credit), $net, $side($net), 'GBP', '', '', '']);
                };
                $row('Opening balance', '', '', $section['opening_raw']);
                foreach ($section['lines'] as $line) {
                    $put([
                        $section['code'], $safe($section['name']), 'Line', $line['date_iso'], $safe($line['journal_number']),
                        $safe($line['description']), $cell($line['debit_raw']), $cell($line['credit_raw']), $line['balance_raw'],
                        $side($line['balance_raw']), $line['currency'], $cell($line['original_debit']), $cell($line['original_credit']),
                        $line['rate'],
                    ]);
                }
                $row('Totals', $section['period_debit_raw'], $section['period_credit_raw'], $section['closing_raw']);
            }
            rewind($out);
            $csv = stream_get_contents($out);
            fclose($out);
            $filename = 'general-ledger-'.$from.'-to-'.$to.'.csv';
        }

        $period = $export === 'csv' ? null : AccFiscalPeriod::findForDate(now());
        $ranges = [];
        if ($period) {
            $ranges[] = ['label' => 'This period', 'from' => $period->start_date->toDateString(), 'to' => $period->end_date->toDateString()];
            $year = $period->financialYear;
            if ($year) {
                $ranges[] = ['label' => 'This financial year', 'from' => $year->start_date->toDateString(), 'to' => $year->end_date->toDateString()];
                $previous = AccFinancialYear::query()->where('end_date', '<', $year->start_date->toDateString())->orderByDesc('end_date')->first();
                if ($previous) {
                    $ranges[] = ['label' => 'Last financial year', 'from' => $previous->start_date->toDateString(), 'to' => $previous->end_date->toDateString()];
                }
            }
        }

        $header = null;
        if ($accounts->isNotEmpty() && $export !== 'csv') {
            $header = [
                'company' => 'PFD Enorsia UK Ltd',
                'office' => $filters['office_id'] ? (string) AccOffice::query()->whereKey($filters['office_id'])->value('name') : 'All offices',
                'period' => Carbon::parse($from)->format('d M Y').' – '.Carbon::parse($to)->format('d M Y'),
                'currency' => 'GBP',
                'origin' => $filters['currency'] ? 'Original currency '.$filters['currency'] : 'All original currencies',
                'voucher_type' => $filters['voucher_type_id'] ? (string) AccVoucherType::query()->whereKey($filters['voucher_type_id'])->value('name') : 'All voucher types',
                'generated_by' => auth()->user()->name ?? '—',
                'generated_at' => now()->format('d M Y H:i'),
            ];
        }

        return [
            'export' => $export,
            'csv' => $csv,
            'filename' => $filename,
            'filters' => $filters,
            'report' => $report,
            'printMode' => $export === 'print',
            'header' => $header,
            'offices' => $export === 'csv' ? collect() : AccOffice::query()->orderBy('sort_order')->get(['id', 'name', 'code', 'country_code']),
            'postingAccounts' => $export === 'csv' ? collect() : AccAccount::query()
                ->with('office:id,country_code')
                ->where('is_group', false)
                ->where(function ($query) use ($filters) {
                    $query->where('is_active', true);
                    if ($filters['account_ids'] !== []) {
                        $query->orWhereIn('id', $filters['account_ids']);
                    }
                })
                ->orderBy('account_code')
                ->get(['id', 'account_code', 'account_name', 'office_id', 'is_active']),
            'voucherTypes' => $export === 'csv' ? collect() : AccVoucherType::query()->orderBy('sort_order')->get(['id', 'name']),
            'periods' => $export === 'csv' ? collect() : AccFiscalPeriod::query()->orderByDesc('start_date')->get(['id', 'name', 'start_date', 'end_date']),
            'ranges' => $ranges,
        ];
    }
}

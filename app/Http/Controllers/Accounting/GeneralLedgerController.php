<?php

namespace App\Http\Controllers\Accounting;

use App\Exports\GeneralLedgerExport;
use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccFinancialYear;
use App\Models\Accounting\AccFiscalPeriod;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucherType;
use App\Services\Accounting\Reports\GeneralLedgerReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GeneralLedgerController extends Controller
{
    public function index(Request $request, GeneralLedgerReportService $gLedgerService): View|BinaryFileResponse
    {
        Gate::authorize('accounting.journals.index');

        $export = $request->query('export');
        if ($export !== null && ! in_array($export, ['excel', 'print'], true)) {
            abort(404);
        }

        $filters = $gLedgerService->validate($request, in_array($export, ['excel', 'print'], true));

        if ($export === 'excel') {
            return Excel::download(
                new GeneralLedgerExport($gLedgerService->ledger($filters), $filters),
                'General Ledger - '.$filters['from'].' to '.$filters['to'].'.xlsx'
            );
        }

        $data = [];
        $data['filters'] = $filters;
        $data['sections'] = $filters['account_ids'] === [] ? null : $gLedgerService->ledger($filters);
        $data['printMode'] = $export === 'print';
        $data['forceLightMode'] = $export === 'print';

        $period = AccFiscalPeriod::findForDate(now());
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
        $data['ranges'] = $ranges;

        $data['offices'] = AccOffice::query()->orderBy('sort_order')->get(['id', 'name', 'code', 'country_code']);

        $data['postingAccounts'] = AccAccount::query()
            ->with('office:id,country_code')
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'office_id', 'is_active']);

        $data['voucherTypes'] = AccVoucherType::query()->orderBy('sort_order')->get(['id', 'name']);

        $data['periods'] = AccFiscalPeriod::query()->orderByDesc('start_date')->get(['id', 'name', 'start_date', 'end_date']);

        return view('accounting.journals.ledger', $data);
    }
}

<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\Reports\GeneralLedgerReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GeneralLedgerController extends Controller
{
    public function index(Request $request, GeneralLedgerReportService $ledger): View|Response
    {
        Gate::authorize('accounting.journals.index');

        $data = $ledger->build($request);

        if ($data['export'] === 'csv') {
            return response($data['csv'], 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$data['filename'].'"',
            ]);
        }

        return view('accounting.journals.ledger', [
            'filters' => $data['filters'],
            'report' => $data['report'],
            'printMode' => $data['printMode'],
            'forceLightMode' => $data['printMode'],
            'header' => $data['header'],
            'offices' => $data['offices'],
            'postingAccounts' => $data['postingAccounts'],
            'voucherTypes' => $data['voucherTypes'],
            'periods' => $data['periods'],
            'ranges' => $data['ranges'],
        ]);
    }
}

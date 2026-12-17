<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccJournal;
use App\Models\Accounting\AccOffice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.journals.index');

        $officeId = $request->integer('office_id') ?: null;

        $journals = AccJournal::query()
            ->with(['office', 'financialYear', 'fiscalPeriod', 'postedByUser', 'reversesJournal'])
            ->when($officeId, fn ($q) => $q->where('office_id', $officeId))
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->paginate($this->perPage)
            ->withQueryString();

        $offices = AccOffice::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'code']);

        return view('accounting.journals.index', compact('journals', 'offices', 'officeId'));
    }

    public function show(AccJournal $journal): View
    {
        Gate::authorize('accounting.journals.index');

        $journal->load([
            'office',
            'financialYear',
            'fiscalPeriod',
            'postedByUser',
            'reversesJournal',
            'lines.account',
        ]);

        return view('accounting.journals.show', compact('journal'));
    }
}

<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucherType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VoucherController extends Controller
{
    /** Read-only list of system voucher types at /accounting/vouchers/types */
    public function types(Request $request): View
    {
        Gate::authorize('accounting.vouchers.types');

        $group = $request->string('group_code')->trim()->toString();

        $types = AccVoucherType::query()
            ->when($group !== '', fn ($q) => $q->where('group_code', $group))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $groupLabels = [
            'cash' => 'Cash',
            'bank' => 'Bank',
            'journal' => 'Journal',
            'contra' => 'Contra',
        ];

        return view('accounting.vouchers.types', compact('types', 'group', 'groupLabels'));
    }

    public function toggleTypeActive(AccVoucherType $voucherType): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.manage');

        $result = $voucherType->toggleActive();

        activity()
            ->causedBy(Auth::user())
            ->performedOn($voucherType)
            ->withProperties(['is_active' => $voucherType->is_active])
            ->log('Toggled voucher type active: ' . $voucherType->code);

        notify()->success($result['message'], 'Success');

        $query = request()->filled('group_code') ? ['group_code' => request('group_code')] : [];

        return redirect()->route('admin.accounting.vouchers.types', $query);
    }

    // --- UI prototype only (no save). Safe to stash if not used. ---

    /** Future voucher list; creators go straight to step 1. */
    public function index(): RedirectResponse|View
    {
        Gate::authorize('accounting.vouchers.index');

        if (Gate::allows('accounting.vouchers.create')) {
            return redirect()->route('admin.accounting.vouchers.create');
        }

        return view('accounting.vouchers.index');
    }

    /** Step 1: choose office + voucher type */
    public function create(): View
    {
        Gate::authorize('accounting.vouchers.create');

        $offices = AccOffice::query()->where('is_active', true)->orderBy('sort_order')->get();
        $types = AccVoucherType::query()->where('is_active', true)->orderBy('sort_order')->get();

        $groupOrder = ['cash', 'bank', 'journal', 'contra'];
        $groupLabels = [
            'cash' => 'Cash vouchers',
            'bank' => 'Bank vouchers',
            'journal' => 'Journal vouchers',
            'contra' => 'Contra vouchers',
        ];
        $typesByGroup = $types->groupBy('group_code');

        return view('accounting.vouchers.create-launcher', compact(
            'offices',
            'types',
            'groupOrder',
            'groupLabels',
            'typesByGroup',
        ));
    }

    /** Step 2–4: type-specific wizard (mock fields) */
    public function createForm(Request $request): View|RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $request->validate([
            'office_id' => ['required', 'integer', 'exists:acc_offices,id'],
            'voucher_type_id' => ['required', 'integer', 'exists:acc_voucher_types,id'],
        ]);

        $office = AccOffice::query()->findOrFail($request->integer('office_id'));
        $voucherType = AccVoucherType::query()->findOrFail($request->integer('voucher_type_id'));

        $isPayment = in_array($voucherType->code, ['cash_payment', 'bank_payment'], true);
        $isReceipt = in_array($voucherType->code, ['cash_receipt', 'bank_receipt'], true);

        if ($isPayment) {
            $layout = 'accounting.vouchers.create.bank-payment';
        } elseif ($isReceipt) {
            $layout = 'accounting.vouchers.create.bank-receipt';
        } elseif ($voucherType->group_code === 'journal') {
            $layout = 'accounting.vouchers.create.journal';
        } else {
            $layout = 'accounting.vouchers.create.contra';
        }

        return view($layout, compact('office', 'voucherType'));
    }

    /** Step 5: mock review (query string only, nothing stored) */
    public function createReview(Request $request): View
    {
        Gate::authorize('accounting.vouchers.create');

        return view('accounting.vouchers.create.review', [
            'officeId' => $request->integer('office_id'),
            'typeId' => $request->integer('voucher_type_id'),
            'voucherDate' => $request->string('voucher_date')->toString() ?: '—',
            'narration' => $request->string('narration')->toString() ?: '—',
        ]);
    }
}
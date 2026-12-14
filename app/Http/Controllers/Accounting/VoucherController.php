<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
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
}
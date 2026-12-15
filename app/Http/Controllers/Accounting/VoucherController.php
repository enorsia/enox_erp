<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherType;
use App\Services\Accounting\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class VoucherController extends Controller
{
    public function __construct(
        private VoucherService $voucherService,
    ) {}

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

    public function index(): RedirectResponse|View
    {
        Gate::authorize('accounting.vouchers.index');

        if (Gate::allows('accounting.vouchers.create')) {
            return redirect()->route('admin.accounting.vouchers.create');
        }

        return view('accounting.vouchers.index');
    }

    /** Step 1 — choose office + voucher type (view). */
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

    /** Step 1 — save office + type, create draft, open form. */
    public function storeCreateForm(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $request->validate([
            'office_id' => ['required', 'integer', 'exists:acc_offices,id'],
            'voucher_type_id' => ['required', 'integer', 'exists:acc_voucher_types,id'],
        ]);

        try {
            $voucher = $this->voucherService->saveStepOfficeAndType(
                $request->integer('office_id'),
                $request->integer('voucher_type_id'),
                (int) Auth::id(),
            );
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Cannot start voucher');

            return back()->withInput();
        }

        notify()->success('Draft voucher started.', 'Saved');

        return redirect()->route('admin.accounting.vouchers.create.form', $voucher);
    }

    /** Steps 2+ — type-specific entry form for an existing draft. */
    public function createForm(AccVoucher $voucher, Request $request): View
    {
        Gate::authorize('accounting.vouchers.create');
        $this->ensureDraft($voucher);

        $voucher->load(['office', 'voucherType', 'lines.account', 'attachments']);

        $office = $voucher->office;
        $voucherType = $voucher->voucherType;

        $layout = $this->voucherService->layoutForType($voucherType);

        $defaultCurrency = in_array($office->default_currency_code, ['GBP', 'BDT'], true)
            ? $office->default_currency_code
            : 'GBP';
        $currencyLocked = in_array($voucherType->group_code, ['cash', 'bank', 'contra'], true);
        $lockedCurrency = 'GBP';

        $userLines = $voucher->lines->where('is_system_generated', false)->values();
        $wizardStep = max(1, min(2, $request->integer('step', 1)));

        $postingAccounts = AccAccount::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('account_code')
            ->get(['id', 'account_name', 'account_code']);

        $bankAccounts = AccAccount::query()
            ->whereNotNull('cash_bank_type')
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('account_code')
            ->get(['id', 'account_name', 'account_code']);

        return view($layout, compact(
            'voucher',
            'office',
            'voucherType',
            'defaultCurrency',
            'currencyLocked',
            'lockedCurrency',
            'userLines',
            'wizardStep',
            'postingAccounts',
            'bankAccounts',
        ));
    }

    /** Step 2 — save header + lines. */
    public function saveCreateFormHeaderLines(Request $request, AccVoucher $voucher): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');
        $this->ensureDraft($voucher);

        $validated = $request->validate($this->headerLineRules($voucher));

        try {
            $this->voucherService->saveStepHeaderAndLines($voucher, $validated);
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Save failed');

            return back()->withInput();
        }

        notify()->success('Header and lines saved.', 'Saved');

        if ($request->input('next') === 'attachments') {
            return redirect()->route('admin.accounting.vouchers.create.form', [
                'voucher' => $voucher->id,
                'step' => 2,
            ]);
        }

        if ($request->input('next') === 'review') {
            return redirect()->route('admin.accounting.vouchers.create.form.review', $voucher);
        }

        return redirect()->route('admin.accounting.vouchers.create.form', $voucher);
    }

    /** Step 3 — attachments (optional). */
    public function saveCreateFormAttachments(Request $request, AccVoucher $voucher): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');
        $this->ensureDraft($voucher);

        $request->validate([
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $this->voucherService->saveStepAttachments($voucher, $request);

        notify()->success('Attachments step saved.', 'Saved');

        return redirect()->route('admin.accounting.vouchers.create.form.review', $voucher);
    }

    /** Step 4 — review draft from database. */
    public function createFormReview(AccVoucher $voucher): View
    {
        Gate::authorize('accounting.vouchers.create');
        $this->ensureDraft($voucher);

        $voucher->load(['office', 'voucherType', 'lines.account', 'attachments']);

        return view('accounting.vouchers.create.review', compact('voucher'));
    }

    private function ensureDraft(AccVoucher $voucher): void
    {
        if ($voucher->status !== 'draft') {
            abort(403, 'Only draft vouchers can be edited.');
        }
    }

    /** @return array<string, mixed> */
    private function headerLineRules(AccVoucher $voucher): array
    {
        $voucher->loadMissing('voucherType');

        $rules = [
            'next' => ['nullable', 'string', 'in:attachments,review,stay'],
            'voucher_date' => ['required', 'date'],
            'currency_code' => ['required', 'in:GBP,BDT'],
            'bdt_per_gbp' => ['nullable', 'numeric', 'gt:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'narration' => ['nullable', 'string'],
            'cash_bank_account_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
            'to_cash_bank_account_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
            'contra_amount' => ['nullable', 'numeric', 'gt:0'],
            'lines' => ['nullable', 'array'],
            'lines.*.account_id' => ['nullable', 'integer', 'exists:acc_accounts,id'],
            'lines.*.description' => ['nullable', 'string'],
            'lines.*.debit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['nullable', 'numeric', 'min:0'],
        ];

        if (in_array($voucher->voucherType->group_code, ['cash', 'bank', 'contra'], true)) {
            $rules['currency_code'] = ['required', 'in:GBP'];
        }

        return $rules;
    }
}
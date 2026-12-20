<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use App\Models\Accounting\AccVoucher;
use App\Models\Accounting\AccVoucherAttachment;
use App\Models\Accounting\AccVoucherType;
use App\Services\Accounting\VoucherAccountRules;
use App\Services\Accounting\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class VoucherController extends Controller
{
    public function __construct(
        private VoucherService $voucherService,
    ) {}

    /**
     * Display the voucher types management page.
     *
     * - Authorize access using the accounting.vouchers.types permission.
     * - Read the optional group_code filter from the request.
     * - Retrieve voucher types, applying the group filter when provided.
     * - Sort voucher types by sort_order and code.
     * - Provide group labels and filtered voucher types to the view.
     *
     * @param Request $request
     * @return View
    */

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

    /**
     * Toggle the active/inactive status of a voucher type.
     *
     * - Authorize the user using the accounting.vouchers.manage permission.
     * - Call the model method to toggle the voucher type's active status.
     * - Record the status change in the activity log with the updated status.
     * - Display a success notification with the operation result.
     * - Preserve the selected group_code filter when redirecting.
     * - Redirect back to the voucher types management page.
     *
     * @param AccVoucherType $voucherType
     * @return RedirectResponse
    */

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

    public function index(Request $request): View
    {
        Gate::authorize('accounting.vouchers.index');

        $status = $request->string('status')->trim()->toString();
        $officeId = $request->integer('office_id') ?: null;

        $vouchers = AccVoucher::query()
            ->with(['office', 'voucherType', 'createdByUser', 'statusLogs.changedBy'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($officeId, fn ($q) => $q->where('office_id', $officeId))
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->paginate($this->perPage)
            ->withQueryString();

        $offices = AccOffice::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'code']);

        return view('accounting.vouchers.index', compact('vouchers', 'offices', 'status', 'officeId'));
    }

    /**
     * Display the voucher creation launcher (Step 1).
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Retrieve all active offices, ordered by sort_order.
     * - Retrieve all active voucher types, ordered by sort_order.
     * - Group voucher types by their group_code for organized display.
     * - Prepare voucher group ordering and display labels.
     * - Pass offices, voucher types, and grouped data to the launcher view.
     *
     * @return View
    */
    public function create(Request $request): View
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

        $selectedOfficeId = old('office_id');
        $selectedTypeId = old('voucher_type_id');
        $resumeVoucherId = null;

        if ($selectedOfficeId === null && $request->filled('voucher')) {
            $draft = AccVoucher::query()->find($request->integer('voucher'));
            if ($draft && $draft->status === 'draft') {
                $selectedOfficeId = $draft->office_id;
                $selectedTypeId = $draft->voucher_type_id;
                $resumeVoucherId = $draft->id;
            }
        }

        return view('accounting.vouchers.create-launcher', compact(
            'offices',
            'types',
            'groupOrder',
            'groupLabels',
            'typesByGroup',
            'selectedOfficeId',
            'selectedTypeId',
            'resumeVoucherId',
        ));
    }

    /**
     * Save the selected office and voucher type, create a draft voucher,
     * and redirect the user to the voucher entry form (Step 1).
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Validate the selected office_id and voucher_type_id.
     * - Call the voucher service to save the office and voucher type selection.
     * - Create a new draft voucher associated with the authenticated user.
     * - Handle validation or business logic errors from the service.
     * - Display an error notification and preserve previous input if creation fails.
     * - Display a success notification when the draft voucher is created.
     * - Redirect to the voucher entry form using the newly created voucher.
     *
     * @param Request $request
     * @return RedirectResponse
    */
    public function storeCreateForm(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $request->validate([
            'office_id' => ['required', 'integer', 'exists:acc_offices,id'],
            'voucher_type_id' => ['required', 'integer', 'exists:acc_voucher_types,id'],
            'voucher_id' => ['nullable', 'integer', 'exists:acc_vouchers,id'],
        ]);

        if ($request->filled('voucher_id')) {
            $voucher = AccVoucher::query()->findOrFail($request->integer('voucher_id'));
            $this->ensureDraft($voucher);

            try {
                $this->voucherService->updateDraftOfficeAndType(
                    $voucher,
                    $request->integer('office_id'),
                    $request->integer('voucher_type_id'),
                );
            } catch (InvalidArgumentException $e) {
                notify()->error($e->getMessage(), 'Cannot update voucher');
                return back()->withInput();
            }

            notify()->success('Office and type updated.', 'Saved');

            return redirect()->route('admin.accounting.vouchers.create.form', $voucher);
        }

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

    /**
     * Display the type-specific voucher entry form for an existing draft voucher.
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Ensure the voucher is still in draft status before allowing further editing.
     * - Load the voucher's office, voucher type, account lines, and attachments.
     * - Determine the appropriate form layout based on the voucher type.
     * - Set the default currency based on the selected office's configuration.
     * - Determine whether currency selection should be locked based on the voucher group.
     * - Retrieve user-entered voucher lines, excluding system-generated entries.
     * - Determine the current wizard step and restrict it to supported steps.
     * - Retrieve active posting accounts for voucher transaction entries.
     * - Retrieve active bank and cash accounts for relevant voucher transactions.
     * - Pass all voucher data, configuration, and account lists to the appropriate view.
     *
     * @param AccVoucher $voucher
     * @param Request $request
     * @return View
    */
    public function createForm(AccVoucher $voucher, Request $request)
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

        $journalPayableCounterAccount = VoucherAccountRules::autoCreditAccount($voucherType, $office);

        $postingAccounts = AccAccount::treeBuilder(
            VoucherAccountRules::lineAccounts($voucherType, $office),
            false
        );

        $bankAccounts = AccAccount::treeBuilder(
            VoucherAccountRules::bankAccounts($voucherType, $office),
            false
        );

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
            'journalPayableCounterAccount',
        ));
    }

    /**
     * Save the voucher header and transaction lines for an existing draft voucher.
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Ensure the voucher is still in draft status before allowing modifications.
     * - Validate the submitted header and transaction line data using voucher-specific rules.
     * - Call the voucher service to save the header information and transaction lines.
     * - Handle business logic validation errors returned by the service.
     * - Display an error notification and preserve previous input if saving fails.
     * - Display a success notification when the header and lines are saved successfully.
     * - Redirect to the attachments step when the next action is 'attachments'.
     * - Redirect to the review page when the next action is 'review'.
     * - Otherwise, redirect back to the voucher entry form.
     *
     * @param Request $request
     * @param AccVoucher $voucher
     * @return RedirectResponse
    */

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
            'lines.*.amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.debit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['nullable', 'numeric', 'min:0'],
        ];

        if (in_array($voucher->voucherType->group_code, ['cash', 'bank', 'contra'], true)) {
            $rules['currency_code'] = ['required', 'in:GBP'];
        }

        return $rules;
    }

    /**
     * Save optional attachments for an existing draft voucher (Step 3).
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Ensure the voucher is still in draft status before allowing modifications.
     * - Validate uploaded attachments, allowing PDF, JPG, JPEG, and PNG files up to 10 MB.
     * - Validate attachment removal IDs and ensure they belong to the current voucher.
     * - Call the voucher service to upload new attachments and remove selected existing attachments.
     * - Associate attachment operations with the authenticated user.
     * - Display a success notification when the attachment step is saved.
     * - Redirect to the voucher review page for final verification.
     *
     * @param Request $request
     * @param AccVoucher $voucher
     * @return RedirectResponse
     */
    public function saveCreateFormAttachments(Request $request, AccVoucher $voucher): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');
        $this->ensureDraft($voucher);

        $request->validate([
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => [
                'integer',
                'exists:acc_voucher_attachments,id,voucher_id,'.$voucher->id,
            ],
        ]);

        $this->voucherService->saveStepAttachments($voucher, $request, (int) Auth::id());

        notify()->success('Attachments step saved.', 'Saved');

        return redirect()->route('admin.accounting.vouchers.create.form.review', $voucher);
    }

    /**
     * Display the draft voucher review page before final submission (Step 4).
     *
     * - Authorize the user using the accounting.vouchers.create permission.
     * - Load the voucher's office, voucher type, transaction lines with accounts, and attachments.
     * - Pass the complete voucher information to the review page for read-only display.
     * - Workflow actions (submit, approve, post, etc.) are handled on the same page via updateStatus.
     *
     * @param AccVoucher $voucher
     * @return View
     */
    public function createFormReview(AccVoucher $voucher): View
    {
        Gate::authorize('accounting.vouchers.create');

        $voucher->load(['office', 'voucherType', 'lines.account', 'attachments', 'statusLogs.changedBy', 'createdByUser']);

        return view('accounting.vouchers.create.review', compact('voucher'));
    }

    public function updateStatus(Request $request, AccVoucher $voucher): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $validated = $request->validate([
            'status' => ['required', 'in:draft,submitted,approved,posted,rejected,cancelled'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $to = $validated['status'];
        $reason = trim((string) ($validated['reason'] ?? ''));

        if (in_array($to, ['rejected', 'cancelled'], true) && $reason === '') {
            notify()->error('A reason is required to reject or cancel a voucher.', 'Status');

            return back();
        }

        try {
            $this->voucherService->changeStatus($voucher, $to, (int) Auth::id(), $reason !== '' ? $reason : null);
        } catch (InvalidArgumentException $e) {
            notify()->error($e->getMessage(), 'Status');

            return back();
        }

        $voucher->refresh();
        $message = $voucher->status === 'posted'
            ? 'Posted as '.$voucher->voucher_number.'. The journal is created.'
            : 'Status updated to '.$voucher->status.'.';

        notify()->success($message, 'Status');

        return back();
    }

    public function downloadAttachment(AccVoucher $voucher, AccVoucherAttachment $attachment): StreamedResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $this->assertVoucherAttachment($voucher, $attachment);

        $disk = Storage::disk('local');
        if (! $disk->exists($attachment->file_path)) {
            abort(404, 'File not found.');
        }

        return $disk->download($attachment->file_path, $attachment->file_name, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function downloadAllAttachments(AccVoucher $voucher): BinaryFileResponse
    {
        Gate::authorize('accounting.vouchers.create');

        $voucher->load('attachments');
        if ($voucher->attachments->isEmpty()) {
            abort(404, 'This voucher has no attachments.');
        }

        $zipLabel = $voucher->voucher_number ?: ('id-'.$voucher->id);
        $zipName = 'voucher-'.$zipLabel.'-attachments.zip';

        $tempFile = tempnam(sys_get_temp_dir(), 'voucher_attachments_');
        if ($tempFile === false) {
            abort(500, 'Could not prepare download.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            abort(500, 'Could not create zip file.');
        }

        $disk = Storage::disk('local');
        $usedNames = [];
        foreach ($voucher->attachments as $file) {
            if (! $disk->exists($file->file_path)) {
                continue;
            }
            $entryName = $file->file_name;
            if (isset($usedNames[$entryName])) {
                $usedNames[$entryName]++;
                $suffix = ' ('.$usedNames[$entryName].')';
                $entryName = pathinfo($file->file_name, PATHINFO_FILENAME)
                    .$suffix
                    .(pathinfo($file->file_name, PATHINFO_EXTENSION) !== ''
                        ? '.'.pathinfo($file->file_name, PATHINFO_EXTENSION)
                        : '');
            } else {
                $usedNames[$entryName] = 1;
            }
            $zip->addFile($disk->path($file->file_path), $entryName);
        }

        if ($zip->numFiles === 0) {
            $zip->close();
            @unlink($tempFile);
            abort(404, 'Attachment files are missing on disk.');
        }

        $zip->close();

        return response()->download($tempFile, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function destroy(AccVoucher $voucher): RedirectResponse
    {
        Gate::authorize('accounting.vouchers.create');

        if (! in_array($voucher->status, ['draft', 'rejected', 'cancelled'], true)) {
            notify()->error('Only draft, rejected, or cancelled vouchers can be deleted.', 'Delete');

            return back();
        }

        if ($voucher->journal_id !== null) {
            notify()->error('Posted vouchers cannot be deleted.', 'Delete');

            return back();
        }

        $voucher->delete();

        notify()->success('Voucher removed.', 'Deleted');

        return redirect()->route('admin.accounting.vouchers.index');
    }

    private function ensureDraft(AccVoucher $voucher): void
    {
        if ($voucher->status !== 'draft') {
            abort(403, 'Only draft vouchers can be edited.');
        }
    }

    private function assertVoucherAttachment(AccVoucher $voucher, AccVoucherAttachment $attachment): void
    {
        if ((int) $attachment->voucher_id !== (int) $voucher->id) {
            abort(404);
        }
    }


}

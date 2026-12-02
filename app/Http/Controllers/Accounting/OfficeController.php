<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccOffice;
use App\Services\Accounting\AccOfficeExportService;
use App\Services\Accounting\AccOfficeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OfficeController extends Controller
{
    public function __construct(private AccOfficeService $officeService) {}

    public function index(Request $request): View
    {
        Gate::authorize('accounting.offices.index');

        $q = $request->string('q')->trim()->toString();
        $isFiltered = $q !== '';

        if ($isFiltered) {
            $offices = $this->officeService->getFilteredList($request->all());
            $flatList = $offices->items();
            $start = ($offices->currentPage() - 1) * $offices->perPage() + 1;
        } else {
            $offices = null;
            $flatList = $this->officeService->getFullTreeList();
            $start = 1;
        }

        $exportQuery = $q !== '' ? ['q' => $q] : [];

        return view('accounting.offices.index', [
            'offices' => $offices,
            'flat_list' => $flatList,
            'is_filtered' => $isFiltered,
            'stats' => $this->officeService->getStats(),
            'start' => $start,
            'exportUrl' => route('admin.accounting.offices.export', $exportQuery),
        ]);
    }

    public function export(Request $request, AccOfficeExportService $exportService): BinaryFileResponse
    {
        Gate::authorize('accounting.offices.export');

        $q = $request->string('q')->trim()->toString();

        if ($q !== '') {
            $offices = AccOffice::query()
                ->with('parent')
                ->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('code', 'like', '%'.$q.'%')
                        ->orWhere('country_code', 'like', '%'.$q.'%');
                })
                ->orderBy('code')
                ->get()
                ->all();

            foreach ($offices as $office) {
                $office->depth = 0;
            }

            $filterSummary = 'Search: '.$q;
        } else {
            $offices = $this->officeService->getFullTreeList();
            $filterSummary = 'All offices (full hierarchy)';
        }

        return $exportService->download($offices, $filterSummary);
    }

    public function create(): View
    {
        Gate::authorize('accounting.offices.create');

        return view('accounting.offices.create', [
            'parentOptions' => AccOffice::parentSelectOptions(),
            'currencies' => config('accounting.currencies', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.offices.create');

        $validated = $this->validateOffice($request);

        try {
            $office = AccOffice::create($validated);

            activity()
                ->causedBy(Auth::user())
                ->performedOn($office)
                ->withProperties(['attributes' => $office->toArray()])
                ->log('Created accounting office: ' . $office->name . ' (Code: ' . $office->code . ')');

            notify()->success('Office created successfully.', 'Success');

            return redirect()->route('admin.accounting.offices.index');
        } catch (\Throwable $e) {
            Log::error('Accounting office create failed: ' . $e->getMessage());

            notify()->error('Failed to create office.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccOffice $office): View
    {
        Gate::authorize('accounting.offices.show');

        $office->load(['parent', 'children' => fn ($q) => $q->orderBy('code')]);

        $breadcrumbs = [];
        $current = $office->parent;
        while ($current) {
            array_unshift($breadcrumbs, $current);
            $current = $current->parent ?? null;
            if ($current) {
                $current->load('parent');
            }
        }

        $siblingsCount = AccOffice::query()
            ->where('parent_id', $office->parent_id)
            ->whereKeyNot($office->id)
            ->count();

        return view('accounting.offices.show', [
            'office' => $office,
            'breadcrumbs' => $breadcrumbs,
            'siblingsCount' => $siblingsCount,
            'currencyLabel' => config('accounting.currencies.' . $office->currency, $office->currency),
        ]);
    }

    public function edit(AccOffice $office): View
    {
        Gate::authorize('accounting.offices.edit');

        $canManageSystem = Gate::allows('accounting.offices.manage_system');

        return view('accounting.offices.edit', [
            'office' => $office,
            'parentOptions' => AccOffice::parentSelectOptions($office->id),
            'currencies' => config('accounting.currencies', []),
            'readOnly' => $office->isSystem() && ! $canManageSystem,
        ]);
    }

    public function update(Request $request, AccOffice $office): RedirectResponse
    {
        Gate::authorize('accounting.offices.edit');

        if ($office->isSystem() && ! Gate::allows('accounting.offices.manage_system')) {
            notify()->error('System offices cannot be modified without the manage system permission.', 'Forbidden');

            return back();
        }

        $validated = $this->validateOffice($request, $office);

        try {
            $oldValues = $office->only(['name', 'code', 'currency', 'country_code', 'parent_id']);
            $office->update($validated);
            $newValues = $office->only(['name', 'code', 'currency', 'country_code', 'parent_id']);

            $changes = array_filter(
                $newValues,
                fn ($value, $key) => $value != $oldValues[$key],
                ARRAY_FILTER_USE_BOTH
            );

            if ($changes !== []) {
                activity()
                    ->causedBy(Auth::user())
                    ->performedOn($office)
                    ->withProperties(['old' => $oldValues, 'attributes' => $newValues])
                    ->log('Updated accounting office: ' . $office->name . ' (Changed: ' . implode(', ', array_keys($changes)) . ')');
            }

            notify()->success('Office updated successfully.', 'Success');

            return redirect()->route('admin.accounting.offices.index');
        } catch (\Throwable $e) {
            Log::error('Accounting office update failed: ' . $e->getMessage());

            notify()->error('Failed to update office.', 'Error');

            return back()->withInput();
        }
    }

    public function destroy(AccOffice $office): RedirectResponse
    {
        Gate::authorize('accounting.offices.delete');

        if ($office->isSystem() && ! Gate::allows('accounting.offices.manage_system')) {
            notify()->error('System offices cannot be deleted without the manage system permission.', 'Forbidden');

            return back();
        }

        if ($office->hasChildren()) {
            notify()->error('Cannot delete an office that has child offices.', 'Error');

            return back();
        }

        try {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($office)
                ->withProperties([
                    'name' => $office->name,
                    'code' => $office->code,
                ])
                ->log('Deleted accounting office: ' . $office->name . ' (Code: ' . $office->code . ')');

            $office->delete();

            notify()->success('Office deleted successfully.', 'Success');

            return back();
        } catch (\Throwable $e) {
            Log::error('Accounting office delete failed: ' . $e->getMessage());

            notify()->error('Failed to delete office.', 'Error');

            return back();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOffice(Request $request, ?AccOffice $office = null): array
    {
        $officeId = $office?->id;
        $currencyKeys = array_keys(config('accounting.currencies', ['GBP' => '', 'BDT' => '']));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'code' => [
                'required',
                'string',
                'size:6',
                'regex:/^\d{6}$/',
                Rule::unique('acc_offices', 'code')->ignore($officeId),
            ],
            'currency' => ['required', 'string', 'size:3', Rule::in($currencyKeys)],
            'country_code' => ['required', 'string', 'max:4', 'regex:/^[A-Z0-9]{2,4}$/i'],
            'parent_id' => ['nullable', 'integer', Rule::exists('acc_offices', 'id')],
        ]);

        $validated['country_code'] = strtoupper($validated['country_code']);
        $validated['currency'] = strtoupper($validated['currency']);
        $parentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if (AccOffice::parentWouldCreateCycle($officeId, $parentId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'parent_id' => 'Invalid parent: would create a circular hierarchy or self-reference.',
            ]);
        }

        $validated['parent_id'] = $parentId;

        return $validated;
    }
}
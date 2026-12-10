<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccOffice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class OfficeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('accounting.offices.index');

        $search = $request->string('search')->trim()->toString();

        $offices = AccOffice::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('country_code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', (bool) $request->integer('is_active')))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate($this->perPage)
            ->withQueryString();

        $start = ($offices->currentPage() - 1) * $offices->perPage() + 1;

        return view('accounting.offices.index', compact('offices', 'search', 'start'));
    }

    public function create(): View
    {
        Gate::authorize('accounting.offices.create');

        $nextCode = AccOffice::nextCode();

        return view('accounting.offices.create', compact('nextCode'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('accounting.offices.create');

        $validated = $this->validateOffice($request);

        try {
            $office = AccOffice::query()->create($this->officePayload($request, $validated));

            activity()
                ->causedBy(Auth::user())
                ->performedOn($office)
                ->withProperties(['attributes' => $office->getAttributes()])
                ->log('Created accounting office: ' . $office->name);

            notify()->success('Office created successfully.', 'Success');

            return redirect()->route('admin.accounting.offices.index');
        } catch (Throwable $e) {
            Log::error('Failed to create accounting office', [
                'message' => $e->getMessage(),
                'input' => $request->except(['_token']),
            ]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    public function show(AccOffice $office): View
    {
        Gate::authorize('accounting.offices.show');

        return view('accounting.offices.show', compact('office'));
    }

    public function edit(AccOffice $office): View
    {
        Gate::authorize('accounting.offices.edit');

        $codeLocked = $office->hasTransactions();

        return view('accounting.offices.edit', compact('office', 'codeLocked'));
    }

    public function update(Request $request, AccOffice $office): RedirectResponse
    {
        Gate::authorize('accounting.offices.edit');

        $validated = $this->validateOffice($request, $office);

        if ($office->hasTransactions() && (int) $validated['code'] !== (int) $office->code) {
            notify()->error('Office code cannot be changed after transactions exist.', 'Error');

            return back()->withInput();
        }

        try {
            $old = $office->only(array_keys($validated));
            $old['is_active'] = $office->is_active;

            $office->fill($this->officePayload($request, $validated));
            $office->save();

            activity()
                ->causedBy(Auth::user())
                ->performedOn($office)
                ->withProperties([
                    'old' => $old,
                    'new' => $office->only(array_merge(array_keys($validated), ['is_active'])),
                ])
                ->log('Updated accounting office: ' . $office->name);

            notify()->success('Office updated successfully.', 'Success');

            return redirect()->route('admin.accounting.offices.index');
        } catch (Throwable $e) {
            Log::error('Failed to update accounting office', [
                'office_id' => $office->id,
                'message' => $e->getMessage(),
            ]);
            notify()->error('Something went wrong.', 'Error');

            return back()->withInput();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOffice(Request $request, ?AccOffice $office = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'integer',
                'min:10001',
                'max:99999',
                Rule::unique('acc_offices', 'code')->ignore($office?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'size:2', 'alpha'],
            'default_currency_code' => ['required', Rule::in(['GBP', 'BDT'])],
            'address' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'default_currency_code' => 'default currency',
            'country_code' => 'country',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function officePayload(Request $request, array $validated): array
    {
        return [
            'code' => (int) $validated['code'],
            'name' => $validated['name'],
            'country_code' => strtoupper($validated['country_code']),
            'default_currency_code' => $validated['default_currency_code'],
            'address' => $validated['address'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}

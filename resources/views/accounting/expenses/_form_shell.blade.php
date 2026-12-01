@php
    $expense = $expense ?? null;
    $existingJson = $expense
        ? $expense->attachments->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->original_name,
            'size' => $a->size,
        ])->values()->all()
        : [];
    $formBaseUrl = $expense
        ? route('admin.accounting.expenses.edit', $expense)
        : route('admin.accounting.expenses.create');
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
      x-data="{
        officeId: @js($officeFilter !== null ? (string) $officeFilter : ''),
        categoryOfficeId: @js((int) ($initialCategoryOfficeId ?? 0)),
        officeCodesById: @js($officeCodesById ?? []),
        paymentMethodsByOffice: @js($paymentMethodsByOffice ?? []),
        savedPaymentMethod: @js(old('payment_method', $expense?->payment_method)),
        existing: @js($existingJson),
        removedIds: @js(array_map('intval', old('remove_attachment_ids', []))),
        newFiles: [],
        changeOffice() {
            if (! this.officeId) {
                window.location = @js($formBaseUrl);
                return;
            }
            window.location = @js($formBaseUrl) + '?acc_office_id=' + this.officeId;
        },
        applyCategoryMeta(el) {
            const opt = el.options[el.selectedIndex];
            if (!opt || !opt.value) {
                this.categoryOfficeId = '';
                return;
            }
            this.categoryOfficeId = opt.dataset.officeId || '';
            const settlement = opt.dataset.settlement;
            if (settlement) document.getElementById('settlement').value = settlement;
            const pm = document.getElementById('payment_method');
            if (pm && this.savedPaymentMethod && this.methodsForOffice()[this.savedPaymentMethod]) {
                pm.value = this.savedPaymentMethod;
            } else if (pm) {
                pm.value = '';
            }
        },
        methodsForOffice() {
            if (! this.officeId) return {};
            const code = this.officeCodesById[this.officeId];
            return code ? (this.paymentMethodsByOffice[code] || {}) : {};
        },
        addNewFiles(e) {
            const files = e.target.files ? Array.from(e.target.files) : [];
            files.forEach(file => this.newFiles.push(file));
            e.target.value = '';
        },
        removeNewFile(index) {
            this.newFiles.splice(index, 1);
        },
        toggleRemoveExisting(id) {
            if (this.removedIds.includes(id)) {
                this.removedIds = this.removedIds.filter(x => x !== id);
            } else {
                this.removedIds.push(id);
            }
        },
        formatSize(bytes) {
            if (!bytes) return '';
            const kb = bytes / 1024;
            return kb < 1024 ? kb.toFixed(1) + ' KB' : (kb / 1024).toFixed(2) + ' MB';
        },
        syncAttachmentsBeforeSubmit() {
            const input = this.$refs.attachmentsInput;
            if (!input) return;
            const dt = new DataTransfer();
            this.newFiles.forEach(file => dt.items.add(file));
            input.files = dt.files;
        }
    }"
      @submit="syncAttachmentsBeforeSubmit()"
      x-init="$nextTick(() => { const c = document.getElementById('category_id'); if (c && c.value) applyCategoryMeta(c); })">
    @csrf
    @if (! empty($formMethod) && strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5 items-start">
        <div>
            @include('accounting.expenses._form')
        </div>
        <div>
            @include('accounting.expenses._attachments_panel')
        </div>
    </div>

    <div class="flex gap-3 mt-6">
        <a href="{{ $cancelUrl }}" class="flex-1 py-2.5 text-center text-[13px] border border-slate-200 dark:border-slate-600 rounded-lg text-slate-600 font-medium">{{ $cancelLabel ?? 'Cancel' }}</a>
        <button type="submit" class="flex-[2] py-2.5 text-[13px] rounded-lg bg-accent-400 hover:bg-accent-600 text-white font-semibold">{{ $submitLabel }}</button>
    </div>
</form>
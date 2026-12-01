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
        categoryType: @js($initialCategoryType ?? ''),
        originalAmount: @js((string) old('original_amount', $expense?->original_amount ?? '')),
        settlementValue: @js(old('settlement', $expense?->settlement ?? 'cash_out')),
        expenseTypes: @js($expenseTypes ?? []),
        payoutChannels: @js($payoutChannels ?? []),
        entryRules: @js($expenseEntryRules ?? []),
        recoveryCandidates: @js($recoveryCandidates ?? []),
        officeCodesById: @js($officeCodesById ?? []),
        paymentMethodsByOffice: @js($paymentMethodsByOffice ?? []),
        savedPaymentMethod: @js(old('payment_method', $expense?->payment_method)),
        existing: @js($existingJson),
        removedIds: @js(array_map('intval', old('remove_attachment_ids', []))),
        newFiles: [],
        rules() {
            return this.entryRules[this.categoryType] || this.entryRules.opex || {};
        },
        allowsNetted() {
            return !!this.rules().allow_netted_settlement;
        },
        isTransfer() {
            return this.categoryType === 'transfer';
        },
        isNettedOpex() {
            return this.categoryType === 'opex' && this.settlementValue === 'netted_from_payout';
        },
        isRecovery() {
            if (! ['deposit', 'advance', 'opex'].includes(this.categoryType)) {
                return false;
            }
            const val = parseFloat(this.originalAmount);
            return ! Number.isNaN(val) && val < 0;
        },
        filteredRecoveryOptions() {
            return this.recoveryCandidates.filter(o => o.type === this.categoryType);
        },
        referenceRequired() {
            return !!this.rules().require_reference;
        },
        paymentRequired() {
            return !!this.rules().require_payment_method && !this.isTransfer() && !this.isNettedOpex();
        },
        changeOffice() {
            if (! this.officeId) {
                window.location = @js($formBaseUrl);
                return;
            }
            window.location = @js($formBaseUrl) + '?acc_office_id=' + this.officeId;
        },
        syncSettlementOptions() {
            const sel = document.getElementById('settlement');
            if (!sel) return;
            const netted = sel.querySelector('option[value=netted_from_payout]');
            if (!netted) return;
            if (this.allowsNetted()) {
                netted.disabled = false;
                netted.hidden = false;
            } else {
                netted.disabled = true;
                netted.hidden = true;
                if (sel.value === 'netted_from_payout') {
                    sel.value = 'cash_out';
                }
            }
        },
        syncCategoryFromSelect(el, applySettlementDefault = false) {
            const opt = el.options[el.selectedIndex];
            if (! opt || ! opt.value) {
                this.categoryType = '';
                return;
            }
            this.categoryType = opt.dataset.type || this.categoryType || 'opex';
            const settlementEl = document.getElementById('settlement');
            if (settlementEl) {
                if (applySettlementDefault) {
                    if (opt.dataset.settlement && this.allowsNetted()) {
                        settlementEl.value = opt.dataset.settlement;
                    } else if (! this.allowsNetted()) {
                        settlementEl.value = 'cash_out';
                    }
                }
                this.settlementValue = settlementEl.value;
            }
            this.syncSettlementOptions();
        },
        applyCategoryMeta(el) {
            this.syncCategoryFromSelect(el, true);
            const pm = document.getElementById('payment_method');
            if (pm && ! this.isTransfer() && ! this.isNettedOpex() && this.savedPaymentMethod && this.methodsForOffice()[this.savedPaymentMethod]) {
                pm.value = this.savedPaymentMethod;
            } else if (pm && (this.isTransfer() || this.isNettedOpex())) {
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
      x-init="$nextTick(() => {
          const c = document.getElementById('category_id');
          const s = document.getElementById('settlement');
          if (c && c.value) {
              syncCategoryFromSelect(c, false);
          } else {
              syncSettlementOptions();
          }
          if (s) {
              settlementValue = s.value;
          }
      })">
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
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
    $initialDefaultSettlement = '';
    if ($expense?->category) {
        $initialDefaultSettlement = (string) $expense->category->default_settlement;
    } elseif (old('category_id')) {
        $initialDefaultSettlement = (string) (\App\Models\Accounting\AccExpenseCategory::query()
            ->whereKey((int) old('category_id'))
            ->value('default_settlement') ?? 'cash_out');
    }
@endphp

<div id="accounting-expense-form-content" class="hidden" aria-hidden="true"></div>

<script>
    window.__ACC_EXPENSE_CATEGORY_META__ = @json($categoriesMetaById ?? []);
    window.__ACC_EXPENSE_ENTRY_RULES__ = @json($expenseEntryRules ?? []);
</script>

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
      x-data="{
        officeId: @js($officeFilter !== null ? (string) $officeFilter : ''),
        categoryType: @js($initialCategoryType ?? ''),
        categoryDefaultSettlement: @js($initialDefaultSettlement),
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
        settlementLockedToNetted() {
            return this.allowsNetted() && this.categoryDefaultSettlement === 'netted_from_payout';
        },
        syncSettlementFromControl() {
            const settlementEl = document.getElementById('settlement');
            if (! settlementEl) {
                return;
            }
            this.settlementValue = settlementEl.tomselect ? settlementEl.tomselect.getValue() : settlementEl.value;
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
        categorySelectedOption(el) {
            if (!(el instanceof HTMLSelectElement)) {
                return null;
            }
            const value = el.tomselect?.getValue?.() ?? el.value;
            if (!value) {
                return null;
            }
            return Array.from(el.options).find((option) => option.value === String(value)) ?? null;
        },
        setSelectValue(el, value, silent = false) {
            if (!el) {
                return;
            }
            const next = value || '';
            if (el.tomselect) {
                if (next) {
                    el.tomselect.setValue(next, silent);
                } else {
                    el.tomselect.clear(silent);
                }
            } else {
                el.value = next;
            }
        },
        syncSettlementOptions() {
            this.syncSettlementFromControl();
        },
        wireExpenseTomSelectHandlers() {
            const settlementEl = document.getElementById('settlement');
            if (settlementEl && ! settlementEl.dataset.expenseFormBound) {
                settlementEl.dataset.expenseFormBound = '1';
                const onSettlement = () => {
                    this.syncSettlementFromControl();
                    const pm = document.getElementById('payment_method');
                    if (pm && this.isNettedOpex()) {
                        this.setSelectValue(pm, '');
                    }
                    this.$nextTick(() => {
                        this.syncNettedPayoutFields();
                        this.syncPaymentMethodField();
                    });
                };
                settlementEl.addEventListener('change', onSettlement);
                if (settlementEl.tomselect) {
                    settlementEl.tomselect.on('change', onSettlement);
                }
            }
        },
        syncExpenseFlatpickrState() {},
        syncNettedPayoutFields() {
            const active = this.isNettedOpex();
            const payoutEl = document.getElementById('payout_channel');
            if (! payoutEl) {
                return;
            }
            payoutEl.disabled = ! active;
            if (payoutEl.tomselect) {
                if (active) {
                    payoutEl.tomselect.enable();
                    try {
                        payoutEl.tomselect.sync();
                    } catch (_) {}
                } else {
                    payoutEl.tomselect.disable();
                    payoutEl.tomselect.clear(true);
                }
            } else if (active && typeof window.initTomSelectElements === 'function') {
                window.initTomSelectElements(payoutEl);
                if (payoutEl.tomselect) {
                    payoutEl.tomselect.enable();
                }
            }
        },
        syncTransferOfficeFields() {
            const active = this.isTransfer();
            ['transfer_from_office_id', 'transfer_to_office_id'].forEach((id) => {
                const el = document.getElementById(id);
                if (! el) {
                    return;
                }
                el.disabled = ! active;
                if (el.tomselect) {
                    if (active) {
                        el.tomselect.enable();
                        try {
                            el.tomselect.sync();
                        } catch (_) {}
                    } else {
                        el.tomselect.disable();
                        el.tomselect.clear(true);
                    }
                } else if (active && typeof window.initTomSelectElements === 'function') {
                    window.initTomSelectElements(el);
                    el.tomselect?.enable();
                }
            });
        },
        syncPaymentMethodField() {
            const pm = document.getElementById('payment_method');
            if (! pm) {
                return;
            }
            const locked = ! this.officeId || this.isTransfer() || this.isNettedOpex();
            pm.disabled = locked;
            if (pm.tomselect) {
                if (locked) {
                    if (this.isNettedOpex() || this.isTransfer()) {
                        pm.tomselect.clear(true);
                    }
                    pm.tomselect.disable();
                } else {
                    pm.tomselect.enable();
                    try {
                        pm.tomselect.sync();
                    } catch (_) {}
                }
            } else if (! locked && typeof window.initTomSelectElements === 'function') {
                window.initTomSelectElements(pm);
                pm.tomselect?.enable();
            }
        },
        syncExpenseTomSelectState() {
            this.syncRecoveryLinkSelect();
            this.syncNettedPayoutFields();
            this.syncTransferOfficeFields();
            this.syncPaymentMethodField();
        },
        rebuildRecoverySelectOptions(el) {
            const selected = el.tomselect ? el.tomselect.getValue() : el.value;
            if (el.tomselect) {
                el.tomselect.destroy();
                el.tomselect = null;
            }
            el.innerHTML = '';
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '— Select original payment —';
            el.appendChild(placeholder);
            this.filteredRecoveryOptions().forEach((row) => {
                const opt = document.createElement('option');
                opt.value = String(row.id);
                opt.textContent = row.label;
                if (String(row.id) === String(selected)) {
                    opt.selected = true;
                }
                el.appendChild(opt);
            });
        },
        syncRecoveryLinkSelect() {
            const el = document.getElementById('related_expense_id');
            if (! el) {
                return;
            }
            const active = this.isRecovery();
            el.disabled = ! active;
            if (! active) {
                el.dataset.recoveryType = '';
                if (el.tomselect) {
                    el.tomselect.disable();
                    el.tomselect.clear(true);
                }
                return;
            }
            const typeKey = this.categoryType || '';
            if (el.dataset.recoveryType !== typeKey) {
                el.dataset.recoveryType = typeKey;
                this.rebuildRecoverySelectOptions(el);
            }
            if (typeof window.initTomSelectElements === 'function' && ! el.tomselect) {
                window.initTomSelectElements(el);
            }
            if (el.tomselect) {
                el.tomselect.enable();
                try {
                    el.tomselect.sync();
                } catch (_) {}
            }
        },
        syncCategoryFromSelect(el, applySettlementDefault = false) {
            const opt = this.categorySelectedOption(el);
            if (! opt || ! opt.value) {
                this.categoryType = '';
                this.categoryDefaultSettlement = '';
                this.syncExpenseTomSelectState();
                this.syncExpenseFlatpickrState();
                return;
            }
            this.categoryType = opt.dataset.type || opt.getAttribute('data-type') || 'opex';
            this.categoryDefaultSettlement = opt.dataset.settlement || opt.getAttribute('data-settlement') || 'cash_out';
            const settlementEl = document.getElementById('settlement');
            if (settlementEl) {
                let nextSettlement = settlementEl.tomselect ? settlementEl.tomselect.getValue() : settlementEl.value;
                if (applySettlementDefault) {
                    const catSettlement = opt.dataset.settlement || opt.getAttribute('data-settlement') || 'cash_out';
                    nextSettlement = this.allowsNetted() ? catSettlement : 'cash_out';
                }
                this.setSelectValue(settlementEl, nextSettlement, ! applySettlementDefault);
                this.settlementValue = nextSettlement;
            }
            this.syncSettlementOptions();
            this.settlementValue = this.settlementValue || 'cash_out';
            this.$nextTick(() => {
                this.syncRecoveryLinkSelect();
            });
        },
        applyCategoryMeta(el) {
            this.syncCategoryFromSelect(el, true);
            const pm = document.getElementById('payment_method');
            if (pm && ! this.isTransfer() && ! this.isNettedOpex() && this.savedPaymentMethod && this.methodsForOffice()[this.savedPaymentMethod]) {
                pm.value = this.savedPaymentMethod;
            } else if (pm && (this.isTransfer() || this.isNettedOpex())) {
                pm.value = '';
            }
            if (pm?.tomselect) {
                try {
                    pm.tomselect.sync();
                } catch (_) {}
            }
            this.$nextTick(() => {
                this.syncExpenseTomSelectState();
                if (this.isTransfer()) {
                    ['transfer_from_office_id', 'transfer_to_office_id'].forEach((id) => {
                        const node = document.getElementById(id);
                        if (node && typeof window.refreshTomSelectIn === 'function') {
                            window.refreshTomSelectIn(node);
                        }
                    });
                    this.syncTransferOfficeFields();
                }
                if (this.isNettedOpex()) {
                    ['payout_channel', 'payment_method'].forEach((id) => {
                        const node = document.getElementById(id);
                        if (node && typeof window.refreshTomSelectIn === 'function') {
                            window.refreshTomSelectIn(node);
                        } else if (node && typeof window.initTomSelectElements === 'function') {
                            window.initTomSelectElements(node);
                        }
                    });
                    this.syncNettedPayoutFields();
                    if (typeof window.ensureAccountingFlatpickr === 'function') {
                        window.ensureAccountingFlatpickr('payout_period');
                    }
                }
            });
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
      @accounting-expense:meta.window="
        if ($event.detail.cleared) {
          categoryType = '';
          categoryDefaultSettlement = '';
          settlementValue = 'cash_out';
        } else {
          categoryType = $event.detail.type || '';
          categoryDefaultSettlement = $event.detail.default_settlement || 'cash_out';
          settlementValue = $event.detail.settlement || 'cash_out';
        }
        syncRecoveryLinkSelect();
        $nextTick(() => { syncNettedPayoutFields(); syncTransferOfficeFields(); syncPaymentMethodField(); });
      "
      @expense-settlement-changed.window="syncSettlementFromControl(); syncRecoveryLinkSelect(); $nextTick(() => { syncNettedPayoutFields(); syncPaymentMethodField(); });"
      x-init="$nextTick(() => {
          syncSettlementFromControl();
          wireExpenseTomSelectHandlers();
          setTimeout(() => wireExpenseTomSelectHandlers(), 350);
          syncRecoveryLinkSelect();
          syncPaymentMethodField();
          setTimeout(() => syncPaymentMethodField(), 400);
          if (typeof window.applyExpenseCategoryMeta === 'function') {
              setTimeout(() => window.applyExpenseCategoryMeta(), 500);
          }
      })">
    @csrf
    @if (! empty($formMethod) && strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5 items-start">
        <div>
            @include('accounting.expenses._form', [
                'formOfficeReloadUrl' => $formBaseUrl,
                'loadedOfficeId' => $officeFilter !== null ? (string) $officeFilter : '',
            ])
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

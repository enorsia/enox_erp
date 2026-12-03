import flatpickr from 'flatpickr';
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js';
import 'flatpickr/dist/flatpickr.min.css';
import 'flatpickr/dist/plugins/monthSelect/style.css';

const CASH = 'cash_out';
const NETTED = 'netted_from_payout';

function buildAltInputClass(element) {
    const extras = Array.from(element.classList).filter((name) => (
        name.startsWith('border-red') || name === 'is-invalid' || name === 'f-error-validate'
    ));

    return ['f-input', 'acc-flatpickr-display', ...extras].join(' ');
}

function decorateCalendar(instance, element, { monthPicker = false } = {}) {
    instance.calendarContainer?.classList.add('acc-flatpickr-calendar');
    if (monthPicker) {
        instance.calendarContainer.classList.add('acc-flatpickr-calendar--month');
    }
    if (instance.altInput) {
        instance.altInput.classList.add('acc-flatpickr-display');
        instance.altInput.setAttribute(
            'aria-label',
            element?.getAttribute('aria-label') || element?.dataset.placeholder || 'Select date',
        );
    }
}

function initDatePicker(element) {
    if (!element || element._accFlatpickr) {
        return element?._accFlatpickr ?? null;
    }

    const fp = flatpickr(element, {
        allowInput: true,
        disableMobile: true,
        altInput: true,
        appendTo: document.body,
        altFormat: 'd M Y',
        dateFormat: 'Y-m-d',
        defaultDate: element.value || element.dataset.default || null,
        altInputClass: buildAltInputClass(element),
        onReady(_dates, _str, instance) {
            decorateCalendar(instance, element);
            if (instance.altInput) {
                instance.altInput.placeholder = element.dataset.placeholder || 'Select date';
                if (element.id) {
                    instance.altInput.id = `${element.id}_display`;
                    const label = document.querySelector(`label[for="${element.id}"]`);
                    if (label) {
                        label.setAttribute('for', instance.altInput.id);
                    }
                }
            }
        },
    });

    element._accFlatpickr = fp;

    return fp;
}

function initMonthPicker(element) {
    if (!element || element._accFlatpickr) {
        return element?._accFlatpickr ?? null;
    }

    const fp = flatpickr(element, {
        allowInput: true,
        disableMobile: true,
        altInput: true,
        appendTo: document.body,
        plugins: [
            new monthSelectPlugin({
                shorthand: true,
                dateFormat: 'Y-m',
                altFormat: 'F Y',
            }),
        ],
        defaultDate: element.value || element.dataset.default || null,
        altInputClass: buildAltInputClass(element),
        onReady(_dates, _str, instance) {
            decorateCalendar(instance, element, { monthPicker: true });
            if (instance.altInput) {
                instance.altInput.placeholder = element.dataset.placeholder || 'Select month';
                if (element.id) {
                    instance.altInput.id = `${element.id}_display`;
                    const label = document.querySelector(`label[for="${element.id}"]`);
                    if (label) {
                        label.setAttribute('for', instance.altInput.id);
                    }
                }
            }
        },
    });

    element._accFlatpickr = fp;

    return fp;
}

window.initAccountingFlatpickr = function (root) {
    const scope = root?.querySelectorAll ? root : document;
    const dateSelector = 'input.acc-flatpickr-date';
    const monthSelector = 'input.acc-flatpickr-month';

    const dateNodes = root?.matches?.(dateSelector)
        ? [root, ...scope.querySelectorAll(dateSelector)]
        : scope.querySelectorAll(dateSelector);

    const monthNodes = root?.matches?.(monthSelector)
        ? [root, ...scope.querySelectorAll(monthSelector)]
        : scope.querySelectorAll(monthSelector);

    dateNodes.forEach((el) => {
        if (el instanceof HTMLInputElement) {
            initDatePicker(el);
        }
    });

    monthNodes.forEach((el) => {
        if (el instanceof HTMLInputElement) {
            initMonthPicker(el);
        }
    });
};

window.ensureAccountingFlatpickr = function (elementOrId) {
    const el = typeof elementOrId === 'string'
        ? document.getElementById(elementOrId)
        : elementOrId;

    if (!(el instanceof HTMLInputElement)) {
        return null;
    }

    if (el._accFlatpickr) {
        return el._accFlatpickr;
    }

    if (el.classList.contains('acc-flatpickr-date')) {
        return initDatePicker(el);
    }

    if (el.classList.contains('acc-flatpickr-month')) {
        return initMonthPicker(el);
    }

    return null;
};

function readSelectValue(el) {
    if (!el) {
        return '';
    }
    const raw = el.tomselect?.getValue?.() ?? el.value ?? '';

    return String(Array.isArray(raw) ? raw[0] : raw).trim();
}

function setNativeOrTomValue(el, value) {
    if (!el) {
        return;
    }
    const next = value || '';
    if (el.tomselect) {
        if (next) {
            el.tomselect.setValue(next, true);
        } else {
            el.tomselect.clear(true);
        }
    } else {
        el.value = next;
    }
}

function refreshTom(el) {
    if (!el) {
        return;
    }
    if (typeof window.refreshTomSelectIn === 'function') {
        window.refreshTomSelectIn(el);
    } else if (typeof window.initTomSelectElements === 'function' && !el.tomselect) {
        window.initTomSelectElements(el);
    }
}

function syncPaymentMethodTomSelectState() {
    const paymentEl = document.getElementById('payment_method');
    const officeEl = document.getElementById('acc_office_id');
    if (!paymentEl) {
        return;
    }

    const categoryId = readSelectValue(document.getElementById('category_id'));
    const meta = window.__ACC_EXPENSE_CATEGORY_META__?.[categoryId];
    const settlement = readSelectValue(document.getElementById('settlement'));
    const officeId = readSelectValue(officeEl);
    const netted = meta?.type === 'opex' && settlement === NETTED;
    const transfer = meta?.type === 'transfer';
    const locked = !officeId || transfer || netted;

    paymentEl.disabled = locked;
    if (paymentEl.tomselect) {
        if (locked) {
            if (netted || transfer) {
                paymentEl.tomselect.clear(true);
            }
            paymentEl.tomselect.disable();
        } else {
            paymentEl.tomselect.enable();
            try {
                paymentEl.tomselect.sync();
            } catch (_) {
                // ignore
            }
        }
    }
}

function enableTransferOfficeTomSelects() {
    const categoryId = readSelectValue(document.getElementById('category_id'));
    const meta = window.__ACC_EXPENSE_CATEGORY_META__?.[categoryId];
    if (meta?.type !== 'transfer') {
        return;
    }

    ['transfer_from_office_id', 'transfer_to_office_id'].forEach((id) => {
        const el = document.getElementById(id);
        if (!el) {
            return;
        }
        el.disabled = false;
        refreshTom(el);
        if (el.tomselect) {
            el.tomselect.enable();
            try {
                el.tomselect.sync();
            } catch (_) {
                // ignore
            }
        }
    });
}

function enablePayoutChannelTomSelect() {
    const payoutEl = document.getElementById('payout_channel');
    if (!payoutEl) {
        return;
    }

    const categoryId = readSelectValue(document.getElementById('category_id'));
    const meta = window.__ACC_EXPENSE_CATEGORY_META__?.[categoryId];
    const settlement = readSelectValue(document.getElementById('settlement'));
    const netted = meta?.type === 'opex' && settlement === NETTED;

    if (!netted) {
        return;
    }

    payoutEl.disabled = false;
    if (payoutEl.tomselect) {
        payoutEl.tomselect.enable();
        try {
            payoutEl.tomselect.sync();
        } catch (_) {
            // ignore
        }
    } else {
        refreshTom(payoutEl);
        payoutEl.tomselect?.enable();
    }
}

function resolveSettlementForType(meta) {
    const rules = window.__ACC_EXPENSE_ENTRY_RULES__ || {};
    const type = meta?.type || 'opex';
    const rule = rules[type] || {};
    if (!rule.allow_netted_settlement) {
        return CASH;
    }

    const preferred = meta?.default_settlement === NETTED ? NETTED : (meta?.default_settlement || CASH);

    return preferred === NETTED ? NETTED : CASH;
}

function applyExpenseCategoryMeta() {
    const metaMap = window.__ACC_EXPENSE_CATEGORY_META__;
    if (!metaMap) {
        return;
    }

    const categoryEl = document.getElementById('category_id');
    const id = readSelectValue(categoryEl);

    if (!id) {
        window.dispatchEvent(new CustomEvent('accounting-expense:meta', {
            detail: { cleared: true, settlement: CASH, type: '', default_settlement: '' },
        }));

        return;
    }

    const meta = metaMap[id];
    if (!meta) {
        return;
    }

    const settlement = resolveSettlementForType(meta);
    const settlementEl = document.getElementById('settlement');
    setNativeOrTomValue(settlementEl, settlement);
    refreshTom(settlementEl);

    if (meta.type === 'opex' && settlement === NETTED) {
        if (typeof window.ensureAccountingFlatpickr === 'function') {
            window.ensureAccountingFlatpickr('payout_period');
        }
        refreshTom(document.getElementById('payout_channel'));
        [0, 80, 250].forEach((ms) => setTimeout(enablePayoutChannelTomSelect, ms));
    }

    if (meta.type === 'transfer') {
        [0, 80, 250].forEach((ms) => setTimeout(enableTransferOfficeTomSelects, ms));
    }

    const paymentEl = document.getElementById('payment_method');
    if (paymentEl && (meta.type === 'transfer' || settlement === NETTED)) {
        setNativeOrTomValue(paymentEl, '');
    }
    refreshTom(paymentEl);

    window.dispatchEvent(new CustomEvent('accounting-expense:meta', {
        detail: {
            cleared: false,
            type: meta.type,
            default_settlement: meta.default_settlement || CASH,
            settlement,
        },
    }));

    [0, 80, 250].forEach((ms) => setTimeout(syncPaymentMethodTomSelectState, ms));
}

window.applyExpenseCategoryMeta = applyExpenseCategoryMeta;

function initExpenseOfficeSelect() {
    const officeEl = document.getElementById('acc_office_id');
    if (!officeEl) {
        return;
    }

    const baseUrl = officeEl.dataset.officeReloadUrl || '';
    const loadedId = String(officeEl.dataset.loadedOfficeId ?? '').trim();
    const isNavigating = { value: false };

    const navigateIfNeeded = () => {
        if (isNavigating.value || !baseUrl) {
            return;
        }

        const val = readSelectValue(officeEl);

        if (val === '' || val === loadedId) {
            return;
        }

        isNavigating.value = true;
        const separator = baseUrl.includes('?') ? '&' : '?';
        window.location.assign(`${baseUrl}${separator}acc_office_id=${encodeURIComponent(val)}`);
    };

    const bindTom = () => {
        if (officeEl.tomselect && !officeEl.dataset.officeReloadBound) {
            officeEl.dataset.officeReloadBound = '1';
            officeEl.tomselect.on('change', navigateIfNeeded);
        }
    };

    officeEl.addEventListener('change', navigateIfNeeded);
    bindTom();
    [150, 400, 900].forEach((ms) => setTimeout(bindTom, ms));
}

function bindExpenseCategorySelect() {
    const categoryEl = document.getElementById('category_id');
    if (!categoryEl) {
        return;
    }

    const onPick = () => applyExpenseCategoryMeta();

    const bindTom = () => {
        if (categoryEl.tomselect && !categoryEl.dataset.expenseCategoryBound) {
            categoryEl.dataset.expenseCategoryBound = '1';
            categoryEl.tomselect.on('change', onPick);
        }
    };

    categoryEl.addEventListener('change', onPick);
    bindTom();
    [200, 500, 1000, 1500].forEach((ms) => setTimeout(bindTom, ms));
}

function bindExpenseSettlementSelect() {
    const settlementEl = document.getElementById('settlement');
    if (!settlementEl) {
        return;
    }

    const notify = () => {
        settlementEl.dispatchEvent(new CustomEvent('expense-settlement-changed', { bubbles: true }));
        [0, 50, 150].forEach((ms) => setTimeout(syncPaymentMethodTomSelectState, ms));
    };

    const bindTom = () => {
        if (settlementEl.tomselect && !settlementEl.dataset.expenseSettlementBound) {
            settlementEl.dataset.expenseSettlementBound = '1';
            settlementEl.tomselect.on('change', notify);
        }
    };

    settlementEl.addEventListener('change', notify);
    bindTom();
    [200, 500, 1000].forEach((ms) => setTimeout(bindTom, ms));
}

function refreshExpenseCategoryTomSelect() {
    const categoryEl = document.getElementById('category_id');
    if (!categoryEl || categoryEl.disabled) {
        return;
    }

    refreshTom(categoryEl);
}

function boot() {
    const hasExpenseForm = document.getElementById('accounting-expense-form-content');
    const hasCapitalizeForm = document.getElementById('accounting-expense-capitalize-content');
    if (!hasExpenseForm && !hasCapitalizeForm) {
        return;
    }

    window.initAccountingFlatpickr(document);
    if (!hasExpenseForm) {
        return;
    }

    initExpenseOfficeSelect();
    refreshExpenseCategoryTomSelect();
    bindExpenseCategorySelect();
    bindExpenseSettlementSelect();

    const runLate = () => {
        refreshExpenseCategoryTomSelect();
        bindExpenseCategorySelect();
        bindExpenseSettlementSelect();
        refreshTom(document.getElementById('settlement'));
        if (readSelectValue(document.getElementById('category_id'))) {
            applyExpenseCategoryMeta();
        }
    };

    [400, 900, 1500].forEach((ms) => setTimeout(runLate, ms));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}

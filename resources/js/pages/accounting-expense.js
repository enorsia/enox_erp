import flatpickr from 'flatpickr';
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js';
import 'flatpickr/dist/flatpickr.min.css';
import 'flatpickr/dist/plugins/monthSelect/style.css';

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

function boot() {
    if (document.getElementById('accounting-expense-form-content')
        || document.getElementById('accounting-expense-show-capitalize')) {
        window.initAccountingFlatpickr(document);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
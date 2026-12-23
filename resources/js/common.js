import $ from '$';

/* ══════════════════════════════════════
   DARK / LIGHT MODE
══════════════════════════════════════ */
const DARK_KEY = 'enorsia-dark';

function applyDark(dark) {
    document.documentElement.classList.toggle('dark', dark);
    const sun  = document.getElementById('iconSun');
    const moon = document.getElementById('iconMoon');
    if (sun)  sun.classList.toggle('hidden', !dark);
    if (moon) moon.classList.toggle('hidden', dark);
}

// Apply on page load before paint
(function initDarkMode() {
    const saved = localStorage.getItem(DARK_KEY);
    // if never set, detect system preference
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = saved !== null ? saved === 'true' : prefersDark;
    applyDark(isDark);
})();

window.toggleDark = function () {
    const current = document.documentElement.classList.contains('dark');
    localStorage.setItem(DARK_KEY, String(!current));
    applyDark(!current);
};

/* ══════════════════════════════════════
   MOBILE SIDEBAR
══════════════════════════════════════ */
window.toggleSidebar = function () {
    if (typeof window.closeFilterDrawer === 'function') {
        window.closeFilterDrawer();
    }

    const sidebar  = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!sidebar) return;
    const isOpen = sidebar.classList.contains('mobile-open');
    sidebar.classList.toggle('mobile-open', !isOpen);
    if (backdrop) backdrop.classList.toggle('hidden', isOpen);
};

window.closeSidebar = function () {
    const sidebar  = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar)  sidebar.classList.remove('mobile-open');
    if (backdrop) backdrop.classList.add('hidden');
};

/* ══════════════════════════════════════
   DESKTOP SIDEBAR COLLAPSE + HOVER EXPAND
══════════════════════════════════════ */
$(document).ready(function () {
    const $sidebar = $('#sidebar');
    const $toggle = $('#sidebarToggle');
    if (!$sidebar.length || !$toggle.length) return;

    if (localStorage.getItem('sidebar') === 'small') {
        $sidebar.addClass('small-sidebar');
    }
    document.documentElement.classList.remove('sidebar-small-layout');

    updateSidebarCollapseUI();

    $toggle.on('click', function () {
        $sidebar.toggleClass('small-sidebar');
        localStorage.setItem(
            'sidebar',
            $sidebar.hasClass('small-sidebar') ? 'small' : 'large',
        );
        updateSidebarCollapseUI();
    });

    $sidebar.on('mouseenter', function () {
        if ($(this).hasClass('small-sidebar')) {
            $(this).addClass('expanded-hover');
        }
    });

    $sidebar.on('mouseleave', function () {
        $(this).removeClass('expanded-hover');
    });

    function updateSidebarCollapseUI() {
        const isSmall = $sidebar.hasClass('small-sidebar');
        $('.menu-title').toggleClass('border-t border-white/10', isSmall);
        $('#menuIcon').toggleClass('hidden', isSmall);
        $('#closeIcon').toggleClass('hidden', !isSmall);
    }
});

/* ══════════════════════════════════════
   TOGGLE SWITCH (status toggles)
══════════════════════════════════════ */
window.toggleSwitch = function (id, event) {
    if (event) {
        event.stopPropagation();
        event.preventDefault(); // prevent label's native activation of the associated checkbox
    }
    const track = document.getElementById(id);
    if (!track) return;
    track.classList.toggle('on');
    const isOn = track.classList.contains('on');
    const value = isOn ? '1' : '0';
    // Checkbox (legacy): Toggle → Checkbox
    const checkbox = document.getElementById(id.replace('Toggle', 'Checkbox'));
    if (checkbox) {
        checkbox.checked = isOn;
    }
    // Hidden input (users edit/create): Toggle → Value
    const valueInput = document.getElementById(id.replace('Toggle', 'Value'));
    if (valueInput) {
        valueInput.value = value;
    }
};

/* ══════════════════════════════════════
   DELETE CONFIRMATION
══════════════════════════════════════ */
window.deleteData = function (id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1D9E75',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel',
    }).then((result) => {
        if (result.isConfirmed) {
            if (typeof window.saveScrollPosition === 'function') window.saveScrollPosition();
            const form = document.getElementById('delete-form-' + id);
            if (form) form.submit();
        }
    });
};

/* ══════════════════════════════════════
   LOADING SPINNER (for submit buttons)
══════════════════════════════════════ */
window.loader = `<svg class="animate-spin w-4 h-4 inline-block mr-1" fill="none" viewBox="0 0 24 24">
  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
</svg> Loading...`;

/* ══════════════════════════════════════
   IMAGE PREVIEW
══════════════════════════════════════ */
$(document).on('change', '.image-input', function () {
    const file    = this.files[0];
    const preview = $(this).siblings('.image-preview');
    if (!preview.length) return;

    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => preview.attr('src', e.target.result).show();
        reader.readAsDataURL(file);
    } else {
        preview.hide();
    }
});

/* ══════════════════════════════════════
   TOM SELECT GLOBAL INIT
   Initialise any element with .tom-select
══════════════════════════════════════ */
window.initTomSelectElements = function (root) {
    const scope = root && root.querySelectorAll ? root : document;
    const selector = 'select.tom-select';
    const elements = root && root.matches && root.matches(selector)
        ? [root, ...scope.querySelectorAll(selector)]
        : scope.querySelectorAll(selector);

    if (typeof TomSelect === 'undefined') return;

    elements.forEach(element => {
        if (element.tomselect || !(element instanceof HTMLSelectElement)) return;

        const optionElements = element.options ? Array.from(element.options) : [];

        optionElements.forEach((option) => {
            const label = option.textContent?.trim() ?? option.label?.trim() ?? '';

            if (label === '' && option.value !== '') {
                option.text = option.value;
            } else if (label === '') {
                option.text = '\u00a0';
            }
        });

        const preserveOrder = element.dataset.etdFilterPreserveOrder === 'true';
        const options = {
            create: false,
            allowEmptyOption: true,
            searchField: 'text',
            sortField: preserveOrder
                ? [{ field: '$order' }]
                : [{ field: '$order' }, { field: '$score' }],
            placeholder: element.dataset.placeholder || 'All',
            maxOptions: element.dataset.maxOptions ? Number(element.dataset.maxOptions) : 50,
        };

        if (element.multiple) {
            options.plugins = ['remove_button'];
            options.persist = false;
            options.hidePlaceholder = true;

            if (element.dataset.etdFilterAllValue || element.dataset.clearable === 'true') {
                options.plugins.push('clear_button');
            }
        }

        if (element.dataset.etdFilterAllValue) {
            options.closeAfterSelect = false;
            options.hideSelected = false;
            options.dropdownParent = 'body';
        }

        if (element.dataset.dropdownParent === 'body') {
            options.dropdownParent = 'body';
        }

        if (element.matches('[data-etd-activity-sort-select]')) {
            const previousOnChange = options.onChange;
            options.onChange = function (value) {
                if (typeof previousOnChange === 'function') {
                    previousOnChange.call(this, value);
                }

                window.dispatchEvent(new CustomEvent('etd:activity-sort-change', { detail: { value } }));
            };
        }

        if (element.dataset.treeSelect === 'true' || element.dataset.clearOnFocus === 'true') {
            options.maxOptions = null;
            const showAll = function () {
                this.setTextboxValue('');
                this.lastQuery = null;
                this.refreshOptions(false);
            };
            options.onFocus = showAll;
            options.onDropdownOpen = showAll;
        }

        if (element.dataset.treeSelect === 'true') {
            options.searchField = ['text', 'path', 'name'];
            options.sortField = [{ field: '$order' }];
            options.render = {
                option: function (data, escape) {
                    if (!data.value) {
                        return '<div class="account-tree-option is-placeholder">' + escape(data.text) + '</div>';
                    }

                    const level = Number(data.level || 1);
                    const indent = Math.max(0, level - 1);
                    const name = data.name || data.text;

                    return '<div class="account-tree-option' + (level === 1 ? ' is-root' : ' is-child') + '" style="--tree-level:' + indent + '">'
                        + (level > 1 ? '<span class="account-tree-branch" aria-hidden="true"></span>' : '<span class="account-tree-root-mark" aria-hidden="true"></span>')
                        + '<span class="account-tree-name">' + escape(name) + '</span>'
                        + '</div>';
                },
                item: function (data, escape) {
                    return '<div>' + escape(data.name || data.text) + '</div>';
                },
            };
        }

        new TomSelect(element, options);
    });
};

window.refreshTomSelectIn = function (root) {
    if (typeof window.initTomSelectElements !== 'function') {
        return;
    }

    window.initTomSelectElements(root);

    const scope = root && root.querySelectorAll ? root : document;
    scope.querySelectorAll('select.tom-select').forEach((element) => {
        if (!(element instanceof HTMLSelectElement) || !element.tomselect) {
            return;
        }

        if (element.multiple) {
            element.tomselect.settings.hidePlaceholder = true;
        }

        if (typeof window.patchEtdFilterTomSelect === 'function') {
            window.patchEtdFilterTomSelect(element);
        } else if (element.multiple) {
            element.tomselect.inputState();
        }

        const isEtdCatalogFilter = element.multiple && element.dataset.etdFilterAllValue;

        if (isEtdCatalogFilter) {
            return;
        }

        try {
            element.tomselect.sync();
        } catch {
            // Native options were rebuilt; Tom Select will recover on next user interaction.
        }
    });
};

document.addEventListener('DOMContentLoaded', function () {
    function initTomSelect() {
        if (typeof TomSelect !== 'undefined') {
            window.initTomSelectElements(document);
        } else {
            setTimeout(initTomSelect, 100);
        }
    }

    initTomSelect();
});


/* ══════════════════════════════════════
   SCROLL PRESERVATION
   Uses the <main> scroll container (overflow-y-auto),
   not window — because window does not scroll in this layout.
══════════════════════════════════════ */
(function initScrollPreservation() {
    const SCROLL_KEY = 'admin_scroll_' + window.location.pathname;

    /** The real scrollable container in this layout */
    function getMain() {
        return document.querySelector('main');
    }

    function getScrollY() {
        const el = getMain();
        const y  = el ? el.scrollTop : window.scrollY;
        console.debug('[ScrollPreserve] getScrollY =', y, '(main el:', !!el, ')');
        return y;
    }

    function doScrollTo(y) {
        const el = getMain();
        console.debug('[ScrollPreserve] restoring scroll to', y, '(main el:', !!el, ')');
        if (el) {
            el.scrollTop = parseInt(y);
        } else {
            window.scrollTo({ top: parseInt(y), behavior: 'auto' });
        }
    }

    /** Expose globally so inline page scripts can call window.saveScrollPosition() */
    window.saveScrollPosition = function () {
        const y = getScrollY();
        sessionStorage.setItem(SCROLL_KEY, y);
        console.debug('[ScrollPreserve] SAVED', y, 'key:', SCROLL_KEY);
    };

    /** Save scroll on any [data-preserve-scroll] click; clear on pagination clicks */
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a, button');
        if (!link) return;

        if (link.hasAttribute('data-preserve-scroll')) {
            window.saveScrollPosition();
            console.debug('[ScrollPreserve] data-preserve-scroll clicked – saved');
            return;
        }

        if (link.hasAttribute('data-pagination') || link.closest('[data-pagination-nav]')) {
            sessionStorage.removeItem(SCROLL_KEY);
            console.debug('[ScrollPreserve] pagination click – cleared key');
        }
    });

    /** Restore scroll when returning to a page that has [data-restore-scroll] */
    document.addEventListener('DOMContentLoaded', function () {
        const savedY = sessionStorage.getItem(SCROLL_KEY);
        const target = document.querySelector('[data-restore-scroll]');
        console.debug('[ScrollPreserve] DOMContentLoaded | savedY:', savedY, '| target:', !!target, '| key:', SCROLL_KEY);

        if (savedY && target) {
            // rAF ensures layout/CSS is fully applied before scrolling
            requestAnimationFrame(function () {
                doScrollTo(savedY);
                sessionStorage.removeItem(SCROLL_KEY);
            });
        }
    });
})();

/* ══════════════════════════════════════
   SESSION FLASH (iziToast notifications)
══════════════════════════════════════ */
// Flash messages are injected as data attributes on <body>
function bindNonNegativeAmountInput(input) {
    if (!input || input.dataset.nonNegativeAmount === '1') {
        return;
    }

    input.dataset.nonNegativeAmount = '1';

    input.addEventListener('keydown', (event) => {
        if (event.key === '-' || event.key === '+' || event.key === 'e' || event.key === 'E') {
            event.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const value = input.value;

        if (value === '' || value === '.') {
            return;
        }

        const amount = Number.parseFloat(value);

        if (!Number.isNaN(amount) && amount < 0) {
            input.value = String(Math.abs(amount));
        }
    });
}

window.bindNonNegativeAmountInput = bindNonNegativeAmountInput;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.expense-sheet-amount').forEach(bindNonNegativeAmountInput);

    const body    = document.body;
    const success = body.dataset.flashSuccess;
    const error   = body.dataset.flashError;

    if (success) {
        iziToast.success({
            title: 'Success',
            message: success,
            position: 'topRight',
            timeout: 30000,
        });
    }
    if (error) {
        iziToast.error({
            title: 'Error',
            message: error,
            position: 'topRight',
            timeout: 40000,
        });
    }
});


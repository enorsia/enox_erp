import { Fancybox } from '@fancyapps/ui';
import '@fancyapps/ui/dist/fancybox/fancybox.css';
import { prepareFancyboxPublicLinks } from './fancybox-public-url';

const STYLE_PROFIT_FANCYBOX_SELECTOR = '[data-fancybox^="gallery-style-profit-"]';

function initStyleProfitFancybox() {
    const page = document.querySelector('.etd-page--style-profit');
    if (!page) {
        return;
    }

    prepareFancyboxPublicLinks(STYLE_PROFIT_FANCYBOX_SELECTOR, page);
    Fancybox.bind(page, STYLE_PROFIT_FANCYBOX_SELECTOR, {
        closeButton: 'top',
        Thumbs: {
            type: 'classic',
        },
    });
}

function initStyleProfitExpand() {
    const page = document.querySelector('.etd-page--style-profit');
    if (!page) {
        return;
    }

    page.addEventListener('click', (event) => {
        const button = event.target.closest('.style-profit-expand-btn');
        if (!button || !page.contains(button)) {
            return;
        }

        const targetKey = button.getAttribute('data-target');
        if (!targetKey) {
            return;
        }

        const detail = page.querySelector(`[data-style-profit-detail="${targetKey}"]`);
        const row = page.querySelector(`[data-style-profit-row="${targetKey}"]`);
        if (!detail) {
            return;
        }

        const willExpand = detail.classList.contains('hidden');
        detail.classList.toggle('hidden', !willExpand);
        button.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
        row?.classList.toggle('style-profit-row--expanded', willExpand);
        button.classList.toggle('style-profit-expand-btn--open', willExpand);
    });
}

function positionStyleProfitExportMenu(dropdown) {
    const toggle = dropdown.querySelector('.js-style-profit-export-dropdown-toggle');
    const menu = dropdown.querySelector('.js-style-profit-export-menu');
    if (!toggle || !menu) {
        return;
    }

    const rect = toggle.getBoundingClientRect();
    const gap = 6;
    menu.style.top = `${rect.bottom + gap}px`;
    menu.style.left = `${rect.right}px`;
    menu.style.transform = 'translateX(-100%)';
}

function clearStyleProfitExportMenuPosition(menu) {
    menu.style.top = '';
    menu.style.left = '';
    menu.style.transform = '';
}

function setStyleProfitExportDropdownOpen(dropdown, open) {
    const toggle = dropdown.querySelector('.js-style-profit-export-dropdown-toggle');
    const menu = dropdown.querySelector('.js-style-profit-export-menu');
    if (!toggle || !menu) {
        return;
    }

    dropdown.classList.toggle('is-export-menu-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');

    if (open) {
        menu.hidden = false;
        positionStyleProfitExportMenu(dropdown);
    } else {
        menu.hidden = true;
        clearStyleProfitExportMenuPosition(menu);
    }
}

function initStyleProfitExportDropdown() {
    const page = document.querySelector('.etd-page--style-profit');
    if (!page) {
        return;
    }

    const dropdown = page.querySelector('.js-style-profit-export-dropdown');
    if (!dropdown) {
        return;
    }

    const toggle = dropdown.querySelector('.js-style-profit-export-dropdown-toggle');
    if (!toggle) {
        return;
    }

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        const willOpen = !dropdown.classList.contains('is-export-menu-open');
        setStyleProfitExportDropdownOpen(dropdown, willOpen);
    });

    document.addEventListener('click', (event) => {
        if (!dropdown.classList.contains('is-export-menu-open')) {
            return;
        }
        if (dropdown.contains(event.target)) {
            return;
        }
        setStyleProfitExportDropdownOpen(dropdown, false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdown.classList.contains('is-export-menu-open')) {
            setStyleProfitExportDropdownOpen(dropdown, false);
            toggle.focus();
        }
    });

    window.addEventListener(
        'resize',
        () => {
            if (dropdown.classList.contains('is-export-menu-open')) {
                positionStyleProfitExportMenu(dropdown);
            }
        },
        { passive: true },
    );

    window.addEventListener(
        'scroll',
        () => {
            if (dropdown.classList.contains('is-export-menu-open')) {
                setStyleProfitExportDropdownOpen(dropdown, false);
            }
        },
        { passive: true, capture: true },
    );
}

function initStyleProfitPage() {
    initStyleProfitExpand();
    initStyleProfitFancybox();
    initStyleProfitExportDropdown();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStyleProfitPage, { once: true });
} else {
    initStyleProfitPage();
}
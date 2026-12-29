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

function initStyleProfitPage() {
    initStyleProfitExpand();
    initStyleProfitFancybox();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStyleProfitPage, { once: true });
} else {
    initStyleProfitPage();
}
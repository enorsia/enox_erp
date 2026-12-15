import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const quillToolbarBasic = [
    ['bold', 'italic', 'underline'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    ['clean'],
];

function initQuillEditors(root) {
    const scope = root || document;
    scope.querySelectorAll('[data-voucher-quill-editor], [data-voucher-narration-editor]').forEach((el) => {
        if (el.dataset.quillReady === '1') {
            return;
        }
        const hiddenId = el.dataset.hiddenInput;
        const hidden = hiddenId ? document.getElementById(hiddenId) : el.parentElement?.querySelector('input[type="hidden"]');
        if (!hidden) {
            return;
        }

        const quill = new Quill(el, {
            theme: 'snow',
            modules: { toolbar: quillToolbarBasic },
            placeholder: el.dataset.placeholder || 'Explain this transaction…',
        });

        if (hidden.value) {
            quill.root.innerHTML = hidden.value;
        }

        const form = el.closest('form');
        if (form && !form.dataset.voucherQuillSubmitBound) {
            form.dataset.voucherQuillSubmitBound = '1';
            form.addEventListener('submit', () => {
                form.querySelectorAll('[data-voucher-quill-editor], [data-voucher-narration-editor]').forEach((editorEl) => {
                    const id = editorEl.dataset.hiddenInput;
                    const input = id ? document.getElementById(id) : null;
                    if (input && editorEl.__quill) {
                        input.value = editorEl.__quill.root.innerHTML;
                    }
                });
            });
        }

        el.__quill = quill;
        el.dataset.quillReady = '1';
    });
}

function boot() {
    const root = document.getElementById('accounting-voucher-create-wizard');
    if (!root) {
        return;
    }

    initQuillEditors(root);

    if (typeof window.refreshTomSelectIn === 'function') {
        window.refreshTomSelectIn(root);
    }

    root.addEventListener('voucher-step-changed', () => {
        initQuillEditors(root);
        if (typeof window.refreshTomSelectIn === 'function') {
            window.refreshTomSelectIn(root);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
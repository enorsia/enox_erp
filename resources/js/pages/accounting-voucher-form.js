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

function formatBytes(bytes) {
    const size = Number(bytes) || 0;
    if (size < 1024) {
        return `${size} B`;
    }
    if (size < 1024 * 1024) {
        return `${(size / 1024).toFixed(1)} KB`;
    }

    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

function initVoucherAttachments(root) {
    const scope = root || document;

    scope.querySelectorAll('[data-voucher-attachments]').forEach((card) => {
        if (card.dataset.attachmentsReady === '1') {
            return;
        }

        const form = card.closest('form');
        const input = card.querySelector('[data-voucher-attachment-input]');
        const dropzone = card.querySelector('[data-voucher-attachment-dropzone]');
        const listEl = card.querySelector('[data-voucher-attachment-list]');
        const emptyEl = card.querySelector('[data-voucher-attachment-empty]');
        const removeFields = card.querySelector('[data-voucher-attachment-remove-fields]');

        if (!form || !input || !dropzone || !listEl) {
            return;
        }

        let existing = [];
        try {
            existing = JSON.parse(card.dataset.existing || '[]');
        } catch {
            existing = [];
        }

        const pending = [];
        const removedExistingIds = new Set();

        const rowClass =
            'flex items-center gap-3 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800/60 px-3 py-2.5';

        function render() {
            listEl.innerHTML = '';
            removeFields.innerHTML = '';

            const visibleExisting = existing.filter((item) => !removedExistingIds.has(item.id));
            const total = visibleExisting.length + pending.length;
            emptyEl.classList.toggle('hidden', total > 0);

            visibleExisting.forEach((item) => {
                const li = document.createElement('li');
                li.className = rowClass;
                li.dataset.existingId = String(item.id);
                li.innerHTML = `
                    <span class="shrink-0 w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center text-emerald-600 text-[10px] font-bold uppercase">saved</span>
                    <span class="flex-1 min-w-0">
                        <span class="block font-medium text-slate-800 dark:text-slate-100 truncate" title="${escapeHtml(item.file_name)}">${escapeHtml(item.file_name)}</span>
                        <span class="text-[11px] text-slate-500">${formatBytes(item.file_size)}</span>
                    </span>
                    <button type="button" class="shrink-0 text-[12px] font-medium text-rose-600 hover:text-rose-700 dark:text-rose-400" data-action="remove-existing">Remove</button>
                `;
                listEl.appendChild(li);
            });

            pending.forEach((entry) => {
                const li = document.createElement('li');
                li.className = rowClass;
                li.dataset.pendingId = entry.id;
                li.innerHTML = `
                    <span class="shrink-0 w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-slate-500 text-[10px] font-bold uppercase">new</span>
                    <span class="flex-1 min-w-0">
                        <span class="block font-medium text-slate-800 dark:text-slate-100 truncate" title="${escapeHtml(entry.file.name)}">${escapeHtml(entry.file.name)}</span>
                        <span class="text-[11px] text-slate-500">${formatBytes(entry.file.size)}</span>
                    </span>
                    <button type="button" class="shrink-0 text-[12px] font-medium text-rose-600 hover:text-rose-700 dark:text-rose-400" data-action="remove-pending">Remove</button>
                `;
                listEl.appendChild(li);
            });

            removedExistingIds.forEach((id) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'remove_attachment_ids[]';
                hidden.value = String(id);
                removeFields.appendChild(hidden);
            });
        }

        function escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        dropzone.addEventListener('click', () => input.click());

        input.addEventListener('change', () => {
            Array.from(input.files || []).forEach((file) => {
                pending.push({ id: crypto.randomUUID(), file });
            });
            input.value = '';
            render();
        });

        listEl.addEventListener('click', (event) => {
            const btn = event.target.closest('button[data-action]');
            if (!btn) {
                return;
            }
            const row = btn.closest('li');
            if (!row) {
                return;
            }

            if (btn.dataset.action === 'remove-existing' && row.dataset.existingId) {
                removedExistingIds.add(Number(row.dataset.existingId));
                render();

                return;
            }

            if (btn.dataset.action === 'remove-pending' && row.dataset.pendingId) {
                const idx = pending.findIndex((p) => p.id === row.dataset.pendingId);
                if (idx >= 0) {
                    pending.splice(idx, 1);
                }
                render();
            }
        });

        form.addEventListener('submit', () => {
            const dt = new DataTransfer();
            pending.forEach((entry) => dt.items.add(entry.file));
            input.files = dt.files;
        });

        render();
        card.dataset.attachmentsReady = '1';
    });
}

function reindexVoucherLines(list) {
    const rows = list.querySelectorAll('[data-voucher-line-row]');
    rows.forEach((row, index) => {
        const label = row.querySelector('[data-line-index]');
        if (label) {
            label.textContent = String(index + 1);
        }
        row.querySelectorAll('[name^="lines["]').forEach((field) => {
            field.name = field.name.replace(/lines\[\d+]/, `lines[${index}]`);
        });
        const removeBtn = row.querySelector('[data-voucher-line-remove]');
        if (removeBtn) {
            removeBtn.classList.toggle('hidden', rows.length <= 1);
        }
    });
}

function initVoucherLines(root) {
    const scope = root || document;
    scope.querySelectorAll('[data-voucher-lines]').forEach((container) => {
        if (container.dataset.linesReady === '1') {
            return;
        }
        const list = container.querySelector('[data-voucher-lines-list]');
        const template = container.querySelector('template[data-voucher-line-template]');
        const addBtn = container.querySelector('[data-voucher-line-add]');
        if (!list || !template || !addBtn) {
            return;
        }

        addBtn.addEventListener('click', () => {
            list.appendChild(template.content.cloneNode(true));
            reindexVoucherLines(list);
            if (typeof window.refreshTomSelectIn === 'function') {
                window.refreshTomSelectIn(list);
            }
        });

        list.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('[data-voucher-line-remove]');
            if (!removeBtn) {
                return;
            }
            const row = removeBtn.closest('[data-voucher-line-row]');
            if (!row || list.querySelectorAll('[data-voucher-line-row]').length <= 1) {
                return;
            }
            const select = row.querySelector('select.tom-select');
            if (select?.tomselect) {
                select.tomselect.destroy();
            }
            row.remove();
            reindexVoucherLines(list);
        });

        reindexVoucherLines(list);
        container.dataset.linesReady = '1';
    });
}

function boot() {
    const root = document.getElementById('accounting-voucher-create-wizard');
    if (!root) {
        return;
    }

    initQuillEditors(root);
    initVoucherAttachments(root);
    initVoucherLines(root);

    if (typeof window.refreshTomSelectIn === 'function') {
        window.refreshTomSelectIn(root);
    }

    root.addEventListener('voucher-step-changed', () => {
        initQuillEditors(root);
        initVoucherAttachments(root);
        initVoucherLines(root);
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
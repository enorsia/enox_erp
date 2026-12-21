(function () {
    const indexPage = document.getElementById('chart-expense-index-content');
    const statusUrl = indexPage?.dataset.exportStatus;
    if (statusUrl) {
        const waitForExport = () => {
            fetch(statusUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then((response) => response.json())
                .then((data) => {
                    if (data.download_ready || data.status === 'failed' || data.status === 'cancelled') {
                        window.location.reload();
                        return;
                    }
                    setTimeout(waitForExport, 1000);
                })
                .catch(() => setTimeout(waitForExport, 1500));
        };
        waitForExport();
    }

    const page = document.getElementById('chart-expense-page-content');
    if (!page) return;

    const accounts = JSON.parse(page.dataset.accounts || '[]');
    const oldEntries = JSON.parse(page.dataset.entries || '[]');
    const container = document.getElementById('entries-container');
    const addBtn = document.getElementById('add-more-btn');
    const countEl = document.getElementById('row-count-label');
    const selectedByIdx = {};
    const tomMap = {};
    const today = page.dataset.today || '';
    let rowIndex = 0;

    function takenIds(exceptIdx) {
        return Object.entries(selectedByIdx)
            .filter(([idx, id]) => Number(idx) !== exceptIdx && id)
            .map(([, id]) => String(id));
    }

    function refreshTom(tom, rowIdx) {
        const mine = String(selectedByIdx[rowIdx] || '');
        const taken = takenIds(rowIdx);
        let changed = false;

        accounts.forEach((account) => {
            const key = String(account.id);
            if (!tom.options[key]) return;
            const shouldDisable = key !== mine && taken.includes(key);
            if (!!tom.options[key].disabled !== shouldDisable) {
                tom.updateOption(key, { ...tom.options[key], disabled: shouldDisable });
                changed = true;
            }
        });

        if (changed) tom.refreshOptions(false);
    }

    function refreshAllToms() {
        Object.entries(tomMap).forEach(([idx, tom]) => refreshTom(tom, Number(idx)));
        const used = Object.values(selectedByIdx).filter(Boolean).length;
        if (addBtn) addBtn.disabled = used >= accounts.length || container.querySelectorAll('[data-expense-row]').length >= accounts.length;
        if (addBtn) addBtn.classList.toggle('opacity-50', addBtn.disabled);
    }

    function updateCount() {
        const n = container.querySelectorAll('[data-expense-row]').length;
        if (countEl) countEl.textContent = n > 1 ? n + ' entries' : '';
        const sheet = document.querySelector('.expense-sheet');
        if (sheet) sheet.classList.toggle('expense-sheet-multi', n > 1);
        container.querySelectorAll('[data-remove-row]').forEach((btn) => {
            btn.classList.toggle('hidden', n < 2);
        });
    }

    function makeSelect(name, selectedId) {
        const sel = document.createElement('select');
        sel.name = name;
        sel.required = true;
        sel.className = 'tom-select';
        sel.dataset.placeholder = 'Select posting account';
        sel.dataset.maxOptions = '500';

        const blank = document.createElement('option');
        blank.value = '';
        blank.textContent = 'Select posting account';
        sel.appendChild(blank);

        accounts.forEach((account) => {
            const opt = document.createElement('option');
            opt.value = account.id;
            opt.textContent = account.path;
            if (String(account.id) === String(selectedId)) opt.selected = true;
            sel.appendChild(opt);
        });

        return sel;
    }

    function addRow(data) {
        data = data || {};
        const idx = rowIndex++;
        const row = document.createElement('div');
        row.className = 'expense-sheet-row expense-sheet-row-create';
        row.setAttribute('data-expense-row', '');

        const dateWrap = document.createElement('div');
        const dateLbl = document.createElement('label');
        dateLbl.className = 'f-label expense-sheet-mobile-label';
        dateLbl.innerHTML = 'Date <span class="f-required">*</span>';
        const dateEl = document.createElement('input');
        dateEl.type = 'date';
        dateEl.name = 'entries[' + idx + '][expense_date]';
        dateEl.required = true;
        dateEl.className = 'f-input';
        dateEl.value = data.expense_date || today;
        dateWrap.appendChild(dateLbl);
        dateWrap.appendChild(dateEl);

        const accountWrap = document.createElement('div');
        const accountLbl = document.createElement('label');
        accountLbl.className = 'f-label expense-sheet-mobile-label';
        accountLbl.innerHTML = 'Posting Account <span class="f-required">*</span>';
        accountWrap.appendChild(accountLbl);
        const selectEl = makeSelect('entries[' + idx + '][account_id]', data.account_id || '');
        accountWrap.appendChild(selectEl);

        const amountWrap = document.createElement('div');
        const amountLbl = document.createElement('label');
        amountLbl.className = 'f-label expense-sheet-mobile-label';
        amountLbl.innerHTML = 'Amount <span class="f-required">*</span>';
        const amountEl = document.createElement('input');
        amountEl.type = 'number';
        amountEl.name = 'entries[' + idx + '][amount]';
        amountEl.step = '0.01';
        amountEl.min = '0.01';
        amountEl.required = true;
        amountEl.className = 'f-input expense-sheet-amount';
        amountEl.placeholder = '£0.00';
        amountEl.value = data.amount ?? '';
        amountWrap.appendChild(amountLbl);
        amountWrap.appendChild(amountEl);

        const noteWrap = document.createElement('div');
        const noteLbl = document.createElement('label');
        noteLbl.className = 'f-label expense-sheet-mobile-label';
        noteLbl.textContent = 'Note';
        const noteEl = document.createElement('input');
        noteEl.type = 'text';
        noteEl.name = 'entries[' + idx + '][note]';
        noteEl.className = 'f-input';
        noteEl.placeholder = 'Optional';
        noteEl.value = data.note ?? '';
        noteWrap.appendChild(noteLbl);
        noteWrap.appendChild(noteEl);

        const publishedWrap = document.createElement('div');
        publishedWrap.className = 'expense-sheet-published';
        const publishedLbl = document.createElement('label');
        publishedLbl.className = 'f-label expense-sheet-mobile-label';
        publishedLbl.textContent = 'Published';
        const hiddenPublished = document.createElement('input');
        hiddenPublished.type = 'hidden';
        hiddenPublished.name = 'entries[' + idx + '][is_published]';
        hiddenPublished.value = '0';
        const checkLbl = document.createElement('label');
        checkLbl.className = 'expense-sheet-check';
        const publishedEl = document.createElement('input');
        publishedEl.type = 'checkbox';
        publishedEl.name = 'entries[' + idx + '][is_published]';
        publishedEl.value = '1';
        publishedEl.className = 'w-4 h-4 rounded text-accent-400';
        publishedEl.checked = data.is_published === undefined || data.is_published === true || data.is_published === 1 || data.is_published === '1';
        const publishedText = document.createElement('span');
        publishedText.textContent = 'Published';
        checkLbl.appendChild(publishedEl);
        checkLbl.appendChild(publishedText);
        publishedWrap.appendChild(publishedLbl);
        publishedWrap.appendChild(hiddenPublished);
        publishedWrap.appendChild(checkLbl);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.setAttribute('data-remove-row', '');
        removeBtn.className = 'expense-sheet-remove';
        removeBtn.title = 'Remove';
        removeBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>';
        removeBtn.addEventListener('click', () => {
            if (tomMap[idx]) {
                try { tomMap[idx].destroy(); } catch (_) {}
                delete tomMap[idx];
            }
            delete selectedByIdx[idx];
            row.remove();
            updateCount();
            refreshAllToms();
        });

        row.appendChild(dateWrap);
        row.appendChild(accountWrap);
        row.appendChild(amountWrap);
        row.appendChild(noteWrap);
        row.appendChild(publishedWrap);
        row.appendChild(removeBtn);
        container.appendChild(row);

        requestAnimationFrame(() => {
            if (typeof TomSelect === 'undefined') return;
            if (data.account_id) selectedByIdx[idx] = String(data.account_id);

            tomMap[idx] = new TomSelect(selectEl, {
                create: false,
                allowEmptyOption: true,
                searchField: 'text',
                sortField: [{ field: '$order' }],
                maxOptions: 500,
                placeholder: 'Select posting account',
                dropdownParent: 'body',
                onChange(value) {
                    selectedByIdx[idx] = value || null;
                    refreshAllToms();
                },
            });

            refreshAllToms();
        });

        updateCount();
    }

    const initial = oldEntries.length ? oldEntries : [{}];
    initial.forEach((entry) => addRow(entry));

    if (addBtn) {
        addBtn.addEventListener('click', () => {
            if (container.querySelectorAll('[data-expense-row]').length >= accounts.length) return;
            addRow({});
        });
    }
})();

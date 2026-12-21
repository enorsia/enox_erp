(function () {
    const page = document.getElementById('chart-expense-page-content');
    if (!page) return;

    const accounts = JSON.parse(page.dataset.accounts || '[]');
    const oldEntries = JSON.parse(page.dataset.entries || '[]');
    const container = document.getElementById('entries-container');
    const addBtn = document.getElementById('add-more-btn');
    const countEl = document.getElementById('row-count-label');
    const selectedByIdx = {};
    const tomMap = {};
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
        container.querySelectorAll('[data-remove-row]').forEach((btn) => {
            btn.classList.toggle('invisible', n < 2);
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
        row.className = '!mb-2';
        row.setAttribute('data-expense-row', '');

        const grid = document.createElement('div');
        grid.className = 'grid grid-cols-1 lg:grid-cols-[1fr_140px_1fr_36px] gap-2 items-end';

        const accountWrap = document.createElement('div');
        const accountLbl = document.createElement('label');
        accountLbl.className = 'f-label';
        accountLbl.innerHTML = 'Posting Account <span class="f-required">*</span>';
        accountWrap.appendChild(accountLbl);
        const selectEl = makeSelect('entries[' + idx + '][account_id]', data.account_id || '');
        accountWrap.appendChild(selectEl);

        const amountWrap = document.createElement('div');
        const amountLbl = document.createElement('label');
        amountLbl.className = 'f-label';
        amountLbl.innerHTML = 'Amount <span class="f-required">*</span>';
        const amountEl = document.createElement('input');
        amountEl.type = 'number';
        amountEl.name = 'entries[' + idx + '][amount]';
        amountEl.step = '0.01';
        amountEl.min = '0.01';
        amountEl.required = true;
        amountEl.className = 'f-input';
        amountEl.placeholder = '0.00';
        amountEl.value = data.amount ?? '';
        amountWrap.appendChild(amountLbl);
        amountWrap.appendChild(amountEl);

        const noteWrap = document.createElement('div');
        const noteLbl = document.createElement('label');
        noteLbl.className = 'f-label';
        noteLbl.textContent = 'Note';
        const noteEl = document.createElement('input');
        noteEl.type = 'text';
        noteEl.name = 'entries[' + idx + '][note]';
        noteEl.className = 'f-input';
        noteEl.value = data.note ?? '';
        noteWrap.appendChild(noteLbl);
        noteWrap.appendChild(noteEl);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.setAttribute('data-remove-row', '');
        removeBtn.className = 'w-8 h-8 mb-0.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-400 hover:text-red-500 flex items-center justify-center';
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

        grid.appendChild(accountWrap);
        grid.appendChild(amountWrap);
        grid.appendChild(noteWrap);
        grid.appendChild(removeBtn);
        row.appendChild(grid);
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

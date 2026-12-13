$(function () {
    const $root = $('#accounting-accounts-create');
    if (!$root.length) {
        return;
    }

    const parentsUrl = $root.data('getParentUrl');
    const $rows = $('#coa-rows');
    const $template = $('#coa-row-template');
    const $addBtn = $('#coa-add-row');

    if (!parentsUrl || !$rows.length || !$template.length || !$addBtn.length) {
        return;
    }

    const parentPlaceholder = '— Select parent —';
    let nextRowIndex = $rows.find('[data-coa-row]').length;

    function clearParentSelect($select) {
        const selectEl = $select[0];
        if (selectEl?.tomselect) {
            const ts = selectEl.tomselect;
            ts.clear(true);
            ts.clearOptions();
            ts.addOption({ value: '', text: parentPlaceholder });
            ts.refreshOptions(false);
            ts.setValue('', true);
            return;
        }
        $select.empty();
        $select.append($('<option>', { value: '', text: parentPlaceholder }));
        $select.val('');
    }

    function setParentOptions($select, parents) {
        const selectEl = $select[0];

        if (selectEl?.tomselect) {
            const ts = selectEl.tomselect;
            ts.clear(true);
            ts.clearOptions();
            ts.addOption({ value: '', text: parentPlaceholder });
            parents.forEach((parent) => {
                ts.addOption({ value: String(parent.id), text: parent.tree_path });
            });
            ts.refreshOptions(false);
            ts.setValue('', true);
            return;
        }

        $select.empty();
        $select.append($('<option>', { value: '', text: parentPlaceholder }));
        parents.forEach((parent) => {
            $select.append($('<option>', { value: String(parent.id), text: parent.tree_path }));
        });
        $select.val('');
    }

    function loadParentsForRow($row, accountType) {
        const $select = $row.find('.coa-parent-field');
        if (!$select.length) {
            return;
        }

        clearParentSelect($select);
        syncPostingFields($row);

        if (!accountType) {
            return;
        }

        $.ajax({
            url: parentsUrl,
            method: 'GET',
            data: { account_type: accountType },
            dataType: 'json',
        }).done((data) => {
            setParentOptions($select, data.parents || []);
            syncPostingFields($row);
        });
    }

    function syncPostingFields($row) {
        const accountType = $row.find('.coa-account-type').val();
        const hasType = Boolean(accountType);
        const hasParent = Boolean($row.find('.coa-parent-field').val());
        const postable = $row.find('.coa-is-postable').is(':checked');
        const postingReady = hasType && hasParent && postable;

        const officeOn = postingReady;
        const $officeCell = $row.find('.coa-office-field-cell');
        const $office = $row.find('.coa-office-field');
        $office.prop('disabled', !officeOn);
        $officeCell.toggleClass('coa-cell-inactive', !officeOn);
        if (!officeOn) {
            $office.val('');
        }

        const cashOn = postingReady && accountType === 'asset';
        const $cashCell = $row.find('.coa-cash-bank-field');
        const $cash = $row.find('.coa-cash-field');
        $cash.prop('disabled', !cashOn);
        $cashCell.toggleClass('coa-cell-inactive', !cashOn);
        if (!cashOn) {
            $cash.val('');
        }
    }

    function renumberRows() {
        const $allRows = $rows.find('[data-coa-row]');
        $allRows.each(function (index) {
            $(this).find('.coa-row-number').text(index + 1);
            $(this).find('[data-coa-remove]').toggleClass('hidden', $allRows.length <= 1);
        });
    }

    function addRow() {
        const html = $template.html().replaceAll('__INDEX__', String(nextRowIndex));
        nextRowIndex += 1;
        const $newRow = $($.trim(html));
        $rows.append($newRow);
        if (typeof window.refreshTomSelectIn === 'function') {
            window.refreshTomSelectIn($newRow[0]);
        }
        syncPostingFields($newRow);
        renumberRows();
    }

    function removeRow($row) {
        if ($rows.find('[data-coa-row]').length <= 1) {
            return;
        }
        $row.remove();
        renumberRows();
    }

    $addBtn.on('click', addRow);

    $rows.on('click', '[data-coa-remove]', function () {
        removeRow($(this).closest('[data-coa-row]'));
    });

    $rows.on('change', '.coa-account-type', function () {
        loadParentsForRow($(this).closest('[data-coa-row]'), $(this).val());
    });

    $rows.on('change', '.coa-parent-field, .coa-is-postable', function () {
        syncPostingFields($(this).closest('[data-coa-row]'));
    });

    $rows.find('[data-coa-row]').each(function () {
        syncPostingFields($(this));
    });

    renumberRows();
});

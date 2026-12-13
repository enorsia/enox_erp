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

    function setParentOptions($select, parents) {
        const previous = $select.val();

        $select.empty();
        $select.append($('<option>', { value: '', text: parentPlaceholder }));

        parents.forEach((parent) => {
            $select.append($('<option>', { value: String(parent.id), text: parent.label }));
        });

        if (previous && $select.find(`option[value="${previous}"]`).length) {
            $select.val(previous);
        }
    }

    function loadParentsForRow($row, accountType) {
        const $select = $row.find('.coa-parent-field');
        if (!$select.length) {
            return;
        }

        if (!accountType) {
            setParentOptions($select, []);
            return;
        }

        $.ajax({
            url: parentsUrl,
            method: 'GET',
            data: { account_type: accountType },
            dataType: 'json',
        }).done((data) => {
            console.log(data);
            setParentOptions($select, data.parents || []);
        });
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
        $rows.append($.trim(html));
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

    renumberRows();
});

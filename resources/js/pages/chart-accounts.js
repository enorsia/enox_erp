window.deleteAccount = function (id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1D9E75',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel',
    }).then(async (result) => {
        if (!result.isConfirmed) return;

        const form = document.getElementById('delete-form-' + id);
        if (!form) return;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });
            const data = await response.json();

            if (!response.ok || !data.status) {
                iziToast.error({ title: 'Error', message: data.message || 'Failed to delete account' });
                return;
            }

            const row = document.querySelector('[data-account-id="' + id + '"]');
            const parentId = row ? row.dataset.parentId : '';
            if (row) row.remove();

            if (parentId) {
                const parentRow = document.querySelector('[data-account-id="' + parentId + '"]');
                if (parentRow) {
                    const nextCount = Math.max(0, Number(parentRow.dataset.childCount || 0) - 1);
                    parentRow.dataset.childCount = String(nextCount);
                    const countLabel = parentRow.querySelector('[data-child-count-label]');
                    if (nextCount > 0) {
                        if (countLabel) countLabel.textContent = '(' + nextCount + ')';
                    } else {
                        if (countLabel) countLabel.remove();
                        const toggle = parentRow.querySelector('[data-account-toggle]');
                        if (toggle) {
                            const spacer = document.createElement('span');
                            spacer.className = 'w-6 h-6 inline-block';
                            spacer.setAttribute('data-account-toggle-spacer', '');
                            toggle.replaceWith(spacer);
                        }
                    }
                }
            }

            iziToast.success({ title: 'Deleted', message: data.message });
        } catch (error) {
            iziToast.error({ title: 'Error', message: 'Failed to delete account' });
        }
    });
};

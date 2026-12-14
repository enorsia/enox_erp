$(function () {
    const $root = $('#accounting-financial-years-show');
    if (!$root.length) {
        return;
    }

    $root.on('submit', 'form.js-acc-calendar-confirm', function (e) {
        const $form = $(this);
        if ($form.data('confirmed')) {
            return;
        }

        e.preventDefault();
        const title = $form.data('confirm-title') || 'Continue?';
        const text = $form.data('confirm-text') || '';

        Swal.fire({
            title,
            text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0d9488',
        }).then((result) => {
            if (result.isConfirmed) {
                $form.data('confirmed', true);
                $form[0].requestSubmit();
            }
        });
    });
});
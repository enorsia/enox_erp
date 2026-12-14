$(function () {
    const $formRoot = $('#accounting-exchange-rate-form');
    const $input = $('#bdt_per_gbp');
    const $preview = $('[data-rate-preview]');

    const updatePreview = () => {
        if (!$input.length || !$preview.length) {
            return;
        }
        const bdt = parseFloat($input.val());
        if (!bdt || bdt <= 0) {
            $preview.text('—');

            return;
        }
        $preview.text((1 / bdt).toFixed(10));
    };

    if ($input.length) {
        $input.on('input change', updatePreview);
        updatePreview();
    }

    $('#accounting-exchange-rates-page').on('submit', 'form.js-exchange-rate-approve', function (e) {
        e.preventDefault();
        const $form = $(this);

        Swal.fire({
            title: 'Approve this rate?',
            text: 'Approved rates are suggested on new BDT vouchers for this month.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Approve',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0d9488',
        }).then((result) => {
            if (result.isConfirmed) {
                $form.off('submit');
                $form[0].requestSubmit();
            }
        });
    });
});
$(function () {
    const $root = $('#accounting-general-ledger');
    if (!$root.length) {
        return;
    }

    $('#gl-period').on('change', function () {
        const option = this.options[this.selectedIndex];
        if (!option || !option.dataset.from) {
            return;
        }
        $('#gl-from').val(option.dataset.from);
        $('#gl-to').val(option.dataset.to);
    });

    $root.on('click', 'a[data-gl-open-print]', function (event) {
        event.preventDefault();
        const url = this.getAttribute('href');
        if (!url) {
            return;
        }
        window.open(url, '_blank');
    });

    if (!$root.is('[data-gl-print]')) {
        return;
    }

    const returnUrl = $root.attr('data-gl-return-url') || '';
    let finished = false;

    const finishPrintTab = () => {
        if (finished) {
            return;
        }
        finished = true;

        if (window.opener && !window.opener.closed) {
            try {
                window.opener.focus();
            } catch (_) {
                // ignore cross-origin / policy errors
            }
        }

        window.close();

        if (!window.closed && returnUrl) {
            window.location.replace(returnUrl);
        }
    };

    const runPrint = () => {
        document.documentElement.classList.remove('dark');
        requestAnimationFrame(() => {
            window.setTimeout(() => window.print(), 300);
        });
    };

    window.addEventListener('afterprint', finishPrintTab, { once: true });

    if (window.matchMedia) {
        const media = window.matchMedia('print');
        const onPrintChange = (event) => {
            if (!event.matches) {
                finishPrintTab();
                media.removeEventListener('change', onPrintChange);
            }
        };
        media.addEventListener('change', onPrintChange);
    }

    if (document.readyState === 'complete') {
        runPrint();
    } else {
        window.addEventListener('load', runPrint, { once: true });
    }
});
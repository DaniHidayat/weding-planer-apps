(function () {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const submitter = event.submitter;
        const button = submitter instanceof HTMLButtonElement && submitter.matches('[data-loading-button]')
            ? submitter
            : form.querySelector('[data-loading-button]');
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        if (form.dataset.loadingSubmit === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.loadingSubmit = 'true';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        const label = button.querySelector('[data-loading-label]');
        if (label) {
            label.textContent = button.dataset.loadingText || 'Memproses...';
        }

        const spinner = button.querySelector('.button-loading-spinner');
        if (spinner) {
            spinner.hidden = false;
        }
    });
})();

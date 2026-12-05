(() => {
    const digitsOnly = (value) => value.replace(/\D/g, '');

    const formatInput = (input) => {
        const originalValue = input.value;
        const cursor = input.selectionStart;
        const digitsBeforeCursor = cursor === null
            ? 0
            : digitsOnly(originalValue.slice(0, cursor)).length;
        const digits = digitsOnly(originalValue);

        input.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        if (cursor !== null && document.activeElement === input) {
            const formattedCursor = digitsBeforeCursor === 0
                ? 0
                : digitsBeforeCursor + Math.floor((digitsBeforeCursor - 1) / 3);
            input.setSelectionRange(Math.min(formattedCursor, input.value.length), Math.min(formattedCursor, input.value.length));
        }

        const minimum = Number(input.dataset.currencyMin || 0);
        if (digits !== '' && Number(digits) < minimum) {
            input.setCustomValidity(`Nominal minimal Rp${minimum.toLocaleString('id-ID')}.`);
        } else {
            input.setCustomValidity('');
        }
    };

    document.querySelectorAll('[data-currency-input]').forEach(formatInput);

    document.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.matches('[data-currency-input]')) {
            formatInput(event.target);
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.closest('#planner-shell')) {
            return;
        }

        form.querySelectorAll('[data-currency-input]').forEach((input) => {
            input.value = digitsOnly(input.value);
        });
    });
})();

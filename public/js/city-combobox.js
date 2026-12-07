(function () {
    document.querySelectorAll('[data-city-combobox]').forEach((combobox) => {
        const input = combobox.querySelector('[data-city-combobox-input]');
        const hiddenInput = combobox.querySelector('[data-city-combobox-value]');
        const list = combobox.querySelector('[data-city-combobox-options]');
        const options = [...combobox.querySelectorAll('[data-city-combobox-option]')];
        const prompt = combobox.querySelector('[data-city-combobox-prompt]');
        const empty = combobox.querySelector('[data-city-combobox-empty]');

        if (!input || !hiddenInput || !list) {
            return;
        }

        const close = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        };

        const update = (open = true) => {
            const query = input.value.trim().toLocaleLowerCase('id-ID');
            let visibleCount = 0;

            options.forEach((option) => {
                const label = option.dataset.label.trim().toLocaleLowerCase('id-ID');
                const matches = query.length >= 1 && label.includes(query);
                option.hidden = !matches;
                option.setAttribute('aria-selected', String(option.dataset.value === hiddenInput.value));
                if (matches) {
                    visibleCount += 1;
                }
            });

            list.hidden = !open;
            input.setAttribute('aria-expanded', String(open));
            if (prompt) {
                prompt.hidden = !open || query.length >= 1;
            }
            if (empty) {
                empty.hidden = !open || query.length < 1 || visibleCount > 0;
            }
        };

        const select = (option) => {
            input.value = option.dataset.label;
            hiddenInput.value = option.dataset.value;
            input.setCustomValidity('');
            close();
            input.focus();
        };

        input.addEventListener('focus', () => {
            input.select();
            update();
        });
        input.addEventListener('input', () => {
            hiddenInput.value = '';
            input.setCustomValidity('');
            update();
        });
        input.addEventListener('keydown', (event) => {
            const visibleOptions = options.filter((option) => !option.hidden);
            if (event.key === 'Escape') {
                close();
            } else if (event.key === 'ArrowDown' && visibleOptions.length) {
                event.preventDefault();
                visibleOptions[0].focus();
            } else if (event.key === 'Enter' && visibleOptions.length) {
                event.preventDefault();
                select(visibleOptions[0]);
            }
        });

        const form = input.closest('form');
        form?.addEventListener('submit', () => {
            if (!hiddenInput.value) {
                input.setCustomValidity('Pilih kota yang tersedia dari hasil pencarian.');
                input.reportValidity();
            } else {
                input.setCustomValidity('');
            }
        });

        options.forEach((option) => {
            option.addEventListener('click', () => select(option));
            option.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    select(option);
                }
            });
        });

        document.addEventListener('click', (event) => {
            if (!combobox.contains(event.target)) {
                close();
            }
        });
    });
})();

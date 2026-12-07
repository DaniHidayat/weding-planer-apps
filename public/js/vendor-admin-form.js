(() => {
    const fieldValue = (form, key) => {
        const controls = Array.from(form.querySelectorAll(`[name="attributes[${key}]"], [name="attributes[${key}][]"]`));
        if (controls.some((control) => control.type === 'checkbox')) {
            return controls.find((control) => control.type === 'checkbox')?.checked ?? false;
        }

        const multiple = controls.find((control) => control instanceof HTMLSelectElement && control.multiple);
        if (multiple) {
            return Array.from(multiple.selectedOptions, (option) => option.value);
        }

        return controls.find((control) => control.type !== 'hidden')?.value ?? '';
    };

    const syncForm = (form) => {
        const selectedCategory = form.querySelector('[data-vendor-category-select]')?.value ?? '';
        form.querySelectorAll('[data-vendor-category-fields]').forEach((fieldset) => {
            const categoryIsSelected = fieldset.dataset.categoryId === selectedCategory;
            fieldset.hidden = !categoryIsSelected;
            fieldset.querySelectorAll('input, select, textarea').forEach((control) => {
                control.disabled = !categoryIsSelected;
            });

            if (!categoryIsSelected) {
                return;
            }

            fieldset.querySelectorAll('[data-vendor-field]').forEach((field) => {
                const condition = field.dataset.vendorVisibleIf;
                let isVisible = true;

                if (condition) {
                    const rule = JSON.parse(condition);
                    const value = fieldValue(form, rule.key);
                    if (Object.prototype.hasOwnProperty.call(rule, 'equals')) {
                        isVisible = String(value) === String(rule.equals);
                    } else if (Object.prototype.hasOwnProperty.call(rule, 'contains')) {
                        isVisible = Array.isArray(value) && value.includes(rule.contains);
                    }
                }

                field.hidden = !isVisible;
                field.querySelectorAll('input, select, textarea').forEach((control) => {
                    if (condition) {
                        control.disabled = !isVisible;
                        control.required = isVisible && field.dataset.vendorRequired === 'true';
                    }
                });
            });
        });
    };

    document.querySelectorAll('[data-vendor-form]').forEach(syncForm);
    document.addEventListener('change', (event) => {
        const form = event.target.closest('[data-vendor-form]');
        if (form) {
            syncForm(form);
        }
    });
})();

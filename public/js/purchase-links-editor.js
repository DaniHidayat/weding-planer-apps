(() => {
    const updateAddButton = (editor) => {
        const addButton = editor.querySelector('[data-add-purchase-link]');
        const rows = editor.querySelectorAll('[data-purchase-link-row]');
        const maxLinks = Number(editor.dataset.maxLinks || 10);
        addButton.disabled = rows.length >= maxLinks;
        addButton.setAttribute('aria-disabled', String(addButton.disabled));
    };

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const addButton = target.closest('[data-add-purchase-link]');
        if (addButton) {
            const editor = addButton.closest('[data-purchase-link-editor]');
            const maxLinks = Number(editor.dataset.maxLinks || 10);
            if (editor.querySelectorAll('[data-purchase-link-row]').length >= maxLinks) {
                return;
            }
            const template = editor.querySelector('[data-purchase-link-template]');
            const row = template.content.firstElementChild.cloneNode(true);
            editor.querySelector('[data-purchase-link-rows]').append(row);
            updateAddButton(editor);
            row.querySelector('input').focus();

            return;
        }

        const removeButton = target.closest('[data-remove-purchase-link]');
        if (!removeButton) {
            return;
        }

        const row = removeButton.closest('[data-purchase-link-row]');
        const editor = removeButton.closest('[data-purchase-link-editor]');
        const rows = editor.querySelectorAll('[data-purchase-link-row]');
        if (rows.length === 1) {
            row.querySelector('input').value = '';
        } else {
            row.remove();
        }
        updateAddButton(editor);
    });

    document.querySelectorAll('[data-purchase-link-editor]').forEach(updateAddButton);
})();

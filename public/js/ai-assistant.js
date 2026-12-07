(function () {
    const dialog = document.getElementById('ai-assistant-dialog');
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const openButton = document.querySelector('[data-open-ai-assistant]');
    const closeButton = document.querySelector('[data-close-ai-assistant]');
    const form = dialog.querySelector('[data-ai-assistant-form]');
    const messages = dialog.querySelector('[data-ai-assistant-messages]');
    const preview = dialog.querySelector('[data-ai-assistant-preview]');
    const executeForm = dialog.querySelector('[data-ai-assistant-execute]');
    const submitButton = dialog.querySelector('[data-ai-assistant-submit]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    openButton?.addEventListener('click', () => dialog.showModal());
    closeButton?.addEventListener('click', () => dialog.close());

    const addMessage = (text, type) => {
        const message = document.createElement('div');
        message.className = 'ai-assistant-message' + (type ? ' is-' + type : '');
        message.textContent = text;
        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    };

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const textarea = form.elements.message;
        const message = textarea.value.trim();
        if (message.length < 3) {
            return;
        }

        addMessage(message, 'user');
        textarea.value = '';
        submitButton.disabled = true;
        submitButton.textContent = 'Memproses...';
        preview.hidden = true;
        executeForm.hidden = true;

        try {
            const response = await fetch(dialog.dataset.aiAssistantPreviewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message }),
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Perintah tidak dapat diproses.');
            }

            const data = payload.data;
            addMessage(data.message, data.requires_confirmation ? null : 'error');

            if (!data.requires_confirmation) {
                if (data.ambiguous) {
                    const candidates = [
                        ...data.timeline_candidates,
                        ...data.budget_candidates,
                    ].filter((candidate, index, list) => list.findIndex((item) => item.id === candidate.id) === index);
                    if (candidates.length) {
                        addMessage('Candidate terdekat: ' + candidates.slice(0, 4).map((item) => item.label).join(', '), 'error');
                    }
                }
                return;
            }

            preview.replaceChildren();
            const heading = document.createElement('strong');
            heading.textContent = 'Perubahan yang akan diterapkan';
            preview.appendChild(heading);
            const list = document.createElement('ul');
            data.actions.forEach((action) => {
                const item = document.createElement('li');
                item.textContent = action;
                list.appendChild(item);
            });
            preview.appendChild(list);
            preview.hidden = false;

            executeForm.elements.message.value = message;
            executeForm.elements.idempotency_key.value = payload.idempotency_key;
            executeForm.elements.timeline_task_id.value = data.timeline?.timeline_task_id || '';
            executeForm.elements.timeline_status.value = data.timeline?.status || '';
            executeForm.elements.budget_item_id.value = data.payment?.budget_item_id || '';
            executeForm.elements.payment_amount.value = data.payment?.amount || '';
            executeForm.elements.payment_type.value = data.payment?.type || '';
            executeForm.elements.paid_at.value = data.payment?.paid_at || '';
            executeForm.hidden = false;
        } catch (error) {
            addMessage(error.message, 'error');
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Pratinjau';
        }
    });

    executeForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const confirmButton = executeForm.querySelector('button');
        confirmButton.disabled = true;
        confirmButton.textContent = 'Menerapkan...';

        try {
            const response = await fetch(executeForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify(Object.fromEntries(new FormData(executeForm).entries())),
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'Perubahan gagal diterapkan.');
            }
            addMessage(payload.message, null);
            executeForm.hidden = true;
            preview.hidden = true;
            window.setTimeout(() => window.location.reload(), 500);
        } catch (error) {
            addMessage(error.message, 'error');
        } finally {
            confirmButton.disabled = false;
            confirmButton.textContent = 'Konfirmasi & terapkan';
        }
    });
})();

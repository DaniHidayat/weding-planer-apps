(function () {
    const form = document.querySelector('[data-onboarding-wizard]');
    if (!form) {
        return;
    }

    const steps = [...form.querySelectorAll('[data-onboarding-step]')];
    const progress = [...document.querySelectorAll('[data-onboarding-progress]')];
    const modeInputs = [...form.querySelectorAll('[data-onboarding-budget-mode]')];
    const scenarioId = form.querySelector('[data-onboarding-scenario-id]');
    const preview = form.querySelector('[data-onboarding-scenario-preview]');
    const previewHeading = form.querySelector('[data-onboarding-scenario-heading]');
    const previewItems = form.querySelector('[data-onboarding-scenario-items]');
    const customBudget = form.querySelector('[data-onboarding-custom-budget]');
    const totalBudget = form.querySelector('[name="total_budget"]');
    const submitButton = form.querySelector('[data-onboarding-submit]');
    const submitLabel = form.querySelector('[data-onboarding-submit-label]');
    const submitSpinner = form.querySelector('.onboarding-spinner');
    let activeStep = 1;

    const showStep = (step) => {
        activeStep = step;
        steps.forEach((section) => {
            section.hidden = Number(section.dataset.onboardingStep) !== step;
        });
        progress.forEach((bar, index) => {
            bar.classList.toggle('is-active', index < step);
        });
        const eyebrow = document.querySelector('main .eyebrow');
        if (eyebrow) {
            eyebrow.textContent = 'LANGKAH ' + step + ' DARI 2';
        }
        document.querySelector('main')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const renderBudgetChoice = () => {
        const selected = modeInputs.find((input) => input.checked);
        const isCustom = selected?.value === 'custom';
        customBudget.hidden = !isCustom;
        totalBudget.disabled = !isCustom;
        totalBudget.required = isCustom;
        scenarioId.value = selected?.value === 'scenario' ? selected.dataset.scenarioId : '';
        preview.hidden = selected?.value !== 'scenario';

        if (!selected || isCustom) {
            return;
        }

        previewHeading.textContent = selected.dataset.scenarioName + ' · Rp' + Number(selected.dataset.scenarioAmount).toLocaleString('id-ID');
        previewItems.replaceChildren();
        JSON.parse(selected.dataset.scenarioItems).forEach((scenarioItem) => {
            const row = document.createElement('li');
            const label = document.createElement('span');
            const amount = document.createElement('strong');
            label.textContent = scenarioItem.label;
            amount.textContent = 'Rp' + Number(scenarioItem.amount).toLocaleString('id-ID');
            row.append(label, amount);
            previewItems.appendChild(row);
        });
    };

    form.querySelector('[data-onboarding-next]')?.addEventListener('click', () => {
        const cityInput = form.querySelector('[data-city-combobox-input]');
        const cityValue = form.querySelector('[data-city-combobox-value]');
        if (!cityValue.value) {
            cityInput.setCustomValidity('Pilih kota dari hasil pencarian.');
            cityInput.reportValidity();
            return;
        }
        cityInput.setCustomValidity('');
        const firstStep = steps[0];
        const requiredFields = [...firstStep.querySelectorAll('input[required]')];
        const invalidField = requiredFields.find((field) => !field.checkValidity());
        if (invalidField) {
            invalidField.reportValidity();
            invalidField.focus();
            return;
        }
        showStep(2);
    });

    form.querySelector('[data-onboarding-back]')?.addEventListener('click', () => showStep(1));
    modeInputs.forEach((input) => input.addEventListener('change', renderBudgetChoice));
    form.addEventListener('submit', (event) => {
        renderBudgetChoice();
        if (activeStep !== 2) {
            event.preventDefault();
            showStep(1);
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitLabel.textContent = 'Menyimpan rencana...';
        submitSpinner.hidden = false;
    });

    const previousScenario = scenarioId.value;
    if (previousScenario) {
        const previousChoice = modeInputs.find((input) => input.dataset.scenarioId === previousScenario);
        if (previousChoice) {
            previousChoice.checked = true;
        }
    }
    const previousMode = modeInputs.find((input) => input.value === 'custom' && input.checked);
    if (previousMode) {
        previousMode.checked = true;
    }
    renderBudgetChoice();

    if (form.querySelector('[data-onboarding-step="1"] .error')) {
        showStep(1);
    } else if (form.querySelector('[data-onboarding-step="2"] .error')) {
        showStep(2);
    }
})();

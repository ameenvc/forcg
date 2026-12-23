(() => {
    'use strict';

    const sample = document.querySelector('[data-context-form-example]');
    const button = document.querySelector('[data-context-use-example]');
    if (!sample || !button) return;

    const form = sample.closest('form');
    const values = JSON.parse(sample.textContent);
    const status = form.querySelector('[data-context-example-status]');
    const requirements = form.querySelector('[data-context-rows]');
    const fieldSelector = '[data-context-example-key]';
    const controls = field => Array.from(field.querySelectorAll('input, textarea, select'))
        .filter(input => !input.disabled && !input.readOnly);
    const hasValue = input => input.type === 'radio' ? input.checked : Boolean(input.value.trim());
    const normalize = value => String(value).trim().toLowerCase();

    function matchingOption(select, value) {
        return Array.from(select.options).find(option => {
            return option.value && !option.disabled
                && [option.value, option.textContent].some(label => normalize(label) === normalize(value));
        });
    }

    function applyField(field, value) {
        const inputs = controls(field);
        const input = inputs[0];
        if (!input) return null;

        if (input.type === 'radio') {
            const choice = inputs.find(option => normalize(option.value) === normalize(value));
            if (!choice) return null;
            choice.checked = true;
            return choice;
        }

        if (input.tagName === 'SELECT') {
            const option = matchingOption(input, value);
            if (!option) return null;
            if (input.multiple) {
                Array.from(input.options).forEach(candidate => { candidate.selected = candidate === option; });
            } else {
                input.value = option.value;
            }
        } else {
            input.value = value;
        }

        return input;
    }

    button.addEventListener('click', () => {
        const formFields = Array.from(form.querySelectorAll(fieldSelector))
            .filter(field => !requirements || !requirements.contains(field));
        const existingExample = requirements?.querySelector('[data-context-example-row]');
        const fieldsToReplace = existingExample ? formFields.concat(Array.from(existingExample.querySelectorAll(fieldSelector))) : formFields;
        if (fieldsToReplace.some(field => controls(field).some(hasValue))
            && !window.confirm('Replace the example fields in this draft?')) {
            return;
        }

        if (requirements) {
            let row = existingExample || Array.from(requirements.children).find(candidate =>
                !Array.from(candidate.querySelectorAll(fieldSelector)).some(field => controls(field).some(hasValue))
            );
            if (!row) {
                // The existing Add requirement control assigns the row index and initializes selects.
                const lastRow = requirements.lastElementChild;
                form.querySelector('[data-context-add-row]')?.click();
                if (requirements.lastElementChild !== lastRow) row = requirements.lastElementChild;
            }
            if (!row) {
                status.textContent = 'Make room for another requirement before applying the example.';
                status.hidden = false;
                return;
            }
            row.setAttribute('data-context-example-row', '');
            formFields.push(...row.querySelectorAll(fieldSelector));
        }

        const unmatched = [];
        const applied = [];
        formFields.forEach(field => {
            const input = applyField(field, values[field.dataset.contextExampleKey]);
            if (input) {
                input.dispatchEvent(new Event('input', {bubbles: true}));
                input.dispatchEvent(new Event('change', {bubbles: true}));
                applied.push(input);
            } else {
                unmatched.push(field.dataset.contextExampleLabel);
            }
        });

        status.textContent = unmatched.length
            ? 'Example applied. Choose a configured value for ' + Array.from(new Set(unmatched)).join(', ') + ' and review before saving.'
            : 'Example applied. Review the details before saving.';
        status.hidden = false;
        applied[0]?.focus();
    });
})();

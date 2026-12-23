(() => {
    'use strict';
    function start() {
        const standards = document.querySelector('#generation-standards');
        const template = document.querySelector('#template');
        if (standards && template) {
            const boxes = Array.from(standards.querySelectorAll('input[name="standards[]"]'));
            const feedback = standards.querySelector('[data-standard-selection-feedback]');
            function validateSelection() {
                const selected = boxes.filter(box => box.checked);
                let error = !selected.length ? 'Choose at least one subscribed standard.' : '';
                if (template.value === 'quality-manual' && (selected.length !== 1 || selected[0]?.dataset.standardCode !== 'ISO 9001')) error = 'For a Quality Manual, choose ISO 9001 only.';
                if (template.value === 'ims-manual' && selected.length < 2) error = 'For an IMS Manual, choose at least two standards.';
                if (boxes[0]) boxes[0].setCustomValidity(error);
                if (feedback) feedback.textContent = error || selected.length + (selected.length === 1 ? ' standard selected.' : ' standards selected.');
            }
            boxes.forEach(box => box.addEventListener('change', validateSelection));
            template.addEventListener('change', validateSelection);
            validateSelection();
        }
        document.querySelectorAll('[data-profile-help]').forEach(helper => {
            const field = document.getElementById(helper.dataset.profileTarget);
            if (!field) return;
            field.setAttribute('aria-describedby', field.id + '-help');
            const insert = helper.querySelector('[data-profile-insert]');
            const choices = Array.from(helper.querySelectorAll('[data-profile-option]'));
            const feedback = helper.querySelector('[data-profile-feedback]');
            function append(values) {
                const original = field.value;
                const fresh = values.filter(value => !original.toLocaleLowerCase().includes(value.toLocaleLowerCase()));
                if (!fresh.length) { feedback.textContent = 'These examples are already in your text.'; return; }
                const next = (original ? original + '\n' : '') + fresh.join('\n');
                if (field.maxLength > 0 && next.length > field.maxLength) {
                    feedback.textContent = 'There is not enough space. Shorten the text before adding more examples.';
                    return;
                }
                field.value = next;
                field.dispatchEvent(new Event('input', {bubbles: true}));
                field.dispatchEvent(new Event('change', {bubbles: true}));
                feedback.textContent = 'Examples added. Tailor them to your organization before saving.';
                field.focus();
            }
            choices.forEach(choice => choice.addEventListener('change', () => {
                insert.disabled = !choices.some(item => item.checked);
            }));
            insert.addEventListener('click', () => append(choices.filter(item => item.checked).map(item => item.value)));
            const sample = helper.querySelector('[data-profile-sample]');
            const addSample = helper.querySelector('[data-profile-add-sample]');
            if (sample && addSample) {
                sample.addEventListener('change', () => { addSample.disabled = !sample.value; });
                addSample.addEventListener('click', () => { if (sample.value) append([sample.value]); });
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

(function () {
    'use strict';

    function start() {
        document.querySelectorAll('[data-inline-validation]').forEach(form => {
            const summary = form.querySelector('[data-validation-summary]');
            if (!summary) return;

            form.querySelectorAll('[data-show-when]').forEach(section => {
                const trigger = form.elements.namedItem(section.dataset.showWhen);
                if (!trigger) return;
                function update() {
                    const active = trigger.value === '1';
                    section.hidden = !active;
                    section.querySelectorAll('input, select, textarea').forEach(field => { field.disabled = !active; });
                }
                trigger.addEventListener('change', update);
                update();
            });

            function reset() {
                summary.hidden = true;
                summary.querySelector('ul').replaceChildren();
                form.querySelectorAll('[data-inline-error]').forEach(error => error.remove());
                form.querySelectorAll('[data-validation-invalid]').forEach(field => {
                    field.removeAttribute('aria-invalid');
                    field.removeAttribute('data-validation-invalid');
                    const descriptions = (field.getAttribute('aria-describedby') || '').split(' ').filter(id => id && id !== field.id + '-error');
                    if (descriptions.length) field.setAttribute('aria-describedby', descriptions.join(' '));
                    else field.removeAttribute('aria-describedby');
                });
            }

            function focus(field) {
                field.dispatchEvent(new Event('record-intake-reveal', {bubbles: true}));
                const selection = field.nextElementSibling?.querySelector('.select2-selection');
                const choice = field.closest('.form-group')?.querySelector('[role="radiogroup"] button:not(:disabled)');
                (selection || choice || field).focus();
            }

            form.addEventListener('submit', event => {
                reset();
                const invalid = [];
                Array.from(form.elements).forEach(field => {
                    if (field.disabled || field.type === 'hidden' || !field.id) return;
                    const condition = field.dataset.requiredWhen;
                    if (condition) {
                        const trigger = form.elements.namedItem(condition);
                        if (trigger?.value !== '1') return;
                    }
                    const visible = field.getClientRects().length || field.nextElementSibling?.getClientRects().length;
                    const missing = (condition || field.hasAttribute('data-required-choice'))
                        && (!field.value || (field.type === 'select-one' && field.value === '0'));
                    if (!missing && (!visible || field.validity?.valid !== false)) return;
                    invalid.push(field);
                    const label = Array.from(field.labels || []).map(node => node.textContent.trim()).join(' ').replace(/\*$/, '').trim();
                    const text = missing || field.validity?.valueMissing ? 'Complete ' + (label || field.name) + '.' : field.validationMessage;
                    const error = document.createElement('div');
                    error.className = 'invalid-feedback d-block';
                    error.dataset.inlineError = 'true';
                    error.id = field.id + '-error';
                    error.textContent = text;
                    const container = field.closest('.form-group') || field.parentNode;
                    container.append(error);
                    field.setAttribute('aria-invalid', 'true');
                    field.setAttribute('data-validation-invalid', 'true');
                    field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
                    const li = document.createElement('li');
                    const link = document.createElement('a');
                    link.href = '#' + field.id;
                    link.textContent = text;
                    link.addEventListener('click', e => { e.preventDefault(); focus(field); });
                    li.append(link);
                    summary.querySelector('ul').append(li);
                });
                if (invalid.length) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    summary.hidden = false;
                    focus(invalid[0]);
                }
            }, true);
        });

        document.querySelectorAll('[data-attachment-list]').forEach(input => {
            const list = document.getElementById(input.dataset.attachmentList);
            if (!list) return;
            input.addEventListener('change', () => {
                list.textContent = Array.from(input.files, file => file.name).join(', ');
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

(() => {
    'use strict';

    function initialize(picker, field) {
        const search = picker.querySelector('[data-illustration-search]');
        const select = picker.querySelector('[data-illustration-select]');
        const preview = picker.querySelector('[data-illustration-preview]');
        const image = preview.querySelector('span');
        const caption = preview.querySelector('figcaption');

        function render() {
            const selected = select.selectedOptions[0];
            preview.hidden = !selected?.dataset.image;
            image.className = selected?.dataset.image
                ? 'assessment-hazard-art assessment-hazard-art-' + selected.dataset.image
                : 'assessment-hazard-art';
            caption.textContent = selected?.dataset.image ? selected.textContent : '';
            if (picker.classList.contains('assessment-illustration-library-preview')) picker.hidden = preview.hidden;
        }

        search.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase();
            Array.from(select.options).forEach(option => {
                option.hidden = Boolean(option.value) && !option.selected && !option.textContent.toLocaleLowerCase().includes(query);
            });
        });

        select.addEventListener('change', () => {
            if (field && !field.value.trim() && select.value) {
                field.value = select.selectedOptions[0].textContent;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
            render();
        });
        const suggest = picker.querySelector('[data-illustration-suggest]');
        if (suggest && field) {
            const result = picker.querySelector('[data-illustration-suggestions]');
            suggest.addEventListener('click', async () => {
                const topic = field.value.trim();
                if (topic.length < 3 || topic.length > 1000) {
                    result.textContent = 'Enter a description between 3 and 1,000 characters.';
                    return;
                }
                suggest.disabled = true;
                result.textContent = 'Looking for matching examples…';
                try {
                    const response = await fetch(suggest.dataset.illustrationSuggest, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': field.form.elements.namedItem('_token').value,
                        },
                        body: JSON.stringify({ module: suggest.dataset.module, topic }),
                    });
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    const matches = Array.from(select.options).filter(option => data.codes.includes(option.value));
                    result.replaceChildren();
                    if (field.value.trim() !== topic) {
                        result.textContent = 'The description changed. Ask for a new suggestion.';
                        return;
                    }
                    if (!matches.length) result.textContent = 'No close match found.';
                    matches.forEach(option => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'btn btn-sm btn-outline-primary m-1';
                        button.textContent = 'Use ' + option.textContent;
                        button.addEventListener('click', () => {
                            select.value = option.value;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            result.replaceChildren();
                        });
                        result.append(button);
                    });
                } catch (error) {
                    result.textContent = 'Suggestions are unavailable. You can still choose from the library.';
                } finally {
                    suggest.disabled = false;
                }
            });
        }
        render();
    }

    document.querySelectorAll('[data-illustration-picker]').forEach(picker => initialize(picker));
    const template = document.querySelector('template[data-standard-assessment-picker]');
    const table = document.getElementById('dynamicTable');
    if (!template || !table) return;

    function populate() {
        const suffix = '[' + template.dataset.standardAssessmentPicker + ']';
        table.querySelectorAll('[name$="' + suffix + '"]').forEach(field => {
            if (field.dataset.standardAssessmentPicker) return;
            field.dataset.standardAssessmentPicker = 'true';
            const picker = template.content.firstElementChild.cloneNode(true);
            picker.querySelector('select').name = field.name.slice(0, -suffix.length) + '[standard_visual]';
            if (table.closest('form')?.querySelector('[data-assessment-drafting]')) {
                picker.classList.add('assessment-illustration-library-preview');
                const clear = document.createElement('button');
                clear.type = 'button';
                clear.className = 'btn btn-sm btn-link assessment-illustration-clear';
                clear.textContent = 'Remove illustration';
                clear.addEventListener('click', () => {
                    const select = picker.querySelector('[data-illustration-select]');
                    select.value = '';
                    select.dispatchEvent(new Event('change', {bubbles: true}));
                    field.focus();
                });
                picker.append(clear);
            }
            field.after(picker);
            initialize(picker, field);
        });
    }

    populate();
    new MutationObserver(populate).observe(table, { childList: true, subtree: true });
})();

(() => {
    'use strict';
    document.querySelectorAll('[data-assessment-drafting]').forEach(workspace => {
        const form = workspace.closest('form');
        const dialog = workspace.querySelector('dialog');
        const status = dialog.querySelector('[data-draft-status]');
        const fields = dialog.querySelector('[data-draft-fields]');
        const subject = dialog.querySelector('[data-draft-value="subject"]');
        const impact = dialog.querySelector('[data-draft-value="impact"]');
        const details = dialog.querySelector('[data-draft-value="details"]');
        const detailsField = dialog.querySelector('[data-draft-details-field]');
        const environmental = workspace.dataset.draftModuleKind === 'enviaspects';
        const search = dialog.querySelector('[data-draft-example-search]');
        const examples = Array.from(dialog.querySelectorAll('[data-draft-subject]'));
        const count = dialog.querySelector('[data-draft-example-count]');
        const illustration = dialog.querySelector('[data-draft-illustration]');
        let visual = '';
        let opener;

        function filterExamples() {
            const term = search.value.trim().toLocaleLowerCase();
            let matches = 0;
            for (const example of examples) {
                const content = [example.textContent, example.dataset.draftSubject, example.dataset.draftImpact].join(' ').toLocaleLowerCase();
                example.hidden = !content.includes(term);
                if (!example.hidden) matches += 1;
            }
            count.textContent = matches ? matches + (matches === 1 ? ' example' : ' examples') : 'No examples match this search.';
        }

        search.addEventListener('input', filterExamples);

        // Keep native modal layout independent of the assessment table's scrolling container.
        document.body.append(dialog);

        function showDraft(values) {
            visual = values.visual || '';
            illustration.hidden = !values.image;
            illustration.querySelector('span').className = 'assessment-hazard-art' + (values.image ? ' assessment-hazard-art-' + values.image : '');
            illustration.querySelector('figcaption').textContent = values.image ? values.subject : '';
            subject.value = values.subject;
            impact.value = values.impact;
            if (details) {
                details.value = (values.details || '').replace(/[^\S\r\n]{3,}/g, '\n');
                detailsField.hidden = !details.value.trim();
            }
            fields.hidden = false;
            status.textContent = 'Review and adapt the wording before applying it. Drafts fill empty fields only.';
        }

        workspace.querySelectorAll('[data-draft-open]').forEach(button => {
            button.addEventListener('click', () => {
                opener = button;
                fields.hidden = true;
                status.textContent = '';
                dialog.querySelector('[data-draft-examples]').hidden = button.dataset.draftOpen === 'ai';
                const ai = dialog.querySelector('[data-draft-ai]');
                if (ai) ai.hidden = button.dataset.draftOpen !== 'ai';
                if (button.dataset.draftOpen === 'examples') {
                    search.value = '';
                    filterExamples();
                }
                dialog.showModal();
                if (button.dataset.draftOpen === 'examples') search.focus();
            });
        });
        dialog.querySelector('[data-draft-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => opener?.focus());
        dialog.querySelectorAll('[data-draft-subject]').forEach(button => {
            button.addEventListener('click', () => showDraft({
                subject: button.dataset.draftSubject,
                impact: button.dataset.draftImpact,
                details: button.dataset.draftDetails,
                visual: button.dataset.draftVisual,
                image: button.dataset.draftImage
            }));
        });
        dialog.querySelector('[data-draft-generate]')?.addEventListener('click', async event => {
            const button = event.currentTarget;
            const topic = dialog.querySelector('[data-draft-topic]').value.trim();
            if (topic.length < 3) {
                status.textContent = 'Describe the activity or situation first.';
                return;
            }
            button.disabled = true;
            fields.hidden = true;
            status.textContent = 'Generating draft…';
            try {
                const response = await fetch(workspace.dataset.draftUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                    },
                    body: JSON.stringify({module: workspace.dataset.draftModuleKind, topic})
                });
                if (!response.ok) throw new Error();
                showDraft(await response.json());
            } catch (error) {
                status.textContent = 'Drafting is unavailable. Try again or use an example.';
            } finally {
                button.disabled = false;
            }
        });
        dialog.querySelector('[data-draft-apply]').addEventListener('click', () => {
            const values = environmental
                ? [['enviaspects', subject.value], ['potential', impact.value], ['details', details?.value || '']]
                : [['hazards', subject.value], ['affect', impact.value]];
            const active = form.querySelector('#dynamicTable')?.dataset.activeAssessmentItem || '0';
            let changed = false;
            values.forEach(([key, value]) => {
                const target = form.elements.namedItem('doc[' + active + '][' + key + ']');
                if (!target || target.value.trim() || target.readOnly || target.disabled || !value.trim()) return;
                target.value = value.trim();
                target.dispatchEvent(new Event('input', {bubbles: true}));
                target.dispatchEvent(new Event('change', {bubbles: true}));
                changed = true;
            });
            const visualField = form.elements.namedItem('doc[' + active + '][standard_visual]');
            if (visual && visualField && Array.from(visualField.options).some(option => option.value === visual)) {
                visualField.value = visual;
                visualField.dispatchEvent(new Event('change', {bubbles: true}));
                changed = true;
            }
            if (changed) dialog.close();
            else status.textContent = 'The item already contains text, or there is no draft to apply.';
        });
    });
})();

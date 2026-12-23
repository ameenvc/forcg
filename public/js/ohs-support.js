(() => {
    'use strict';
    document.querySelectorAll('[data-ohs-support]').forEach(panel => {
        const form = panel.closest('form');
        const result = panel.querySelector('[data-ohs-result]');
        const suggestions = panel.querySelector('[data-ohs-suggestions]');
        const output = panel.querySelector('[data-ohs-output]');
        const candidates = panel.querySelector('[data-ohs-candidates]');
        const photo = panel.querySelector('[data-ohs-photo-input]');
        const first = field => form?.elements.namedItem('doc[0][' + field + ']');
        const buttons = Array.from(panel.querySelectorAll('button'));
        let draft;
        let comparisonTimer;
        let busy = false;

        function showDraft(data) {
            draft = data;
            output.replaceChildren();
            if (!data.subject && !data.impact) {
                result.textContent = 'No visible hazard draft could be produced. Check the scene in person.';
                return;
            }
            result.textContent = 'Review this draft against site conditions before use. The assistant does not set ratings.';
            const text = document.createElement('p');
            text.textContent = [data.subject, data.impact].filter(Boolean).join(' · ');
            output.append(text);
            for (const [label, items] of [['Job steps', data.steps], ['Controls in hierarchy order', data.controls]]) {
                if (!items?.length) continue;
                const title = document.createElement('strong');
                title.textContent = label;
                const list = document.createElement('ol');
                for (const item of items) {
                    const line = document.createElement('li');
                    line.textContent = item;
                    list.append(line);
                }
                output.append(title, list);
            }
            suggestions.hidden = false;
        }

        async function check(mode, file) {
            if (busy) return;
            draft = null;
            if (suggestions) suggestions.hidden = true;
            candidates.hidden = true;
            const department = panel.dataset.department || form?.elements.namedItem('department')?.value;
            const topic = mode === 'compare' ? first('hazards')?.value.trim() : form?.elements.namedItem('activity')?.value.trim();
            if (['compare', 'trend'].includes(mode) && !/^\d+$/.test(department || '')) {
                result.textContent = 'Choose a department first.';
                return;
            }
            if (['compare', 'task'].includes(mode) && (!topic || topic.length < 3)) {
                result.textContent = mode === 'compare' ? 'Describe the first hazard before comparing its rating.' : 'Enter the task in the Activity field first.';
                return;
            }
            const request = new FormData();
            request.set('mode', mode);
            if (topic && mode !== 'trend') request.set('topic', topic);
            if (/^\d+$/.test(department || '')) request.set('department', department);
            if (mode === 'compare') {
                request.set('severity', first('OrS').value);
                request.set('likelihood', first('OrL').value);
            }
            if (mode === 'trend') {
                for (const [field, name] of [['division', 'division_select'], ['area', 'area_select']]) {
                    const value = panel.dataset[field] || form?.elements.namedItem(name)?.value;
                    if (Number(value) > 0) request.set(field, value);
                }
            }
            if (file) request.set('photo', file);
            busy = true;
            buttons.forEach(button => { button.disabled = true; });
            result.textContent = 'Checking…';
            try {
                const response = await fetch(panel.dataset.url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {Accept: 'application/json', 'X-CSRF-TOKEN': panel.dataset.csrf},
                    body: request
                });
                if (response.status === 403) {
                    result.textContent = 'Your account does not have access to this check.';
                    return;
                }
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (mode === 'compare') {
                    result.textContent = data.sample < 3
                        ? 'Fewer than three similar reviewed hazards were found in this department. ' + (data.warning || '')
                        : 'Compared with ' + data.sample + ' reviewed hazards. Median severity ' + data.severity
                            + ', median likelihood ' + data.likelihood + '. ' + (data.warning || 'Neither value is below the median by a full point.');
                } else if (mode === 'trend') {
                    const counts = Object.entries(data.counts).map(([label, value]) => label + ': ' + value.recent + ' vs ' + value.previous).join(' · ');
                    result.textContent = data.scope + '. Last 30 days vs previous 30 days. ' + counts + '. ' + (data.rising
                        ? 'Reporting increased. Assessments with no review in the last 30 days: ' + data.review_candidates + '.'
                        : 'No source met the reporting increase threshold.');
                    candidates.replaceChildren();
                    for (const candidate of data.candidates || []) {
                        const item = document.createElement('li');
                        const link = document.createElement('a');
                        link.href = candidate.url;
                        link.textContent = candidate.activity;
                        item.append(link, candidate.last_review ? ' · Last reviewed ' + candidate.last_review : ' · No review recorded');
                        candidates.append(item);
                    }
                    candidates.hidden = candidates.children.length === 0;
                } else {
                    showDraft(data);
                }
            } catch (error) {
                result.textContent = 'The check could not be completed. For photos, use a JPEG, PNG or WebP up to 5 MB.';
            } finally {
                busy = false;
                buttons.forEach(button => { button.disabled = false; });
            }
        }

        form?.addEventListener('change', event => {
            if (!['doc[0][OrS]', 'doc[0][OrL]'].includes(event.target.name) || draft) return;
            clearTimeout(comparisonTimer);
            comparisonTimer = setTimeout(() => check('compare'), 700);
        });
        if (panel.hasAttribute('data-trend-only')) check('trend');

        panel.querySelectorAll('[data-ohs-mode]').forEach(button => {
            button.addEventListener('click', () => check(button.dataset.ohsMode));
        });
        panel.querySelector('[data-ohs-photo]')?.addEventListener('click', () => photo.click());
        photo?.addEventListener('change', () => {
            const image = photo.files[0];
            if (image) check('photo', image);
            photo.value = '';
        });
        panel.querySelector('[data-ohs-use]')?.addEventListener('click', () => {
            if (!draft) return;
            let applied = false;
            for (const [field, value] of [['hazards', draft.subject], ['affect', draft.impact]]) {
                const input = first(field);
                if (input && !input.value.trim() && value) {
                    input.value = value;
                    input.dispatchEvent(new Event('input', {bubbles: true}));
                    applied = true;
                }
            }
            result.textContent = applied ? 'Draft applied to empty fields in the first row.' : 'The first row already contains text.';
        });
    });
})();

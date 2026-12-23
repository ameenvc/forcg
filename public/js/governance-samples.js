(() => {
    'use strict';
    function start() {
        const cards = Array.from(document.querySelectorAll('[data-sample-card]'));
        const search = document.querySelector('#sample-search');
        const category = document.querySelector('#sample-category');
        function filter() {
            let count = 0;
            cards.forEach(card => { card.hidden = !(card.dataset.sampleSearch || card.textContent).toLowerCase().includes(search.value.toLowerCase().trim()) || !!category.value && card.dataset.sampleCategory !== category.value; if (!card.hidden) count++; });
            document.querySelector('[data-sample-count]').textContent = count + ' of ' + cards.length + ' samples';
            document.querySelector('[data-sample-empty]').hidden = count !== 0;
        }
        if (search && category) { search.addEventListener('input', filter); category.addEventListener('change', filter); filter(); }
        document.querySelectorAll('[data-sample-trash]').forEach(form => form.addEventListener('submit', event => { if (!confirm('Move this sample copy to Trash? Its edits will be retained and can be restored.')) event.preventDefault(); }));
        const panel = document.querySelector('[data-procedure-ai]');
        if (!panel) return;
        const requestForm = panel.querySelector('[data-ai-request]');
        const proposal = panel.querySelector('[data-ai-proposal]');
        const status = panel.querySelector('[data-ai-status]');
        const sections = panel.querySelector('[data-ai-sections]');
        requestForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (requestForm.dataset.busy || !requestForm.reportValidity()) return;
            requestForm.dataset.busy = 'true';
            const button = requestForm.querySelector('[type=submit]');
            button.disabled = true; button.textContent = 'Preparing draft…';
            status.hidden = false; status.textContent = 'Preparing a proposal. No document is being saved.';
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 60000);
            try {
                const response = await fetch(panel.dataset.suggestUrl, {method: 'POST', signal: controller.signal, credentials: 'same-origin', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''}, body: JSON.stringify(Object.fromEntries(new FormData(requestForm)))});
                const data = await response.json();
                if (!response.ok) throw Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'The draft could not be prepared.');
                if (!data.draft || typeof data.draft.title !== 'string' || !Array.isArray(data.draft.sections) || !data.draft.sections.every(section => typeof section.title === 'string' && typeof section.text === 'string')) throw Error('The proposal was incomplete. Please try again.');
                proposal.querySelector('[name=title]').value = data.draft.title;
                proposal.querySelector('[name=department]').value = requestForm.querySelector('[name=department]').value;
                proposal.querySelector('[name=mode]').value = data.mode;
                sections.replaceChildren();
                data.draft.sections.forEach((section, index) => {
                    const item = document.createElement('section'); item.className = 'sample-ai-section';
                    const label = document.createElement('label'); label.htmlFor = 'ai-section-title-' + index; label.textContent = 'Section ' + (index + 1);
                    const title = document.createElement('input'); title.className = 'form-control'; title.id = label.htmlFor; title.name = 'sections[' + index + '][title]'; title.value = section.title; title.maxLength = 255; title.required = true;
                    const textLabel = document.createElement('label'); textLabel.htmlFor = 'ai-section-text-' + index; textLabel.textContent = 'Procedure content';
                    const text = document.createElement('textarea'); text.className = 'form-control'; text.id = textLabel.htmlFor; text.name = 'sections[' + index + '][text]'; text.value = section.text; text.maxLength = 12000; text.required = true; text.rows = 7;
                    item.append(label, title, textLabel, text); sections.append(item);
                });
                proposal.hidden = false; status.textContent = data.notice;
                proposal.scrollIntoView({behavior: 'smooth', block: 'start'});
            } catch (error) { status.textContent = error.message + ' Your entered text and any earlier proposal have been kept.'; }
            finally { clearTimeout(timeout); delete requestForm.dataset.busy; button.disabled = false; button.textContent = 'Prepare a draft for review'; }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

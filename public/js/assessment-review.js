(() => {
    'use strict';

    const form = document.querySelector('[data-assessment-review]');
    if (!form) return;

    const items = form.querySelector('[data-review-items]');
    const environmental = form.dataset.assessmentReview === 'aspect';
    const proposal = form.elements.proposal;
    const updateProposal = () => {
        proposal.required = proposal.hasAttribute('data-required-on-return') && form.elements.question.value === '1';
    };
    const updateScore = aspect => {
        if (!environmental) {
            for (const group of aspect.querySelectorAll('[data-review-risk-rating]')) {
                const factors = [...group.querySelectorAll('[data-review-factor]')].map(field => field.value);
                const result = group.querySelector('[data-review-score]');
                const score = factors.every(Boolean) ? factors.reduce((total, factor) => total * Number(factor), 1) : null;
                const tone = score === null ? 'neutral' : score >= 8 ? 'high' : score >= 4 ? 'medium' : 'low';
                result.className = 'assessment-rating assessment-rating-' + tone;
                result.textContent = score === null ? 'Choose severity and likelihood' : 'Score ' + score;
            }
            return;
        }
        const values = [...aspect.querySelectorAll('[data-review-factor]')].map(field => field.value);
        const result = aspect.querySelector('[data-review-score]');
        if (values.some(value => value === '')) {
            result.className = 'assessment-rating assessment-rating-neutral';
            result.textContent = 'Choose all five factors';
            return;
        }
        const score = values.reduce((total, value) => total * Number(value), 1);
        const [tone, label] = score >= 200 ? ['high', 'High significance'] :
            score >= 100 ? ['medium', 'Moderate significance'] : ['low', 'Not significant'];
        result.className = 'assessment-rating assessment-rating-' + tone;
        result.textContent = label + ' · ' + score;
    };
    const renumber = () => {
        [...items.querySelectorAll('[data-review-item-title]')].forEach((heading, index) => {
            heading.textContent = 'Aspect ' + (index + 1);
        });
    };

    form.addEventListener('change', event => {
        if (event.target.name === 'question') updateProposal();
        if (event.target.matches('[data-review-factor]')) updateScore(event.target.closest('[data-review-item]'));
    });
    form.querySelector('[data-review-add]')?.addEventListener('click', () => {
        const template = form.querySelector('[data-review-card-template]');
        items.append(template.content.cloneNode(true));
        renumber();
        items.lastElementChild.querySelector('input[name="aspects[]"]').focus();
    });
    items.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        const aspect = button.closest('[data-review-item]');
        if (button.matches('[data-review-remove]')) {
            const focusTarget = aspect.previousElementSibling?.querySelector('input[name="aspects[]"]');
            aspect.remove();
            renumber();
            (focusTarget || form.querySelector('[data-review-add]')).focus();
        }
        if (!button.matches('[data-review-apply-template]')) return;

        const template = aspect.querySelector('[data-review-template]');
        const status = aspect.querySelector('[data-review-template-status]');
        if (!template.value) {
            status.textContent = 'Choose an impact template first.';
            template.focus();
            return;
        }
        button.disabled = true;
        status.textContent = 'Loading template…';
        try {
            const response = await fetch(form.dataset.impactEndpoint, {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body: new URLSearchParams({data_id: template.value, _token: form.elements._token.value})
            });
            if (!response.ok) throw new Error('Template request failed');
            const data = await response.json();
            if (data.status !== 200 || data.title == null) throw new Error('Template unavailable');
            aspect.querySelector('[name="aspects[]"]').value = data.title;
            aspect.querySelector('[name="potential[]"]').value = data.impact ?? '';
            aspect.querySelector('[name="details[]"]').value = (data.details ?? '').replace(/\s{3,}/g, '\n');
            status.textContent = 'Template applied.';
        } catch {
            status.textContent = 'The template could not be loaded. Try again.';
        } finally {
            button.disabled = false;
        }
    });

    items.querySelectorAll('[data-review-item]').forEach(updateScore);
    updateProposal();
})();

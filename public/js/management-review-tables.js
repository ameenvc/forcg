(() => {
    'use strict';

    document.querySelectorAll('[data-review-table]').forEach(section => {
        const search = section.querySelector('[data-review-search]');
        const status = section.querySelector('[data-review-status]');
        const rows = Array.from(section.querySelectorAll('[data-review-row]'));
        const empty = section.querySelector('[data-review-no-match]');

        if (!search || !status || !empty) return;

        function filterRows() {
            const term = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach(row => {
                const matchesStatus = !status.value || row.dataset.reviewRow === status.value;
                row.hidden = !matchesStatus || !row.textContent.toLocaleLowerCase().includes(term);
                if (!row.hidden) visible++;
            });
            empty.hidden = visible > 0;
        }

        search.addEventListener('input', filterRows);
        status.addEventListener('change', filterRows);
    });

    document.querySelectorAll('[data-review-item-picker]').forEach(section => {
        const choices = Array.from(section.querySelectorAll('[data-review-item-choice]'));
        const status = section.querySelector('[data-review-selection-status]');
        const agendaForm = section.querySelector('[data-review-agenda-form]');
        const agendaAction = section.querySelector('[data-review-agenda-action]');
        const reviewAction = section.querySelector('[data-review-direct-action]');
        const meeting = section.querySelector('[data-review-agenda-meeting]');


        const esgFilter = section.querySelector('[data-review-esg-filter]');
        const esgRows = Array.from(section.querySelectorAll('[data-review-esg-pillar]'));
        const esgEmpty = section.querySelector('[data-review-esg-empty]');
        const esgCoverage = section.querySelector('[data-review-esg-coverage]');
        const defaultAgendaLabel = agendaAction?.textContent.trim();
        let selected = choices.find(choice => choice.checked);
        let editor;

        function agendaLink() {
            if (!selected) return '';
            if (!meeting) return selected.dataset.reviewAgendaLink || '';
            const items = JSON.parse(meeting.selectedOptions[0]?.dataset.agendaItems || '{}');
            return items[selected.value] || '';
        }

        function updateActions() {
            editor = selected?.closest('.management-review-input-item').querySelector('[data-review-direct-editor]');
            if (status) status.textContent = selected?.dataset.reviewItemLabel || 'Select an item';
            if (agendaAction) {
                const link = agendaLink();
                agendaAction.disabled = !selected || (meeting && !meeting.value);
                agendaAction.textContent = link && meeting ? 'Open agenda item' : (selected?.dataset.reviewAgendaLabel || defaultAgendaLabel);
                if (meeting?.value) agendaForm.action = meeting.value;
                agendaForm.elements.source.value = selected?.value || '';
            }
            if (reviewAction) {
                reviewAction.disabled = !editor;
                reviewAction.setAttribute('aria-expanded', String(!!editor && !editor.hidden));
                if (editor) reviewAction.setAttribute('aria-controls', editor.id);
                else reviewAction.removeAttribute('aria-controls');
            }
        }

        choices.forEach(choice => choice.addEventListener('change', () => {
            if (editor) editor.hidden = true;
            selected = choice.checked ? choice : undefined;
            choices.forEach(item => { item.checked = item === selected; });
            updateActions();
        }));

        function filterEsgRows() {
            const filter = esgFilter.value;
            esgRows.forEach(row => {
                const pillar = row.dataset.reviewEsgPillar;
                row.hidden = filter === 'esg' ? !pillar : Boolean(filter && pillar !== filter);
            });
            esgEmpty.hidden = esgRows.some(row => !row.hidden);
            if (esgCoverage) esgCoverage.hidden = !['', 'esg', 'environmental'].includes(filter);
            if (selected?.closest('[data-review-esg-pillar]').hidden) {
                selected.checked = false;
                selected.dispatchEvent(new Event('change'));
            }
        }

        esgFilter?.addEventListener('change', filterEsgRows);
        meeting?.addEventListener('change', updateActions);
        document.querySelectorAll('[data-select-review-input]').forEach(link => {
            link.addEventListener('click', () => {
                const choice = choices.find(item => item.value === link.dataset.selectReviewInput);
                if (esgFilter && document.getElementById('review-input-' + link.dataset.selectReviewInput)?.hidden) {
                    esgFilter.value = '';
                    filterEsgRows();
                }
                if (!choice) return;
                choice.checked = true;
                choice.dispatchEvent(new Event('change'));
            });
        });

        agendaForm?.addEventListener('submit', event => {
            const sourceLink = agendaLink();
            if (agendaAction.disabled || sourceLink) event.preventDefault();
            if (sourceLink) window.location.assign(sourceLink);
        });

        reviewAction?.addEventListener('click', () => {
            if (!editor) return;
            editor.hidden = !editor.hidden;
            updateActions();
            if (!editor.hidden) editor.querySelector('input[type="checkbox"]')?.focus();
        });

        if (esgFilter) filterEsgRows();
        updateActions();
    });
})();

document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('[data-management-decisions]');
    if (!panel || !panel.dataset.refreshUrl) return;

    async function refreshDecisions() {
        try {
            if (document.hidden || panel.contains(document.activeElement)) return;
            const response = await fetch(panel.dataset.refreshUrl, { credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const html = await response.text();
            if (panel.contains(document.activeElement)) return;
            const fragment = document.createElement('template');
            fragment.innerHTML = html;
            if (!fragment.content.querySelector('[data-decision-list]')) return;
            const expanded = panel.querySelector('details')?.open;
            panel.replaceChildren(fragment.content);
            const more = panel.querySelector('details');
            if (more && expanded) more.open = true;
        } catch (error) {
            // Keep the most recent result visible if a refresh fails.
        } finally {
            window.setTimeout(refreshDecisions, 60000);
        }
    }

    window.setTimeout(refreshDecisions, 60000);
});

(() => {
    'use strict';
    const review = document.querySelector('[data-ohs-control-review]');
    if (!review) return;
    const form = review.closest('form');
    const table = form.querySelector('#dynamicTable');
    const container = review.querySelector('[data-ohs-control-items]');
    const options = {
        '': 'Select the strongest control',
        elimination: 'Elimination',
        substitution: 'Substitution',
        engineering: 'Engineering',
        administrative: 'Administrative controls only',
        ppe: 'PPE only'
    };
    const panels = new Map();

    function panel(index) {
        const cell = document.createElement('td');
        cell.className = 'assessment-control-method-cell';
        const box = document.createElement('fieldset');
        box.className = 'assessment-strongest-control';
        const title = document.createElement('legend');
        title.className = 'h6';
        const tierLabel = document.createElement('label');
        const tierLabelText = document.createTextNode('');
        tierLabel.append(tierLabelText);
        const select = document.createElement('select');
        select.className = 'form-control';
        select.name = 'doc[' + index + '][control_tier]';
        for (const [value, label] of Object.entries(options)) select.add(new Option(label, value));
        tierLabel.append(select);

        const reasonLabel = document.createElement('label');
        reasonLabel.textContent = 'Why higher-tier options are impracticable';
        const reason = document.createElement('textarea');
        reason.name = 'doc[' + index + '][control_reason]';
        reason.className = 'form-control';
        reason.minLength = 10;
        reason.maxLength = 500;
        reasonLabel.append(reason);
        const prompt = document.createElement('p');
        prompt.textContent = 'Could you replace the hazardous process or use fixed guarding, isolation, or remote handling? Review options with your safety team.';
        box.append(title, tierLabel, prompt, reasonLabel);
        container.append(box);
        return {cell, box, title, tierLabelText, select, reasonLabel, reason, prompt};
    }

    function update() {
        const active = new Set();
        const cards = table.classList.contains('assessment-entry-cards');
        for (const row of table.tBodies[0]?.rows || []) {
            const hazard = row.querySelector('[name$="[hazards]"]');
            if (!hazard) continue;
            const index = hazard.name.match(/^doc\[(\d+)\]/)?.[1];
            if (index === undefined) continue;
            const score = key => Number(row.querySelector('[name$="[' + key + ']"]')?.value);
            const highRisk = score('OrS') * score('OrL') >= 8 || score('RS') * score('RL') >= 8;
            active.add(index);
            if (!panels.has(index)) panels.set(index, panel(index));
            const entry = panels.get(index);
            const monitoring = row.querySelector('[name$="[monitor]"]')?.closest('td');
            if (cards && monitoring && entry.cell.parentElement !== row) monitoring.after(entry.cell);
            const target = cards && monitoring ? entry.cell : container;
            if (entry.box.parentElement !== target) target.append(entry.box);
            if (target === container) entry.cell.remove();
            const title = hazard.value.trim() || 'Hazard ' + (Number(index) + 1);
            entry.title.hidden = cards;
            if (entry.title.textContent !== title) entry.title.textContent = title;
            const label = highRisk ? 'Control method *' : 'Control method (optional)';
            if (entry.tierLabelText.data !== label) entry.tierLabelText.data = label;
            entry.select.required = highRisk;
            const lowerTier = highRisk && ['administrative', 'ppe'].includes(entry.select.value);
            entry.prompt.hidden = !lowerTier;
            entry.reason.required = lowerTier;
            entry.reason.setCustomValidity(lowerTier && entry.reason.value.trim().length < 10
                ? 'Explain why higher-tier controls are impracticable.' : '');
            entry.reason.disabled = !lowerTier;
            entry.reasonLabel.hidden = !lowerTier;
        }
        for (const [index, entry] of panels) {
            if (active.has(index)) continue;
            entry.box.remove();
            panels.delete(index);
        }
        review.hidden = active.size === 0 || !container.children.length;
    }

    form.addEventListener('change', update);
    table.addEventListener('input', update);
    container.addEventListener('input', update);
    table.addEventListener('assessment-entry-layout', update);
    new MutationObserver(update).observe(table, {childList: true, subtree: true});
    update();
})();

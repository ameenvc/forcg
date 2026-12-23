(() => {
    'use strict';
    const tools = document.querySelector('[data-assessment-entry-tools]');
    const table = document.getElementById('dynamicTable');
    if (!tools || !table) return;

    const {labels, prompts: fieldPrompts, help: fieldHelp} = JSON.parse(tools.dataset.assessmentFieldCopy);
    const environmentalFactors = ['A', 'B', 'C', 'D', 'E'];
    const layout = tools.querySelector('[data-assessment-entry-layout]');
    const form = table.closest('form');
    const tableClasses = Array.from(table.classList).filter(name => name === 'table' || name.startsWith('table-'));
    const scroller = table.parentElement.closest('.table-responsive');
    let nextLabel = 0;
    let cards = true;
    let entries = new Map();
    let activeItem = null;
    let itemSection = 'assessment';
    const sectionPicker = form.querySelector('[data-entry-item-sections]');
    const removeItemButton = sectionPicker.querySelector('[data-entry-remove-item]');
    const controlsHelp = form.querySelector('[data-entry-controls-help]');
    const controlKeys = ['control', 'additional', 'monitor', 'RS', 'RL', 'obligation_reference', 'control_tier', 'control_reason'];
    let activeStep = 'details';
    const stepNames = ['details', 'items', 'review'];
    const steps = form.querySelector('[data-assessment-entry-steps]');
    const navigation = form.querySelector('[data-assessment-navigation]');
    const itemHeaders = new Map();
    const panels = Array.from(form.querySelectorAll('[data-entry-panel]'));
    const context = panels.find(panel => panel.dataset.entryPanel === 'details');
    const activityField = context?.querySelector('[name="activity"], [name="objid"]');
    const activityDisplay = tools.querySelector('[data-entry-activity]');
    const guided = Boolean(steps && navigation && sectionPicker && panels.length === 3);
    const scoreKeys = ['OrS', 'OrL', 'RS', 'RL'];

    function renderStep() {
        if (!guided) return;
        panels.forEach(panel => { panel.hidden = panel.dataset.entryPanel !== activeStep; });
        if (activeStep === 'items') {
            const activity = activityField?.value.trim() || '';
            activityDisplay.querySelector('strong').textContent = activity;
            activityDisplay.hidden = !activity;
        }
        const current = stepNames.indexOf(activeStep);
        steps.querySelector('[data-entry-progress-label]').textContent = 'Step ' + (current + 1) + ' of ' + stepNames.length;
        steps.querySelectorAll('[data-entry-step]').forEach(button => {
            if (button.dataset.entryStep === activeStep) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        navigation.querySelector('[data-entry-back]').hidden = activeStep === 'details';
        const next = navigation.querySelector('[data-entry-next]');
        next.hidden = activeStep === 'review';
        next.textContent = activeStep === 'items' ? 'Review assessment' : 'Continue to items';
        const submitActions = navigation.querySelector('[data-entry-submit]');
        submitActions.hidden = activeStep !== 'review';
        submitActions.querySelector('button[type="submit"]').disabled = submitActions.hidden;
    }

    function renderReviewContext() {
        form.querySelectorAll('[data-entry-review-field]').forEach(fact => {
            const key = fact.dataset.entryReviewField;
            const field = key === 'activity' ? activityField : context.querySelector('[name="' + key + '"], [name="' + key + '[]"]');
            fact.hidden = !field;
            if (!field) return;
            const value = field instanceof HTMLSelectElement
                ? Array.from(field.selectedOptions).filter(option => option.value).map(option => option.text.trim()).join(', ')
                : field.value.trim();
            fact.querySelector('dd').textContent = value || (field.required ? 'Required' : '—');
        });
    }

    function openStep(step, focus = true) {
        activeStep = step;
        if (step === 'review') renderReviewContext();
        renderStep();
        if (!focus) return;

        const panel = panels.find(node => node.dataset.entryPanel === step);
        const target = panel.querySelector('h2') || panel;
        target.tabIndex = -1;
        target.focus({preventScroll: true});
        target.scrollIntoView({block: 'start'});
    }

    function showInvalid(field) {
        if (!guided) return;
        const panel = field.closest('[data-entry-panel]');
        if (!panel) return;
        const index = itemIndex(field.name);
        if (index !== undefined && entries.has(index)) {
            activeItem = index;
            const key = /\[([^\]]+)\]$/.exec(field.name)?.[1];
            itemSection = controlKeys.includes(key) ? 'controls' : 'assessment';
            renderItems();
        }
        openStep(panel.dataset.entryPanel, false);
    }

    function itemIndex(name) {
        return /^doc\[(\d+)\]/.exec(name)?.[1];
    }

    const scoringTemplate = form.querySelector('[data-entry-scoring-template]');
    const scoringPanel = scoringTemplate?.content.firstElementChild.cloneNode(true);
    const guideCell = document.createElement('td');
    guideCell.className = 'assessment-entry-guide-cell';
    const scoringGuide = scoringPanel?.querySelector('.assessment-entry-scoring-guide');
    if (scoringGuide) guideCell.append(scoringGuide);
    const inlineScoring = document.createElement('td');
    inlineScoring.className = 'assessment-entry-inline-score';
    const illustrationSlot = scoringPanel?.querySelector('[data-entry-score-illustration]');
    let illustrationField;
    let scoringKey;
    if (scoringPanel) {
        scoringPanel.hidden = true;
        table.after(scoringPanel);
    }

    function riskBand(score) {
        return score >= 8 ? 'high' : score >= 4 ? 'medium' : 'low';
    }

    function renderRiskRatings(output, entry) {
        const hasScore = entry.currentScore !== null || entry.residualScore !== null;
        output.classList.toggle('assessment-entry-risk-ratings', hasScore);
        if (!hasScore) {
            output.textContent = 'Not assessed yet';
            return;
        }
        const badges = [['Current', entry.currentScore], ['Expected residual', entry.residualScore]].map(([label, score]) => {
            const badge = document.createElement('span');
            badge.className = 'assessment-rating';
            if (score === null) {
                badge.textContent = label + ' · Pending';
            } else {
                const band = riskBand(score);
                badge.classList.add('assessment-rating-' + band);
                badge.textContent = label + ' ' + score + ' · ' + band[0].toUpperCase() + band.slice(1);
            }
            return badge;
        });
        output.replaceChildren(...badges);
    }

    function renderScoring(entry) {
        if (!scoringPanel) return;
        const description = entry?.enviaspects || entry?.hazards;
        const environmental = Boolean(entry?.enviaspects);
        const showScoring = cards && Boolean(entry) && (!environmental || itemSection === 'assessment');
        const nextIllustrationField = showScoring ? description : null;
        if (illustrationField !== nextIllustrationField) {
            // Return the previous item's named control before reusing the scoring panel.
            const previousPicker = illustrationSlot.firstElementChild;
            if (previousPicker && illustrationField?.isConnected) illustrationField.after(previousPicker);
            else previousPicker?.remove();
            illustrationField = nextIllustrationField;
        }
        const picker = illustrationField?.nextElementSibling;
        if (picker?.classList.contains('assessment-illustration-library-preview')) illustrationSlot.append(picker);

        scoringPanel.hidden = !showScoring;
        const anchorCell = environmental
            ? (entry.details || entry.enviaspects).closest('td')
            : entry?.monitor?.closest('tr').querySelector('.assessment-control-method-cell') || entry?.monitor?.closest('td');
        if (!scoringPanel.hidden && anchorCell) {
            inlineScoring.className = environmental ? 'assessment-entry-inline-significance' : 'assessment-entry-inline-score';
            if (guideCell.previousElementSibling !== anchorCell || inlineScoring.previousElementSibling !== guideCell) {
                anchorCell.after(guideCell, inlineScoring);
            }
            if (scoringPanel.parentElement !== inlineScoring) inlineScoring.append(scoringPanel);
        } else if (inlineScoring.parentElement) {
            table.after(scoringPanel);
            guideCell.remove();
            inlineScoring.remove();
        }
        if (scoringPanel.hidden) return;

        const choices = scoringPanel.querySelector('[data-entry-score-choices]');
        if (scoringKey !== activeItem || !choices.childNodes.length) {
            scoringKey = activeItem;
            choices.replaceChildren();
            if (environmental) {
                if (entry.ER) {
                    const condition = document.createElement('fieldset');
                    condition.className = 'assessment-entry-operating-condition';
                    const heading = document.createElement('legend');
                    heading.textContent = labels.ER;
                    markRequired(heading);
                    condition.append(heading);
                    for (const option of entry.ER.options) {
                        if (!option.value || option.disabled || option.value === 'none') continue;
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.dataset.scoreKey = 'ER';
                        button.dataset.scoreValue = option.value;
                        button.textContent = option.text.trim();
                        button.addEventListener('click', () => {
                            entry.ER.value = option.value;
                            entry.ER.dispatchEvent(new Event('change', {bubbles: true}));
                        });
                        condition.append(button);
                    }
                    scoringPanel.querySelector('[data-entry-operating-condition]').replaceChildren(condition);
                }
                for (const key of environmentalFactors) {
                    const field = entry[key];
                    if (!field) continue;
                    const label = document.createElement('label');
                    label.className = 'assessment-significance-choice';
                    label.textContent = labels[key];
                    markRequired(label);
                    const select = document.createElement('select');
                    select.className = 'form-control';
                    select.dataset.scoreSelect = key;
                    select.append(...Array.from(field.options, option => option.cloneNode(true)));
                    select.addEventListener('change', () => {
                        field.selectedIndex = select.selectedIndex;
                        field.dispatchEvent(new Event('change', {bubbles: true}));
                    });
                    label.append(select);
                    choices.append(label);
                }
            } else {
                for (const keys of [['OrS', 'OrL'], ['RS', 'RL']]) {
                    const group = document.createElement('div');
                    group.className = 'assessment-entry-score-pair';
                    group.dataset.riskSection = keys[0] === 'RS' ? 'controls' : 'assessment';
                    for (const key of keys) {
                        const field = entry[key];
                        if (!field) continue;
                        const box = document.createElement('fieldset');
                        const title = document.createElement('legend');
                        title.textContent = labels[key];
                        markRequired(title);
                        box.append(title);
                        for (const option of field.options) {
                            if (!option.value) continue;
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.dataset.scoreKey = key;
                            button.dataset.scoreValue = option.value;
                            button.textContent = option.text;
                            button.addEventListener('click', () => {
                                field.value = option.value;
                                field.dispatchEvent(new Event('change', {bubbles: true}));
                            });
                            box.append(button);
                        }
                        group.append(box);
                    }
                    choices.append(group);
                }
            }
        }
        choices.querySelectorAll('[data-risk-section]').forEach(group => {
            group.hidden = group.dataset.riskSection !== itemSection;
        });
        choices.querySelectorAll('[data-score-select]').forEach(select => {
            select.selectedIndex = entry[select.dataset.scoreSelect].selectedIndex;
        });
        scoringPanel.querySelectorAll('[data-score-key]').forEach(button => {
            button.setAttribute('aria-pressed', String(entry[button.dataset.scoreKey]?.value === button.dataset.scoreValue));
        });
        const output = scoringPanel.querySelector('[data-entry-score-result]');
        output.dataset.rating = entry.rating;
        const value = output.querySelector('[data-entry-score-value]');
        const hint = output.querySelector('[data-entry-score-hint]');
        if (value.dataset.summary !== entry.scoreResult) {
            value.dataset.summary = entry.scoreResult;
            if (environmental) value.textContent = entry.scoreResult;
            else renderRiskRatings(value, entry);
        }
        if (hint.textContent !== entry.scoreHint) hint.textContent = entry.scoreHint;
        scoringPanel.querySelectorAll('[data-matrix-likelihood], [data-matrix-band]').forEach(cell => {
            const initial = !environmental && cell.dataset.matrixLikelihood === entry.OrL?.value && cell.dataset.matrixSeverity === entry.OrS?.value;
            const residual = !environmental && cell.dataset.matrixLikelihood === entry.RL?.value && cell.dataset.matrixSeverity === entry.RS?.value;
            cell.classList.toggle('assessment-matrix-initial', initial);
            cell.classList.toggle('assessment-matrix-current', residual || (environmental && cell.dataset.matrixBand === entry.significanceBand));
        });
    }

    function activeRemoveAction() {
        const entry = entries.get(activeItem);
        const icon = (entry?.hazards || entry?.enviaspects)?.closest('tr')?.querySelector('.remove-tr');
        const button = icon?.closest('button');
        return button?.hasAttribute('onclick') ? button : icon;
    }

    function renderItemHeader(index, description, heading, summary, complete, visibleRows) {
        if (!itemHeaders.has(index)) {
            const header = document.createElement('tr');
            header.className = 'assessment-entry-item-header';
            const cell = header.insertCell();
            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'assessment-entry-item-toggle';
            toggle.addEventListener('click', () => {
                activeItem = index;
                renderItems();
            });
            const title = document.createElement('span');
            title.className = 'assessment-entry-item-title';
            const status = document.createElement('span');
            toggle.append(title, status);
            cell.append(toggle);
            itemHeaders.set(index, {header, cell, toggle, title, status});
        }
        const {header, cell, toggle, title, status} = itemHeaders.get(index);
        const row = description.closest('tr');
        if (header.nextElementSibling !== row) row.before(header);
        const expanded = index === activeItem;
        if (title.textContent !== heading) title.textContent = heading;
        const caption = complete ? ' · ' + summary : ' Incomplete';
        if (status.textContent !== caption) status.textContent = caption;
        status.className = complete ? '' : 'assessment-rating assessment-rating-medium assessment-incomplete-badge';
        toggle.setAttribute('aria-expanded', String(expanded));
        if (expanded && sectionPicker.parentElement !== cell) cell.append(sectionPicker, controlsHelp);
        visibleRows.add(header);
    }

    function renderItems() {
        if (!guided) return;
        if (!entries.has(activeItem)) activeItem = entries.keys().next().value;
        table.dataset.activeAssessmentItem = activeItem ?? '';
        table.dataset.itemSection = itemSection;
        sectionPicker.hidden = !cards;
        removeItemButton.hidden = !cards || !activeRemoveAction();
        controlsHelp.hidden = !cards || itemSection !== 'controls';
        sectionPicker.querySelectorAll('[data-entry-item-section]').forEach(link => {
            if (link.dataset.entryItemSection === itemSection) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        renderScoring(entries.get(activeItem));
        for (const [index, {header}] of itemHeaders) {
            if (cards && entries.has(index)) continue;
            header.remove();
            itemHeaders.delete(index);
        }
        if ((!cards || !entries.size) && sectionPicker.closest('tr')) tools.after(sectionPicker, controlsHelp);
        const review = [];
        const visibleRows = new Set();
        let ordinal = 0;
        for (const [index, entry] of entries) {
            const description = entry.enviaspects || entry.hazards;
            ordinal += 1;
            const name = description.value.trim();
            const itemLabel = (entry.enviaspects ? 'Aspect #' : 'Hazard #') + ordinal;
            const heading = name ? itemLabel + ': ' + name : itemLabel;
            const required = entry.enviaspects ? ['ER', 'potential', 'A', 'B', 'C', 'D', 'E'] : ['affect', ...scoreKeys];
            const complete = Boolean(description.value.trim() && required.every(key => entry[key]?.value.trim()));
            const summary = complete ? entry.summary : 'Incomplete';
            if (cards) renderItemHeader(index, description, heading, summary, complete, visibleRows);

            const row = document.createElement('li');
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'btn btn-sm btn-outline-primary ml-2';
            edit.textContent = 'Edit';
            edit.setAttribute('aria-label', 'Edit ' + heading);
            edit.addEventListener('click', () => {
                activeItem = index;
                itemSection = 'assessment';
                renderItems();
                openStep('items', false);
                description.focus();
            });
            const text = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = heading;
            const rating = document.createElement('span');
            rating.textContent = summary;
            rating.dataset.rating = complete ? entry.rating : 'incomplete';
            text.append(title, rating);
            row.append(text, edit);
            for (const warning of reviewNotes(entry)) {
                const note = document.createElement('small');
                note.className = 'd-block mt-1';
                note.textContent = warning;
                text.append(note);
            }
            review.push(row);
            const visibleCells = new Map();
            for (const [key, field] of Object.entries(entry)) {
                if (!(field instanceof HTMLElement)) continue;
                const visible = !cards || controlKeys.includes(key) === (itemSection === 'controls');
                field.hidden = !visible;
                document.getElementById(field.getAttribute('aria-labelledby')).hidden = !visible;
                const cell = field.closest('td');
                visibleCells.set(cell, visible || visibleCells.get(cell) === true);
            }
            visibleCells.forEach((visible, cell) => { cell.hidden = !visible; });
            if (index === activeItem) {
                Object.values(entry).filter(value => value instanceof HTMLElement)
                    .forEach(field => visibleRows.add(field.closest('tr')));
            }
        }
        Array.from(table.tBodies).forEach(body => Array.from(body.rows).forEach(row => {
            row.hidden = cards && !visibleRows.has(row);
        }));

        form.querySelector('[data-entry-review-items]').replaceChildren(...review);
    }

    function reviewNotes(entry) {
        const notes = [];
        if (entry.enviaspects) {
            const weights = environmentalFactors.filter(key => entry[key]?.value)
                .map(key => labels[key] + ' ' + entry[key]?.value);
            if (weights.length) notes.push('Recorded weights · ' + weights.join(' × '));
            if (entry.significanceBand === 'HS' || entry.significanceBand === 'MS') {
                if (!entry.control?.value.trim()) notes.push('Record the existing control and how it is checked.');
                if (!entry.obligation_reference?.value.trim()) notes.push('Confirm whether a permit, limit or other obligation applies.');
                notes.push('Confirm the accountable owner and schedule any required control or review follow-up.');
            }
            if (entry.ER?.value.toLowerCase() === 'emergency') notes.push('Confirm emergency response arrangements and applicable obligations.');
        } else {
            if (entry.residualScore >= 8) notes.push('Expected residual risk remains high. Record the decision on whether and under what conditions the work can proceed.');
            if (entry.residualScore !== null && entry.residualScore < entry.currentScore && !entry.additional?.value.trim()) {
                notes.push('The rating decreases. Record the proposed control that supports the reduction.');
            }
            if (entry.additional?.value.trim() && !entry.monitor?.value.trim()) notes.push('Add a monitoring or verification method for the proposed control.');
        }
        return notes;
    }

    function setLayout(useCards) {
        cards = useCards;
        table.classList.toggle('assessment-entry-cards', cards);
        tableClasses.forEach(name => table.classList.toggle(name, !cards));
        scroller?.classList.toggle('assessment-entry-card-host', cards);
        layout.textContent = cards ? 'Switch to table view' : 'Switch to card view';
        table.dispatchEvent(new Event('assessment-entry-layout'));
        renderItems();
    }

    function markRequired(label) {
        if (!label || label.querySelector('.text-danger')) return;
        const marker = document.createElement('span');
        marker.className = 'text-danger';
        marker.setAttribute('aria-hidden', 'true');
        marker.textContent = ' *';
        label.append(marker);
    }

    function refresh() {
        // Legacy add-row handlers may append rows directly to the table.
        const directRows = Array.from(table.children).filter(child => child.tagName === 'TR');
        if (directRows.length) (table.tBodies[0] || table.createTBody()).append(...directRows);
        entries = new Map();
        table.querySelectorAll('textarea[name$="[details]"]').forEach(field => {
            if (field.dataset.assessmentExtraFields) return;
            field.dataset.assessmentExtraFields = 'true';
            const index = itemIndex(field.name);
            for (const [key, limit] of [['control', 255], ['obligation_reference', 2000]]) {
                const name = 'doc[' + index + '][' + key + ']';
                if (form.elements.namedItem(name)) continue;
                const input = document.createElement('textarea');
                input.name = name;
                input.rows = 2;
                input.maxLength = limit;
                input.className = 'form-control mt-2';
                input.placeholder = labels[key];
                field.parentElement.append(input);
            }
        });
        table.querySelectorAll('tbody input[name^="doc["], tbody select[name^="doc["], tbody textarea[name^="doc["]').forEach(field => {
            const match = /^doc\[(\d+)\]\[([^\]]+)\]$/.exec(field.name);
            if (!match || !labels[match[2]]) return;
            const [, index, key] = match;
            const entry = entries.get(index) || {};
            entry[key] = field;
            entries.set(index, entry);

            if (field.dataset.assessmentLabel) return;
            field.dataset.assessmentLabel = 'true';
            if (fieldPrompts[key] && !(field instanceof HTMLSelectElement)) field.placeholder = fieldPrompts[key];
            if (scoreKeys.includes(key) && !field.querySelector('option[value=""]')) {
                field.prepend(new Option('Select', '', true, true));
            }
            if (['hazards', 'affect', 'enviaspects', 'potential', 'ER', 'A', 'B', 'C', 'D', 'E', ...scoreKeys].includes(key)) field.required = true;
            const label = document.createElement('label');
            label.className = 'assessment-card-field-label';
            label.textContent = labels[key];
            label.id = 'assessment-card-label-' + (++nextLabel);
            field.setAttribute('aria-labelledby', label.id);
            label.addEventListener('click', () => field.focus());
            if (field.required) markRequired(label);
            field.before(label);
            const cell = field.closest('td');
            if (fieldHelp[key]) {
                const hint = document.createElement('small');
                hint.id = label.id + '-help';
                hint.className = 'assessment-field-hint';
                hint.textContent = fieldHelp[key];
                field.setAttribute('aria-describedby', hint.id);
                field.after(hint);
            }
            if ([...scoreKeys, 'ER', 'A', 'B', 'C', 'D', 'E'].includes(key)) cell.classList.add('assessment-entry-score-source');
        });

        for (const entry of entries.values()) {
            const environmental = Boolean(entry.enviaspects);
            if (!entry.enviaspects && !entry.hazards) continue;
            const anchor = environmental ? entry.E : entry.RL;
            if (!anchor) continue;
            if (environmental && anchor.closest('tr') !== entry.enviaspects.closest('tr')) {
                anchor.closest('tr').classList.add('assessment-entry-significance-source-row');
            }
            let output = anchor.parentElement.querySelector('.assessment-entry-score');
            if (!output) {
                output = document.createElement('output');
                output.className = 'assessment-entry-score';
                output.setAttribute('aria-live', 'polite');
                anchor.after(output);
            }
            const score = keys => {
                const values = keys.map(key => entry[key]?.value);
                return values.every(value => value !== undefined && value !== '' && Number.isFinite(Number(value)) && Number(value) >= 0)
                    ? values.reduce((total, value) => total * value, 1) : null;
            };
            const original = score(['OrS', 'OrL']);
            const residual = score(['RS', 'RL']);
            const significance = score(environmentalFactors);
            entry.currentScore = original;
            entry.residualScore = residual;
            const message = environmental
                ? (significance === null ? 'Complete the five scoring factors' : 'Significance ' + Number(significance.toPrecision(15)) + ' · ' + (significance >= 200 ? 'High' : significance >= 100 ? 'Medium' : 'No significance'))
                : 'Current ' + (original ?? '—') + ' → Expected residual ' + (residual === null ? '—' : residual + ' · ' + (residual >= 8 ? 'High' : residual >= 4 ? 'Medium' : 'Low'));
            entry.summary = message;
            entry.significanceBand = significance === null ? null : significance >= 200 ? 'HS' : significance >= 100 ? 'MS' : 'NS';
            const result = environmental ? significance : residual;
            const high = environmental ? 200 : 8;
            const medium = environmental ? 100 : 4;
            entry.rating = result === null ? 'unassessed' : result >= high ? 'high' : result >= medium ? 'medium' : 'low';
            entry.scoreResult = result === null && original === null ? 'Not assessed yet' : message;
            entry.scoreHint = environmental
                ? (significance === null ? 'Choose all five significance factors to see the result.' : '')
                : (original === null || residual === null ? 'Rate the conditions today and the expected outcome after proposed controls.' : '');
            if (output.textContent !== message) output.textContent = message;
        }
        renderItems();
    }

    removeItemButton.addEventListener('click', () => {
        activeRemoveAction()?.click();
        refresh();
        itemHeaders.get(activeItem)?.toggle.focus();
    });

    sectionPicker.addEventListener('click', event => {
        const link = event.target.closest('[data-entry-item-section]');
        if (!link) return;
        event.preventDefault();
        itemSection = link.dataset.entryItemSection;
        renderItems();
    });

    layout.addEventListener('click', () => setLayout(!cards));
    function addItem(focus = true) {
        const button = table.querySelector('button[id="add"]:not(.remove-tr)') || table.querySelector('button[id="add"]');
        if (!button) return;
        const fields = table.querySelectorAll('[name$="[hazards]"], [name$="[enviaspects]"]');
        button.click();
        const updated = table.querySelectorAll('[name$="[hazards]"], [name$="[enviaspects]"]');
        if (updated.length > fields.length) {
            const added = updated[updated.length - 1];
            activeItem = itemIndex(added.name);
            itemSection = 'assessment';
            refresh();
            if (focus) added.focus();
        }
    }
    tools.querySelector('[data-assessment-entry-add]').addEventListener('click', () => addItem());

    setLayout(true);
    tools.hidden = false;
    form.addEventListener('change', refresh);
    table.addEventListener('input', event => {
        // Scoring dropdowns commit to their source fields on change.
        if (!event.target.matches('[data-score-select]')) refresh();
    });
    form.addEventListener('reset', () => setTimeout(refresh, 0));
    new MutationObserver(refresh).observe(table, { childList: true, subtree: true });
    refresh();

    if (guided) {
        form.querySelectorAll('[data-entry-panel="details"] :is([name="activity"], [name="department"], [name="location"])')
            .forEach(field => { if (!field.readOnly) field.required = true; });
        form.querySelectorAll('[data-entry-panel="details"] :required').forEach(field => {
            markRequired(field.labels?.[0]);
        });
        form.querySelector('[data-entry-edit-details]').addEventListener('click', () => openStep('details'));
        steps.hidden = false;
        navigation.querySelector('[data-entry-step-actions]').hidden = false;
        steps.addEventListener('click', event => {
            const button = event.target.closest('[data-entry-step]');
            if (button) openStep(button.dataset.entryStep);
        });
        navigation.querySelector('[data-entry-next]').addEventListener('click', () => openStep(stepNames[stepNames.indexOf(activeStep) + 1]));
        navigation.querySelector('[data-entry-back]').addEventListener('click', () => openStep(stepNames[stepNames.indexOf(activeStep) - 1]));
        let showingInvalid = false;
        form.addEventListener('invalid', event => {
            if (!event.target.closest('[data-entry-panel]')) return;
            if (showingInvalid) {
                event.preventDefault();
                return;
            }
            showingInvalid = true;
            showInvalid(event.target);
            setTimeout(() => { showingInvalid = false; }, 0);
        }, true);
        form.addEventListener('submit', event => {
            if (activeStep !== 'review') {
                event.preventDefault();
                openStep('review');
            }
        });
        renderStep();
        document.dispatchEvent(new CustomEvent('assessment-entry-ready', {detail: {form, navigation, addItem, refresh, openStep}}));
    }
})();

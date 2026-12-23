(() => {
    'use strict';

    document.querySelector('[data-analysis-export-print]')?.addEventListener('click', () => window.print());
    document.querySelector('[data-analysis-export-excel]')?.addEventListener('click', () => {
        const table = document.querySelector('[data-analysis-export-table]');
        if (table) window.CGBODExportBranding?.excel(table.outerHTML);
    });

    document.addEventListener('record-workflow-error', event => {
        const area = document.querySelector('[data-record-workflow-notices]');
        if (!area) return;
        const notice = document.createElement('p');
        notice.className = 'alert alert-danger';
        notice.setAttribute('role', 'alert');
        notice.textContent = event.detail;
        area.replaceChildren(notice);
        notice.scrollIntoView({block: 'nearest'});
    });

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-record-export-table]');
        if (!link) return;
        event.preventDefault();
        const table = document.getElementById(link.dataset.recordExportTable);
        if (!table) return;
        const $ = window.jQuery;
        const nodes = $?.fn.dataTable?.isDataTable(table)
            ? $(table).DataTable().rows({search: 'applied'}).nodes().toArray()
            : [...table.querySelectorAll('tbody tr')];
        const ids = nodes.map(row => row.dataset.recordId).filter(Boolean);
        const url = new URL(link.href);
        url.searchParams.set('ids', JSON.stringify(ids));
        window.location.assign(url);
    });

    function prepareIntake(form) {
        const stages = [...form.querySelectorAll('[data-record-stage]')];
        const submitArea = form.querySelector('[data-record-submit-area]');
        const review = form.querySelector('[data-record-review]');
        if (stages.length !== 3 || !submitArea || !review) return;

        const formNavigation = document.createElement('nav');
        formNavigation.className = 'record-intake-steps';
        formNavigation.setAttribute('aria-label', 'Form stages');
        const stageButtons = stages.map((stage, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            const number = document.createElement('span');
            number.className = 'record-intake-step-number';
            number.textContent = String(index + 1).padStart(2, '0');
            button.append(number, stage.querySelector('h2').textContent.trim());
            button.addEventListener('click', () => openStage(index, true));
            formNavigation.append(button);
            return button;
        });
        const recordTitle = document.createElement('p');
        recordTitle.className = 'record-intake-title';
        const stageStatus = document.createElement('div');
        stageStatus.className = 'record-stage-status';
        const step = document.createElement('span');
        const requiredHint = document.createElement('span');
        requiredHint.textContent = '* Required to submit';
        stageStatus.append(step, requiredHint);
        const intakeCard = form.closest('.record-intake-card');
        if (intakeCard) {
            intakeCard.prepend(formNavigation);
            const pageHeader = document.getElementById('page-header');
            const alignNavigation = () => {
                const fixedHeader = pageHeader && /fixed|sticky/.test(getComputedStyle(pageHeader).position);
                formNavigation.style.top = `${fixedHeader ? Math.max(0, pageHeader.getBoundingClientRect().bottom) : 0}px`;
            };
            alignNavigation();
            window.addEventListener('resize', alignNavigation);
        } else {
            stages[0].before(formNavigation);
        }
        stages[0].before(stageStatus, recordTitle);

        const actions = document.createElement('div');
        actions.className = 'record-intake-actions';
        const previous = document.createElement('button');
        previous.type = 'button';
        previous.className = 'btn btn-outline-primary';
        previous.textContent = 'Back';
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'btn btn-primary';
        actions.append(previous, next);
        submitArea.before(actions);
        actions.append(submitArea);
        const submit = submitArea.querySelector('button[type="submit"]');
        let activeStage = 0;
        let handledInvalid = false;

        function fieldIssue(field, value) {
            const editor = (field._sharedDatePicker?.editor || field._flatpickr?.altInput) || field;
            if (editor.validity?.customError) return editor.validationMessage;
            if (!value && (field.required || field.hasAttribute('data-record-review-required'))) {
                return 'Required';
            }
            if (field.maxLength >= 0 && value.length > field.maxLength) {
                return `Use ${field.maxLength} characters or fewer.`;
            }
            return editor.validity?.valid === false ? editor.validationMessage : '';
        }

        function recordFacts() {
            const facts = stages.slice(0, -1).map(() => new Map());
            for (const field of form.elements) {
                const stageFacts = facts[stages.indexOf(field.closest('[data-record-stage]'))];
                if (!stageFacts || !field.name || field.disabled || !field.matches('input, select, textarea') ||
                    field.matches('[type="hidden"]:not([data-record-review-field]), [type="password"]') || !field.closest('[data-record-stage]') ||
                    field.closest('.d-none, [aria-hidden="true"]') && !field.classList.contains('select2-hidden-accessible')) continue;
                if (field.matches('[type="radio"], [type="checkbox"]') && !field.checked) continue;
                const group = field.closest('.form-group');
                if (group?.closest('.d-none, [style*="display: none"], [style*="display:none"]')) continue;
                const label = field._sharedDatePicker?.labels[0] || field.labels?.[0] || group?.querySelector('label');
                const heading = (field.dataset.recordReviewLabel || label?.textContent)?.replace(/\s*(?:\*|\(optional\))\s*$/i, '').trim();
                if (!heading) continue;

                let value = ((field._sharedDatePicker?.editor || field._flatpickr?.altInput)?.value ?? field.value).trim();
                if (field instanceof HTMLSelectElement) {
                    value = [...field.selectedOptions].filter(option => option.value.trim() && !option.disabled && !(option.value === '0' && /^(choose|select)\b/i.test(option.text.trim())))
                        .map(option => option.text.trim()).join(', ');
                } else if (field.type === 'file') {
                    value = [...field.files].map(file => file.name).join(', ');
                } else if (field.matches('textarea') && value.includes('<')) {
                    const content = document.createElement('template');
                    content.innerHTML = value;
                    value = content.content.textContent.trim();
                }
                const issue = fieldIssue(field, value);
                if (!value) value = field.dataset.recordReviewEmpty || '';
                if (!value && !issue) continue;
                const groupName = field.closest('[data-record-field-group]')?.getAttribute('aria-label') || 'Other details';
                if (!stageFacts.has(groupName)) stageFacts.set(groupName, new Map());
                const groupFacts = stageFacts.get(groupName);
                const existing = groupFacts.get(heading);
                groupFacts.set(heading, {
                    field: existing?.issue ? existing.field : field,
                    value: [existing?.value, value].filter(Boolean).join(', '),
                    issue: existing?.issue || issue,
                });
            }
            const issues = facts.flatMap(stage => [...stage.values()]
                .flatMap(group => [...group.values()].filter(fact => fact.issue)));
            const missing = issues.length;
            const summary = document.createElement('p');
            summary.className = 'record-review-summary';
            summary.dataset.state = missing ? 'incomplete' : 'ready';
            summary.textContent = missing
                ? missing + (missing === 1 ? ' field needs attention.' : ' fields need attention.')
                : 'Check these details before submitting.';
            review.replaceChildren(summary, ...facts.map((groups, index) => {
                const section = document.createElement('section');
                section.className = 'record-review-section';
                const heading = document.createElement('h3');
                heading.textContent = stages[index].querySelector('h2').textContent.trim();
                section.append(heading);
                for (const [name, entries] of groups) {
                    const groupHeading = document.createElement('h4');
                    groupHeading.className = 'record-review-group-heading';
                    groupHeading.textContent = name;
                    const list = document.createElement('dl');
                    list.className = 'record-intake-review';
                    for (const [label, {field, value, issue}] of entries) {
                        const item = document.createElement('div');
                        if (issue) item.dataset.missing = '';
                        const title = document.createElement('dt');
                        const detail = document.createElement('dd');
                        title.textContent = label;
                        detail.textContent = value || 'Required';
                        const edit = document.createElement('button');
                        edit.type = 'button';
                        edit.className = 'record-review-edit';
                        edit.textContent = issue ? 'Fix field' : 'Edit';
                        edit.setAttribute('aria-label', (issue ? 'Fix ' : 'Edit ') + label);
                        edit.addEventListener('click', () => revealField(field));
                        item.append(title, detail);
                        if (issue && issue !== detail.textContent) {
                            const error = document.createElement('dd');
                            error.className = 'record-field-error';
                            error.textContent = issue;
                            item.append(error);
                        }
                        item.append(edit);
                        list.append(item);
                    }
                    section.append(groupHeading, list);
                }
                return section;
            }));
            return issues[0];
        }

        function openStage(index, focusHeading = false) {
            activeStage = index;
            form.dataset.recordStageIndex = String(index);
            step.textContent = `Step ${index + 1} of ${stages.length}`;
            recordTitle.textContent = index ? (form.querySelector('[data-record-title]') || form.elements.namedItem('title'))?.value.trim() || '' : '';
            recordTitle.hidden = !recordTitle.textContent;
            stages.forEach((stage, stageIndex) => {
                const active = stageIndex === index;
                stage.hidden = !active;
                if (active) stageButtons[stageIndex].setAttribute('aria-current', 'step');
                else stageButtons[stageIndex].removeAttribute('aria-current');
            });
            const reviewing = index === stages.length - 1;
            previous.hidden = index === 0;
            next.hidden = reviewing;
            next.textContent = index === 0 ? 'Continue' : 'Review';
            submitArea.hidden = !reviewing;
            submit.disabled = !reviewing;
            if (reviewing) recordFacts();
            if (focusHeading) {
                const heading = stages[index].querySelector('h2');
                heading.tabIndex = -1;
                heading.style.scrollMarginTop = `${formNavigation.offsetHeight + (parseFloat(formNavigation.style.top) || 0) + 14}px`;
                heading.focus();
            }
        }

        function revealField(field) {
            const index = stages.indexOf(field.closest('[data-record-stage]'));
            if (index < 0) return;
            openStage(index);
            if ((field._sharedDatePicker?.editor || field._flatpickr?.altInput)) {
                (field._sharedDatePicker?.editor || field._flatpickr.altInput).focus();
            } else if (field.matches('.email-reminder-source')) {
                field.nextElementSibling?.querySelector('input:enabled')?.focus();
            } else if (field.type === 'hidden' && field.matches('[data-record-review-field]')) {
                field.parentElement.querySelector('button, input[type="button"]')?.focus();
            } else if (field.classList.contains('rf-choice-source')) {
                field.nextElementSibling?.querySelector('button[tabindex="0"]:enabled')?.focus();
            } else if (field.classList.contains('select2-hidden-accessible')) {
                field.nextElementSibling?.querySelector('.select2-selection')?.focus();
            } else {
                const editor = field.nextElementSibling?.querySelector('[contenteditable="true"]');
                (editor || field).focus();
            }
        }

        previous.addEventListener('click', () => openStage(activeStage - 1, true));
        next.addEventListener('click', () => openStage(activeStage + 1, true));
        form.addEventListener('record-intake-draft-restored', event => {
            const index = event.detail?.stage;
            if (Number.isInteger(index) && index >= 0 && index < stages.length) openStage(index, true);
            else if (activeStage === stages.length - 1) recordFacts();
        });
        function showFieldError(field, message) {
            const stage = field.closest('[data-record-stage]');
            if (!stage) return;
            stage.querySelector('[data-record-validation-message]')?.remove();
            const notice = document.createElement('p');
            notice.className = 'alert alert-danger';
            notice.dataset.recordValidationMessage = '';
            notice.setAttribute('role', 'alert');
            notice.textContent = message;
            const group = field.closest('.form-group');
            (group || stage.querySelector('h2')?.closest('.cgbod-section-heading'))?.append(notice);
            if (!notice.isConnected) stage.prepend(notice);
            field.addEventListener('change', () => notice.remove(), {once: true});
        }

        form.addEventListener('submit', event => {
            const invalid = recordFacts();
            if (invalid) {
                event.preventDefault();
                event.stopImmediatePropagation();
                revealField(invalid.field);
                showFieldError(invalid.field, invalid.issue);
            }
        }, true);
        form.addEventListener('record-intake-reveal', event => revealField(event.target));
        form.addEventListener('invalid', event => {
            if (handledInvalid) {
                event.preventDefault();
                return;
            }
            handledInvalid = true;
            revealField(event.target);
            const label = event.target.labels?.[0]?.textContent.trim().replace(/\s*(?:\*|\(optional\))\s*$/i, '');
            showFieldError(event.target, label ? label + '. ' + event.target.validationMessage : event.target.validationMessage);
            setTimeout(() => { handledInvalid = false; }, 0);
        }, true);
        openStage(0);
    }

    window.openRecordAttachmentUpload = function (url) {
        const alert = window.Swal;
        const fields = [
            ['record-action-files', 'Action files', 'fileToUpload[]'],
            ['record-issue-files', 'Issue files', 'fileToUpload1[]'],
        ];
        return alert.fire({
            title: 'Add attachments',
            customClass: {popup: 'record-attachment-dialog'},
            html: fields.map(([id, label, name]) => `
                <div class="record-attachment-field">
                    <label for="${id}">${label}</label>
                    <input id="${id}" name="${name}" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.avif,.pdf,.doc,.docx,.xlsx,.xls,.csv" multiple>
                </div>`).join(''),
            showCancelButton: true,
            confirmButtonText: 'Upload',
            buttonsStyling: false,
            reverseButtons: true,
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !alert.isLoading(),
            preConfirm: async () => {
                const data = new FormData();
                for (const [id, , name] of fields) {
                    for (const file of document.getElementById(id).files) data.append(name, file);
                }
                if (!Array.from(data.keys()).length) {
                    alert.showValidationMessage('Choose at least one file.');
                    return false;
                }
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: data
                    });
                    const result = await response.json().catch(() => null);
                    if (!response.ok || !Number.isInteger(result?.uploaded) || result.uploaded < 1) {
                        const validation = Object.values(result?.errors || {})[0]?.[0];
                        const message = response.status === 413 ? 'The files are too large. Try fewer or smaller files.'
                            : response.status === 419 ? 'Your session has expired. Refresh the page and try again.'
                            : 'The server did not confirm the upload. Check the record before retrying.';
                        alert.showValidationMessage(validation || message);
                        return false;
                    }
                    return true;
                } catch {
                    alert.showValidationMessage('Upload failed. Try again.');
                    return false;
                }
            }
        }).then(result => {
            if (result.isConfirmed || result.value === true) return alert.fire({title: 'Attachments uploaded', icon: 'success'});
        });
    };

    const actionTableSelector = 'table[id^="root_cause_table"], table:has(> tbody[id^="dynamictable"])';
    const rootCauseField = 'textarea[name^="rootcause"][name$="[]"]';
    const correctiveActionField = 'textarea[name^="correctiveaction"][name$="[]"]';
    const actionFields = rootCauseField + ', ' + correctiveActionField;

    function prepareActionRows(table) {
        if (table.classList.contains('corrective-action-work-table') || table.classList.contains('record-action-cards') || !table.querySelector(actionFields)) return;
        const headings = [...(table.tHead?.rows[0]?.cells || [])].map(cell => cell.textContent.trim().replace(/\s+/g, ' '));
        const body = table.tBodies[0];
        if (headings.length < 4 || !body) return;
        table.classList.add('record-action-cards');

        function updateRows() {
            [...body.rows].forEach((row, index) => {
                if (!row.querySelector(actionFields) || row.dataset.recordActionReady) return;
                row.dataset.recordActionReady = 'true';
                [...row.cells].forEach((cell, column) => {
                    const heading = headings[column];
                    if (!heading || column === 0) return;
                    cell.dataset.recordActionLabel = heading;
                    cell.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach(field => {
                        if (!field.labels?.length && !field.hasAttribute('aria-label') && !field.hasAttribute('aria-labelledby')) {
                            field.setAttribute('aria-label', heading);
                        }
                    });
                });
                const toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'record-action-toggle';
                toggle.setAttribute('aria-label', 'Toggle corrective action');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.addEventListener('click', () => {
                    const collapsed = row.classList.toggle('record-action-collapsed');
                    toggle.setAttribute('aria-expanded', String(!collapsed));
                });
                const summary = document.createElement('span');
                summary.className = 'record-action-summary';
                const updateSummary = () => {
                    const action = row.querySelector(correctiveActionField);
                    const rootCause = row.querySelector(rootCauseField);
                    summary.dataset.actionSummary = action?.value.trim() || rootCause?.value.trim() || 'Action ' + (index + 1);
                };
                updateSummary();
                row.addEventListener('input', updateSummary);
                row.cells[0].prepend(toggle);
                row.cells[0].append(summary);
            });
        }

        table.addEventListener('invalid', event => {
            const row = event.target.closest('tr');
            if (!row?.classList.contains('record-action-collapsed')) return;
            row.classList.remove('record-action-collapsed');
            row.querySelector('.record-action-toggle')?.setAttribute('aria-expanded', 'true');
        }, true);
        new MutationObserver(updateRows).observe(body, {childList: true});
        updateRows();
    }

    if (window.jQuery?.fn.dataTable) {
        const $ = window.jQuery;
        const toolbars = new WeakMap();
        const aiButton = document.querySelector('[data-record-table-ai]');
        const tableActionSources = [
            ...(aiButton ? [aiButton] : []),
            ...document.querySelectorAll('.record-workflow [data-record-table-tools]'),
            ...document.querySelectorAll('.record-workflow [data-record-table-actions]')
        ].map(element => {
            const origin = document.createComment('Register toolbar control');
            element.before(origin);
            return {element, origin, hidden: element.hidden};
        });
        const registerTables = [...document.querySelectorAll('.record-workflow .record-register-table')];
        const registerColumnName = head => (head.dataset.columnLabel || head.dataset.columnName ||
            head.querySelector('select option')?.textContent || head.textContent).replace(/\s*[⏷▼▾▽⌄]\s*$/u, '').trim();
        function registerCellText(cell) {
            const copy = cell?.cloneNode(true);
            copy?.querySelectorAll('.modal, .dropdown-menu, .d-none, [hidden], .sr-only, button, select, input, .tag-style')
                .forEach(node => node.remove());
            return copy?.textContent.trim().replace(/\s+/g, ' ') || '';
        }
        document.addEventListener('click', event => {
            document.querySelectorAll('.record-table-toolbar[data-operational-toolbar] .register-menu[open]').forEach(menu => {
                if (!menu.contains(event.target)) menu.open = false;
            });
        });

        function placeToolbarActions() {
            let activeActions;
            for (const table of registerTables) {
                const entry = toolbars.get(table);
                if (!entry) continue;
                const pane = table.closest('.tab-pane');
                const active = !pane || pane.classList.contains('active');
                entry.toolbar.hidden = !active;
                if (active) activeActions ??= entry.actions;
            }
            for (const {element, origin, hidden} of tableActionSources) {
                if (activeActions) {
                    if (element.parentElement !== activeActions) {
                        if (element === aiButton) activeActions.prepend(element);
                        else activeActions.append(element);
                    }
                    element.hidden = false;
                } else if (element.previousSibling !== origin) {
                    origin.after(element);
                    element.hidden = hidden;
                }
            }
        }

        const aiDialog = document.querySelector('[data-register-ai-endpoint]');
        aiDialog?.querySelector('[data-register-ai-run]').addEventListener('click', async event => {
            const table = registerTables.find(candidate => toolbars.get(candidate)?.actions.contains(aiButton));
            if (!table) return;
            const api = $(table).DataTable();
            const rows = api.rows({search: 'applied', order: 'applied'});
            const status = aiDialog.querySelector('[data-register-ai-status]');
            const results = aiDialog.querySelector('[data-register-ai-results]');
            results.replaceChildren();

            const columns = {};
            api.columns().every(function () {
                const key = this.header().dataset.recordAiColumn;
                if (key) columns[key] = this.index();
            });
            const readCell = (row, key) => {
                if (columns[key] === undefined) return '';
                return registerCellText(api.cell(row, columns[key]).node()).slice(0, 190);
            };
            const records = rows.indexes().toArray().slice(0, 50).map(row => {
                const owner = readCell(row, 'owner');
                const rating = readCell(row, 'rating');
                return {
                    id: readCell(row, 'reference') || api.row(row).node()?.dataset.recordId || '',
                    name: readCell(row, 'title') || null,
                    rating: /^(high|moderate|medium|low)$/i.test(rating)
                        ? {high: 'High', moderate: 'Moderate', medium: 'Moderate', low: 'Low'}[rating.toLowerCase()] : null,
                    stage: readCell(row, 'stage') || null,
                    owner_assigned: columns.owner === undefined ? null : !!owner && !/^(-|—|unassigned|not assigned)$/i.test(owner)
                };
            }).filter(record => record.id);
            if (!records.length) {
                status.textContent = 'No matching records to review.';
                return;
            }

            const run = event.currentTarget;
            run.disabled = true;
            status.textContent = 'Reviewing matching records…';
            try {
                const response = await fetch(aiDialog.dataset.registerAiEndpoint, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({total_matching: api.page.info().recordsDisplay, records})
                });
                if (!response.ok) throw new Error('Review failed');
                const {review, scope, notice} = await response.json();
                status.textContent = 'Reviewed ' + scope.reviewed + ' of ' + scope.total_matching + ' matching records.';
                if (notice) status.append(' ' + notice);
                const summary = document.createElement('p');
                summary.textContent = review.summary;
                results.append(summary);
                for (const [field, title] of Object.entries({gaps: 'Gaps', proposed_controls: 'Follow-up checks', questions: 'Review questions'})) {
                    if (!review[field]?.length) continue;
                    const heading = document.createElement('h3');
                    heading.textContent = title;
                    const list = document.createElement('ul');
                    review[field].forEach(item => {
                        const entry = document.createElement('li');
                        entry.textContent = item;
                        list.append(entry);
                    });
                    results.append(heading, list);
                }
            } catch {
                status.textContent = 'AI review is unavailable. Try again or contact your administrator.';
            } finally {
                run.disabled = false;
            }
        });

        const ratingPatterns = {High: '^High$', Moderate: '^(Moderate|Medium)$', Low: '^Low$'};
        function buildRatingFacets(api, columnIndex, noun) {
            const column = api.column(columnIndex);
            const group = document.createElement('nav');
            group.className = 'register-rating-tabs';
            group.setAttribute('aria-label', 'Rating filters');
            const items = Object.entries({'': 'All ' + noun, High: 'High', Moderate: 'Moderate', Low: 'Low'})
                .map(([rating, title]) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'register-summary-card';
                    button.dataset.tone = rating || 'all';
                    const label = document.createElement('span');
                    label.className = 'register-summary-label';
                    label.textContent = title;
                    const count = document.createElement('strong');
                    button.append(label, count);
                    group.append(button);
                    button.addEventListener('click', () => {
                        const select = column.header().querySelector('select');
                        if (select) {
                            const option = [...select.options].find(item => item.textContent.trim() === rating);
                            select.selectedIndex = option ? option.index : 0;
                        }
                        column.search(ratingPatterns[rating] || '', true, false).draw();
                        window.ModuleColumnFilters?.refresh();
                    });
                    return {rating, button, count};
                });
            function update() {
                const counts = {High: 0, Moderate: 0, Low: 0};
                column.nodes().toArray().forEach(cell => {
                    const label = (cell.querySelector('.server-rating, .status, .badge-class') || cell).textContent.trim();
                    const rating = label === 'Medium' ? 'Moderate' : label;
                    if (Object.prototype.hasOwnProperty.call(counts, rating)) counts[rating]++;
                });
                const query = column.search();
                for (const {rating, button, count} of items) {
                    count.textContent = (rating ? counts[rating] : api.rows().count()).toLocaleString();
                    button.setAttribute('aria-pressed', String(rating
                        ? query === ratingPatterns[rating] || query === '^' + rating + '$' || query === rating
                        : !query));
                }
            }
            return {group, update};
        }
        function buildCorrectiveTypeFacets(api, columnIndex, noun) {
            const column = api.column(columnIndex);
            const select = column.header().querySelector('select');
            const types = new Map([...select?.options || []].filter(option => option.value)
                .map(option => [option.value, {count: 0}]));
            column.nodes().toArray().forEach(cell => {
                const chip = cell.querySelector('[data-corrective-type]');
                if (!chip) return;
                const name = chip.textContent.trim();
                const type = types.get(name) || {count: 0};
                type.count++;
                type.color = chip.style.getPropertyValue('--record-badge-ink');
                type.background = chip.style.getPropertyValue('--record-badge-bg');
                types.set(name, type);
            });

            const group = document.createElement('nav');
            group.className = 'register-rating-tabs';
            group.setAttribute('aria-label', 'Corrective action type filters');
            const items = [['', {count: api.rows().count()}], ...types].map(([name, type]) => {
                const query = name ? '^' + $.fn.dataTable.util.escapeRegex(name) + '$' : '';
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'register-summary-card';
                button.dataset.tone = name ? 'status' : 'all';
                const label = document.createElement('span');
                label.className = 'register-summary-label';
                label.textContent = name || 'All ' + noun;
                const count = document.createElement('strong');
                count.textContent = type.count.toLocaleString();
                if (type.color) {
                    count.style.color = type.color;
                    count.style.backgroundColor = type.background;
                }
                button.append(label, count);
                button.addEventListener('click', () => {
                    const currentSelect = column.header().querySelector('select');
                    if (currentSelect) currentSelect.value = name;
                    column.search(query, true, false, false).draw();
                    window.ModuleColumnFilters?.refresh();
                });
                group.append(button);
                return {button, query};
            });
            return {group, update: () => items.forEach(({button, query}) => {
                button.setAttribute('aria-pressed', String(column.search() === query));
            })};
        }

        const filterableOperationalColumns = /^(department|division|subdivision|type|type of drill|drill type|location|frequency|drill frequency|calibration frequency|status|category|investigation lead|process stage|corrective action status|implementation status|incident date|date of drill|drill date|date of last drill|last drill date|next drill date|date of calibration|calibration date|next calibration due|due ?date|target date|rating)$/i;

        function operationalColumnFilter(column, name, heading) {
            const values = new Map();
            const cache = column.cache('search').toArray();
            column.nodes().toArray().forEach((cell, index) => {
                const label = registerCellText(cell);
                const cached = String(cache[index] ?? label).trim();
                if (!label || /^[-—]+$/.test(label)) return;
                if (!values.has(label)) values.set(label, new Set());
                values.get(label).add(cached);
            });
            const select = document.createElement('select');
            select.className = 'headingselect';
            select.setAttribute('aria-label', 'Filter by ' + name);
            select.add(new Option(name, ''));
            const queries = new Map();
            [...values].sort(([a], [b]) => a.localeCompare(b, undefined, {numeric: true})).forEach(([label, patterns]) => {
                const pattern = [...patterns].map(value => $.fn.dataTable.util.escapeRegex(value)).join('|');
                queries.set(label, '^\\s*(?:' + pattern + ')\\s*$');
                select.add(new Option(label, label));
            });
            const sync = () => {
                const query = column.search();
                select.value = [...queries].find(([, pattern]) => pattern === query)?.[0] || '';
            };
            sync();
            select.addEventListener('click', event => event.stopPropagation());
            select.addEventListener('change', () => column.search(queries.get(select.value) || '', true, false).draw());
            heading.dataset.columnLabel = name;
            heading.replaceChildren(select);
            return {column, select, sync};
        }

        function operationalStatusFacets(api, noun, status) {
            const group = document.createElement('nav');
            group.className = 'register-rating-tabs';
            group.setAttribute('aria-label', 'Register status filters');
            const choices = status ? [...status.select.options].slice(1) : [];
            const counts = new Map();
            status?.column.nodes().toArray().forEach(cell => {
                const text = registerCellText(cell);
                counts.set(text, (counts.get(text) || 0) + 1);
            });
            choices.sort((a, b) => counts.get(b.textContent) - counts.get(a.textContent));
            const items = [{textContent: 'All ' + noun, value: ''}, ...choices.slice(0, 4)].map(choice => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'register-summary-card';
                button.dataset.tone = !choice.value ? 'all' : /^(High|Moderate|Low)$/.test(choice.textContent) ? choice.textContent : 'status';
                const label = document.createElement('span');
                label.className = 'register-summary-label';
                label.textContent = choice.textContent;
                const count = document.createElement('strong');
                count.textContent = (choice.value ? counts.get(choice.textContent) : api.rows().count()).toLocaleString();
                button.append(label, count);
                if (status) button.addEventListener('click', () => {
                    status.select.value = choice.value;
                    status.select.dispatchEvent(new Event('change', {bubbles: true}));
                });
                group.append(button);
                return {button, value: choice.value};
            });
            return {group, update: () => items.forEach(({button, value}) => {
                button.setAttribute('aria-pressed', String(value === (status?.select.value || '')));
            })};
        }

        const rowCheckbox = 'input[type="checkbox"][name="id[]"]';
        function registerChecks(api, page = 'all') {
            return api.rows({page}).nodes().toArray()
                .flatMap(row => [...row.querySelectorAll(':scope > td > ' + rowCheckbox)])
                .filter(box => !box.disabled);
        }
        window.operationalSelectedRows = selector => registerTables
            .filter(table => table.matches(selector) && $.fn.dataTable.isDataTable(table))
            .flatMap(table => registerChecks($(table).DataTable()).filter(box => box.checked));

        document.addEventListener('click', async event => {
            const button = event.target.closest('[data-calibration-delete]');
            if (!button || button.disabled) return;
            const selector = document.querySelector('#tabledata_int')
                ? '.tab-pane.active [data-operational-register]'
                : '[data-operational-register]';
            const ids = window.operationalSelectedRows(selector).map(row => row.dataset.calibrationId || row.id);
            if (!ids.length) {
                window.alert('Select at least one instrument.');
                return;
            }
            if (!window.confirm('Delete ' + ids.length + ' selected instrument(s)?')) return;
            button.disabled = true;
            try {
                const response = await $.ajax({
                    type: 'POST',
                    url: button.dataset.calibrationDelete,
                    data: {ids, _token: document.querySelector('meta[name="csrf-token"]')?.content}
                });
                location.assign(response.redirect);
            } catch (error) {
                window.alert(error.responseJSON?.message || 'Unable to delete the selected instruments.');
                button.disabled = false;
            }
        });

        function operationalSelection(api, table, toolbar) {
            const heading = api.column(0).header();
            if (!heading || registerColumnName(heading) || !registerChecks(api).length) return null;
            const current = () => registerChecks(api, 'current');
            const bar = document.createElement('div');
            bar.className = 'register-selection-bar operational-selection-bar';
            const count = document.createElement('strong');
            count.setAttribute('aria-live', 'polite');
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.textContent = 'Clear selection';
            bar.append(count, clear);
            toolbar.after(bar);

            const selectAll = heading.querySelector('input') || document.createElement('input');
            selectAll.type = 'checkbox';
            selectAll.setAttribute('aria-label', 'Select all rows on this page');
            heading.append(selectAll);
            const update = () => {
                const checks = current();
                const selected = checks.filter(box => box.checked).length;
                selectAll.checked = !!checks.length && selected === checks.length;
                selectAll.indeterminate = selected > 0 && selected < checks.length;
                selectAll.disabled = !checks.length;
                const total = registerChecks(api).filter(box => box.checked).length;
                count.textContent = total + ' selected' + (total > selected ? ' · Includes rows on other pages' : '');
                bar.hidden = !total;
                table.dispatchEvent(new CustomEvent('operational-selection-change', {bubbles: true}));
            };
            clear.addEventListener('click', () => {
                registerChecks(api).forEach(box => { box.checked = false; });
                update();
            });
            selectAll.addEventListener('click', event => event.stopPropagation());
            selectAll.addEventListener('change', () => {
                current().forEach(box => { box.checked = selectAll.checked; });
                update();
            });
            table.addEventListener('change', event => {
                if (event.target.matches(rowCheckbox)) update();
            });
            return update;
        }

        function operationalExportMenu(api, noun) {
            const menu = document.createElement('details');
            menu.className = 'register-menu record-operational-export';
            const toggle = document.createElement('summary');
            toggle.className = 'register-toolbar-trigger';
            toggle.innerHTML = '<i class="fa fa-download" aria-hidden="true"></i> Export <i class="fa fa-chevron-down" aria-hidden="true"></i>';
            const panel = document.createElement('div');
            panel.className = 'register-menu-body';
            const note = document.createElement('small');
            note.textContent = 'Exports the matching ' + noun + '.';
            panel.append(note);
            const title = document.querySelector('.record-workflow-header h1')?.textContent.trim() || 'Register';
            const formats = {pdf: 'PDF document', excel: 'Excel workbook', word: 'Word document', print: 'Print'};
            Object.entries(formats).forEach(([format, label]) => {
                const control = document.createElement('button');
                control.type = 'button';
                control.className = 'dropdown-item';
                control.textContent = label;
                control.addEventListener('click', () => {
                    const columns = api.columns(':visible').indexes().toArray().filter(index => {
                        const head = api.column(index).header();
                        const name = registerColumnName(head);
                        return name && !/^(actions?|view|quick view)$/i.test(name);
                    });
                    const table = document.createElement('table');
                    table.setAttribute('border', '1');
                    const header = table.createTHead().insertRow();
                    columns.forEach(index => {
                        const cell = document.createElement('th');
                        cell.textContent = registerColumnName(api.column(index).header());
                        header.append(cell);
                    });
                    const body = table.createTBody();
                    api.rows({search: 'applied', order: 'applied'}).indexes().toArray().forEach(row => {
                        const line = body.insertRow();
                        columns.forEach(index => {
                            line.insertCell().textContent = registerCellText(api.cell(row, index).node());
                        });
                    });
                    if (!body.rows.length) {
                        const empty = body.insertRow().insertCell();
                        empty.colSpan = columns.length || 1;
                        empty.textContent = 'No matching records.';
                    }
                    const heading = document.createElement('h1');
                    heading.textContent = title;
                    const register = api.table().node();
                    const calibrationTab = register.dataset.calibrationExportTab;
                    let exportOptions;
                    let context = '';
                    if (calibrationTab) {
                        const scope = Object.entries(JSON.parse(register.dataset.calibrationExportFilters || '{}'));
                        if (api.search()) scope.push(['Search', api.search()]);
                        api.columns().every(function () {
                            const selected = this.header().querySelector('select')?.selectedOptions[0];
                            if (selected?.value && this.search()) scope.push([registerColumnName(this.header()), selected.textContent.trim()]);
                        });
                        const summary = document.createElement('p');
                        summary.textContent = scope.length
                            ? 'Filters applied: ' + scope.map(([name, value]) => name + ' = ' + value).join(' · ')
                            : 'Filters applied: None';
                        heading.textContent = calibrationTab + ' register';
                        context = summary.outerHTML;
                        exportOptions = {title: heading.textContent, scope: summary.textContent};
                    }
                    const content = heading.outerHTML + context + table.outerHTML;
                    const branding = window.CGBODExportBranding;
                    if (format === 'pdf' && !calibrationTab) {
                        const form = document.querySelector('[data-operational-pdf]');
                        form.elements.operational_register.value = content;
                        form.requestSubmit();
                    } else if (format === 'print') {
                        const printWindow = window.open('', '_blank', 'width=1100,height=800');
                        if (printWindow) {
                            printWindow.opener = null;
                            printWindow.document.open();
                            printWindow.document.write(branding.html(content));
                            printWindow.document.close();
                            const print = () => { printWindow.focus(); printWindow.print(); };
                            if (printWindow.document.readyState === 'complete') print();
                            else printWindow.addEventListener('load', print, {once: true});
                        }
                    } else {
                        branding[format](table.outerHTML, exportOptions);
                    }
                    menu.open = false;
                });
                panel.append(control);
            });
            menu.append(toggle, panel);
            return menu;
        }

        const updateToolbar = table => {
            if (!$.fn.dataTable.isDataTable(table)) return;
            const api = $(table).DataTable();
            const count = [...document.querySelectorAll('[data-record-table-count]')]
                .find(element => element.dataset.recordTableCount === table.id);
            const displayed = api.page.info().recordsDisplay;
            if (count) count.textContent = String(displayed);

            const wrapper = api.table().container();
            const search = toolbars.get(table)?.search || wrapper.querySelector('.dataTables_filter input');
            if (!search) return;
            if (!toolbars.has(table)) {
                const toolbar = document.createElement('div');
                toolbar.className = 'record-table-toolbar';
                const filter = search.closest('.dataTables_filter');
                const length = wrapper.querySelector('.dataTables_length');
                const previousRow = filter.closest('.row');
                const label = search.closest('label');
                const icon = document.createElement('i');
                icon.className = 'fa fa-search';
                icon.setAttribute('aria-hidden', 'true');
                search.before(icon);

                const opportunity = table.hasAttribute('data-opportunity-register');
                const module = document.querySelector('.record-workflow-header nav')?.getAttribute('aria-label');
                const operationalName = table.dataset.operationalRegister;
                if (operationalName) toolbar.dataset.operationalToolbar = '';
                if (operationalName && label) {
                    [...label.childNodes].filter(node => node.nodeType === Node.TEXT_NODE).forEach(node => node.remove());
                }
                const noun = operationalName || (table.hasAttribute('data-customer-register') ? 'customers' : opportunity ? 'opportunities' : module === 'Customer Complaint Handling' ? 'complaints' : module === 'Corrective Action' ? 'corrective actions' : 'records');
                search.placeholder = opportunity ? 'Search opportunities, IDs, or owners…' :
                    operationalName ? 'Search ' + noun + ' or IDs…' : 'Search ' + noun + '…';
                search.autocomplete = 'off';
                if (operationalName) {
                    const syncSearch = () => {
                        if (api.search() !== search.value) api.search(search.value).draw();
                    };
                    search.addEventListener('input', syncSearch);
                    search.addEventListener('search', syncSearch);
                }
                search.setAttribute('aria-label', 'Search ' + noun);

                const clear = document.createElement('button');
                clear.type = 'button';
                clear.className = 'btn btn-outline-primary record-clear-filters';
                clear.dataset.clearRecordFilters = '';
                clear.textContent = 'Clear filters';
                clear.addEventListener('click', () => {
                    for (const select of table.querySelectorAll('thead select')) select.selectedIndex = 0;
                    for (const check of table.querySelectorAll('thead .cke-filter:checked')) check.checked = false;
                    search.value = '';
                    api.search('');
                    api.columns().search('');
                    if (operationalName) {
                        const url = new URL(location.href);
                        if (url.searchParams.has('q')) {
                            url.searchParams.delete('q');
                            history.replaceState(history.state, '', url);
                        }
                    }
                    api.draw();
                    window.ModuleColumnFilters?.refresh();
                    search.focus();
                });
                const options = document.createElement('div');
                options.className = 'record-table-options';
                let ratingColumn;
                let operationalStatus;
                const columnFilters = [];
                api.columns().every(function () {
                    const head = this.header();
                    if (!head || !this.visible()) return;
                    if (head.classList.contains('d-none') && !operationalName) return;
                    const name = registerColumnName(head);
                    const operationalRating = operationalName && (head.hasAttribute('data-record-rating') || /^(risk rating|rating)$/i.test(name));
                    if (opportunity ? /^positive impact$/i.test(name) : operationalName ? operationalRating : /^type$/i.test(name)) ratingColumn = this.index();
                    if (!head.dataset.recordColumn && /^(id|complaint id|reference)$/i.test(name)) head.dataset.recordColumn = 'reference';
                    if (/^(title|incident title|subject|opportunity|complaint (title|name)|emergency situation|emergency scenario|type of drill|drill type)$/i.test(name)) head.dataset.recordColumn = 'title';
                    if (head.dataset.recordColumn) head.dataset.recordAiColumn = head.dataset.recordColumn;
                    if (/^process stage$/i.test(name) || operationalName && /^status$/i.test(name)) head.dataset.recordAiColumn = 'stage';
                    if (/^(responsible person|responsibility|responsible|owner)$/i.test(name)) head.dataset.recordAiColumn = 'owner';
                    if (ratingColumn === this.index()) head.dataset.recordAiColumn = 'rating';
                    if (/^(action status|action progress|process stage|quick view|actions)$/i.test(name)) head.dataset.recordColumn = 'workflow';
                    if (operationalName && !head.dataset.recordAiColumn && /^(report no\.?|report number|issue id)$/.test(name.toLowerCase())) {
                        head.dataset.recordColumn = 'legacy-reference';
                    }
                    if (operationalName && (head.hasAttribute('data-record-column-filter') || filterableOperationalColumns.test(name)) && !head.querySelector('select, .filter-container')) {
                        const filter = operationalColumnFilter(this, name, head);
                        columnFilters.push(filter);
                        if (operationalRating || !operationalStatus && /^(status|process stage)$/i.test(name)) operationalStatus = filter;
                    }
                });
                if (length) {
                    const control = length.querySelector('select');
                    if (control) {
                        control.classList.remove('custom-select', 'custom-select-sm', 'form-control', 'form-control-sm');
                        const rowsLabel = document.createElement('label');
                        rowsLabel.append('Rows', control);
                        length.replaceChildren(rowsLabel);
                        control.setAttribute('aria-label', 'Rows per page');
                    }
                    options.append(length);
                }
                toolbar.append(filter);
                if (operationalName) options.prepend(clear);
                else toolbar.append(clear);
                const actions = document.createElement('div');
                actions.className = 'record-toolbar-actions';
                if (operationalName) {
                    const columns = document.createElement('details');
                    columns.className = 'register-menu record-operational-columns';
                    const toggle = document.createElement('summary');
                    toggle.className = 'register-toolbar-trigger';
                    toggle.innerHTML = 'Columns <i class="fa fa-chevron-down" aria-hidden="true"></i>';
                    const panel = document.createElement('div');
                    panel.className = 'register-menu-body module-column-choices';
                    api.columns().every(function () {
                        const header = this.header();
                        const name = registerColumnName(header);
                        if (header.hasAttribute('data-record-serial') || header.dataset.recordColumn === 'reference' ||
                            header.hasAttribute('data-record-instrument-number') || header.hasAttribute('data-record-legacy-reference') || !name || /^(actions?|view|quick view)$/i.test(name)) return;
                        const label = document.createElement('label');
                        const choice = document.createElement('input');
                        choice.type = 'checkbox';
                        choice.checked = this.visible();
                        choice.addEventListener('change', () => this.visible(choice.checked));
                        label.append(choice, name.trim());
                        panel.append(label);
                    });
                    if (panel.children.length) {
                        columns.append(toggle, panel);
                        actions.append(columns);
                    }
                    if (document.querySelector('[data-operational-pdf]')) actions.append(operationalExportMenu(api, noun));
                }
                if (tableActionSources.length || actions.childElementCount) toolbar.append(actions);
                const facets = operationalName ? operationalStatusFacets(api, noun, operationalStatus) :
                    ratingColumn === undefined ? null : module === 'Corrective Action'
                        ? buildCorrectiveTypeFacets(api, ratingColumn, noun)
                        : buildRatingFacets(api, ratingColumn, noun);
                if (facets) toolbar.append(facets.group);
                toolbar.append(options);
                const pane = table.closest('.tab-pane');
                const scrollArea = table.closest('.table-responsive, .table-responsive-2, .scrollable');
                if (table.closest('.record-workflow-connected') && !table.closest('.dataTables_scrollBody')) {
                    const viewport = document.createElement('div');
                    viewport.className = 'record-register-viewport';
                    viewport.tabIndex = 0;
                    viewport.setAttribute('role', 'region');
                    viewport.setAttribute('aria-label', 'Register table');
                    table.before(viewport);
                    viewport.append(table);
                    scrollArea?.classList.add('record-register-table-container');
                    toolbar.classList.add('record-register-table-toolbar');
                }
                if (pane?.parentElement.matches('.record-register-tabs')) {
                    pane.parentElement.before(toolbar);
                } else if (scrollArea?.contains(wrapper)) {
                    scrollArea.before(toolbar);
                } else {
                    wrapper.prepend(toolbar);
                }
                if (previousRow && previousRow !== wrapper && !previousRow.querySelector('table, input, button, select, a') && !previousRow.textContent.trim()) {
                    previousRow.remove();
                }
                label?.classList.add('record-table-search');
                const selection = operationalName ? operationalSelection(api, table, toolbar) : null;
                toolbars.set(table, {clear, facets, toolbar, actions, columnFilters, selection, search});
                placeToolbarActions();
                const initialQuery = operationalName && new URLSearchParams(location.search).get('q');
                if (initialQuery) {
                    search.value = initialQuery;
                    queueMicrotask(() => api.search(initialQuery).draw());
                }
            }
            const {clear, facets, columnFilters, selection} = toolbars.get(table);
            selection?.();
            columnFilters.forEach(filter => filter.sync());
            facets?.update();
            clear.hidden = !api.search() && !api.columns().search().toArray().some(Boolean);
        };
        $(document).on('shown.bs.tab', placeToolbarActions);
        registerTables.forEach(table => {
            $(table).on('draw.dt.recordToolbar init.dt.recordToolbar', () => updateToolbar(table));
            updateToolbar(table);
        });
    }

    const rowActionTrigger = '.record-workflow .record-register-table .register-action-menu';
    const enabledRowAction = '.dropdown-item:not(:disabled, .disabled, .disabled-link, [aria-disabled="true"])';
    let openRowAction = null;

    function closeRowAction(restoreFocus = false) {
        if (!openRowAction) return;
        const {trigger, menu} = openRowAction;
        openRowAction = null;
        if (menu.hasAttribute('popover')) menu.hidePopover?.();
        menu.classList.remove('show');
        trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus && trigger.isConnected) trigger.focus({preventScroll: true});
    }

    document.addEventListener('click', event => {
        const trigger = event.target.closest(rowActionTrigger);
        if (!trigger) return;
        const menu = trigger.parentElement.querySelector(':scope > .dropdown-menu');
        if (!menu) return;

        event.preventDefault();
        event.stopPropagation();
        const wasOpen = openRowAction?.trigger === trigger;
        closeRowAction();
        if (wasOpen || !menu.children.length) return;

        if (menu.showPopover) menu.setAttribute('popover', 'manual');
        menu.classList.add('record-row-menu', 'show');
        const anchor = trigger.getBoundingClientRect();
        menu.style.setProperty('--record-menu-left', '0px');
        menu.style.setProperty('--record-menu-top', '0px');
        menu.showPopover?.();
        const left = Math.max(8, Math.min(innerWidth - menu.offsetWidth - 8, anchor.right - menu.offsetWidth));
        const below = anchor.bottom + menu.offsetHeight + 12 <= innerHeight;
        const top = below ? anchor.bottom + 4 : Math.max(8, anchor.top - menu.offsetHeight - 4);
        menu.style.setProperty('--record-menu-left', left + 'px');
        menu.style.setProperty('--record-menu-top', top + 'px');
        trigger.setAttribute('aria-expanded', 'true');
        openRowAction = {trigger, menu};
        if (event.detail === 0) menu.querySelector(enabledRowAction)?.focus({preventScroll: true});
    }, true);
    document.addEventListener('click', event => {
        if (!openRowAction) return;
        if (!openRowAction.menu.contains(event.target) || event.target.closest('.dropdown-item')) closeRowAction();
    });
    document.addEventListener('keydown', event => {
        if (openRowAction && event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closeRowAction(true);
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        const trigger = event.target.closest(rowActionTrigger);
        if (!trigger && !openRowAction?.menu.contains(event.target)) return;
        event.preventDefault();
        event.stopPropagation();
        if (trigger && openRowAction?.trigger !== trigger) trigger.click();
        if (!openRowAction) return;
        const items = [...openRowAction.menu.querySelectorAll(enabledRowAction)];
        const step = event.key === 'ArrowDown' ? 1 : -1;
        const current = items.indexOf(event.target);
        const next = current === -1 ? (step === 1 ? 0 : items.length - 1) : (current + step + items.length) % items.length;
        items[next]?.focus();
    }, true);
    document.addEventListener('focusin', event => {
        if (openRowAction && event.target !== openRowAction.trigger && !openRowAction.menu.contains(event.target)) closeRowAction();
    });
    window.addEventListener('resize', () => closeRowAction());
    document.addEventListener('scroll', event => {
        if (openRowAction && !openRowAction.menu.contains(event.target)) closeRowAction();
    }, true);
    window.jQuery?.(document).on('preDraw.dt', '.record-workflow .record-register-table', () => closeRowAction());

    const closureEvidence = document.querySelector('[data-record-closure-evidence]');
    if (closureEvidence) {
        const closeIssue = document.querySelector('button#closeissuebtn');
        const closeComplaint = document.querySelector('a#closecomplaint');
        closureEvidence.addEventListener('change', () => {
            const outcome = closureEvidence.querySelector('[name="effectiveness"]').value;
            const customer = closureEvidence.querySelector('[name="customer_outcome"]')?.value;
            const followUp = outcome === 'ineffective' || customer === 'disputed';
            if (closeIssue) closeIssue.textContent = followUp ? 'Return for follow-up' : 'Close issue';
            if (closeComplaint) closeComplaint.textContent = followUp ? 'Keep open for follow-up' : 'Close complaint';
            if (customer) {
                for (const name of ['customer_channel', 'customer_response_date']) {
                    const field = closureEvidence.querySelector('[name="' + name + '"]');
                    field.required = customer !== 'not_sent';
                    field.disabled = customer === 'not_sent';
                }
            }
        });
    }

    document.querySelectorAll('.record-detail-navigation a').forEach(link => {
        if (!document.getElementById(link.hash.slice(1))) link.hidden = true;
    });
    document.querySelectorAll('[data-record-intake]').forEach(prepareIntake);
    document.querySelectorAll('.record-workflow').forEach(workflow => {
        workflow.querySelectorAll(actionTableSelector).forEach(prepareActionRows);
        new MutationObserver(records => {
            for (const record of records) {
                for (const node of record.addedNodes) {
                    if (!(node instanceof Element)) continue;
                    const table = node.closest(actionTableSelector);
                    if (table) prepareActionRows(table);
                    else node.querySelectorAll(actionTableSelector).forEach(prepareActionRows);
                }
            }
        }).observe(workflow, {childList: true, subtree: true});
    });
})();

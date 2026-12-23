(() => {
    const script = document.currentScript;
    const workspace = document.querySelector('.safety-workspace');
    if (!workspace) return;

    const register = workspace.querySelector('[data-safety-register]');
    const $ = window.jQuery;

    function showSelectedFiles(input) {
        const feedback = document.createElement('div');
        feedback.className = 'safety-file-feedback';
        feedback.setAttribute('aria-live', 'polite');
        feedback.hidden = true;
        input.classList.add('safety-file-control');
        input.after(feedback);
        return () => {
            const files = [...input.files];
            feedback.hidden = !files.length;
            feedback.textContent = files.length === 1 ? files[0].name
                : files.length ? files.length + ' files · ' + files.map(file => file.name).join(', ') : '';
        };
    }

    const attachmentDialog = workspace.querySelector('[data-safety-attachment-dialog]');
    if (attachmentDialog) {
        const uploadForm = attachmentDialog.querySelector('form');
        const upload = uploadForm.querySelector('button[type="submit"]');
        const cancel = uploadForm.querySelector('[data-safety-attachment-cancel]');
        const closeButtons = [...uploadForm.querySelectorAll('[data-safety-attachment-close]')];
        const status = uploadForm.querySelector('[data-safety-attachment-status]');
        const files = [...uploadForm.querySelectorAll('input[type="file"]')];
        const updateFiles = files.map(showSelectedFiles);
        let opener, busy = false;

        function refreshFiles() {
            updateFiles.forEach(update => update());
            upload.disabled = busy || !files.some(input => input.files.length);
        }
        function announce(message, error = false) {
            status.textContent = message;
            status.hidden = !message;
            status.classList.toggle('is-error', error);
        }
        files.forEach(input => input.addEventListener('change', refreshFiles));
        closeButtons.forEach(button => button.addEventListener('click', () => attachmentDialog.close()));
        attachmentDialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
        attachmentDialog.addEventListener('close', () => {
            if (cancel.textContent === 'Done') {
                window.location.reload();
            } else if (opener?.isConnected) {
                opener.focus();
            }
        });
        workspace.addEventListener('click', event => {
            const button = event.target.closest('[data-safety-attachment-url]');
            if (!button || attachmentDialog.open) return;
            opener = button.closest('.safety-row-actions')?.querySelector('.register-action-menu') || button;
            uploadForm.reset();
            uploadForm.action = button.dataset.safetyAttachmentUrl;
            attachmentDialog.querySelector('[data-safety-attachment-reference]').textContent =
                button.closest('[data-safety-reference]')?.dataset.safetyReference || '';
            cancel.textContent = 'Cancel';
            announce('');
            refreshFiles();
            attachmentDialog.showModal();
            files[0].focus();
        });
        uploadForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (upload.disabled) return;
            const data = new FormData(uploadForm);
            for (const input of files) {
                if (!input.files.length) data.delete(input.name);
            }
            busy = true;
            upload.disabled = true;
            [...files, ...closeButtons].forEach(control => { control.disabled = true; });
            announce('Uploading attachments…');
            try {
                const response = await fetch(uploadForm.action, {
                    method: 'POST',
                    body: data,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': data.get('_token')
                    },
                    credentials: 'same-origin'
                });
                const result = response.headers.get('Content-Type')?.includes('application/json')
                    ? await response.json().catch(() => null) : null;
                const messages = {
                    401: 'Your session has expired. Sign in again to upload files.',
                    403: 'You do not have permission to add attachments to this record.',
                    404: 'This record is no longer available. Refresh the register.',
                    413: 'The files are too large. Try fewer or smaller files.',
                    419: 'Your session has expired. Refresh the page and try again.',
                    422: Object.values(result?.errors || {})[0]?.[0] || 'Check the selected files and try again.'
                };
                if (!response.ok || !Number.isInteger(result?.uploaded) || result.uploaded < 1) {
                    announce(messages[response.status] ||
                        'The server did not confirm the upload. Check the record before trying again.', true);
                    return;
                }
                uploadForm.reset();
                cancel.textContent = 'Done';
                announce('Attachments uploaded.');
            } catch (error) {
                announce('The connection was interrupted. Check the record before trying again.', true);
            } finally {
                busy = false;
                [...files, ...closeButtons].forEach(control => { control.disabled = false; });
                refreshFiles();
                if (cancel.textContent === 'Done') cancel.focus();
            }
        });
    }

    if (register && $ && $.fn.dataTable) {
        const viewKey = 'safety-register:v4:' + script.dataset.safetyGuard + ':' + script.dataset.safetyAccount + ':' + location.pathname + location.search;
        const tool = name => workspace.querySelector('[data-safety-' + name + ']');
        const rank = value => ({high: 3, moderate: 2, medium: 2, low: 1})[String(value).trim().toLowerCase()] || 0;
        const ratingNames = ['', 'Low', 'Moderate', 'High'];
        const checkboxSelector = 'input[type=checkbox][name="id[]"]';
        let api;

        function connect() {
            if (api) return;
            api = $(register).DataTable();
            const wrapper = api.table().container();
            const headings = api.columns().header().toArray();
            const column = name => headings.findIndex(header => header.dataset.safetyColumn === name);
            const refColumn = column('reference');
            const titleColumn = column('title');
            const ratingColumn = column('rating');
            const stageColumn = column('stage');
            const settings = api.settings()[0];
            const rows = api.rows({order: 'index'}).nodes().toArray();
            const toolbar = tool('toolbar');
            const searchInput = tool('search');
            const sort = tool('sort');
            const length = tool('length');
            const reset = tool('reset');
            toolbar.hidden = false;
            wrapper.querySelectorAll('.dataTables_filter, .dataTables_length').forEach(control => {
                control.hidden = true;
                control.parentElement.hidden = true;
            });
            const scroll = document.createElement('div');
            scroll.className = 'safety-table-scroll';
            scroll.tabIndex = 0;
            scroll.setAttribute('role', 'region');
            scroll.setAttribute('aria-label', 'Register records');
            register.before(scroll);
            scroll.append(register);

            const rowMenuTrigger = '.safety-row-actions [data-toggle="dropdown"]';
            function closeRowMenus() {
                if ($.fn.dropdown) $(register).find(rowMenuTrigger + '[aria-expanded="true"]').dropdown('hide');
            }
            $(register).on('shown.bs.dropdown', '.safety-row-actions', function () {
                const menu = this.querySelector('.safety-row-menu');
                const trigger = this.querySelector('[data-toggle="dropdown"]');
                const rect = trigger.getBoundingClientRect();
                const width = menu.offsetWidth;
                const height = menu.offsetHeight;
                menu.style.left = Math.max(8, Math.min(innerWidth - width - 8, rect.right - width)) + 'px';
                menu.style.top = (rect.bottom + height + 13 <= innerHeight
                    ? rect.bottom + 5 : Math.max(8, rect.top - height - 5)) + 'px';
            }).on('preDraw.dt', closeRowMenus);
            scroll.addEventListener('scroll', closeRowMenus, {passive: true});
            window.addEventListener('resize', closeRowMenus);

            const selectableColumns = new Map();
            const filterLabels = {
                categories101: 'Category', departments101: 'Department', deptselectdata: 'Department',
                responsibilities101: 'Responsible person', responsibleselectdata: 'Responsible person',
                types101: 'Rating', typeselectdata: 'Rating', duedates101: 'Due date',
                duedateselectdata: 'Due date', processstageshead101: 'Process stage', stageselectdata: 'Process stage',
            };
            const nativeFilters = new Map();
            const filterValues = new Map(rows.map(row => [row, []]));
            headings.forEach((header, index) => {
                const label = index === ratingColumn ? 'Rating' : filterLabels[header.id] || header.textContent.trim();
                header.dataset.safetyLabel = label;
                if (/^(area|category|department|responsibility|responsible person)$/i.test(label)) {
                    header.classList.add('safety-secondary-heading');
                }
                if (index === refColumn || index === titleColumn) header.classList.add('safety-key-heading');
                if (!/^(row number|area|type|rating|responsible person|responsibility|category|department|due date|target date|implementation status|action status|process stage|status)$/i.test(label)) return;
                const option = document.createElement('label');
                const check = document.createElement('input');
                check.type = 'checkbox';
                check.checked = true;
                check.addEventListener('change', () => api.column(index).visible(check.checked).draw(false));
                option.append(check, ' ' + label);
                tool('columns').append(option);
                selectableColumns.set(index, check);

                if (!/^(area|category|department|rating|responsible person|due date|process stage|status)$/i.test(label)) return;
                const filter = document.createElement('select');
                filter.className = 'register-header-filter';
                filter.setAttribute('aria-label', 'Filter by ' + label.toLowerCase());
                filter.add(new Option(label, ''));
                const values = new Set();
                rows.forEach(row => {
                    const cell = row.cells[index];
                    let value = cell?.textContent.trim() || '';
                    if (index === ratingColumn) {
                        value = ratingNames[rank(row.dataset.safetyRating)] || row.dataset.safetyRating.trim();
                    } else if (header.dataset.safetyColumn === 'date') {
                        value = cell?.querySelector('time')?.dateTime.slice(0, 4) || '';
                    } else if (label === 'Responsible person') {
                        const owner = cell?.querySelector('.register-owner-label');
                        if (owner) value = [...owner.children].map(part => part.textContent.trim()).filter(Boolean).join(' · ');
                    }
                    filterValues.get(row)[index] = value;
                    if (value && value !== '—' && value !== '--') values.add(value);
                });
                [...values].sort((a, b) => label === 'Due date' ? Number(b) - Number(a) : a.localeCompare(b))
                    .forEach(value => filter.add(new Option(value, value)));
                ['click', 'mousedown', 'keydown'].forEach(type => {
                    filter.addEventListener(type, event => event.stopPropagation());
                });
                filter.addEventListener('change', () => api.draw());
                settings.aoColumns[index].bSortable = false;
                header.classList.add('safety-has-filter');
                header.replaceChildren(filter);
                nativeFilters.set(index, filter);
            });

            rows.forEach(row => {
                row.cells[refColumn]?.classList.add('safety-reference-cell');
                headings.forEach((header, index) => {
                    if (header.classList.contains('safety-secondary-heading')) row.cells[index]?.classList.add('safety-secondary-cell');
                });
                row.cells[titleColumn]?.classList.add('safety-title-cell');
                row.cells[ratingColumn]?.classList.add('safety-rating-cell');
                row.cells[stageColumn]?.classList.add('safety-stage-cell');
                const stage = row.cells[stageColumn]?.querySelector('.badge');
                if (stage && !stage.dataset.safetyTone) stage.dataset.safetyTone = /rejected|not ok/i.test(row.dataset.safetyStage) ? 'High'
                    : /completed|approved|closed/i.test(row.dataset.safetyStage) ? 'Low' : 'Moderate';
                const check = row.querySelector(checkboxSelector);
                if (check) check.setAttribute('aria-label', 'Select ' + row.dataset.safetyReference);
                const actions = row.querySelectorAll('.btn-group > button[data-toggle="dropdown"], .btn-group > a[data-toggle="dropdown"]');
                actions.forEach(button => {
                    button.classList.add('module-row-icon', 'register-action-menu');
                    button.setAttribute('aria-label', 'Actions for ' + row.dataset.safetyReference);
                });
            });
            [refColumn, ratingColumn].filter(index => index >= 0).forEach(index => {
                const key = index === refColumn ? 'reference' : 'rating';
                const sortKey = 'safety-' + key;
                $.fn.dataTable.ext.order[sortKey] = function (tableSettings, indexOfColumn) {
                    return this.api().column(indexOfColumn, {order: 'index'}).nodes().map(cell => {
                        const row = cell.parentElement;
                        return key === 'reference' ? Number(row.dataset.safetyRecord) : rank(row.dataset.safetyRating);
                    });
                };
                settings.aoColumns[index].sSortDataType = sortKey;
            });

            let state;
            try { state = JSON.parse(sessionStorage.getItem(viewKey)); } catch (error) { state = null; }
            const ratingSelect = nativeFilters.get(ratingColumn);
            const filterRegister = (tableSettings, data, index) => {
                if (tableSettings.nTable !== register) return true;
                const values = filterValues.get(tableSettings.aoData[index].nTr);
                for (const [columnIndex, filter] of nativeFilters) {
                    if (filter.value && values?.[columnIndex] !== filter.value) return false;
                }
                return true;
            };
            $.fn.dataTable.ext.search.push(filterRegister);
            $(register).one('destroy.dt', () => {
                const index = $.fn.dataTable.ext.search.indexOf(filterRegister);
                if (index >= 0) $.fn.dataTable.ext.search.splice(index, 1);
            });
            const ratingButtons = new Map();
            [0, 3, 2, 1].forEach(value => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'register-summary-card';
                button.dataset.tone = ratingNames[value] || 'all';
                const label = document.createElement('span');
                label.className = 'register-summary-label';
                label.textContent = ratingNames[value] || 'All records';
                const count = document.createElement('strong');
                count.textContent = value ? rows.filter(row => rank(row.dataset.safetyRating) === value).length : rows.length;
                button.append(label, count);
                button.disabled = !ratingSelect || (value !== 0 && Number(count.textContent) === 0);
                button.addEventListener('click', () => { ratingSelect.value = ratingNames[value]; api.draw(); });
                ratingButtons.set(value, button);
                tool('ratings').append(button);
            });

            const selectAll = headings[0]?.querySelector('[data-safety-select-all]');
            const selection = () => api.rows({page: 'current'}).nodes().toArray()
                .map(row => row.querySelector(checkboxSelector)).filter(Boolean);
            function updateSelection() {
                const checks = selection();
                const checked = checks.filter(check => check.checked).length;
                if (selectAll) {
                    selectAll.checked = !!checked && checked === checks.length;
                    selectAll.indeterminate = checked > 0 && checked < checks.length;
                    selectAll.disabled = !checks.length;
                }
                tool('selection').hidden = !checked;
                tool('selected-count').textContent = checked + ' selected on this page';
            }

            selectAll?.addEventListener('change', () => {
                selection().forEach(check => { check.checked = selectAll.checked; });
                updateSelection();
            });
            register.addEventListener('change', event => {
                if (event.target.matches(checkboxSelector)) updateSelection();
            });
            tool('clear-selection').addEventListener('click', () => {
                selection().forEach(check => { check.checked = false; });
                updateSelection();
            });
            searchInput.addEventListener('input', () => api.search(searchInput.value).draw());
            sort.addEventListener('change', () => {
                // Keep title and reference sorting usable even for older table variants.
                const sorts = {title: [titleColumn, 'asc'], latest: [refColumn, 'desc'], rating: [ratingColumn, 'desc']};
                const order = sorts[sort.value];
                api.order(order && order[0] >= 0 ? [order] : []).draw();
            });
            length.addEventListener('change', () => api.page.len(Number(length.value)).draw());
            reset.addEventListener('click', () => {
                searchInput.value = '';
                headings.forEach(header => {
                    header.querySelectorAll('select').forEach(select => {
                        select.value = '';
                        select.classList.remove('text-primary');
                    });
                    header.querySelectorAll('input[type=checkbox]:not([data-safety-select-all])').forEach(check => { check.checked = false; });
                });
                api.search('').columns().search('').draw();
            });

            if (!state) {
                selectableColumns.forEach((check, index) => {
                    if (/^Row number$/.test(check.parentElement.textContent.trim())
                        || headings[index].hasAttribute('data-safety-default-hidden')
                        || (window.matchMedia('(max-width: 575px)').matches && /^Area$/.test(check.parentElement.textContent.trim()))) {
                        api.column(index).visible(false, false);
                    }
                });
                api.order([]).columns.adjust().draw(false);
            }
            if (state && state.columns?.length === headings.length) {
                api.search(state.search);
                searchInput.value = state.search;
                sort.value = state.sort || 'default';
                state.columns.forEach((value, index) => {
                    api.column(index).search(value.search, value.regex, value.smart, value.caseInsensitive);
                    const applyNewDefault = headings[index].hasAttribute('data-safety-default-hidden') && !value.hiddenByDefault;
                    if (selectableColumns.has(index)) api.column(index).visible(!applyNewDefault && value.visible, false);
                    const filter = nativeFilters.get(index);
                    if (filter) filter.value = value.filter || '';
                });
                api.order(state.order).page.len(state.length).columns.adjust().draw();
                api.page(Math.min(state.page, Math.max(0, api.page.info().pages - 1))).draw('page');
            }

            function updateRegister() {
                const info = api.page.info();
                tool('count').textContent = `${info.recordsDisplay} of ${info.recordsTotal} records in this view`;
                reset.hidden = !api.search() && ![...nativeFilters.values()].some(filter => filter.value);
                length.value = String(info.length);
                ratingButtons.forEach((button, value) => button.setAttribute('aria-pressed', String(ratingNames[value] === ratingSelect?.value)));
                selectableColumns.forEach((check, index) => { check.checked = api.column(index).visible(); });
                const empty = register.querySelector('.dataTables_empty');
                if (empty) empty.textContent = info.recordsTotal ? 'No records match these filters.' : 'There are no records in this view.';
                nativeFilters.forEach(select => {
                    select.classList.toggle('is-filtered', Boolean(select.value));
                    select.title = select.getAttribute('aria-label') + ': '
                        + (select.value ? select.options[select.selectedIndex].text : 'All');
                });
                // Existing bulk actions operate on the current HTML page.
                const visibleChecks = new Set(selection());
                rows.forEach(row => {
                    const check = row.querySelector(checkboxSelector);
                    if (check && !visibleChecks.has(check)) check.checked = false;
                });
                updateSelection();
                try {
                    sessionStorage.setItem(viewKey, JSON.stringify({
                        search: api.search(), sort: sort.value,
                        columns: settings.aoPreSearchCols.map((value, index) => ({
                            search: value.sSearch, regex: value.bRegex, smart: value.bSmart,
                            caseInsensitive: value.bCaseInsensitive, visible: api.column(index).visible(),
                            filter: nativeFilters.get(index)?.value,
                            hiddenByDefault: headings[index].hasAttribute('data-safety-default-hidden'),
                        })),
                        order: api.order(), page: info.page, length: info.length,
                    }));
                } catch (error) { /* Filtering works without browser storage. */ }
            }

            $(register).on('draw.dt', () => {
                updateRegister();
                workspace.dispatchEvent(new Event('risk-register-viewchange'));
            });
            updateRegister();
            setTimeout(updateRegister, 0);
        }

        if (!$.fn.dataTable.isDataTable(register) && register.hasAttribute('data-safety-closed')) {
            $(register).DataTable({order: [], pageLength: 25, autoWidth: false});
        }
        if ($.fn.dataTable.isDataTable(register)) connect();
        else $(register).one('init.dt', connect);

        let activeView = null;
        let pendingView = null;
        workspace.addEventListener('click', async event => {
            const trigger = event.target.closest('[data-safety-view]');
            if (!trigger) return;
            event.preventDefault();
            if (activeView || pendingView) return;

            const key = trigger.dataset.safetyView;
            let modal = document.getElementById(key);
            const url = trigger.dataset.safetyDetailUrl;
            if (!modal && url) {
                pendingView = trigger;
                trigger.setAttribute('aria-busy', 'true');
                try {
                    const response = await fetch(url, {headers: {Accept: 'application/json'}});
                    if (!response.ok) throw new Error();
                    const result = await response.json();
                    if (!result.success || typeof result.view !== 'string') throw new Error();
                    const template = document.createElement('template');
                    template.innerHTML = result.view;
                    modal = template.content.querySelector('.safety-quick-view');
                    if (!modal || modal.id !== key) throw new Error();
                } catch (error) {
                    const notice = workspace.querySelector('[data-safety-export-notice]');
                    notice.hidden = false;
                    notice.textContent = 'The record details could not be opened. Try again.';
                    return;
                } finally {
                    trigger.removeAttribute('aria-busy');
                    pendingView = null;
                }
            }
            if (!modal) return;

            // Keep the dialog outside the scrolling table and return inline markup to its row on close.
            const parent = modal.parentNode instanceof DocumentFragment ? null : modal.parentNode;
            const next = modal.nextSibling;
            workspace.append(modal);
            activeView = modal;
            $(modal).one('shown.bs.modal', () => modal.querySelector('.close').focus())
                .one('hidden.bs.modal', () => {
                    activeView = null;
                    if (parent) parent.insertBefore(modal, next?.parentNode === parent ? next : null);
                    else modal.remove();
                    if (trigger.isConnected) trigger.focus();
                }).modal('show');
        });

        const exportMenu = workspace.querySelector('[data-safety-export]');
        const exportForm = exportMenu?.querySelector('[data-safety-export-form]');
        if (exportForm) {
            const matchingIds = () => api?.rows({search: 'applied', order: 'applied'}).nodes().toArray()
                .map(row => row.dataset.safetyRecord).filter(Boolean) || [];
            exportMenu.addEventListener('toggle', () => {
                const count = matchingIds().length;
                exportMenu.querySelector('[data-safety-export-scope]').textContent = count
                    ? count.toLocaleString() + ' matching records across all pages'
                    : 'No matching records';
            });
            exportForm.addEventListener('submit', event => {
                const ids = matchingIds();
                if (!ids.length || ids.length > 3000) {
                    event.preventDefault();
                    const message = ids.length
                        ? 'Narrow the register to 3,000 matching records or fewer before exporting.'
                        : 'No records match the current view.';
                    exportMenu.querySelector('[data-safety-export-message]').textContent = message;
                    const notice = workspace.querySelector('[data-safety-export-notice]');
                    notice.hidden = false;
                    notice.textContent = message;
                    return;
                }
                exportForm.querySelector('[data-safety-export-ids]').value = JSON.stringify(ids);
                exportMenu.open = false;
            });
        }
    }

    if (!workspace.classList.contains('safety-form')) return;
    const workflow = workspace.querySelector('[data-safety-workflow-form]');
    if (workflow) {
        workflow.querySelectorAll('input[type="file"]').forEach(input => {
            const update = showSelectedFiles(input);
            input.addEventListener('change', update);
            workflow.addEventListener('reset', () => setTimeout(update, 0));
            update();
        });
        workflow.querySelectorAll('button[type=submit], input[type=submit], button[formaction]').forEach(button => {
            button.classList.add('safety-workflow-submit');
            const parent = button.parentElement;
            if (!parent.querySelector('textarea, select, input:not([type=hidden]):not([type=submit]), label')) {
                parent.classList.add('safety-workflow-actions');
            }
        });
    }
    const errorData = workspace.querySelector('[data-safety-errors]');
    const feedback = errorData ? JSON.parse(errorData.textContent) : {};
    const messages = feedback.messages || {};
    workspace.querySelectorAll('form[method=POST], form[method=post]').forEach((form, formIndex) => {
        const fields = Array.from(form.elements);
        fields.forEach((field, fieldIndex) => {
            if (!field.matches('input:not([type=hidden]):not([type=submit]), select, textarea') || field.labels?.length) return;
            const label = field.closest('.form-group')?.querySelector('label');
            if (!label || (label.control && label.control !== field)) return;
            field.id ||= 'safety-field-' + formIndex + '-' + fieldIndex;
            label.htmlFor = field.id;
        });
        if (Object.keys(messages).length) {
            fields.forEach(field => {
                const name = field.name.replace(/\[\]$/, '');
                if (!name || field.disabled || field.readOnly || ['hidden', 'file', 'submit', 'button', 'password'].includes(field.type)) return;
                const value = (feedback.old || {})[name];
                if (value == null) return;
                const values = [].concat(value).map(item => String(item).trim());
                if (field.tagName === 'SELECT') {
                    if (Array.from(field.options).some(option => values.includes(option.value.trim()))) {
                        Array.from(field.options).forEach(option => { option.selected = values.includes(option.value.trim()); });
                        if ($) $(field).trigger('change.select2');
                    }
                } else if (['checkbox', 'radio'].includes(field.type)) {
                    field.checked = values.includes(field.value.trim());
                } else {
                    field.value = String(value);
                }
            });
        }
        Object.entries(messages).forEach(([name, errors]) => {
            const field = fields.find(item => item.name === name || item.name === name.split('.')[0] + '[]');
            if (!field || field.type === 'hidden') return;
            const message = document.createElement('small');
            message.className = 'safety-form-field-error';
            message.id = 'safety-error-' + formIndex + '-' + name.replace(/[^a-zA-Z0-9_-]/g, '-');
            message.textContent = errors[0];
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), message.id].filter(Boolean).join(' '));
            field.after(message);
        });
        let submitted = false;
        form.addEventListener('submit', event => {
            if (submitted) {
                event.preventDefault();
                return;
            }
            submitted = true;
            queueMicrotask(() => { if (event.defaultPrevented) submitted = false; });
        });
        window.addEventListener('pageshow', () => { submitted = false; });
    });
})();

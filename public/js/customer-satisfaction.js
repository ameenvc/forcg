(function () {
    'use strict';

    function message(node, text, error = false) {
        node.textContent = text;
        node.hidden = !text;
        node.dataset.error = String(error);
    }

    async function post(url, data) {
        const token = document.querySelector('meta[name="csrf-token"], input[name="_token"]');
        const response = await fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: {Accept: 'application/json', 'X-CSRF-TOKEN': token?.content || token?.value || '',
                ...(data instanceof FormData ? {} : {'Content-Type': 'application/json'})},
            body: data instanceof FormData ? data : JSON.stringify(data),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.error) {
            const errors = Object.values(result.errors || {}).flat().join('\n');
            throw new Error(errors || result.error || (response.status < 500 && result.message) || 'The request could not be completed. Please try again.');
        }
        return result;
    }

    function controls(root, table) {
        const search = root.querySelector('[data-cs-search]');
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => table.search(search.value.trim()).draw(), 250);
        });
        root.querySelector('[data-cs-rows]').addEventListener('change', event => table.page.len(Number(event.target.value)).draw());
        root.querySelector('[data-cs-print]').addEventListener('click', () => window.print());
    }

    function startRegister(root, $) {
        const source = root.dataset;
        const detail = root.querySelector('#cs-customer');
        const request = root.querySelector('#cs-request');
        const requestForm = request?.querySelector('form');
        const recipients = request?.querySelector('#cs-emails');
        const type = request?.querySelector('#cs-survey-type');
        const link = request?.querySelector('#cs-survey-link');
        const copy = request?.querySelector('[data-cs-copy]');
        const requestFeedback = request?.querySelector('[data-cs-request-feedback]');
        const feedback = root.querySelector('[data-cs-register-message]');
        const selected = new Set();
        const selectPage = root.querySelector('[data-cs-select-page]');
        const selection = root.querySelector('[data-cs-selection]');
        const selectionCount = root.querySelector('[data-cs-selection-count]');
        const canSelect = Boolean(selection.querySelector('button'));
        const safeText = $.fn.dataTable.render.text();
        const plain = field => ({data: field, defaultContent: '—', render: (value, mode) => mode === 'display' ? safeText.display(String(value || '—')) : value});
        let opener;
        let customerId;
        let detailRequest = 0;
        const exportRoot = root.querySelector('.table-responsive');

        const grid = $('#customerTable').DataTable({
            processing: true, serverSide: true, dom: 'trip', pageLength: 25, order: [], ajax: source.listUrl,
            language: {emptyTable: 'No customers are registered.', zeroRecords: 'No customers match your search.'},
            columns: [
                {data: 'id', visible: canSelect, orderable: false, searchable: false, render: id => '<input type="checkbox" data-cs-select="' + Number(id) + '" aria-label="Select customer">'},
                {data: 'customer', render: (value, mode) => mode === 'display' ? '<button type="button" class="cs-customer-button" data-cs-action="view">' + safeText.display(String(value || 'Unnamed customer')) + '</button>' : value},
                plain('location'), plain('email'), {...plain('product_name'), orderable: false},
                {data: 'id', orderable: false, searchable: false, render: id => {
                    const history = source.historyUrl + '/' + Number(id);
                    return '<div class="cs-row-actions"><div class="dropdown"><button type="button" class="btn register-action-menu" data-toggle="dropdown" data-display="static" aria-label="Customer actions"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-right">' + (source.canSendSurvey === '1' ? '<button type="button" class="dropdown-item" data-cs-action="request">Request survey</button>' : '') + '<a class="dropdown-item" href="' + history + '">Survey history</a></div></div><button type="button" class="btn register-view-button" data-cs-action="view" aria-label="View customer"><i class="far fa-eye" aria-hidden="true"></i></button></div>';
                }},
            ],
        });
        controls(root, grid);
        const pageChecks = () => Array.from(root.querySelectorAll('[data-cs-select]'));
        function updateSelection() {
            const checks = pageChecks();
            checks.forEach(check => { check.checked = selected.has(check.dataset.csSelect); });
            selectPage.checked = checks.length > 0 && checks.every(check => check.checked);
            selectPage.indeterminate = !selectPage.checked && checks.some(check => check.checked);
            selection.hidden = !selected.size;
            selectionCount.textContent = selected.size + ' selected';
        }
        grid.on('draw', updateSelection);
        selectPage.addEventListener('change', () => {
            const checked = selectPage.checked;
            pageChecks().forEach(check => { if (checked) selected.add(check.dataset.csSelect); else selected.delete(check.dataset.csSelect); });
            updateSelection();
        });
        root.addEventListener('change', event => {
            const id = event.target.dataset.csSelect;
            if (!id) return;
            if (event.target.checked) selected.add(id); else selected.delete(id);
            updateSelection();
        });
        $(root).on('shown.bs.dropdown', '.cs-row-actions .dropdown', function () {
            const menu = this.querySelector('.dropdown-menu');
            const rect = this.querySelector('[data-toggle="dropdown"]').getBoundingClientRect();
            menu.style.top = (rect.bottom + menu.offsetHeight + 8 < innerHeight ? rect.bottom + 4 : Math.max(8, rect.top - menu.offsetHeight - 4)) + 'px';
            menu.style.left = Math.max(8, rect.right - menu.offsetWidth) + 'px';
        });
        exportRoot.addEventListener('scroll', () => $(root).find('.cs-row-actions .dropdown.show [data-toggle="dropdown"]').dropdown('hide'));
        $(detail).add(request).on('hidden.bs.modal', () => opener?.focus());
        root.addEventListener('click', async event => {
            const action = event.target.closest('[data-cs-action]');
            if (action) {
                const row = grid.row(action.closest('tr')).data();
                if (!row) return;
                opener = action.closest('.dropdown')?.querySelector('[data-toggle="dropdown"]') || action;
                if (action.dataset.csAction === 'request') {
                    if (source.canSendSurvey !== '1') return;
                    customerId = Number(row.id);
                    requestForm.reset();
                    recipients.value = row.customer_survey_emails || row.email || '';
                    request.querySelector('[data-cs-request-customer]').textContent = row.customer || '';
                    message(requestFeedback, '');
                    refreshLink();
                    $(request).modal('show');
                    return;
                }
                const current = ++detailRequest;
                const detailStatus = detail.querySelector('[data-cs-detail-status]');
                detail.querySelector('h2').textContent = row.customer || 'Customer details';
                detail.querySelectorAll('[data-cs-field]').forEach(field => { field.textContent = '—'; });
                message(detailStatus, 'Loading customer details…');
                $(detail).modal('show');
                try {
                    const result = await post(source.detailUrl, {id: Number(row.id)});
                    if (current !== detailRequest) return;
                    detail.querySelectorAll('[data-cs-field]').forEach(field => { field.textContent = result[field.dataset.csField] || '—'; });
                    message(detailStatus, '');
                } catch (error) {
                    if (current === detailRequest) message(detailStatus, error.message, true);
                }
            }
            const bulk = event.target.closest('[data-cs-bulk]');
            if (!bulk || !selected.size) return;
            const actionType = bulk.dataset.csBulk;
            if (actionType === 'delete' && !window.confirm('Delete the selected customers?')) return;
            bulk.disabled = true;
            message(feedback, '');
            try {
                const result = await post(actionType === 'edit' ? source.editUrl : source.deleteUrl, {id: [...selected].join(','), from: 'customer-satisfaction'});
                if (actionType === 'edit' && result.redirect_url) window.location.assign(result.redirect_url);
                if (actionType === 'delete') {
                    selected.clear();
                    updateSelection();
                    grid.ajax.reload();
                    message(feedback, 'Selected customers deleted.');
                }
            } catch (error) {
                message(feedback, error.message, true);
            } finally {
                bulk.disabled = false;
            }
        });

        if (!requestForm) return;
        function refreshLink() {
            link.value = '';
            link.hidden = true;
            copy.disabled = !type.value || !customerId;
        }
        requestForm.addEventListener('input', refreshLink);
        requestForm.addEventListener('change', refreshLink);
        function invitationData() {
            const data = new FormData(requestForm);
            data.set('id', customerId);
            return data;
        }
        copy.addEventListener('click', async () => {
            const data = invitationData();
            data.delete('customer_emails');
            copy.disabled = true;
            try {
                if (!link.value) {
                    const result = await post(source.surveyUrl, data);
                    link.value = result.data;
                    link.hidden = false;
                }
                try {
                    await navigator.clipboard.writeText(link.value);
                    message(requestFeedback, 'Survey link copied.');
                } catch (error) {
                    link.select();
                    message(requestFeedback, 'Select and copy the survey link.');
                }
            } catch (error) {
                message(requestFeedback, error.message, true);
            } finally {
                copy.disabled = false;
            }
        });
        requestForm.addEventListener('submit', async event => {
            event.preventDefault();
            const submit = requestForm.querySelector('[type=submit]');
            submit.disabled = true;
            message(requestFeedback, '');
            try {
                const result = await post(source.emailUrl, invitationData());
                link.value = result.data;
                link.hidden = false;
                message(requestFeedback, 'Survey email sent.');
            } catch (error) {
                message(requestFeedback, error.message, true);
            } finally {
                submit.disabled = false;
            }
        });
    }

    function startHistory(root, $) {
        const grid = $(root.querySelector('[data-cs-history-table]')).DataTable({
            dom: 'trip', order: [], pageLength: 25, columnDefs: root.querySelector('#cs-response') ? [{targets: -1, orderable: false, searchable: false}] : [],
            language: {emptyTable: 'No survey responses have been recorded.', zeroRecords: 'No responses match these filters.'},
        });
        controls(root, grid);
        root.querySelector('[data-cs-type-filter]')?.addEventListener('change', event => {
            const value = event.target.value;
            grid.column(Number(root.dataset.csTypeColumn || 1)).search(value ? '^' + $.fn.dataTable.util.escapeRegex(value) + '$' : '', true, false).draw();
        });
        const dialog = root.querySelector('#cs-response');
        let opener;
        if (dialog) $(dialog).on('hidden.bs.modal', () => opener?.focus());
        root.addEventListener('click', event => {
            const button = event.target.closest('[data-cs-view-response]');
            if (button && dialog) {
                const template = document.getElementById(button.dataset.csViewResponse);
                if (!template) return;
                opener = button;
                dialog.querySelector('[data-cs-response-body]').replaceChildren(template.content.cloneNode(true));
                $(dialog).modal('show');
            }
            const exportButton = event.target.closest('[data-cs-export]');
            if (exportButton) {
                const exported = document.createElement('table');
                const table = grid.table().node();
                const columns = Array.from(table.tHead.rows[0].cells).length - (dialog ? 1 : 0);
                const row = cells => {
                    const target = exported.insertRow();
                    Array.from(cells).slice(0, columns).forEach(cell => { target.insertCell().textContent = cell.textContent.trim(); });
                };
                row(table.tHead.rows[0].cells);
                grid.rows({search:'applied',order:'applied'}).nodes().each(record => row(record.cells));
                window.CGBODExportBranding?.[exportButton.dataset.csExport](exported.outerHTML, {title: root.querySelector('h1').textContent.trim()});
            }
        });
    }

    function startSurvey(form) {
        const questions = Array.from(form.querySelectorAll('[data-cs-question]'));
        const progress = form.querySelector('[data-cs-progress]');
        const progressLabel = form.querySelector('[data-cs-progress-label]');
        const scoreLabel = form.querySelector('[data-cs-score-label]');
        const score = form.querySelector('[data-cs-score]');
        const feedback = form.querySelector('[data-cs-survey-feedback]');
        const submit = form.querySelector('[type=submit]');
        const answers = () => questions.map(question => question.querySelector('input:checked')?.value);
        function updateProgress() {
            const values = answers();
            const answered = values.filter(Boolean).length;
            const applicable = values.reduce((totals, value, index) => {
                if (value && Number(value) < 1) {
                    const weight = Number(questions[index].dataset.weight);
                    totals.points += Number(value) * weight;
                    totals.weight += weight;
                }
                return totals;
            }, {points:0, weight:0});
            progress.value = answered;
            progressLabel.textContent = answered + ' of ' + questions.length + ' answered';
            scoreLabel.hidden = answered !== questions.length || !applicable.weight;
            if (!scoreLabel.hidden) score.textContent = (applicable.points / (0.4 * applicable.weight) * 100).toFixed(2) + '%';
        }
        questions.forEach(question => {
            const toggle = question.querySelector('[data-cs-comment-toggle]');
            const comment = question.querySelector('[data-cs-question-comment]');
            const input = comment.querySelector('textarea');
            const requiredHint = comment.querySelector('[data-cs-required-comment]');
            const setOpen = open => {
                comment.hidden = !open;
                toggle.setAttribute('aria-expanded', String(open));
                toggle.textContent = open ? 'Hide comment' : 'Add comment';
            };
            toggle.addEventListener('click', () => {
                setOpen(comment.hidden);
                if (!comment.hidden) input.focus();
            });
            function updateComment() {
                const required = ['0.1', '0.2'].includes(question.querySelector('input:checked')?.value);
                input.required = required;
                requiredHint.hidden = !required;
                toggle.hidden = required;
                if (required || input.value) setOpen(true);
                input.setCustomValidity(required && input.value && !input.value.trim() ? 'Explain your rating.' : '');
            }
            question.addEventListener('change', updateComment);
            input.addEventListener('input', updateComment);
            updateComment();
        });
        form.addEventListener('change', updateProgress);
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled || !form.reportValidity()) return;
            const values = answers();
            const context = Object.fromEntries(new FormData(form));
            submit.disabled = true;
            message(feedback, '');
            try {
                const response = await post(form.dataset.url, {
                    id: Number(form.dataset.id), type: form.dataset.type || null, switch: 1, questionnaire_version: form.dataset.version,
                    invitation: form.dataset.invitation || null, qstn: values, question_ids: questions.map(question => Number(question.dataset.csQuestion)),
                    filled_by_name: context.filled_by_name, filled_by_position: context.filled_by_position,
                    comment: context.comment,
                    question_comments: Object.fromEntries(questions.map(question => [
                        question.dataset.csQuestion, question.querySelector('textarea').value.trim(),
                    ])),
                });
                form.querySelector('[data-cs-survey-fields]').hidden = true;
                scoreLabel.hidden = true;
                message(feedback, 'Thank you. Your feedback was submitted. Overall score: ' + response.data.score + '%.');
                feedback.focus();
            } catch (error) {
                message(feedback, error.message, true);
                feedback.focus();
                submit.disabled = false;
            }
        });
        updateProgress();
    }

    function start() {
        document.querySelectorAll('[data-cs-config]').forEach(form => {
            form.addEventListener('submit', async event => {
                event.preventDefault();
                const button = form.querySelector('[type=submit]');
                const feedback = form.querySelector('[data-cs-config-feedback]');
                button.disabled = true;
                try {
                    await post(form.action, Object.fromEntries(new FormData(form)));
                    message(feedback, 'Title saved.');
                } catch (error) {
                    message(feedback, error.message, true);
                } finally {
                    button.disabled = false;
                }
            });
        });
        document.querySelectorAll('[data-cs-delete-question]').forEach(form => {
            form.addEventListener('submit', event => {
                if (!window.confirm('Delete this question from future surveys?')) event.preventDefault();
            });
        });
        const $ = window.jQuery;
        const register = document.querySelector('[data-cs-register]');
        if (register && $?.fn?.DataTable) startRegister(register, $);
        document.querySelectorAll('[data-cs-history]').forEach(root => { if ($?.fn?.DataTable) startHistory(root, $); });
        document.querySelectorAll('[data-cs-survey]').forEach(startSurvey);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

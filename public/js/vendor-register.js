(() => {
    const register = document.querySelector('[data-vendor-register]');
    if (!register) return;

    const filterForm = register.querySelector('#vendor-register-filters');
    const search = filterForm.elements.q;
    register.querySelectorAll('[data-vendor-type]').forEach(button => {
        button.addEventListener('click', () => {
            filterForm.elements.type.value = button.dataset.vendorType;
            if (filterForm.elements.type.value !== button.dataset.vendorType) {
                filterForm.elements.type.add(new Option(button.textContent.trim(), button.dataset.vendorType));
                filterForm.elements.type.value = button.dataset.vendorType;
            }
        });
    });
    register.querySelector('[data-vendor-rows]').addEventListener('change', () => filterForm.requestSubmit());
    register.querySelectorAll('[data-vendor-header-filter]').forEach(filter => {
        filter.addEventListener('change', () => filterForm.requestSubmit());
    });
    let searchTimer;
    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => filterForm.requestSubmit(), 500);
    });
    filterForm.addEventListener('submit', () => clearTimeout(searchTimer));

    const columns = [...register.querySelectorAll('[data-vendor-column]')];
    const applyColumn = checkbox => {
        register.querySelectorAll('[data-vendor-cell="' + checkbox.dataset.vendorColumn + '"]').forEach(cell => {
            cell.hidden = !checkbox.checked;
        });
    };
    let stored = {};
    try { stored = JSON.parse(localStorage.getItem('vendor-register-columns') || '{}') || {}; } catch {}
    columns.forEach(checkbox => {
        const key = checkbox.dataset.vendorColumn;
        if (typeof stored[key] === 'boolean') checkbox.checked = stored[key];
        applyColumn(checkbox);
        checkbox.addEventListener('change', () => {
            applyColumn(checkbox);
            stored[key] = checkbox.checked;
            try { localStorage.setItem('vendor-register-columns', JSON.stringify(stored)); } catch {}
        });
    });

    const boxes = [...register.querySelectorAll('.js-vendor-item')];
    const pageSelect = register.querySelector('[data-vendor-select-page]');
    const bar = register.querySelector('[data-vendor-selection]');
    const count = bar.querySelector('[data-vendor-selected-count]');
    const menu = bar.querySelector('[data-management-menu]');
    const edit = bar.querySelector('[data-vendor-bulk-edit]');
    const archive = bar.querySelector('[data-vendor-archive]');
    const evaluation = bar.querySelector('.js-request-evaluation');
    const selected = () => boxes.filter(box => box.checked);
    function updateSelection() {
        const chosen = selected();
        pageSelect.checked = chosen.length > 0 && chosen.length === boxes.length;
        pageSelect.indeterminate = chosen.length > 0 && chosen.length < boxes.length;
        boxes.forEach(box => box.closest('tr').classList.toggle('is-selected', box.checked));
        bar.hidden = chosen.length === 0;
        count.textContent = chosen.length + ' selected';
        if (!chosen.length && menu) menu.open = false;
        if (archive) {
            archive.disabled = chosen.length !== 1;
            archive.title = archive.disabled ? 'Select one vendor to archive' : '';
        }
        if (evaluation) {
            evaluation.disabled = !chosen.length || !chosen.every(box => box.dataset.approved === 'true');
            evaluation.title = evaluation.disabled ? 'Select approved vendors to request evaluation' : '';
        }
    }
    pageSelect.addEventListener('change', () => {
        boxes.forEach(box => { box.checked = pageSelect.checked; });
        updateSelection();
    });
    boxes.forEach(box => box.addEventListener('change', updateSelection));
    bar.querySelector('[data-vendor-clear]').addEventListener('click', () => {
        boxes.forEach(box => { box.checked = false; });
        updateSelection();
    });
    edit?.addEventListener('click', () => {
        const url = new URL(register.dataset.editUrl, location.href);
        url.searchParams.set('val', selected().map(box => box.value).join(','));
        location.assign(url);
    });
    archive?.addEventListener('click', () => selected()[0]?.closest('tr').querySelector('[data-vendor-archive-form]')?.requestSubmit());
    updateSelection();

    const archiveDialog = document.querySelector('#vendor-register-archive');
    let archiveForm;
    register.addEventListener('submit', event => {
        if (!event.target.matches('[data-vendor-archive-form]') || event.target.elements.reason.value) return;
        event.preventDefault();
        archiveForm = event.target;
        archiveDialog.querySelector('textarea').value = '';
        archiveDialog.showModal();
    });
    archiveDialog.querySelector('[data-vendor-cancel-archive]').addEventListener('click', () => archiveDialog.close());
    archiveDialog.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        const reason = event.currentTarget.elements.reason;
        if (!reason.value.trim()) {
            reason.setCustomValidity('Enter an archive reason.');
            reason.reportValidity();
            return;
        }
        archiveForm.elements.reason.value = reason.value.trim();
        archiveForm.requestSubmit();
        archiveDialog.close();
    });
    archiveDialog.querySelector('textarea').addEventListener('input', event => event.target.setCustomValidity(''));

    if (!evaluation) return;
    const modal = document.querySelector('#requestEvaluationModal');
    const requestForm = modal.querySelector('[data-vendor-evaluation-form]');
    const submit = modal.querySelector('.js-submit-request');
    const feedback = modal.querySelector('.flash-msg');
    const fields = ['mode', 'reason', 'rubric_type', 'due_date', 'end_user_id', 'system_compliance_user_id', 'supply_chain_representative_user_id'];
    const mode = modal.querySelector('#mode');
    const labels = {request: 'Request evaluation', reassign: 'Save assignments'};
    let activeAssignments = {};
    const updateMode = () => {
        const isReassignment = mode.value === 'reassign';
        const settings = modal.querySelector('[data-new-evaluation]');
        settings.hidden = isReassignment;
        settings.querySelectorAll('input, select').forEach(control => { control.disabled = isReassignment; });
        const reason = modal.querySelector('#reason');
        reason.disabled = mode.value === 'request';
        reason.closest('[data-evaluation-reason]').hidden = reason.disabled;
        modal.querySelectorAll('.vendor-evaluation-assignees select').forEach(select => {
            const assignment = activeAssignments[select.id];
            select.disabled = isReassignment && Boolean(assignment?.completed);
            const status = select.closest('div').querySelector('[data-assignment-status]');
            status.textContent = select.disabled ? 'Submitted' : '';
            window.jQuery(select).trigger('change.select2');
        });
        submit.textContent = labels[mode.value];
    };
    const clearErrors = () => {
        modal.querySelectorAll('.label-invalid').forEach(label => { label.textContent = ''; });
        modal.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        });
    };
    const rubricReadiness = JSON.parse(requestForm.dataset.rubricReadiness || '{}');
    const readiness = modal.querySelector('[data-vendor-request-readiness]');
    const rubricSelector = modal.querySelector('#rubric_type');
    const approvalCoverage = JSON.parse(requestForm.dataset.approvalCoverage || '{}');
    const approvalStatus = modal.querySelector('[data-vendor-approval-coverage]');
    const assigneeSelectors = [...modal.querySelectorAll('.vendor-evaluation-assignees select')];
    const updateApprovalCoverage = () => {
        const assigned = assigneeSelectors.map(select => select.value).filter(Boolean);
        approvalStatus.textContent = '';
        if (assigned.length !== assigneeSelectors.length || mode.value === 'reassign') return;
        const independent = approvalCoverage.unmappedAdmin || (approvalCoverage.ids || []).some(id => !assigned.includes(String(id)));
        approvalStatus.textContent = independent ? 'Independent approver available' : 'No independent approver found for these assignments.';
        approvalStatus.classList.toggle('text-danger', !independent);
    };
    const updateReadiness = () => {
        const missing = mode.value === 'reassign' ? [] : (rubricReadiness[rubricSelector.value] || []);
        rubricSelector.setCustomValidity(missing.length ? 'Configure scoring criteria for ' + missing.join(', ') + '.' : '');
        readiness.textContent = missing.length ? 'Missing scoring criteria for ' + missing.join(', ') + '.' : '';
        readiness.classList.toggle('text-danger', !!missing.length);
    };
    mode.addEventListener('change', () => { updateMode(); updateReadiness(); updateApprovalCoverage(); });
    window.jQuery(assigneeSelectors).on('change', updateApprovalCoverage);
    rubricSelector.addEventListener('change', updateReadiness);
    updateMode();
    updateReadiness();
    let requestIds = [];
    const context = modal.querySelector('[data-vendor-request-context]');
    function openRequest(ids, label, initialMode = 'request', assignments = {}) {
        requestIds = ids;
        context.textContent = label;
        if (menu) menu.open = false;
        feedback.className = 'flash-msg';
        feedback.textContent = '';
        clearErrors();
        requestForm.reset();
        activeAssignments = assignments;
        [...mode.options].forEach(option => {
            option.disabled = option.value !== initialMode;
            option.hidden = option.disabled;
        });
        assigneeSelectors.forEach(select => {
            select.querySelectorAll('[data-former-assignee]').forEach(option => option.remove());
            const assignment = assignments[select.id];
            if (assignment?.id && ![...select.options].some(option => option.value === String(assignment.id))) {
                const option = new Option(assignment.name || 'Former evaluator', assignment.id);
                option.dataset.formerAssignee = '1';
                select.add(option);
                if (!assignment.completed) option.disabled = true;
            }
            select.value = assignment?.id ? String(assignment.id) : '';
        });
        mode.value = initialMode;
        modal.querySelectorAll('input').forEach(input => input._flatpickr?.clear());
        updateMode();
        updateReadiness();
        updateApprovalCoverage();
        window.jQuery(modal).modal('show');
    }
    evaluation.addEventListener('click', () => {
        const ids = selected().map(box => box.value);
        openRequest(ids, ids.length === 1 ? '1 vendor selected' : ids.length + ' vendors selected');
    });
    register.addEventListener('click', event => {
        const button = event.target.closest('[data-vendor-request-id]');
        if (button) openRequest([button.dataset.vendorRequestId], button.dataset.vendorRequestName, button.dataset.vendorRequestMode, JSON.parse(button.dataset.vendorAssignments || '{}'));
    });
    requestForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled || !requestIds.length) return;
        const body = {vendor_ids: requestIds};
        fields.forEach(field => {
            const control = modal.querySelector('#' + field);
            if (!control.disabled) body[field] = control.value;
        });
        clearErrors();
        feedback.textContent = '';
        submit.disabled = true;
        submit.textContent = 'Requesting…';
        let succeeded = false;
        try {
            const response = await fetch(requestForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(body),
            });
            const result = await response.json();
            const errors = result.errors || {};
            for (const field of fields) {
                if (!errors[field]) continue;
                const control = modal.querySelector('#' + field);
                control.classList.add('is-invalid');
                control.setAttribute('aria-invalid', 'true');
                modal.querySelector('.error-' + field).textContent = errors[field].join(' ');
            }
            succeeded = response.ok && result.success;
            feedback.className = 'flash-msg alert ' + (succeeded ? 'alert-success' : 'alert-danger');
            feedback.textContent = result.message || (Object.keys(errors).length ? 'Check the selected vendors and evaluation assignments.' : 'The evaluation request could not be saved.');
            if (succeeded) setTimeout(() => location.reload(), 1200);
        } catch {
            feedback.className = 'flash-msg alert alert-danger';
            feedback.textContent = 'The evaluation request could not be saved. Try again.';
        } finally {
            submit.disabled = succeeded;
            submit.textContent = labels[mode.value];
        }
    });
})();

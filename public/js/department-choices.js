(function () {
    'use strict';
    const source = document.getElementById('inactive-department-choices');
    if (!source) return;

    const inactive = JSON.parse(source.textContent);
    if (!inactive.length) return;

    const fieldNames = /^(department|department_id|department_ids|departments|department_int|department_ext|departmentname|department_reported_by|injdept|department_corr|departmentid|dept|maindept|riskarea|responsible_department|correction_department|affected_department|dept_id)$/i;
    const historicalForm = /(?:^|[\/_-])(?:edit|update|review|approve|resubmit|modify)/i;
    const nonAssignment = /(?:^|[\/_-])(?:filter|search|export|analysis|reports?)(?:[\/_-]|$)/i;
    const normalize = value => String(value ?? '').trim().toLowerCase();
    const byId = new Set(inactive.map(department => String(department.id)));
    const byName = new Set(inactive.map(department => normalize(department.departmentname)).filter(Boolean));
    const byCode = new Set(inactive.map(department => normalize(department.code)).filter(Boolean));

    function update(select) {
        const field = select.name.replace(/\[\]/g, '').split(/[\[\].]/).filter(Boolean).pop();
        if (!select.form || select.form.method === 'get' || select.closest('thead,[data-department-filter]')) return;
        const path = new URL(select.form.action, location.href).pathname;
        const complianceDepartment = field === 'owner' && /\/compliance\//i.test(path);
        if (!fieldNames.test(field || '') && !complianceDepartment && !select.hasAttribute('data-department-assignment')) return;
        if (nonAssignment.test(path) || /\/admin\/(?:viewDepartments|saveDepartments|searchedDepartment)(?:\/|$)/i.test(path)) return;
        const retainSelected = select.hasAttribute('data-preserve-department')
            || historicalForm.test(location.pathname) || historicalForm.test(path);

        Array.from(select.options).forEach(option => {
            const value = normalize(option.value);
            if (!value) return;
            const unavailable = byId.has(value) || byName.has(value) || byCode.has(value);
            if (!unavailable || (retainSelected && option.defaultSelected)) return;
            option.remove();
        });
    }

    function scan(root) {
        if (root instanceof HTMLSelectElement) update(root);
        root.querySelectorAll?.('select[name], select[data-department-assignment]').forEach(update);
    }

    scan(document);
    new MutationObserver(records => {
        const selects = new Set();
        records.forEach(record => {
            if (record.target instanceof HTMLSelectElement) selects.add(record.target);
            record.addedNodes.forEach(node => {
                if (node instanceof HTMLOptionElement && node.closest('select')) selects.add(node.closest('select'));
                else if (node instanceof Element) scan(node);
            });
        });
        selects.forEach(update);
    }).observe(document.body, {childList: true, subtree: true});
})();

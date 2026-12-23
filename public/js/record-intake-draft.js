(() => {
    'use strict';

    for (const form of document.querySelectorAll('[data-record-draft]')) {
        const endpoint = new URL(form.dataset.recordDraft, location.href);
        const csrf = form.elements.namedItem('_token')?.value;
        if (!csrf) continue;
        const actions = form.querySelector('.record-intake-actions');
        if (!actions) continue;

        const group = document.createElement('div');
        group.className = 'record-draft-tools';
        const status = document.createElement('small');
        status.setAttribute('role', 'status');
        const button = label => {
            const element = document.createElement('button');
            element.type = 'button';
            element.className = 'btn btn-outline-primary';
            element.textContent = label;
            return element;
        };
        const save = button('Save draft');
        const restore = button('Resume draft');
        restore.hidden = true;
        const key = document.createElement('input');
        key.type = 'hidden';
        key.name = '_record_draft_key';
        key.value = endpoint.pathname.split('/').pop();
        const versionField = document.createElement('input');
        versionField.type = 'hidden';
        versionField.name = '_assessment_draft_version';
        group.append(save, restore, status, key, versionField);
        actions.prepend(group);
        let version = 0;

        const fields = (restoring = false) => Array.from(form.elements).filter(field =>
            field.name && field.closest('[data-record-stage]') &&
            !field.readOnly && (!field.disabled || restoring && field.matches("#division_select, #area_select")) &&
            (field.matches('[data-record-review-field]') ||
             ['select-one', 'select-multiple', 'text', 'textarea', 'number', 'date', 'datetime-local', 'email', 'tel', 'checkbox', 'radio'].includes(field.type))
        );
        async function request(method, body) {
            const response = await fetch(endpoint, {
                method,
                credentials: 'same-origin',
                headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: body ? JSON.stringify(body) : undefined,
            });
            if (!response.ok) throw new Error(response.status === 409 ? 'A newer draft exists. Restore it before saving again.' : 'Draft storage is unavailable.');
            return response.json();
        }
        function capture() {
            return fields().map(field => ({
                name: field.name,
                value: field.type === 'select-multiple' ? [...field.selectedOptions].map(option => option.value) : field.value,
                checked: ['checkbox', 'radio'].includes(field.type) ? field.checked : undefined,
            }));
        }
        function restoreSelect(field, value) {
            const selected = Array.isArray(value) ? value : [value];
            if (selected.some(saved => ![...field.options].some(option => option.value === saved))) return false;
            for (const option of field.options) option.selected = selected.includes(option.value);
            if (window.jQuery) window.jQuery(field).trigger('change');
            else field.dispatchEvent(new Event('change', {bubbles: true}));
            return true;
        }
        async function run(operation) {
            save.disabled = restore.disabled = true;
            try { await operation(); }
            catch (error) { status.textContent = error.message; }
            finally { save.disabled = restore.disabled = false; }
        }
        save.addEventListener('click', () => run(async () => {
            const rows = form.querySelector('[data-record-draft-rows] tbody')?.rows.length ?? 0;
            const result = await request('PUT', {version, fields: {intake: JSON.stringify({rows, stage: Number(form.dataset.recordStageIndex), fields: capture()})}});
            version = result.version;
            versionField.value = version;
            restore.hidden = false;
            status.textContent = 'Draft saved. Files are kept out of drafts and must be reattached when you resume.';
        }));
        restore.addEventListener('click', () => run(async () => {
            const result = await request('GET');
            if (!result.found) { restore.hidden = true; version = 0; versionField.value = ''; return; }
            const draft = JSON.parse(result.fields.intake);
            const remaining = Array.isArray(draft) ? draft : draft.fields;
            if (!Array.isArray(remaining)) throw new Error('The saved draft could not be restored.');
            const rows = form.querySelector('[data-record-draft-rows] tbody');
            const addRow = form.querySelector('[data-record-draft-add-row]');
            while (rows && addRow && rows.rows.length < Math.min(draft.rows || 0, 100)) {
                const previousCount = rows.rows.length;
                addRow.click();
                if (rows.rows.length === previousCount) break;
            }
            const pendingSelects = [];
            for (const field of fields(true)) {
                const index = remaining.findIndex(item => item.name === field.name &&
                    (item.checked === undefined || item.value === field.value));
                if (index < 0) continue;
                const item = remaining.splice(index, 1)[0];
                if (field.tagName === 'SELECT') {
                    if (!restoreSelect(field, item.value)) pendingSelects.push({field, item});
                    continue;
                }
                if (item.checked !== undefined) field.checked = item.checked;
                else field.value = item.value;
                if (field._flatpickr) {
                    field._flatpickr.setDate(field.value, true, 'Y-m-d');
                } else if (field.matches('[data-record-review-field]') && field.value) {
                    [...field.parentElement.querySelectorAll('input[type="button"]')]
                        .find(choice => choice.value === field.value)?.click();
                }
                if (field.type === 'checkbox' || field.type === 'radio' && field.checked) field.dispatchEvent(new Event('change', {bubbles: true}));
                field.dispatchEvent(new Event('input', {bubbles: true}));
                if (window.jQuery && window.jQuery(field).data('summernote')) window.jQuery(field).summernote('code', field.value);
            }
            for (let attempt = 0; pendingSelects.length && attempt < 10; attempt++) {
                await new Promise(resolve => setTimeout(resolve, 100));
                for (let index = pendingSelects.length - 1; index >= 0; index--) {
                    const {field, item} = pendingSelects[index];
                    if (restoreSelect(field, item.value)) pendingSelects.splice(index, 1);
                }
            }
            version = result.version;
            versionField.value = version;
            form.dispatchEvent(new CustomEvent('record-intake-draft-restored', {detail: {stage: draft.stage}}));
            status.textContent = remaining.length || pendingSelects.length
                ? 'Draft partially restored. Recheck dependent selections and any additional rows. Add attachments again.'
                : 'Draft restored. Add attachments again before submitting.';
        }));
        run(async () => {
            const result = await request('GET');
            restore.hidden = !result.found;
            if (result.found) status.textContent = 'A saved draft is available. Resume it to continue where you left off.';
        });
    }
})();

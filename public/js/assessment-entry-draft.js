document.addEventListener('assessment-entry-ready', async event => {
    const {form, navigation, addItem, refresh, openStep} = event.detail;
    const draft = navigation.querySelector('[data-assessment-draft]');
    const save = draft.querySelector('[data-save-entry-draft]');
    const restore = draft.querySelector('[data-restore-entry-draft]');
    const status = draft.querySelector('[data-entry-draft-status]');
    const versionInput = form.elements.namedItem('_assessment_draft_version');
    const headers = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
    };
    const editable = () => Array.from(form.elements).filter(field => field.name && !field.name.startsWith('_') &&
        !field.disabled && !field.readOnly && ['select-one', 'select-multiple', 'text', 'textarea', 'number', 'date', 'radio'].includes(field.type));
    let version = 0;
    let saved = null;

    async function request(method, body) {
        const response = await fetch(navigation.dataset.draftUrl, {method, headers, body});
        if (response.status === 409) throw new Error('A newer draft exists. Reload this page before saving.');
        if (!response.ok) throw new Error('Draft could not be loaded or saved.');
        return response.json();
    }

    function snapshot() {
        const details = {};
        const groups = new Map();
        editable().forEach(field => {
            if (field.type === 'radio' && !field.checked) return;
            const value = field.multiple ? Array.from(field.selectedOptions, option => option.value) : field.value;
            const match = /^doc\[(\d+)\]\[([^\]]+)\]$/.exec(field.name);
            if (match) {
                if (!groups.has(match[1])) groups.set(match[1], {});
                groups.get(match[1])[match[2]] = value;
            } else {
                details[field.name] = value;
            }
        });
        return {details, items: Array.from(groups.values())};
    }

    function apply(field, value) {
        if (field.type === 'radio') {
            if (field.value !== value) return false;
            field.checked = true;
            field.dispatchEvent(new Event('change', {bubbles: true}));
        } else if (field.tagName === 'SELECT') {
            const values = Array.isArray(value) ? value : [value];
            if (!values.every(option => Array.from(field.options).some(choice => choice.value === option))) return false;
            const before = Array.from(field.selectedOptions, option => option.value).join('\u0000');
            Array.from(field.options).forEach(option => { option.selected = values.includes(option.value); });
            const after = Array.from(field.selectedOptions, option => option.value).join('\u0000');
            if (before !== after) field.dispatchEvent(new Event('change', {bubbles: true}));
        } else {
            field.value = value;
        }
        return true;
    }

    save.addEventListener('click', async () => {
        save.disabled = true;
        try {
            const current = snapshot();
            const result = await request('PUT', JSON.stringify({version, fields: {assessment: JSON.stringify(current)}}));
            version = result.version;
            versionInput.value = version;
            saved = current;
            restore.hidden = false;
            status.textContent = 'Draft saved.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            save.disabled = false;
        }
    });

    restore.addEventListener('click', async () => {
        if (!saved || !confirm('Replace the current form with the saved draft?')) return;
        save.disabled = restore.disabled = true;
        try {
            const table = form.querySelector('#dynamicTable');
            const descriptions = () => Array.from(table.querySelectorAll('[name$="[hazards]"], [name$="[enviaspects]"]'));
            const indices = () => descriptions().map(field => /^doc\[(\d+)\]/.exec(field.name)[1]);
            const keep = indices()[0];
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            rows.forEach(row => {
                const field = row.querySelector('[name^="doc["]');
                if (field && !field.name.startsWith('doc[' + keep + ']')) row.remove();
            });
            while (descriptions().length < saved.items.length) {
                const count = descriptions().length;
                addItem(false);
                if (descriptions().length === count) throw new Error('Some draft items could not be restored.');
            }
            const pending = new Map(Object.entries(saved.details));
            indices().forEach((index, ordinal) => Object.entries(saved.items[ordinal] || {}).forEach(([key, value]) => {
                pending.set('doc[' + index + '][' + key + ']', value);
            }));
            for (let attempt = 0; pending.size && attempt < 20; attempt += 1) {
                editable().forEach(field => {
                    if (pending.has(field.name) && apply(field, pending.get(field.name))) pending.delete(field.name);
                });
                if (pending.size) await new Promise(resolve => setTimeout(resolve, 100));
            }
            versionInput.value = version;
            refresh();
            openStep('details');
            status.textContent = pending.size ? 'Draft restored. Check selections that are no longer available.' : 'Draft restored.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            save.disabled = restore.disabled = false;
        }
    });

    draft.hidden = false;
    save.disabled = true;
    try {
        const result = await request('GET');
        version = result.version;
        if (result.found && result.fields.assessment) {
            saved = JSON.parse(result.fields.assessment);
            restore.hidden = false;
            status.textContent = 'A saved draft is available.';
        }
        save.disabled = false;
    } catch (error) {
        status.textContent = error.message;
    }
});

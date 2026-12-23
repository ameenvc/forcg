(() => {
    'use strict';

    const form = document.querySelector('[data-record-intake-fields]');
    if (!form) return;
    const attachment = form.querySelector('input[type="file"]');
    const files = form.querySelector('[data-record-intake-files]');
    if (attachment && files) {
        files.setAttribute('aria-live', 'polite');
        attachment.addEventListener('change', () => {
            files.replaceChildren(...Array.from(attachment.files, file => {
                const item = document.createElement('li');
                const size = file.size < 1024 * 1024 ? `${Math.max(1, Math.round(file.size / 1024))} KB` : `${(file.size / (1024 * 1024)).toFixed(1)} MB`;
                item.textContent = `${file.name} · ${size}`;
                return item;
            }));
            files.hidden = !attachment.files.length;
        });
    }

    const division = form.querySelector('#division_select');
    const subdivision = form.querySelector('#area_select');
    if (division && subdivision) {
        const requests = new Map();
        const placeholder = field => field === division ? 'Choose division' : 'Choose subdivision';
        const label = field => field === division ? 'divisions' : 'subdivisions';
        function reset(field) {
            requests.get(field)?.abort();
            requests.delete(field);
            field.replaceChildren(new Option(placeholder(field), ''));
            field.disabled = true;
            field.closest('.form-group').classList.add('d-none');
            field.closest('.form-group').querySelector('[data-scope-status]')?.remove();
            window.jQuery?.(field).trigger('change.select2');
        }
        async function load(field, id, route) {
            reset(field);
            if (!id || String(id) === '0') return;
            const group = field.closest('.form-group');
            group.classList.remove('d-none');
            const status = document.createElement('div');
            status.className = 'record-intake-hint px-3';
            status.setAttribute('role', 'status');
            status.dataset.scopeStatus = '';
            status.textContent = `Loading ${label(field)}…`;
            group.append(status);
            const controller = new AbortController();
            requests.set(field, controller);
            try {
                const response = await fetch(route.replace(':id', encodeURIComponent(id)), {
                    signal: controller.signal, headers: {Accept: 'application/json'}
                });
                if (!response.ok) throw new Error('Lookup failed');
                const {data} = await response.json();
                if (requests.get(field) !== controller) return;
                if (!Array.isArray(data)) throw new Error('Invalid response');
                for (const item of data) field.add(new Option(item.name, item.id));
                field.disabled = data.length === 0;
                window.jQuery?.(field).trigger('change.select2');
                status.textContent = data.length ? '' : `No ${label(field)} are configured for this selection.`;
            } catch (error) {
                if (requests.get(field) !== controller) return;
                status.textContent = `Could not load ${label(field)}. `;
                const retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'btn btn-link btn-sm p-0';
                retry.textContent = 'Try again';
                retry.addEventListener('click', () => {
                    load(field, id, route);
                    group.querySelector('[data-scope-status]')?.setAttribute('tabindex', '-1');
                    group.querySelector('[data-scope-status]')?.focus();
                });
                status.append(retry);
            } finally {
                if (requests.get(field) === controller) requests.delete(field);
            }
        }
        for (const field of [division, subdivision]) {
            if (field.closest('.form-group').classList.contains('d-none')) field.disabled = true;
        }
        const department = form.querySelector('#department, #responsible_department');
        const loadDivisions = () => {
            reset(subdivision);
            return load(division, department.value, form.dataset.scopeDivisions);
        };
        const loadSubdivisions = () => load(subdivision, division.value, form.dataset.scopeSubdivisions);
        if (department) {
            if (window.jQuery) {
                window.jQuery(department).on('change.recordScope', loadDivisions);
                window.jQuery(division).on('change.recordScope', loadSubdivisions);
            } else {
                department.addEventListener('change', loadDivisions);
                division.addEventListener('change', loadSubdivisions);
            }
        }
        if (department?.value && department.value !== '0' && division.options.length === 1) {
            loadDivisions().then(() => {
                if (!division.disabled && division.dataset.previousValue && [...division.options].some(option => option.value === division.dataset.previousValue)) {
                    division.value = division.dataset.previousValue;
                    window.jQuery?.(division).trigger('change.select2');
                    return loadSubdivisions();
                }
            }).then(() => {
                if (!subdivision.disabled && subdivision.dataset.previousValue && [...subdivision.options].some(option => option.value === subdivision.dataset.previousValue)) {
                    subdivision.value = subdivision.dataset.previousValue;
                    window.jQuery?.(subdivision).trigger('change.select2');
                }
            });
        }
    }

    const impact = form.querySelector('[data-record-positive-impact] output');
    if (impact) {
        const weights = {Low: 1, Moderate: 2, High: 3};
        const updateImpact = () => {
            const score = weights[form.elements.likelihood.value] * weights[form.elements.benefit.value];
            const rating = score >= 6 ? 'High' : score >= 3 ? 'Moderate' : 'Low';
            impact.textContent = score ? `${rating} · score ${score}` : 'Choose Likelihood and Benefit to see the result.';
            impact.dataset.rating = score ? rating.toLowerCase() : '';
        };
        form.addEventListener('change', updateImpact);
        form.addEventListener('record-intake-draft-restored', updateImpact);
        updateImpact();
    }
})();

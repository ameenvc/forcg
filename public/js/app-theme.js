(function () {
    'use strict';
    if (window.cgbodAppThemeAdapterReady) return; window.cgbodAppThemeAdapterReady = true;
    const savedStyles = new WeakMap(), chartStyles = new WeakMap(), chartStates = new WeakMap(), chartFonts = new WeakSet(), chartLibraryFonts = new WeakSet();
    const dark = () => document.documentElement.dataset.riskTheme === 'dark';
    function neutral(value, bright) {
        const match = value?.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)$/);
        if (!match || (match[4] !== undefined && Number(match[4]) < .8)) return false;
        const colors = match.slice(1, 4).map(Number);
        return Math.max(...colors) - Math.min(...colors) <= (bright ? 18 : 55) && (bright ? Math.min(...colors) >= 220 : Math.max(...colors) <= 125);
    }
    function adaptInline(root) {
        if (!(root instanceof Element)) return;
        const elements = [...(root.matches('[style]') ? [root] : []), ...root.querySelectorAll('[style]')];
        elements.forEach(element => {
            if (!(element instanceof HTMLElement) || !element.closest('#main-container,.modal,.app-theme-preview') || element.closest('[data-theme-preserve],.badge,.status,.alert') || element.matches('img,canvas,iframe,video,button,a')) return;
            let saved = savedStyles.get(element);
            if (!dark()) {
                if (saved) { Object.entries(saved).forEach(([key, original]) => { if (element.style.getPropertyValue(key) === original.applied) element.style.setProperty(key, original.value, original.priority); }); savedStyles.delete(element); }
                return;
            }
            function override(key, variable) { if (!saved) { saved = {}; savedStyles.set(element, saved); } if (saved[key]) return; const original = {value: element.style.getPropertyValue(key), priority: element.style.getPropertyPriority(key), applied: variable}; saved[key] = original; element.style.setProperty(key, variable, 'important'); }
            const background = element.style.backgroundColor;
            // The table theme owns header and filter backgrounds, including legacy inline fills.
            const tableHeader = element.matches('thead, thead > tr, thead > tr > :is(th, td), thead :is(select, .filter-container, .filter-header)');
            if (!tableHeader && neutral(background, true)) override('background-color', 'var(--app-surface)');
            if (neutral(element.style.color, false)) {
                // Preserve dark text on deliberately coloured light status surfaces.
                let parent = element, lightColour = false;
                for (let i = 0; parent && i < 4; i++, parent = parent.parentElement) { const bg = getComputedStyle(parent).backgroundColor; if (bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent') { const values = bg.match(/[\d.]+/g)?.slice(0, 3).map(Number); lightColour = values && Math.min(...values) > 150 && !neutral(bg, true); break; } }
                if (!lightColour) override('color', 'var(--app-text)');
            }
        });
    }
    function adaptCharts(active = dark()) {
        const Chart = window.Chart; if (!Chart) return;
        if (!chartLibraryFonts.has(Chart)) {
            chartLibraryFonts.add(Chart); const family = getComputedStyle(document.body).fontFamily;
            if (Chart.defaults?.global) { Chart.defaults.global.defaultFontFamily = family; Chart.defaults.global.defaultFontSize = 12; }
            else if (Chart.defaults?.font) { Chart.defaults.font.family = family; Chart.defaults.font.size = 12; }
        }
        Object.values(Chart.instances || {}).forEach(chart => {
            if (!chart.options || chart.canvas?.closest('[data-theme-preserve]')) return;
            const legacy = !!Chart.defaults?.global || Array.isArray(chart.options.scales?.xAxes) || Array.isArray(chart.options.scales?.yAxes);
            const fontChanged = !chartFonts.has(chart);
            if (fontChanged) {
                chartFonts.add(chart); const family = getComputedStyle(document.body).fontFamily;
                if (legacy) {
                    if (chart.options.legend?.labels) { chart.options.legend.labels.fontFamily = family; chart.options.legend.labels.fontSize = 12; }
                    if (chart.options.title) chart.options.title.fontFamily = family;
                    if (chart.options.tooltips) ['titleFontFamily', 'bodyFontFamily', 'footerFontFamily'].forEach(key => { chart.options.tooltips[key] = family; });
                } else if (chart.options.plugins?.legend?.labels) chart.options.plugins.legend.labels.font = {...chart.options.plugins.legend.labels.font, family, size:12};
                Object.values(chart.options.scales || {}).forEach(axes => (Array.isArray(axes) ? axes : [axes]).forEach(scale => {
                    if (!scale.ticks) return;
                    if (legacy) { scale.ticks.fontFamily = family; scale.ticks.fontSize = 12; }
                    else if (typeof scale.ticks.font !== 'function') scale.ticks.font = {...scale.ticks.font, family, size:12};
                }));
                document.fonts?.ready.then(() => { if (chart.ctx) { try { chart.update(legacy ? 0 : 'none'); } catch (error) {} } });
            }
            if (chartStates.get(chart) === active && !fontChanged) return;
            chartStates.set(chart, active);
            let snapshot = chartStyles.get(chart); if (!snapshot) { snapshot = []; chartStyles.set(chart, snapshot); }
            const parentAt = path => path.slice(0, -1).reduce((object, key) => object?.[key], chart.options);
            function paint(path, value) { const object = parentAt(path), key = path[path.length - 1]; if (!object) return; snapshot.push({path, own: Object.prototype.hasOwnProperty.call(object, key), value: object[key]}); object[key] = value; }
            if (!active) {
                snapshot.forEach(entry => { const object = parentAt(entry.path), key = entry.path[entry.path.length - 1]; if (object) { if (entry.own) object[key] = entry.value; else delete object[key]; } });
                chartStyles.delete(chart);
            } else {
                paint(['legend', 'labels', 'fontColor'], '#bfd0eb'); paint(['title', 'fontColor'], '#dce7f8');
                paint(['plugins', 'legend', 'labels', 'color'], '#bfd0eb'); paint(['plugins', 'title', 'color'], '#dce7f8');
                Object.entries(chart.options.scales || {}).forEach(([name, axes]) => (Array.isArray(axes) ? axes : [axes]).forEach((scale, index) => {
                    const path = ['scales', name, ...(Array.isArray(axes) ? [index] : [])];
                    paint([...path, 'ticks', legacy ? 'fontColor' : 'color'], '#a9bddb');
                    paint([...path, scale.gridLines ? 'gridLines' : 'grid', 'color'], '#30415b');
                }));
            }
            if (active || snapshot.length || fontChanged) { try { chart.update(legacy ? 0 : 'none'); } catch (error) { /* A chart may be loading or being removed. */ } }
        });
    }
    let pending = false;
    function apply() { if (pending) return; pending = true; requestAnimationFrame(() => { pending = false; adaptInline(document.body); adaptCharts(); }); }
    document.documentElement.addEventListener('cgbod:themechange', apply);
    const start = () => { apply(); new MutationObserver(records => { if (records.some(record => record.addedNodes.length)) apply(); }).observe(document.body, {childList: true, subtree: true}); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
    window.addEventListener('load', () => setTimeout(apply, 0));
    window.addEventListener('beforeprint', () => adaptCharts(false));
    window.addEventListener('afterprint', apply);
})();


(() => {
    function mount() {
        const controls = document.querySelector('[data-record-management]');
        if (!controls) return;
        const bars = '[data-safety-selection], .operational-selection-bar';
        const checkbox = 'tbody input[type="checkbox"][name="id[]"]:checked';
        const fallback = document.createElement('div');
        fallback.className = 'module-record-management-fallback';
        const buttons = [...controls.querySelectorAll('button, a[href]')];
        const panel = controls.querySelector('.module-record-management-controls');
        buttons.forEach(button => {
            const icon = button.querySelector('i');
            const action = icon?.matches('.fa-trash, .fa-trash-alt') ? 'Delete' :
                icon?.matches('.fa-edit, .fa-pencil, .fa-pencil-alt') ? 'Edit' :
                icon?.matches('.fa-archive') ? 'Archive' : null;
            if (!action || button.matches('[data-toggle="dropdown"]')) return;
            button.classList.add('module-record-management-action');
            if (action === 'Delete') button.classList.add('module-record-management-danger');
            if (icon) icon.setAttribute('aria-hidden', 'true');
            const label = document.createElement('span');
            label.textContent = action;
            button.replaceChildren(...(icon ? [icon, label] : [label]));
            button.setAttribute('aria-label', action + ' selected records');
            const wrapper = button.parentElement;
            if (wrapper !== panel && wrapper.matches('.input-group') && wrapper.children.length === 1) {
                wrapper.replaceWith(button);
            }
        });
        controls.addEventListener('keydown', event => {
            if (event.key === 'Escape' && controls.open) {
                controls.open = false;
                controls.querySelector('summary').focus();
                event.stopPropagation();
            }
        });
        document.addEventListener('click', event => {
            if (controls.open && !controls.contains(event.target)) controls.open = false;
        });
        const selectionOnly = buttons.every(button => button.value === 'id[]');
        const visible = element => !element.closest('[hidden], .modal') && element.getClientRects().length;
        let scheduled = false;

        function update() {
            scheduled = false;
            const bar = [...document.querySelectorAll(bars)].find(visible);
            const tables = [...document.querySelectorAll('#main-container table:not([data-selection-export-only])')].filter(visible);
            const table = tables.find(table => table.querySelector(checkbox))
                || (!selectionOnly ? tables.find(table => table.querySelector('tbody input[type="checkbox"]')) || tables[0] : null);
            let target = bar;
            if (!target && table) {
                const tableArea = table.closest('.dataTables_wrapper, .table-responsive') || table;
                if (fallback.nextElementSibling !== tableArea) tableArea.before(fallback);
                target = fallback;
            }
            if (target && controls.parentElement !== target) target.append(controls);
            const hasSelection = !!bar || !!table?.querySelector(checkbox);
            controls.querySelector('[data-management-label]').textContent = hasSelection ? 'Manage selected' : 'Register actions';
            controls.hidden = !target;
            fallback.hidden = target !== fallback;
            if (!target) controls.open = false;
        }

        function schedule() {
            if (scheduled) return;
            scheduled = true;
            requestAnimationFrame(update);
        }

        document.addEventListener('change', event => {
            if (event.target.matches('table input[type="checkbox"]')) schedule();
        });
        document.addEventListener('operational-selection-change', schedule);
        window.jQuery?.(document).on('shown.bs.tab draw.dt', schedule);
        const main = document.getElementById('main-container');
        if (main) {
            new MutationObserver(records => {
                if (records.some(record => record.target.matches(bars))) schedule();
            }).observe(main, {subtree: true, attributes: true, attributeFilter: ['hidden']});
        }
        update();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount);
    else mount();
})();

document.addEventListener('click', event => {
    document.querySelectorAll('[data-management-menu][open]').forEach(menu => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});
document.addEventListener('keydown', event => {
    const menu = event.target.closest?.('[data-management-menu][open]');
    if (menu && event.key === 'Escape') {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

(() => {
    const fields = panel => [...panel.querySelectorAll('[data-finding-select]')].filter(input => input.getClientRects().length);
    function update(panel) {
        const bar = panel.querySelector('[data-finding-selection-bar]');
        if (!bar) return;
        const rows = fields(panel);
        const selected = rows.filter(input => input.checked);
        const all = panel.querySelector('[data-finding-select-all]');
        all.checked = rows.length > 0 && selected.length === rows.length;
        all.indeterminate = selected.length > 0 && selected.length < rows.length;
        all.disabled = !rows.length;
        bar.hidden = selected.length === 0;
        bar.querySelector('[data-finding-selection-count]').textContent = selected.length + ' selected';
        let available = false;
        bar.querySelectorAll('[data-finding-management-action]').forEach(link => {
            const url = selected.length === 1 ? selected[0].dataset[link.dataset.findingManagementAction + 'Url'] : null;
            link.hidden = !url;
            if (url) link.href = url;
            else link.removeAttribute('href');
            available = available || Boolean(url);
        });
        bar.querySelectorAll('[data-finding-bulk]').forEach(button => {
            button.hidden = selected.length < 2 || !selected.every(input => input.dataset[button.dataset.findingBulk + 'Url']);
            available = available || !button.hidden;
        });
        bar.querySelector('[data-finding-selection-note]').hidden = available;
        if (!selected.length) bar.querySelector('details').open = false;
    }
    document.addEventListener('change', event => {
        if (!event.target.matches('[data-finding-select], [data-finding-select-all]')) return;
        const panel = event.target.closest('[data-finding-management]');
        if (event.target.matches('[data-finding-select-all]')) fields(panel).forEach(input => { input.checked = event.target.checked; });
        update(panel);
    });
    document.addEventListener('finding-selection-refresh', event => update(event.target));
    document.addEventListener('click', event => {
        const bulk = event.target.closest('[data-finding-bulk]');
        const cancel = event.target.closest('[data-finding-bulk-cancel]');
        if (cancel) {
            cancel.closest('dialog').close();
            return;
        }
        if (bulk) {
            const panel = bulk.closest('[data-finding-management]');
            const dialog = panel.querySelector('[data-finding-bulk-dialog]');
            const selected = fields(panel).filter(input => input.checked);
            const operation = bulk.dataset.findingBulk;
            if (!dialog || selected.length < 2 || !selected.every(input => input.dataset[operation + 'Url'])) return;
            const form = dialog.querySelector('form');
            form.reset();
            form.elements.operation.value = operation;
            const ids = form.querySelector('[data-finding-bulk-ids]');
            ids.replaceChildren(...selected.map(field => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = field.value;
                return input;
            }));
            const label = operation === 'archive' ? 'Archive' : 'Restore';
            dialog.querySelector('h2').textContent = label + ' ' + selected.length + ' findings';
            dialog.querySelector('[data-finding-bulk-confirm]').textContent = label;
            bulk.closest('details').open = false;
            dialog.showModal();
            return;
        }
        const button = event.target.closest('[data-finding-selection-clear]');
        if (!button) return;
        const panel = button.closest('[data-finding-management]');
        fields(panel).forEach(input => { input.checked = false; });
        update(panel);
    });
})();

(() => {
    const rowFields = 'tbody input[type="checkbox"][name="id[]"], tbody input[type="checkbox"][name="C_id[]"]';
    const rows = table => Array.from(table.querySelectorAll(rowFields)).filter(input =>
        input.closest('table') === table && !input.disabled && input.getClientRects().length);
    const update = table => {
        const box = table.tHead?.querySelector('[data-standard-register-select-all]');
        if (!box) return;
        const list = rows(table);
        const count = list.filter(input => input.checked).length;
        box.checked = list.length > 0 && count === list.length;
        box.indeterminate = count > 0 && count < list.length;
        box.disabled = list.length === 0;
    };
    const scan = () => {
        document.querySelectorAll('#main-container table').forEach(table => {
            if (!table.tHead || table.closest('.modal') || table.matches('[data-operational-register],[data-safety-register]')) return;
            if (table.tHead.querySelector('input[type="checkbox"]')) {
                update(table);
                return;
            }
            const index = rows(table)[0]?.closest('td')?.cellIndex;
            const header = table.tHead.querySelector('[data-register-selection-heading]') || table.tHead.rows[0]?.cells[index];
            if (!header || (header.textContent.trim() && !header.matches('[data-register-selection-heading]')) || header.querySelector('button,a,select')) return;
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.dataset.standardRegisterSelectAll = '';
            box.setAttribute('aria-label', 'Select all records on this page');
            box.addEventListener('click', event => event.stopPropagation());
            header.classList.add('module-management-checkbox');
            header.append(box);
            update(table);
        });
    };

    document.addEventListener('change', event => {
        const table = event.target.closest('table');
        if (!table) return;
        if (event.target.matches('[data-standard-register-select-all]')) {
            const checked = event.target.checked;
            rows(table).forEach(input => {
                if (input.checked === checked) return;
                input.checked = checked;
                input.dispatchEvent(new Event('change', {bubbles: true}));
            });
        }
        update(table);
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
    else scan();
    window.addEventListener('load', scan);
    window.jQuery?.(document).on('draw.dt shown.bs.tab', scan);
})();

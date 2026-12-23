(function () {
    'use strict';
    const enhanced = new WeakSet();
    function updateSelection(page, table) {
        const bar = page.querySelector('[data-compliance-selection]');
        if (!bar) return;
        const count = table.querySelectorAll('tbody input.checkbox:checked').length;
        bar.hidden = count === 0 || !bar.querySelector('[data-management-menu]');
        bar.querySelector('[data-compliance-selection-count]').textContent = count + ' selected';
        const menu = bar.querySelector('details');
        if (menu && !count) menu.open = false;
        const edit = bar.querySelector('#edit');
        if (edit) edit.hidden = count !== 1;
    }

    function setup() {
        document.querySelectorAll('.compliance-workspace #tabledata').forEach(table => {
            const wrapper = table.closest('.dataTables_wrapper');
            if (!wrapper || !window.jQuery?.fn.dataTable) return;
            const api = window.jQuery(table).DataTable(), page = table.closest('.compliance-workspace');
            if (!table.parentElement.classList.contains('compliance-table-scroll')) {
                const scroll = document.createElement('div'); scroll.className = 'compliance-table-scroll'; scroll.tabIndex = 0;
                scroll.setAttribute('role', 'region'); scroll.setAttribute('aria-label', 'Register table; scroll horizontally for more columns');
                table.before(scroll); scroll.append(table);
            }
            const search = wrapper.querySelector('.dataTables_filter input');
            if (search) { search.placeholder = 'Search records…'; search.setAttribute('aria-label', 'Search register records'); }
            wrapper.querySelectorAll('.headingselect').forEach(select => select.setAttribute('aria-label', select.options[0]?.textContent.trim() || 'Filter records'));
            table.querySelectorAll('.btn-alt-primary').forEach(button => { if (!button.closest('.modal')) button.classList.add('compliance-row-icon'); });
            table.querySelectorAll('a[data-toggle="dropdown"]').forEach(button => button.setAttribute('aria-label', 'Record actions'));
            const length = wrapper.querySelector('.dataTables_length label');
            if (length && !length.dataset.labelled) { Array.from(length.childNodes).filter(node => node.nodeType === 3).forEach(node => node.remove()); length.prepend('Rows '); length.dataset.labelled = 'true'; }
            let footer = wrapper.querySelector('.compliance-table-footer');
            if (!footer) { footer = document.createElement('div'); footer.className = 'compliance-table-footer'; wrapper.append(footer); }
            const info = wrapper.querySelector('.dataTables_info'), pager = wrapper.querySelector('.dataTables_paginate'), state = api.page.info();
            if (info) { footer.append(info); info.textContent = `Showing ${state.recordsDisplay ? state.start + 1 : 0}–${state.end} of ${state.recordsDisplay} entries` + (state.recordsTotal !== state.recordsDisplay ? ` (filtered from ${state.recordsTotal})` : ''); }
            if (pager) {
                footer.append(pager); pager.replaceChildren(); pager.hidden = state.pages <= 1;
                if (state.pages > 1) {
                    const previous = document.createElement('button'), next = document.createElement('button'), position = document.createElement('span');
                    previous.type = next.type = 'button'; previous.className = next.className = 'compliance-page-button';
                    previous.textContent = 'Previous'; next.textContent = 'Next'; previous.disabled = state.page === 0; next.disabled = state.page >= state.pages - 1;
                    position.textContent = `Page ${state.page + 1} of ${state.pages}`; position.setAttribute('aria-live', 'polite');
                    previous.onclick = () => api.page('previous').draw('page'); next.onclick = () => api.page('next').draw('page'); pager.append(previous, position, next);
                }
            }
            if (page.querySelector('[data-compliance-native-tools]')) {
                wrapper.classList.add('compliance-register-data');
                const input = page.querySelector('[data-compliance-search]'), length = page.querySelector('[data-compliance-length]');
                if (input && input !== document.activeElement) input.value = api.search();
                if (length) length.value = String(api.page.len());
                const tabs = page.querySelector('.compliance-status-tabs'), active = tabs?.querySelector('[aria-current=page]'), reset = page.querySelector('[data-compliance-reset]');
                if (reset) reset.hidden = !api.search() && !api.columns().search().toArray().some(Boolean) && (!active || active === tabs.firstElementChild) && page.dataset.compliancePageFiltered !== 'true';
                updateSelection(page, table);
            } else if (page.classList.contains('compliance-register-page')) {
                const panel = page.querySelector('.block-content-full');
                if (panel) {
                    let tools = panel.querySelector('[data-compliance-register-tools]'), controls = panel.querySelector('[data-compliance-register-controls]');
                    if (!tools) { tools = document.createElement('div'); tools.className = 'compliance-register-tools'; tools.dataset.complianceRegisterTools = ''; panel.prepend(tools); }
                    if (!controls) { controls = document.createElement('div'); controls.className = 'compliance-register-controls'; controls.dataset.complianceRegisterControls = ''; tools.after(controls); }
                    const filter = wrapper.querySelector('.dataTables_filter');
                    if (filter) {
                        filter.classList.add('compliance-register-search');
                        if (!filter.querySelector('[data-compliance-search-icon]')) { const icon = document.createElement('span'); icon.dataset.complianceSearchIcon = ''; icon.setAttribute('aria-hidden', 'true'); icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>'; filter.prepend(icon); }
                        const label = filter.querySelector('label'); if (label) Array.from(label.childNodes).filter(node => node.nodeType === 3).forEach(node => node.remove());
                        tools.prepend(filter);
                    }
                    const toolbar = page.querySelector('.compliance-toolbar'), actions = page.querySelector('.compliance-export-actions'), tabs = page.querySelector('.compliance-status-tabs'), rows = wrapper.querySelector('.dataTables_length'), bulk = page.querySelector('.compliance-bulk-actions');
                    if (actions) tools.append(actions); if (tabs) controls.prepend(tabs); if (rows) controls.append(rows);
                    if (bulk) { controls.after(bulk); bulk.hidden = !page.querySelector('#tabledata input.checkbox:checked'); }
                    if (toolbar && !toolbar.children.length) toolbar.remove();
                    const reset = page.querySelector('[data-compliance-reset]'), active = tabs?.querySelector('[aria-current="page"]');
                    if (reset) reset.hidden = !api.search() && !api.columns().search().toArray().some(Boolean) && (!active || active === tabs.firstElementChild) && page.dataset.compliancePageFiltered !== 'true';
                    wrapper.classList.add('compliance-register-data');
                    if (search) search.placeholder = page.dataset.compliancePage === 'licenses' ? 'Search licences, IDs or responsible people…' : 'Search legal requirements, IDs or owners…';
                }
            }
            if (enhanced.has(table)) return;
            enhanced.add(table);
            page.querySelector('[data-compliance-search]')?.addEventListener('input', event => api.search(event.target.value).draw());
            page.querySelector('[data-compliance-length]')?.addEventListener('change', event => api.page.len(Number(event.target.value)).draw());
            page.addEventListener('change', event => {
                if (!event.target.matches('#tabledata input.checkbox')) return;
                if (page.querySelector('[data-compliance-selection]')) {
                    updateSelection(page, table);
                    return;
                }
                const bulk = page.querySelector('.compliance-bulk-actions');
                if (bulk) bulk.hidden = !table.querySelector('input.checkbox:checked');
            });
            page.querySelector('[data-compliance-selection-clear]')?.addEventListener('click', () => {
                table.querySelectorAll('tbody input.checkbox:checked').forEach(input => {
                    input.checked = false;
                    input.dispatchEvent(new Event('change', {bubbles: true}));
                });
            });
            const chooser = page.querySelector('[data-compliance-columns]');
            if (chooser) {
                chooser.addEventListener('click', event => event.stopPropagation());
                api.columns().every(function (index) {
                    const column = this, heading = column.header();
                    const title = heading.querySelector('select')?.options[0]?.textContent.replace(/\s*[⌄⤇]$/, '').trim() || heading.textContent.trim() || 'Select records';
                    if (/^Actions$/i.test(title)) return;
                    const label = document.createElement('label'), input = document.createElement('input'), text = document.createElement('span');
                    input.type = 'checkbox'; input.checked = column.visible(); input.setAttribute('aria-label', `Show ${title} column`); text.textContent = title;
                    input.onchange = () => { column.visible(input.checked); api.columns.adjust(); };
                    label.className = 'compliance-column-option'; label.append(input, text); chooser.append(label);
                });
            }
            page.querySelector('[data-compliance-reset]')?.addEventListener('click', () => {
                api.state.clear(); window.location.assign(page.dataset.compliancePage === 'licenses' ? '/user/compliance/licensepermits' : '/user/compliancemgmt');
            });
        });
    }
    function start() {
        document.querySelectorAll('.compliance-workspace .modal').forEach(modal => {
            if (modal.closest('table')) modal.closest('.compliance-workspace').append(modal);
        });
        setup();
        document.querySelectorAll('.compliance-workspace').forEach(page => {
            page.querySelectorAll('[data-compliance-document]').forEach(button => button.addEventListener('click', () => {
                const form = page.querySelector('[data-compliance-document-form]'), table = page.querySelector('#tabledata');
                if (!form) return;
                form.querySelectorAll('[data-export-id]').forEach(input => input.remove());
                let ids = page.dataset.complianceRecord ? [page.dataset.complianceRecord] : [];
                if (table && window.jQuery?.fn.dataTable?.isDataTable(table)) ids = window.jQuery(table).DataTable().rows({search: 'applied'}).nodes().toArray().map(row => row.dataset.complianceId).filter(Boolean);
                ids.forEach(id => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'ids[]'; input.value = id; input.dataset.exportId = ''; form.append(input); });
                form.action = form.action.replace(/\/(pdf|word|csv)$/, '/' + button.dataset.complianceDocument); form.submit();
            }));
            page.querySelectorAll('[data-compliance-print]').forEach(button => button.addEventListener('click', () => window.print()));
            page.querySelectorAll('form:not([hidden])').forEach(form => {
                if (form.closest('.modal') || !form.querySelector('.form-group')) return;
                form.classList.add('compliance-record-form');
                const submit = form.querySelector('button[type="submit"],input[type="submit"]');
                if (submit) { submit.classList.add('compliance-primary'); const group = submit.closest('.form-group'); if (group) group.classList.add('compliance-form-actions'); }
            });
            const graphData = page.querySelector('[data-compliance-analysis]');
            if (graphData && window.Chart) {
                const data = JSON.parse(graphData.textContent);
                const chartInstances = [];
                const trend = page.querySelector('[data-compliance-trend]');
                const trendCanvas = trend?.querySelector('canvas');
                let trendChart;
                let activePeriod = 'monthly';

                function renderChart(canvas, period = 'monthly') {
                    const key = canvas.dataset.complianceChart;
                    const evaluationTrend = key === 'evaluationTrend';
                    const yearly = evaluationTrend && period === 'yearly';
                    const chartData = data[yearly ? 'evaluationTrendYearly' : key];
                    const comparison = key === 'evaluationComparison';
                    const type = evaluationTrend && !yearly ? 'line' : 'bar';
                    const line = type === 'line';
                    const ink = getComputedStyle(canvas).getPropertyValue('--corrective-ink').trim() || '#303b55';
                    const grid = getComputedStyle(canvas).getPropertyValue('--corrective-border').trim() || '#dce3ef';
                    const dark = document.documentElement.dataset.riskTheme === 'dark';
                    const accent = dark ? '#a2b2ff' : '#5364b5';
                    const labels = comparison ? chartData.labels : Object.keys(chartData);
                    const renewalColors = labels.map(label => /expired/i.test(label) ? (dark ? '#ffaaa0' : '#9b4239')
                        : /Due in (0|31)/i.test(label) ? '#d8a245' : /Due (in 91|after)/i.test(label) ? '#4caa92' : '#a2adbd');
                    const datasets = comparison
                        ? chartData.datasets.map((dataset, index) => ({
                            ...dataset, backgroundColor: ['#4caa92', '#ed6c7e', '#edb44c'][index], maxBarThickness: 25,
                        }))
                        : [{
                            label: evaluationTrend ? 'Evaluations' : 'Licences',
                            data: Object.values(chartData),
                            backgroundColor: key === 'renewals' ? renewalColors : accent,
                            borderColor: accent, borderWidth: line ? 2.5 : 0, maxBarThickness: 36,
                            fill: false, lineTension: 0, pointRadius: 4,
                        }];
                    return new Chart(canvas, {
                        type,
                        data: {labels, datasets},
                        plugins: !line && !comparison && window.overviewBarValues ? [window.overviewBarValues] : [],
                        options: {
                            responsive: true, maintainAspectRatio: false, animation: {duration: 0},
                            layout: {padding: {top: 14}},
                            legend: {display: evaluationTrend || comparison, position: 'bottom', labels: {usePointStyle: true, boxWidth: 9, fontColor: ink}},
                            scales: {
                                xAxes: [{
                                    stacked: comparison,
                                    gridLines: {display: false},
                                    ticks: {fontColor: ink, maxRotation: 0, autoSkip: true, maxTicksLimit: 8,
                                        callback: label => key === 'renewals' ? label.replace('Missing / invalid date', 'No valid date') : label},
                                }],
                                yAxes: [{stacked: comparison, gridLines: {color: grid}, ticks: {beginAtZero: true, precision: 0, maxTicksLimit: 6, fontColor: ink}}],
                            },
                            tooltips: {mode: 'index', intersect: false},
                        },
                    });
                }

                page.querySelectorAll('canvas[data-compliance-chart]').forEach(canvas => {
                    if (canvas === trendCanvas) trendChart = renderChart(canvas);
                    else chartInstances.push({canvas, chart: renderChart(canvas)});
                });
                if (trendChart) {
                    const buttons = trend.querySelectorAll('[data-compliance-period]');
                    const tables = trend.querySelectorAll('[data-compliance-period-counts]');
                    const heading = trend.querySelector('[data-compliance-trend-title]');
                    const periodLabel = trend.querySelector('[data-compliance-trend-period]');
                    buttons.forEach(button => button.addEventListener('click', () => {
                        const period = button.dataset.compliancePeriod;
                        if (activePeriod === period) return;
                        activePeriod = period;
                        heading.textContent = activePeriod === 'yearly' ? 'Recorded evaluations by year' : 'Recorded evaluations by month';
                        periodLabel.textContent = periodLabel.dataset[activePeriod];
                        buttons.forEach(control => control.setAttribute('aria-pressed', String(control === button)));
                        tables.forEach(table => { table.hidden = table.dataset.compliancePeriodCounts !== activePeriod; });
                        trendChart.destroy();
                        trendChart = renderChart(trendCanvas, activePeriod);
                    }));
                }
                document.documentElement.addEventListener('cgbod:themechange', () => {
                    chartInstances.forEach(item => {
                        item.chart.destroy();
                        item.chart = renderChart(item.canvas);
                    });
                    if (trendChart) {
                        trendChart.destroy();
                        trendChart = renderChart(trendCanvas, activePeriod);
                    }
                });
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
    if (window.jQuery) {
        const $ = window.jQuery;
        $(document).on('init.dt draw.dt', (event, settings) => { if (settings?.nTable?.closest('.compliance-workspace')) setup(); });
        // Move action menus out of the horizontal scroll region while open.
        $(document).on('shown.bs.dropdown', '.compliance-workspace .dropdown,.compliance-workspace .btn-group', function (event) {
            if (event.target !== this) return;
            const menu = this.querySelector('.dropdown-menu.show'), button = this.querySelector('[data-toggle="dropdown"]'), root = this.closest('.compliance-workspace');
            if (!menu || !button || !this.closest('.compliance-table-scroll')) return;
            menu._complianceOrigin = {parent: menu.parentNode, next: menu.nextSibling}; root.append(menu); menu.classList.add('compliance-floating-menu');
            const position = () => {
                const rect = button.getBoundingClientRect(), box = menu.getBoundingClientRect();
                menu.style.setProperty('--compliance-menu-left', Math.max(12, Math.min(rect.right - box.width, innerWidth - box.width - 12)) + 'px');
                menu.style.setProperty('--compliance-menu-top', Math.max(12, rect.bottom + box.height + 6 > innerHeight ? rect.top - box.height - 6 : rect.bottom + 6) + 'px');
            };
            const navigate = event => {
                if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); $(button).dropdown('toggle'); button.focus(); return; }
                const items = Array.from(menu.querySelectorAll('.dropdown-item:not(.disabled-link):not(:disabled)')).filter(item => item.getClientRects().length);
                if (!items.length || !['ArrowDown','ArrowUp','Home','End'].includes(event.key)) return;
                event.preventDefault(); event.stopPropagation(); const index = items.indexOf(document.activeElement);
                items[event.key === 'Home' ? 0 : event.key === 'End' ? items.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length].focus();
            };
            position(); window.addEventListener('resize', position); document.addEventListener('scroll', position, true); menu.addEventListener('keydown', navigate);
            menu._complianceCleanup = () => { window.removeEventListener('resize', position); document.removeEventListener('scroll', position, true); menu.removeEventListener('keydown', navigate); };
            this._complianceMenu = menu;
        }).on('hidden.bs.dropdown', '.compliance-workspace .dropdown,.compliance-workspace .btn-group', function () {
            const menu = this._complianceMenu; if (!menu) return;
            const origin = menu._complianceOrigin; menu._complianceCleanup?.(); menu.classList.remove('compliance-floating-menu'); menu.style.removeProperty('--compliance-menu-left'); menu.style.removeProperty('--compliance-menu-top');
            origin.parent.insertBefore(menu, origin.next); delete this._complianceMenu;
        });
    }
})();

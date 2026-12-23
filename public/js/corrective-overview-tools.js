(() => {
    const dataElement = document.getElementById('corrective-overview-data');
    const exportButton = document.getElementById('corrective-overview-export');
    if (!dataElement) return;

    const {scope, metrics, charts, filters, trendCharts, departmentCharts, overviewName = 'Corrective Overview', exportSlug = 'corrective-overview'} = JSON.parse(dataElement.textContent);

    const reviewForm = document.querySelector('#corrective-overview-review form');
    reviewForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = reviewForm.querySelector('[type="submit"]');
        const result = reviewForm.querySelector('[data-corrective-review-result]');
        const body = new FormData(reviewForm);
        Object.entries(filters).forEach(([key, value]) => body.set(key, value));
        submit.disabled = true;
        result.textContent = 'Preparing review…';
        try {
            const response = await fetch(reviewForm.action, {method: 'POST', headers: {Accept: 'application/json'}, body});
            if (!response.ok) throw new Error('Review could not finish. Try again shortly.');
            const review = await response.json();
            result.textContent = review.source + '\n\n' + review.review;
        } catch (error) {
            result.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    const trendControls = [...document.querySelectorAll('[data-trend-mode]')];
    const trendPanels = [...document.querySelectorAll('[data-trend-content]')];
    trendControls.forEach(link => link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const mode = link.dataset.trendMode;
        const panel = trendPanels.find(item => item.dataset.trendContent === mode);
        if (!panel || !trendCharts?.[mode]) return;
        event.preventDefault();
        if (filters.trend_view === mode) return;
        trendPanels.forEach(item => { item.hidden = item !== panel; });
        trendControls.forEach(control => {
            if (control === link) control.setAttribute('aria-current', 'true');
            else control.removeAttribute('aria-current');
        });
        filters.trend_view = mode;
        charts.trend = trendCharts[mode];
        const url = new URL(window.location.href);
        url.searchParams.set('trend_view', mode);
        history.replaceState(history.state, '', url);
        panel.dispatchEvent(new Event('corrective:trend-shown'));
    }));

    if (!exportButton) return;

    document.addEventListener('corrective:pareto-view', event => {
        const {key, mode} = event.detail;
        if (key === 'overdue' && departmentCharts?.[mode]) {
            filters.department_view = mode;
            charts.overdue = departmentCharts[mode];
        }
        const graph = selections.find(item => item.id === key);
        if (graph) graph.box.setAttribute('aria-label', 'Include ' + graph.panel.querySelector('h3').textContent + ' (Pareto) in export');
    });

    const status = document.querySelector('[data-corrective-tools-status]');
    const overview = document.querySelector('.corrective-analysis-overview');
    const selections = Array.from(overview.querySelectorAll('[data-corrective-graph]')).map(panel => {
        const label = document.createElement('label');
        label.className = 'corrective-graph-select d-print-none';
        const box = document.createElement('input');
        box.type = 'checkbox';
        const title = panel.querySelector('h2, h3');
        const chartName = title.textContent.trim() + (panel.classList.contains('corrective-pareto-panel') ? ' (Pareto)' : '');
        box.setAttribute('aria-label', 'Include ' + chartName + ' in export');
        label.append(box, ' Include in export');
        const exportAnchor = panel.classList.contains('corrective-pareto-panel') ? title.parentElement : title;
        exportAnchor.after(label);
        box.addEventListener('change', syncSelection);
        return {panel, box, id: panel.dataset.correctiveGraph};
    });
    let busy = false;

    function syncSelection() {
        const ids = [];
        selections.forEach(({panel, box, id}) => {
            panel.classList.toggle('is-export-selected', box.checked);
            if (box.checked) ids.push(id);
        });
        exportButton.querySelector('[data-corrective-export-label]').textContent = ids.length ? 'Export selected (' + ids.length + ')' : 'Export';
        return ids;
    }

    document.querySelectorAll('[data-corrective-select]').forEach(button => {
        button.addEventListener('click', () => {
            selections.forEach(({box}) => { box.checked = button.dataset.correctiveSelect === 'all'; });
            syncSelection();
        });
    });

    function download(blob, filename) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function csv(list, selected) {
        const brand = window.CGBODExportBranding?.data || {};
        const rows = [['Company', brand.name || ''], [overviewName], ['Scope', scope]];
        if (!selected) rows.push([], ['Measure', 'Count'], ...Object.entries(metrics));
        list.forEach(([title, , series, labels]) => {
            const names = Object.keys(series);
            rows.push([], [title], ['Label', ...names]);
            labels.forEach((label, index) => rows.push([label, ...names.map(name => series[name][index])]));
        });
        const quote = value => {
            const text = String(value ?? '');
            const escaped = /^[\x00-\x20]*[=+@-]|^[\t\r\n]/.test(text) ? "'" + text : text;
            return '"' + escaped.replace(/"/g, '""') + '"';
        };
        const text = rows.map(row => row.map(quote).join(',')).join('\r\n');
        download(new Blob(['\uFEFF', text], {type: 'text/csv;charset=utf-8'}), exportSlug + '.csv');
    }

    async function powerPoint(list, selected) {
        if (!window.PptxGenJS) throw new Error('PowerPoint export is unavailable. Refresh and try again.');
        const deck = new window.PptxGenJS();
        deck.layout = 'LAYOUT_WIDE';
        deck.title = overviewName;
        const brand = window.CGBODExportBranding?.data || {};
        function slide(title) {
            const page = deck.addSlide();
            page.addText(title, {x: .5, y: .35, w: 12.2, h: .55, fontSize: 24, bold: true, color: '223653'});
            page.addText(scope, {x: .5, y: .95, w: 12.2, h: .48, fontSize: 11, color: '526B88', fit: 'shrink'});
            if (brand.logo) {
                const scale = Math.min(.8 / brand.width, .35 / brand.height);
                page.addImage({data: brand.logo, x: .5, y: 7, w: brand.width * scale, h: brand.height * scale});
            }
            if (brand.name) page.addText(brand.name, {x: brand.logo ? 1.45 : .5, y: 7, w: 10, h: .3, fontSize: 10});
            return page;
        }
        if (!selected) {
            slide(overviewName).addTable([['Measure', 'Count'], ...Object.entries(metrics)], {
                x: .6, y: 1.55, w: 12.1, fontSize: 15, rowH: .4
            });
        }
        list.forEach(([title, type, series, labels]) => {
            if (!labels.length || (type === 'doughnut' && !Object.values(series)[0].some(Boolean))) {
                slide(title).addText('No chart data for this view.', {x: .6, y: 2.1, w: 12, h: .4});
                return;
            }
            for (let start = 0; start < labels.length; start += 18) {
                const chunk = labels.slice(start, start + 18);
                slide(title + (start ? ' (continued)' : '')).addChart(deck.ChartType[type === 'column' ? 'bar' : type], Object.entries(series).map(([name, values]) => ({
                    name, labels: chunk, values: values.slice(start, start + chunk.length)
                })), {
                    x: .55, y: 1.6, w: 12.15, h: 5.1, showLegend: true, legendPos: 'b',
                    barDir: type === 'column' ? 'col' : 'bar', showValue: type === 'bar' || type === 'column', chartColors: ['6877BD', 'B9415A', '228779', '8173AA'], valAxisMinVal: 0
                });
            }
        });
        await deck.writeFile({fileName: exportSlug + '.pptx'});
    }

    async function word(ids) {
        const url = new URL(window.location.pathname, window.location.origin);
        url.search = new URLSearchParams({...filters, export: 'word'}).toString();
        ids.forEach(id => url.searchParams.append('charts[]', id));
        const response = await fetch(url, {credentials: 'same-origin'});
        if (!response.ok || !response.headers.get('content-type')?.includes('wordprocessingml.document')) {
            throw new Error('Word export could not finish. Refresh and try again.');
        }
        download(await response.blob(), exportSlug + '.docx');
    }

    document.querySelectorAll('[data-corrective-export]').forEach(button => {
        button.addEventListener('click', async () => {
            if (busy) return;
            const ids = syncSelection();
            const list = Object.entries(charts).filter(([id]) => !ids.length || ids.includes(id)).map(([, chart]) => chart);
            const format = button.dataset.correctiveExport;
            busy = true;
            exportButton.setAttribute('aria-busy', 'true');
            status.hidden = false;
            status.textContent = 'Preparing export…';
            try {
                if (format === 'csv') csv(list, ids.length > 0);
                if (format === 'pptx') await powerPoint(list, ids.length > 0);
                if (format === 'word') await word(ids);
                if (format === 'print') {
                    document.body.classList.toggle('corrective-print-selected', ids.length > 0);
                    try {
                        window.print();
                    } finally {
                        document.body.classList.remove('corrective-print-selected');
                    }
                }
                status.textContent = format === 'print' ? 'Print view opened.' : 'Export downloaded.';
            } catch (error) {
                status.textContent = error.message || 'Export could not finish.';
            } finally {
                busy = false;
                exportButton.removeAttribute('aria-busy');
            }
        });
    });
})();

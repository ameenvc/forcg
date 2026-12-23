(() => {
    const dashboard = document.querySelector('.safety-analysis');
    if (!dashboard) return;

    const scoreboard = dashboard.querySelector('#safety-department-summary');
    const search = scoreboard?.querySelector('[data-department-search]');
    if (search) {
        const rows = [...scoreboard.querySelectorAll('tbody tr')];
        const count = scoreboard.querySelector('[data-department-count]');
        const filter = () => {
            const term = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach(row => {
                row.hidden = !row.cells[0].textContent.trim().toLocaleLowerCase().includes(term);
                if (!row.hidden) visible++;
            });
            count.textContent = visible
                ? `${visible} of ${rows.length} departments`
                : 'No matching departments.';
        };
        search.addEventListener('input', filter);
        filter();
    }

    const chartLibrary = window.Chart;
    if (!chartLibrary) return;
    const initialized = new WeakSet();

    function renderData(chart, panel) {
        const table = document.createElement('table');
        table.className = 'table safety-analysis-table mb-0';
        const heading = table.createTHead().insertRow();
        const {labels = [], datasets = []} = chart.data;
        ['Category', ...datasets.map(series => series.label || 'Records')].forEach(label => {
            const cell = document.createElement('th');
            cell.scope = 'col';
            cell.textContent = label;
            heading.append(cell);
        });
        const body = table.createTBody();
        labels.forEach((label, index) => {
            const row = body.insertRow();
            [label, ...datasets.map(series => series.data[index] ?? '—')].forEach(value => {
                row.insertCell().textContent = value;
            });
        });
        if (!labels.length) {
            const cell = body.insertRow().insertCell();
            cell.colSpan = heading.cells.length;
            cell.textContent = 'No chart data for this view.';
        }
        panel.querySelector('[data-chart-values]').replaceChildren(table);
    }

    const plugin = {
        id: 'safetyAnalysisData',
        beforeInit(chart) {
            if (!chart.canvas.closest('[data-safety-chart]')) return;
            const options = chart.options;
            options.maintainAspectRatio = false;
            const legend = options.plugins?.legend || options.legend;
            if (legend && legend.labels) {
                Object.assign(legend.labels, {usePointStyle: true, boxWidth: 9, padding: 14});
            }
            if (chart.config.type === 'line') {
                chart.data.datasets.forEach(series => {
                    series.borderWidth = 2;
                    series.pointRadius = 2;
                    series.pointHoverRadius = 5;
                });
            }
        },
        afterUpdate(chart) {
            const panel = chart.canvas.closest('.safety-analysis-panel')?.querySelector('.safety-chart-data');
            if (!panel) return;
            panel.hidden = false;
            if (!initialized.has(chart)) {
                initialized.add(chart);
                panel.addEventListener('toggle', () => {
                    if (panel.open) renderData(chart, panel);
                });
            }
            if (panel.open) renderData(chart, panel);
        }
    };
    if (chartLibrary.register) chartLibrary.register(plugin);
    else chartLibrary.plugins.register(plugin);
})();

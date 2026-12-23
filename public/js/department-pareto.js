(function () {
    'use strict';
    const charts = new Map();
    function paretoColors(panel) {
        const theme = getComputedStyle(panel);
        return {
            ink: theme.getPropertyValue('--corrective-ink').trim(),
            bar: theme.getPropertyValue(panel.dataset.workloadPanel === 'overdue' ? '--corrective-coral' : '--corrective-teal').trim(),
            line: theme.getPropertyValue('--corrective-link').trim(),
            grid: theme.getPropertyValue('--corrective-border').trim(),
        };
    }

    window.showDepartmentPareto = function (panel) {
        const frame = panel.querySelector('[data-workload-pareto]');
        if (!frame || !window.Chart) return;
        if (charts.has(panel)) {
            charts.get(panel).resize();
            return;
        }
        const canvas = frame.querySelector('canvas');
        const counts = JSON.parse(canvas.dataset.departmentCounts);
        const entries = Array.isArray(counts[0]) ? counts : Object.entries(counts);
        const values = entries.map(([, count]) => count);
        const total = values.reduce((sum, count) => sum + count, 0);
        let running = 0;
        const share = values.map(count => Math.round(100 * (running += count) / total));
        const {ink, bar, line, grid} = paretoColors(panel);
        frame.hidden = false;
        const fallback = panel.querySelector('[data-workload-fallback]');
        if (fallback) fallback.hidden = true;
        charts.set(panel, new window.Chart(canvas, {
            type: 'bar',
            plugins: window.overviewBarValues ? [window.overviewBarValues] : [],
            data: {
                labels: entries.map(([name]) => name),
                datasets: [
                    {type: 'line', label: 'Cumulative share', data: share, yAxisID: 'share', borderColor: line, backgroundColor: line,
                        fill: false, lineTension: 0, borderWidth: 2, pointRadius: 3},
                    {label: canvas.dataset.departmentLabel, data: values, backgroundColor: bar, maxBarThickness: 36},
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false, animation: {duration: 0},
                legend: {position: 'bottom', labels: {fontColor: ink, boxWidth: 10}},
                scales: {
                    xAxes: [{ticks: {fontColor: ink, fontSize: 11, autoSkip: false, maxRotation: 0, callback(label) {
                        // Reserve space for both value axes and leave a gap between category labels.
                        const width = Math.max(12, (this.chart.width - 90) / entries.length - 6);
                        const ctx = this.ctx;
                        const defaults = window.Chart.defaults.global;
                        ctx.save();
                        ctx.font = `${defaults.defaultFontStyle} 11px ${defaults.defaultFontFamily}`;
                        const fits = text => ctx.measureText(text).width <= width;
                        const lines = [];
                        let remaining = label;
                        while (remaining && lines.length < 3) {
                            if (fits(remaining)) {
                                lines.push(remaining);
                                break;
                            }
                            const lastLine = lines.length === 2;
                            let end = remaining.length;
                            while (end > 0 && !fits(remaining.slice(0, end).trimEnd() + (lastLine ? '…' : ''))) end--;
                            const space = remaining.lastIndexOf(' ', end);
                            if (!lastLine && space > 0) end = space;
                            lines.push(remaining.slice(0, end).trimEnd() + (lastLine ? '…' : ''));
                            remaining = remaining.slice(Math.max(1, end)).trimStart();
                        }
                        ctx.restore();
                        return lines;
                    }}, gridLines: {display: false}}],
                    yAxes: [
                        {ticks: {fontColor: ink, beginAtZero: true, precision: 0}, gridLines: {color: grid, zeroLineColor: grid}},
                        {id: 'share', position: 'right', ticks: {fontColor: ink, min: 0, max: 100, stepSize: 25, callback: value => value + '%'},
                            gridLines: {drawOnChartArea: false}},
                    ],
                },
                tooltips: {mode: 'index', intersect: false, callbacks: {label(item, data) {
                    const series = data.datasets[item.datasetIndex];
                    return series.label + ': ' + item.yLabel + (series.yAxisID === 'share' ? '%' : '');
                }}},
            },
        }));
    };

    document.documentElement.addEventListener('cgbod:themechange', () => {
        charts.forEach((chart, panel) => {
            const {ink, bar, line, grid} = paretoColors(panel);
            const [shareSeries, countSeries] = chart.data.datasets;
            shareSeries.borderColor = line;
            shareSeries.backgroundColor = line;
            countSeries.backgroundColor = bar;
            chart.options.legend.labels.fontColor = ink;
            [...chart.options.scales.xAxes, ...chart.options.scales.yAxes].forEach(axis => {
                axis.ticks.fontColor = ink;
            });
            chart.options.scales.yAxes[0].gridLines.color = grid;
            chart.options.scales.yAxes[0].gridLines.zeroLineColor = grid;
            chart.update(0);
        });
    });
    function loadScript(url) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.onload = resolve;
            script.onerror = reject;
            document.head.append(script);
        });
    }

    let chartAssets;
    function reveal(panel) {
        if (!panel.querySelector('[data-workload-pareto]')) return;
        if (window.Chart) {
            window.showDepartmentPareto(panel);
            return;
        }
        if (!chartAssets) {
            chartAssets = Promise.all([loadScript(panel.dataset.chartSrc), loadScript(panel.dataset.chartLabelsSrc)]);
        }
        chartAssets.then(() => window.showDepartmentPareto(panel)).catch(() => {
            // Department counts remain available if a chart asset fails to load.
        });
    }

    const panels = document.querySelectorAll('[data-department-pareto]');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.filter(entry => entry.isIntersecting).forEach(entry => {
                observer.unobserve(entry.target);
                reveal(entry.target);
            });
        }, {rootMargin: '240px'});
        panels.forEach(panel => observer.observe(panel));
    } else {
        panels.forEach(reveal);
    }
})();

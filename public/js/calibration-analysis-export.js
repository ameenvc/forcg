(() => {
    const button = document.querySelector('[data-calibration-analysis-ppt]');
    if (!button) return;
    const feedback = document.querySelector('[data-calibration-analysis-export-status]');

    button.addEventListener('click', async () => {
        button.disabled = true;
        feedback.textContent = 'Preparing PowerPoint…';
        try {
            const {metrics, charts, scope} = JSON.parse(document.querySelector('[data-calibration-analysis-data]').textContent);
            const deck = new window.PptxGenJS();
            deck.layout = 'LAYOUT_WIDE';
            deck.title = 'Calibration analysis';

            const overview = deck.addSlide();
            overview.addText(deck.title, {x: .6, y: .3, w: 12, h: .6, fontSize: 28, bold: true, color: '203451'});
            overview.addText(scope, {x: .6, y: .95, w: 12, h: .28, fontSize: 12, color: '526478'});
            Object.entries(metrics).forEach(([label, value], index) => {
                const x = .6 + index % 3 * 4.1;
                const y = 1.5 + Math.floor(index / 3) * 1.25;
                overview.addText(label, {x, y, w: 3.8, h: .3, fontSize: 13, color: '526478'});
                overview.addText(String(value), {x, y: y + .32, w: 3.8, h: .5, fontSize: 25, bold: true, color: '203451'});
            });
            charts.forEach(({title, type, labels, series}) => {
                for (let start = 0; start < Math.max(labels.length, 1); start += 12) {
                    const end = Math.min(start + 12, labels.length);
                    const slide = deck.addSlide();
                    const heading = labels.length > 12 ? title + ' · ' + (start + 1) + '–' + end : title;
                    slide.addText(heading, {x: .6, y: .3, w: 12, h: .6, fontSize: 24, bold: true, color: '203451'});
                    if (!end) {
                        slide.addText('No records for this chart.', {x: .6, y: 1.2, w: 12, h: .5, fontSize: 16});
                        continue;
                    }
                    const data = Object.entries(series).map(([name, values]) => ({
                        name, labels: labels.slice(start, end), values: values.slice(start, end),
                    }));
                    const chartType = type === 'line' ? deck.ChartType.line
                        : ['doughnut', 'stage-distribution'].includes(type) ? deck.ChartType.doughnut : deck.ChartType.bar;
                    slide.addChart(chartType, data, {x: .6, y: 1.1, w: 12, h: 5.8,
                        barDir: ['horizontalBar', 'ranked'].includes(type) ? 'bar' : 'col', showLegend: data.length > 1 || ['doughnut', 'stage-distribution'].includes(type),
                        catAxisLabelFontSize: 10, showValue: true, valAxisMinVal: 0, chartColors: ['4969D8', '348478', 'BA596D', 'C78936', '449BAF']});
                }
            });
            await deck.writeFile({fileName: 'calibration-analysis.pptx'});
            feedback.textContent = 'PowerPoint exported.';
        } catch {
            feedback.textContent = 'Could not export PowerPoint. Try again.';
        } finally {
            button.disabled = false;
        }
    });
})();

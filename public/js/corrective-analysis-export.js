(() => {
    const page = document.querySelector('[data-corrective-analysis]');
    if (!page) return;
    const button = page.querySelector('[data-corrective-analysis-ppt]');
    const feedback = page.querySelector('[data-corrective-analysis-export-status]');

    button.addEventListener('click', async () => {
        button.disabled = true;
        feedback.hidden = false;
        feedback.textContent = 'Preparing PowerPoint…';
        try {
            const {sections, scope} = JSON.parse(page.querySelector('[data-corrective-analysis-data]').textContent);
            const deck = new window.PptxGenJS();
            deck.layout = 'LAYOUT_WIDE';
            deck.title = 'NCR and corrective action analysis';
            deck.subject = scope;
            sections.forEach(([title, values]) => {
                const entries = Object.entries(values);
                for (let start = 0; start < Math.max(entries.length, 1); start += 12) {
                    const slice = entries.slice(start, start + 12);
                    const slide = deck.addSlide();
                    const heading = entries.length > 12 ? title + ' · ' + (start + 1) + '–' + (start + slice.length) : title;
                    slide.addText(heading, {x: .5, y: .35, w: 12, h: .55, fontSize: 24, bold: true, color: '203451'});
                    slide.addText(scope, {x: .5, y: .9, w: 12, h: .3, fontSize: 10, color: '526478'});
                    if (!slice.length) {
                        slide.addText('No matching records.', {x: .5, y: 1.35, w: 12, h: .5, fontSize: 16});
                        continue;
                    }
                    slide.addChart(deck.ChartType.bar, [{
                        name: 'Records', labels: slice.map(([label]) => label), values: slice.map(([, value]) => value),
                    }], {x: .5, y: 1.35, w: 12, h: 5.4, barDir: 'bar', showValue: true,
                        showLegend: false, chartColors: ['4969D8'], valAxisMinVal: 0});
                }
            });
            await deck.writeFile({fileName: 'ncr-and-corrective-action-analysis.pptx'});
            feedback.textContent = 'PowerPoint exported.';
        } catch {
            feedback.textContent = 'Could not export PowerPoint. Try again.';
        } finally {
            button.disabled = false;
        }
    });
})();

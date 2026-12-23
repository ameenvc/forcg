(() => {
    const dashboard = document.querySelector('[data-hse-analysis]');
    if (!dashboard) return;

    const powerpoint = dashboard.querySelector('[data-hse-analysis-ppt]');
    const feedback = dashboard.querySelector('[data-hse-analysis-export-message]');
    dashboard.querySelector('[data-hse-analysis-pdf]').addEventListener('click', () => window.print());

    powerpoint.addEventListener('click', async () => {
        powerpoint.disabled = true;
        feedback.textContent = 'Preparing PowerPoint…';
        try {
            const charts = [...dashboard.querySelectorAll('canvas')].filter(canvas => canvas.width && canvas.height);
            if (!charts.length) {
                feedback.textContent = 'No charts are available to export.';
                return;
            }

            const deck = new window.PptxGenJS();
            deck.layout = 'LAYOUT_WIDE';
            deck.title = 'HSE observation analysis';
            const brand = window.CGBODExportBranding?.data || {};
            deck.company = brand.name || '';
            charts.forEach(canvas => {
                const slide = deck.addSlide();
                const dark = document.documentElement.dataset.riskTheme === 'dark';
                slide.background = {color: dark ? '17243A' : 'FFFFFF'};
                const ink = dark ? 'DEEBFC' : '253956';
                const heading = document.getElementById(canvas.getAttribute('aria-labelledby'));
                slide.addText(heading?.textContent.trim() || 'HSE observation analysis', {
                    x: .55, y: .35, w: 12.25, h: .6, fontSize: 24, bold: true, color: ink, fit: 'shrink'
                });
                const ratio = Math.min(12 / canvas.width, 5.6 / canvas.height);
                const width = canvas.width * ratio;
                slide.addImage({data: canvas.toDataURL('image/png'), x: (13.333 - width) / 2, y: 1.05, w: width, h: canvas.height * ratio});
                slide.addText([brand.name, 'HSE observation analysis'].filter(Boolean).join(' · '), {
                    x: .55, y: 7.02, w: 12, h: .22, fontSize: 10, color: ink
                });
            });

            await deck.writeFile({fileName: 'hse-observation-analysis.pptx'});
            feedback.textContent = 'PowerPoint downloaded.';
        } catch {
            feedback.textContent = 'PowerPoint could not be created. Try again after the charts finish loading.';
        } finally {
            powerpoint.disabled = false;
        }
    });
})();

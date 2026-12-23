(function () {
    'use strict';
    const root = document.getElementById('risk-analysis'); if (!root) return;
    const reviewTrend = root.querySelector('[data-risk-review-trend]');
    if (reviewTrend) {
        reviewTrend.addEventListener('click', event => {
            const link = event.target.closest('[data-review-period]');
            if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();

            const period = link.dataset.reviewPeriod;
            reviewTrend.querySelectorAll('[data-review-period-panel]').forEach(panel => {
                panel.hidden = panel.dataset.reviewPeriodPanel !== period;
            });
            reviewTrend.querySelectorAll('[data-review-period]').forEach(toggle => {
                if (toggle === link) toggle.setAttribute('aria-current', 'true');
                else toggle.removeAttribute('aria-current');
            });

            const url = new URL(window.location.href);
            if (period === 'yearly') url.searchParams.set('review_period', period);
            else url.searchParams.delete('review_period');
            window.history.replaceState(window.history.state, '', url);

            const field = root.querySelector('[data-backlog-year-form]').elements.namedItem('review_period');
            field.value = period;
            field.disabled = period === 'monthly';

        });
    }
    const workload = root.querySelector('[data-risk-workload-departments]');
    if (workload) {
        const toggles = workload.querySelector('[data-workload-toggles]');
        const buttons = toggles.querySelectorAll('[data-workload-mode]');
        const panels = workload.querySelectorAll('[data-workload-panel]');
        toggles.hidden = false;
        buttons.forEach(button => button.addEventListener('click', () => {
            panels.forEach(panel => {
                panel.hidden = panel.dataset.workloadPanel !== button.dataset.workloadMode;
                if (!panel.hidden) window.showDepartmentPareto(panel);
            });
            buttons.forEach(toggle => toggle.setAttribute('aria-pressed', String(toggle === button)));
        }));
        panels.forEach(panel => { if (!panel.hidden) window.showDepartmentPareto(panel); });
    }
    const ratingForm = root.querySelector('[data-risk-rating-form]');
    if (ratingForm) {
        const panel = ratingForm.closest('[data-risk-export-panel]');
        const feedback = panel.querySelector('[data-risk-rating-status]');
        const updating = panel.querySelector('[data-risk-rating-updating]');
        const reset = ratingForm.querySelector('[data-rating-reset]');
        const year = ratingForm.elements.rating_year;
        let pending;

        async function loadRatings(value) {
            if (pending) pending.abort();
            const request = new AbortController();
            pending = request;
            const url = new URL(window.location.href);
            if (value) url.searchParams.set('rating_year', value);
            else url.searchParams.delete('rating_year');
            feedback.hidden = true;
            if (updating) updating.hidden = false;
            panel.querySelector('[data-risk-rating-result]').setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(url, {headers: {'X-Risk-Fragment': 'rating-totals'}, signal: request.signal});
                if (!response.ok) throw new Error('Rating request failed');
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const result = doc.querySelector('[data-risk-rating-result]');
                if (!result || request.signal.aborted) throw new Error('Rating totals unavailable');
                panel.querySelector('[data-risk-rating-result]').replaceWith(result);
                window.history.replaceState(window.history.state, '', url);
                year.value = value;
                const backlogYear = root.querySelector('[data-backlog-year-form]').elements.namedItem('rating_year');
                backlogYear.value = value;
                backlogYear.disabled = !value;
                root.querySelectorAll('[data-review-period]').forEach(link => {
                    const href = new URL(link.href);
                    if (value) href.searchParams.set('rating_year', value);
                    else href.searchParams.delete('rating_year');
                    link.href = href.href;
                });
                feedback.hidden = true;
            } catch (error) {
                if (!request.signal.aborted) {
                    feedback.textContent = 'Rating totals could not be loaded. Try again.';
                    feedback.hidden = false;
                }
            } finally {
                if (pending === request) {
                    if (updating) updating.hidden = true;
                    panel.querySelector('[data-risk-rating-result]').removeAttribute('aria-busy');
                }
            }
        }

        ratingForm.addEventListener('submit', event => {
            event.preventDefault();
            loadRatings(year.value);
        });
        reset.addEventListener('click', event => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            loadRatings('');
        });
    }

    function selectedWorkloadTables() {
        return [...root.querySelectorAll('[data-risk-export]:checked')]
            .map(box => box.closest('[data-risk-export-panel]').querySelector('[data-export-table]'))
            .filter(Boolean)
            .map(table => JSON.parse(table.dataset.exportTable));
    }
    const data = JSON.parse(root.dataset.analysis);
    const get = id => document.getElementById(id);
    const ratings = ['High', 'Moderate', 'Low', 'Unassessed'], colors = {High: '#eb6476', Moderate: '#e8b453', Low: '#48a991', Unassessed: '#a2acc0'};
    let selectedGroup = '';
    function current() { return selectedGroup ? data.groups[selectedGroup] : {counts: data.totals, stages: data.stages, reviewQueue: data.reviewQueue, responses: data.responses, quality: data.quality}; }
    function render() {
        const {counts, reviewQueue} = current();
        const profileScope = root.querySelector('[data-risk-profile-scope]');
        if (profileScope) profileScope.textContent = selectedGroup || 'All groups';
        const reviewRing = root.querySelector('[data-risk-review-ring]');
        if (reviewRing) {
            const {pending, total, rate} = reviewQueue;
            reviewRing.style.setProperty('--review-angle', ((rate ?? 0) * 3.6) + 'deg');
            root.querySelector('[data-risk-review-rate]').textContent = rate === null ? '—' : rate + '%';
            root.querySelector('[data-risk-review-caption]').textContent = total
                ? `${pending.toLocaleString()} of ${total.toLocaleString()} risks awaiting review (${rate}%)`
                : 'No active risks or risks awaiting periodic review';
        }

        root.querySelectorAll('[data-analysis-count]').forEach(node => { node.textContent = counts[node.dataset.analysisCount]; });
        get('analysis-selected-scope').textContent = selectedGroup || 'All groups'; get('analysis-donut-total').textContent = counts.total;
        let offset = 0; const stops = [];
        ratings.forEach(rating => {
            const share = counts.total ? counts[rating] / counts.total * 100 : 0;
            root.querySelector(`[data-analysis-legend="${rating}"]`).textContent = counts[rating];
            root.querySelector(`[data-analysis-percent="${rating}"]`).textContent = `${Math.round(share)}%`;
            stops.push(`${colors[rating]} ${offset}% ${offset + share}%`); offset += share;
        });
        const donut = get('analysis-donut'); donut.style.background = counts.total ? `conic-gradient(${stops.join(',')})` : 'var(--cgbod-border)';
        donut.setAttribute('aria-label', `${counts.total} risks. ${ratings.map(rating => `${rating}: ${counts[rating]}`).join(', ')}`);
        get('analysis-rating-note').textContent = counts.total ? `${Math.round(counts.High / counts.total * 100)}% of risks in this view are rated High. Ratings use the approved 3 × 3 matrix.` : 'No risks recorded in this view yet.';
        root.querySelectorAll('[data-analysis-group]').forEach(button => { const selected = button.dataset.analysisGroup === selectedGroup; button.setAttribute('aria-pressed', String(selected)); button.closest('tr').classList.toggle('is-active', selected); });
        root.querySelectorAll('[data-analysis-quality]').forEach(node => { node.textContent = current().quality[node.dataset.analysisQuality]; });
        renderBreakdown('analysis-responses', current().responses);
    }
    root.addEventListener('click', event => { const button = event.target.closest('[data-analysis-group]'); if (button) { selectedGroup = selectedGroup === button.dataset.analysisGroup ? '' : button.dataset.analysisGroup; render(); } });
    get('analysis-reset').addEventListener('click', () => { selectedGroup = ''; render(); });
    function renderBreakdown(id, values) {
        const container = get(id); container.replaceChildren();
        const entries = Object.entries(values).sort((a, b) => b[1] - a[1]);
        if (!entries.length) { container.textContent = 'No records in this view.'; return; }
        const total = entries.reduce((sum, [, count]) => sum + Number(count), 0);
        entries.forEach(([label, count]) => {
            const row = document.createElement('div'), name = document.createElement('span'), number = document.createElement('strong'), share = document.createElement('small'), track = document.createElement('div'), fill = document.createElement('span');
            const percentage = total ? Number(count) / total * 100 : 0;
            row.className = 'risk-breakdown-row'; name.className = 'risk-breakdown-label';
            name.textContent = label; number.textContent = count; share.textContent = Math.round(percentage) + '%';
            share.className = 'risk-breakdown-share'; track.className = 'risk-breakdown-track'; track.setAttribute('aria-hidden', 'true');
            fill.style.width = percentage + '%'; track.append(fill); row.append(name, number, share, track); container.append(row);
        });
    }
    function csvCell(value) {
        let text = String(value == null ? '' : value);
        // Treat organization-supplied labels as text when opened in a spreadsheet.
        if (typeof value === 'string' && /^[\s]*[=+\-@]/.test(text)) text = "'" + text;
        return '"' + text.replace(/"/g, '""') + '"';
    }
    get('analysis-export-csv').addEventListener('click', () => {
        const snapshot = current(), scope = selectedGroup || 'All groups';
        const rows = [['Section', 'Scope', 'Item', 'Total', 'High', 'Moderate', 'Low', 'Unassessed', 'Count', 'Percentage']];
        const countsRow = (section, item, counts) => rows.push([section, scope, item, counts.total, counts.High, counts.Moderate, counts.Low, counts.Unassessed, '', '']);
        countsRow('Summary', scope, snapshot.counts);
        ratings.forEach(rating => rows.push(['Rating distribution', scope, rating, '', '', '', '', '', snapshot.counts[rating], snapshot.counts.total ? Math.round(snapshot.counts[rating] / snapshot.counts.total * 100) + '%' : '0%']));
        Object.entries(data.groups).filter(([name]) => !selectedGroup || name === selectedGroup).forEach(([name, bucket]) => countsRow('Risk groups', name, bucket.counts));
        [['Workflow stages', snapshot.stages], ['Response strategies', snapshot.responses]].forEach(([section, values]) => {
            Object.entries(values).forEach(([name, count]) => rows.push([section, scope, name, '', '', '', '', '', count, '']));
        });
        selectedWorkloadTables().forEach(table => {
            rows.push([], [table.title, table.scope], table.headers, ...table.rows);
        });
        const csv = '\uFEFF' + rows.map(row => row.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], {type: 'text/csv;charset=utf-8'}));
        const link = document.createElement('a'); link.href = url; link.download = 'risk-analysis.csv';
        document.body.appendChild(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        get('analysis-export-status').hidden = false;
        get('analysis-export-status').textContent = 'Analysis exported for ' + scope + '.';
    });
    get('analysis-export-print').addEventListener('click', () => window.print());
    get('analysis-export-pptx').addEventListener('click', async () => {
        const button = get('analysis-export'), status = get('analysis-export-status');
        if (button.disabled) return;
        button.disabled = true; button.setAttribute('aria-busy', 'true');
        status.hidden = false; status.textContent = 'Preparing PowerPoint with charts…';
        try {
            await window.CgbodAnalysisExport.powerPoint({
                libraryUrl: root.dataset.pptxLibrary, scope: selectedGroup || 'All groups',
                snapshot: current(), groups: Object.entries(data.groups).filter(([name]) => !selectedGroup || name === selectedGroup),
                workloadTables: selectedWorkloadTables()
            });
            status.textContent = 'PowerPoint exported with editable charts for ' + (selectedGroup || 'All groups') + '.';
        } catch (error) {
            status.textContent = 'PowerPoint export could not finish. Please try again, or use Print / save PDF.';
        } finally { button.disabled = false; button.removeAttribute('aria-busy'); }
    });
    render();
})();

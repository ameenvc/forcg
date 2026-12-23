(() => {
    'use strict';
    const root = document.querySelector('[data-ohs-grouped]');
    if (!root) return;

    const search = root.querySelector('[data-grouped-search]');
    const limit = root.querySelector('[data-grouped-limit]');
    const previous = root.querySelector('[data-grouped-previous]');
    const next = root.querySelector('[data-grouped-next]');
    const count = root.querySelector('[data-grouped-count]');
    const pageText = root.querySelector('[data-grouped-page]');
    const groupTotal = root.querySelector('[data-grouped-total]');
    const riskTotal = root.querySelector('[data-grouped-risks]');
    const highTotal = root.querySelector('[data-grouped-high]');
    const groups = Array.from(root.querySelectorAll('[data-grouped-assessment]'), element => ({
        element,
        text: element.textContent.toLocaleLowerCase(),
        risks: element.querySelectorAll('[data-grouped-item]').length,
        high: element.querySelectorAll('[data-grouped-rating=High]').length,
    }));
    let page = 0;

    function render() {
        const term = search.value.trim().toLocaleLowerCase();
        const matches = groups.filter(group => group.text.includes(term));
        const size = Number(limit.value);
        const start = page * size;
        const visible = new Set(matches.slice(start, start + size));
        groups.forEach(group => { group.element.hidden = !visible.has(group); });
        count.textContent = matches.length
            ? `${start + 1}–${Math.min(start + size, matches.length)} of ${matches.length} activities`
            : 'No activities match this search.';
        groupTotal.textContent = matches.length.toLocaleString();
        riskTotal.textContent = matches.reduce((total, group) => total + group.risks, 0).toLocaleString();
        highTotal.textContent = matches.reduce((total, group) => total + group.high, 0).toLocaleString();
        pageText.textContent = `Page ${page + 1} of ${Math.max(1, Math.ceil(matches.length / size))}`;
        previous.disabled = page === 0;
        next.disabled = start + size >= matches.length;
    }

    root.addEventListener('click', event => {
        const exportLink = event.target.closest('[data-grouped-export]');
        if (exportLink) {
            const url = new URL(exportLink.href);
            if (search.value.trim()) url.searchParams.set('q', search.value.trim());
            else url.searchParams.delete('q');
            exportLink.href = url.toString();
        }
        const toggle = event.target.closest('[data-grouped-toggle]');
        if (!toggle) return;
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!expanded));
        toggle.closest('tbody').querySelectorAll('[data-grouped-item]').forEach(row => { row.hidden = expanded; });
    });

    function resetPage() {
        page = 0;
        render();
    }
    search.addEventListener('input', resetPage);
    limit.addEventListener('change', resetPage);
    previous.addEventListener('click', () => { page -= 1; render(); });
    next.addEventListener('click', () => { page += 1; render(); });
    render();
})();

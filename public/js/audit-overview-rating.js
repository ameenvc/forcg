(() => {
    'use strict';

    const form = document.querySelector('[data-audit-rating-endpoint]');
    if (!form || !window.fetch) return;

    const card = form.closest('#rating-totals');
    const page = card.closest('.audit-analysis-page');
    const content = card.querySelector('[data-audit-rating-content]');
    const status = card.querySelector('[data-audit-rating-status]');
    const input = form.elements.namedItem('rating_year');
    const allYears = form.querySelector('a');
    let pending;

    function preserveSelection(year) {
        const current = new URL(location.href);
        if (year) current.searchParams.set('rating_year', year);
        else current.searchParams.delete('rating_year');
        history.replaceState(history.state, '', current);

        const word = JSON.parse(page.dataset.auditWordFilters);
        if (year) word.rating_year = year;
        else delete word.rating_year;
        page.dataset.auditWordFilters = JSON.stringify(word);

        page.querySelectorAll('.audit-block-filters').forEach(filter => {
            if (filter === form) return;
            let hidden = filter.elements.namedItem('rating_year');
            if (year && !hidden) {
                hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'rating_year';
                filter.append(hidden);
            }
            if (year) hidden.value = year;
            else hidden?.remove();

            filter.querySelectorAll('a[href]').forEach(link => {
                const target = new URL(link.href);
                if (year) target.searchParams.set('rating_year', year);
                else target.searchParams.delete('rating_year');
                link.href = target;
            });
        });
    }

    async function refresh(params) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const url = new URL(form.dataset.auditRatingEndpoint);
        url.search = params.toString();
        content.setAttribute('aria-busy', 'true');
        status.hidden = false;
        status.classList.add('sr-only');
        status.textContent = 'Updating finding totals.';
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: request.signal});
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (pending !== request) return;

            content.innerHTML = result.html;
            card.dataset.auditRatingChart = JSON.stringify(result.chart);
            input.value = result.year ?? '';
            preserveSelection(params.get('rating_year'));
            status.textContent = 'Finding totals updated.';
        } catch (error) {
            if (pending !== request) return;
            status.classList.remove('sr-only');
            status.textContent = 'Could not update finding totals. Try again.';
        } finally {
            if (pending === request) {
                content.removeAttribute('aria-busy');
                pending = null;
            }
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        const params = new URLSearchParams(new FormData(form));
        if (!params.get('rating_year')) params.delete('rating_year');
        refresh(params);
    });

    allYears.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        refresh(new URL(allYears.href).searchParams);
    });
})();

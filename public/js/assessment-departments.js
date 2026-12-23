(() => {
    'use strict';
    const directory = document.querySelector('[data-department-directory]');
    if (!directory) return;

    const search = directory.querySelector('#department-search');
    const filter = directory.querySelector('#department-filter');
    const sort = directory.querySelector('#department-sort');
    const columns = Array.from(directory.querySelectorAll('[data-directory-column]'));
    const count = directory.querySelector('[data-department-count]');
    const empty = directory.querySelector('[data-department-empty]');
    const limit = directory.querySelector('[data-directory-limit]');
    const previous = directory.querySelector('[data-directory-previous]');
    const next = directory.querySelector('[data-directory-next]');
    const range = directory.querySelector('[data-directory-range]');
    const position = directory.querySelector('[data-directory-page]');
    let page = 0;
    const entryLabel = directory.dataset.entryLabel || 'departments';
    const rows = Array.from(directory.querySelectorAll('[data-department-row]'), row => ({
        row,
        name: row.querySelector('th a').textContent.trim(),
        locations: Number(row.dataset.count),
        review: row.dataset.review
    }));

    function update() {
        const term = search.value.trim().toLocaleLowerCase();
        const order = {
            attention: (first, second) => Number(second.row.dataset.high || 0) - Number(first.row.dataset.high || 0)
                || Number(second.row.dataset.pending || 0) - Number(first.row.dataset.pending || 0),
            name: () => 0,
            count: (first, second) => second.locations - first.locations,
            review: (first, second) => second.review.localeCompare(first.review)
        }[sort.value];
        rows.sort((first, second) => order(first, second)
            || first.name.localeCompare(second.name, undefined, { numeric: true, sensitivity: 'base' }));

        const matches = rows.filter(entry => {
            const show = filter?.value ?? 'all';
            const matchesFilter = show === 'all' || show === 'name:' + entry.name;
            const matchesColumns = columns.every(column => {
                if (!column.value) return true;
                const metric = column.dataset.directoryColumn;
                const value = entry.row.dataset[metric];
                const present = metric === 'review' ? Boolean(value) : Number(value) > 0;
                return column.value === 'present' ? present : !present;
            });
            return matchesFilter && matchesColumns && entry.name.toLocaleLowerCase().includes(term);
        });
        const size = limit ? Number(limit.value) : Math.max(1, rows.length);
        const start = page * size;
        const pageEntries = new Set(matches.slice(start, start + size));
        for (const entry of rows) {
            entry.row.hidden = !pageEntries.has(entry);
            empty.before(entry.row);
        }
        const visible = matches.length;
        empty.hidden = visible > 0;
        if (limit) {
            range.textContent = visible ? `${start + 1}–${Math.min(start + size, visible)} of ${visible} ${entryLabel}` : `0 ${entryLabel}`;
            position.textContent = `Page ${page + 1} of ${Math.max(1, Math.ceil(visible / size))}`;
            previous.disabled = page === 0;
            next.disabled = start + size >= visible;
        }
        count.textContent = visible === rows.length
            ? visible + ' ' + entryLabel
            : visible + ' of ' + rows.length + ' ' + entryLabel;
    }

    function resetPage() {
        page = 0;
        update();
    }

    search.addEventListener('input', resetPage);
    if (limit) {
        limit.addEventListener('change', resetPage);
        previous.addEventListener('click', () => { page -= 1; update(); });
        next.addEventListener('click', () => { page += 1; update(); });
        directory.querySelectorAll('[data-directory-pagination]').forEach(control => { control.hidden = false; });
    }
    if (filter) {
        filter.addEventListener('change', resetPage);
        filter.hidden = false;
        directory.querySelector('[data-directory-show-label]').hidden = true;
    }
    sort.addEventListener('change', resetPage);
    columns.forEach(column => {
        column.addEventListener('change', resetPage);
        column.hidden = false;
    });
    directory.querySelectorAll('[data-directory-column-label]').forEach(label => { label.hidden = true; });
    update();
    directory.querySelector('[data-directory-filters]').hidden = false;
    directory.querySelector('[data-directory-sort]').hidden = false;
})();

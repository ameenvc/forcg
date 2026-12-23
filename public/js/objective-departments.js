const departmentDashboard = document.querySelector('[data-department-dashboard]');

if (departmentDashboard) {
    const search = departmentDashboard.querySelector('[data-department-search]');
    const rows = [...departmentDashboard.querySelectorAll('[data-department-name]')];
    const emptyGroup = departmentDashboard.querySelector('[data-empty-departments]');
    const emptyCount = departmentDashboard.querySelector('[data-empty-department-count]');
    const noMatch = departmentDashboard.querySelector('[data-department-no-match]');

    search.closest('label').hidden = false;
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let matches = 0;
        let emptyMatches = 0;

        for (const row of rows) {
            const visible = row.dataset.departmentName.toLocaleLowerCase().includes(query);
            row.hidden = !visible;
            if (visible) {
                matches++;
                emptyMatches += Number(row.tagName === 'LI');
            }
        }

        if (emptyGroup) {
            emptyGroup.hidden = emptyMatches === 0;
            emptyCount.textContent = emptyMatches.toLocaleString();
            if (query && emptyMatches) emptyGroup.open = true;
        }

        noMatch.hidden = !query || matches > 0;
    });
}

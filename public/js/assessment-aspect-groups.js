document.querySelector('[data-aspect-groups]')?.addEventListener('click', event => {
    const button = event.target.closest('[data-aspect-group-toggle]');
    if (!button) return;

    const rows = document.getElementById(button.getAttribute('aria-controls'));
    rows.hidden = !rows.hidden;
    button.setAttribute('aria-expanded', String(!rows.hidden));
});

document.querySelector('[data-edit-selected-risks]')?.addEventListener('click', event => {
    const selected = [...document.querySelectorAll('[data-aspect-groups] input[name="id[]"]:checked')];
    if (!selected.length) {
        alert('Select at least one risk.');
        return;
    }
    if (new Set(selected.map(item => item.closest('tbody'))).size !== 1) {
        alert('Select risks from one assessment at a time.');
        return;
    }

    const url = new URL(event.currentTarget.dataset.editSelectedRisks);
    url.searchParams.set('val', selected.map(item => item.id).join(','));
    window.location.assign(url);
});

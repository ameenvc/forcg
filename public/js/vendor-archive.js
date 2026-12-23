document.addEventListener('submit', event => {
    const form = event.target.closest('[data-vendor-archive-form]');
    if (!form) return;

    const operation = form.elements.operation.value;
    const reason = window.prompt(operation === 'restore' ? 'Why are you restoring this vendor?' : 'Why are you archiving this vendor?');
    if (reason === null || !reason.trim() || reason.trim().length > 180) {
        event.preventDefault();
        if (reason !== null) window.alert('Enter a reason of 1 to 180 characters.');
        return;
    }
    form.elements.reason.value = reason.trim();
});

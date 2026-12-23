(() => {
    const form = document.getElementById('integration-api-plan');
    if (!form) return;

    const endpoint = form.elements.endpoint;
    endpoint.addEventListener('input', () => endpoint.setCustomValidity(''));

    form.addEventListener('submit', event => {
        event.preventDefault();
        const url = new URL(endpoint.value);
        if (url.protocol !== 'https:' || url.username || url.password || url.search || url.hash) {
            endpoint.setCustomValidity('Enter an HTTPS endpoint without credentials, query parameters, or a fragment.');
            endpoint.reportValidity();
            return;
        }

        const brief = Object.fromEntries(new FormData(form));
        const download = document.createElement('a');
        const file = new Blob([JSON.stringify(brief, null, 2) + '\n'], {type: 'application/json'});
        const fileUrl = URL.createObjectURL(file);
        download.href = fileUrl;
        download.download = 'cgbod-api-setup-brief.json';
        download.click();
        setTimeout(() => URL.revokeObjectURL(fileUrl), 1000);
    });
})();

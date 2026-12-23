(() => {
    const modal = document.getElementById('vendor-quick-view');
    const $ = window.jQuery;
    if (!modal || !$?.fn.modal) return;

    const preview = modal.querySelector('[data-vendor-preview]');
    const actions = modal.querySelector('[data-vendor-preview-actions]');
    const title = modal.querySelector('.modal-title');
    const openFull = modal.querySelector('[data-vendor-open-full]');
    let pending;
    let opener;

    $(modal).on('hide.bs.modal', () => pending?.abort());
    $(modal).on('hidden.bs.modal', () => opener?.focus());

    document.addEventListener('click', async event => {
        const trigger = event.target.closest('[data-vendor-quick-view]');
        if (!trigger || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        pending?.abort();
        pending = new AbortController();
        const {signal} = pending;
        opener = trigger;
        title.textContent = trigger.dataset.vendorPreviewName || 'Vendor quick view';
        openFull.href = trigger.href;
        actions.replaceChildren();
        preview.textContent = 'Loading vendor…';
        preview.setAttribute('aria-busy', 'true');
        $(modal).modal('show');

        try {
            const response = await fetch(trigger.dataset.vendorQuickView, {signal, redirect: 'error'});
            if (!response.ok) throw new Error('Vendor preview unavailable');
            const html = await response.text();
            if (signal.aborted) return;
            preview.innerHTML = html;
            const context = preview.querySelector('[data-vendor-context-actions]');
            if (context) actions.replaceChildren(context.content);
        } catch (error) {
            if (!signal.aborted) preview.textContent = 'Quick view could not load. Use Open full record to continue.';
        } finally {
            if (!signal.aborted) preview.removeAttribute('aria-busy');
        }
    });
})();

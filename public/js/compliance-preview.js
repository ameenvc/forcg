/* Read-only record preview; workflow changes remain on their existing form pages. */
(function () {
    'use strict';
    function start() {
        const page = document.querySelector('.compliance-workspace');
        if (!page) return;
        let modal, trigger, ticket = 0, pending;
        function create() {
            modal = document.createElement('div');
            modal.className = 'modal fade risk-quick-view compliance-preview';
            modal.tabIndex = -1;
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-labelledby', 'compliance-preview-title');
            modal.innerHTML = '<div class="modal-dialog modal-lg" role="document"><div class="modal-content"><header class="modal-header"><div><span class="risk-detail-eyebrow">LEGAL REQUIREMENT</span><h2 class="modal-title" id="compliance-preview-title">Legal requirement</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close details">×</button></header><div class="modal-body rq-body" aria-live="polite"></div><footer class="modal-footer rq-footer"><button type="button" class="btn rq-button" data-dismiss="modal">Close</button><a class="btn rq-button rq-primary" data-compliance-open-full>Open full record</a></footer></div></div>';
            page.append(modal);
            window.jQuery(modal).on('hidden.bs.modal', () => { ticket++; pending?.abort(); trigger?.focus(); });
        }
        page.addEventListener('click', async event => {
            const link = event.target.closest('[data-compliance-preview]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !window.jQuery?.fn.modal) return;
            event.preventDefault();
            if (window.jQuery.fn.tooltip) window.jQuery(link).tooltip('hide');
            if (!modal) create();
            trigger = link;
            pending?.abort();
            pending = new AbortController();
            const current = ++ticket, body = modal.querySelector('.modal-body'), url = new URL(link.href, location.href);
            modal.querySelector('.modal-title').textContent = 'Legal requirement';
            modal.querySelector('[data-compliance-open-full]').href = link.href;
            body.textContent = 'Loading legal requirement…';
            body.setAttribute('aria-busy', 'true');
            window.jQuery(modal).modal('show');
            url.searchParams.set('preview', '1');
            try {
                const response = await fetch(url.href, {credentials: 'same-origin', headers: {Accept: 'application/json'}, signal: pending.signal, cache: 'no-store'});
                if (!response.ok) throw Error('Unable to load details.');
                const data = await response.json();
                if (typeof data.view !== 'string' || !data.view.trim()) throw Error('No readable details were returned.');
                if (current !== ticket) return;
                modal.querySelector('.modal-title').textContent = data.title || 'Legal requirement';
                body.innerHTML = data.view;
            } catch (error) {
                if (current === ticket) body.textContent = 'Details could not be loaded. Use Open full record to continue.';
            } finally {
                if (current === ticket) body.removeAttribute('aria-busy');
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

(() => {
    'use strict';

    function bindEditForm(modal) {
        const form = modal.querySelector('form');
        const feedback = form.querySelector('[role=alert]');
        const submit = form.querySelector('[type=submit]');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            submit.disabled = true;
            feedback.hidden = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {Accept: 'application/json'}, body: new FormData(form),
                });
                const result = await response.json();
                if (response.ok && result.saved) {
                    location.reload();
                    return;
                }
                feedback.textContent = response.status === 422
                    ? Object.values(result.errors || {}).flat().join(' ') || 'Check the activity and location.'
                    : 'The assessment could not be saved. Reload the page and try again.';
            } catch (error) {
                feedback.textContent = 'The assessment could not be saved. Try again.';
            }
            feedback.hidden = false;
            submit.disabled = false;
        });
    }

    let pending = false;
    document.addEventListener('click', async event => {
        const trigger = event.target.closest('[data-assessment-preview], [data-assessment-edit]');
        const $ = window.jQuery;
        if (!trigger || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !$?.fn.modal) return;
        const url = new URL(trigger.href);
        if (url.origin !== location.origin) return;
        event.preventDefault();
        if (pending || document.querySelector('.assessment-quick-view.show, .assessment-edit-modal.show')) return;

        const editing = trigger.hasAttribute('data-assessment-edit');
        const returnFocus = trigger.closest('.dropdown')?.querySelector('[data-toggle=dropdown]') || trigger;
        pending = true;
        trigger.setAttribute('aria-busy', 'true');
        if (!editing) url.searchParams.set('preview', '1');
        if (trigger.dataset.previewItem) url.searchParams.set('preview_item', trigger.dataset.previewItem);
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
            if (!response.ok) throw new Error('Preview unavailable');
            const {view} = await response.json();
            if (typeof view !== 'string') throw new Error('Invalid preview');

            const template = document.createElement('template');
            template.innerHTML = view.trim();
            const modal = template.content.firstElementChild;
            if (!modal?.matches(editing ? '.assessment-edit-modal' : '.assessment-quick-view')) throw new Error('Invalid preview');
            if (editing) bindEditForm(modal);
            document.body.append(modal);
            $(modal).one('hidden.bs.modal', () => {
                $(modal).modal('dispose');
                modal.remove();
                returnFocus.focus();
            }).modal('show');
        } catch (error) {
            location.assign(trigger.href);
        } finally {
            trigger.removeAttribute('aria-busy');
            pending = false;
        }
    });
})();

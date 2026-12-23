(() => {
    'use strict';
    function start() {
        document.querySelectorAll('[data-standard-framework]').forEach(picker => {
            const select = picker.querySelector('[data-framework-select]');
            const form = picker.closest('form');
            function update(fill) {
                const option = select.selectedOptions[0];
                const custom = select.value === 'custom';
                ['code', 'edition', 'name'].forEach(key => {
                    const field = form.querySelector('[name="' + key + '"]');
                    if (!field) return;
                    if (fill && !custom && !(key === 'name' && form.querySelector('[name=id]'))) field.value = option.dataset[key];
                    field.readOnly = key === 'name' && !!form.querySelector('[name=id]') || select.disabled || !custom;
                });
            }
            select.addEventListener('change', () => update(true));
            update(false);
        });
    }
    function quickView() {
        const dialog = document.querySelector('[data-standard-quick-view]');
        if (!dialog) return;
        const title = dialog.querySelector('[data-standard-quick-view-title]');
        const body = dialog.querySelector('[data-standard-quick-view-body]');
        const feedback = dialog.querySelector('[data-standard-quick-view-empty]');
        const templates = new Map([...document.querySelectorAll('template[data-standard-mapping]')]
            .map(template => [template.dataset.standardMapping, template]));
        let trigger;
        document.addEventListener('click', event => {
            const button = event.target.closest('[data-standard-quick-view-open]');
            if (!button) return;
            const template = templates.get(button.dataset.standardQuickViewOpen);
            trigger = button;
            title.textContent = button.dataset.standardName;
            body.replaceChildren();
            if (template) body.append(template.content.cloneNode(true));
            feedback.hidden = Boolean(template);
            dialog.showModal();
        });
        dialog.addEventListener('close', () => trigger?.focus());
    }
    quickView();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

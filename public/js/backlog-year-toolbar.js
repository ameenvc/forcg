(function () {
    'use strict';
    document.querySelectorAll('[data-backlog-year-form]').forEach(form => {
        const year = form.querySelector('[data-backlog-year-select]') || form.elements.namedItem('opened_year');
        const apply = form.querySelector('[data-backlog-year-apply]');
        apply.hidden = true;
        year.addEventListener('change', () => form.requestSubmit());
    });
})();

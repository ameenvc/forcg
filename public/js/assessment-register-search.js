(() => {
    'use strict';

    for (const search of document.querySelectorAll('[data-assessment-register-search]')) {
        const form = search.form;
        if (!form || !search.defaultValue.trim()) continue;

        let clearing = false;
        const submitClearedSearch = () => {
            if (clearing || search.value.trim()) return;
            clearing = true;
            form.requestSubmit();
        };

        search.addEventListener('input', submitClearedSearch);
        search.addEventListener('search', submitClearedSearch);
        window.addEventListener('pageshow', () => { clearing = false; });
    }
})();

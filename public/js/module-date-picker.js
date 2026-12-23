(() => {
    'use strict';
    if (!window.flatpickr) return;

    const selector = 'input[type="date"]:not([data-native-date])';
    const nativeValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    let count = 0;

    function enhance(field) {
        if (field._sharedDatePicker || field._flatpickr || !field.form || (field.readOnly && field.dataset.dateDisplay !== 'd-M-Y')) return;

        const editor = document.createElement('input');
        editor.type = 'text';
        editor.id = 'module-date-editor-' + (++count);
        editor.className = field.className.replace(/\bjs-(datepicker|flatpickr)\b/g, '').trim();
        editor.classList.add('form-control', 'module-date-editor');
        const hyphenated = field.dataset.dateDisplay === 'd-M-Y';
        const displayFormat = hyphenated ? 'd-M-Y' : 'd M Y';
        editor.placeholder = hyphenated ? 'DD-MMM-YYYY' : 'DD MMM YYYY';
        const invalidDate = `Enter a valid date in ${editor.placeholder} format.`;
        editor.autocomplete = 'off';
        const labels = Array.from(field.labels);
        labels.forEach(label => { label.htmlFor = editor.id; });
        const description = field.getAttribute('aria-describedby');
        if (description) editor.setAttribute('aria-describedby', description);
        const accessibleName = field.getAttribute('aria-label') || field.getAttribute('aria-labelledby');
        if (accessibleName) {
            const nameAttribute = field.hasAttribute('aria-labelledby') ? 'aria-labelledby' : 'aria-label';
            editor.setAttribute(nameAttribute, field.getAttribute(nameAttribute));
        }

        field.after(editor);
        const picker = window.flatpickr(editor, {
            allowInput: true,
            clickOpens: !field.readOnly,
            dateFormat: displayFormat,
            disableMobile: true,
            ariaDateFormat: 'l, j F Y',
            minDate: field.min || undefined,
            maxDate: field.max || undefined,
            appendTo: field.closest('.modal') || undefined,
            onChange(dates) {
                const value = dates.length ? picker.formatDate(dates[0], 'Y-m-d') : '';
                commit(value);
            },
        });
        picker.calendarContainer.classList.add('module-date-calendar');
        field._sharedDatePicker = {editor, labels};
        field.hidden = true;

        function syncValue() {
            picker.setDate(field.value || [], false, 'Y-m-d');
            editor.setCustomValidity(field.validity.rangeUnderflow || field.validity.rangeOverflow ? field.validationMessage : '');
        }

        function commit(value) {
            editor.setCustomValidity('');
            if (field.value === value) return;
            nativeValue.set.call(field, value);
            field.dispatchEvent(new Event('input', {bubbles: true}));
            field.dispatchEvent(new Event('change', {bubbles: true}));
        }

        function syncAttributes() {
            editor.required = field.required;
            editor.disabled = field.disabled;
            editor.readOnly = field.readOnly;
            if (picker.config.clickOpens === field.readOnly) picker.set('clickOpens', !field.readOnly);
            picker.set('minDate', field.min || undefined);
            picker.set('maxDate', field.max || undefined);
            syncValue();
        }

        function parseInput() {
            const value = editor.value.trim();
            if (!value) return '';
            const isoInput = /^\d{4}-\d{2}-\d{2}$/.test(value);
            const displayInput = hyphenated ? /^\d{1,2}-[A-Za-z]{3}-\d{4}$/ : /^\d{1,2} [A-Za-z]{3} \d{4}$/;
            if (!isoInput && !displayInput.test(value)) return null;
            const format = isoInput ? 'Y-m-d' : displayFormat;
            const normalized = value.replace(/^([1-9])([ -])/, '0$1$2');
            const date = picker.parseDate(normalized, format);
            if (date && picker.formatDate(date, format).toLowerCase() === normalized.toLowerCase()) {
                const iso = picker.formatDate(date, 'Y-m-d');
                if ((!field.min || iso >= field.min) && (!field.max || iso <= field.max)) return iso;
            }
            return null;
        }

        editor.addEventListener('input', () => {
            const value = parseInput();
            if (value === null) editor.setCustomValidity(invalidDate);
            else commit(value);
        });
        const finishInput = event => {
            if (event.type === 'keydown' && event.key !== 'Enter') return;
            const value = parseInput();
            if (value === null) {
                editor.setCustomValidity(invalidDate);
                event.stopImmediatePropagation();
                if (event.type === 'keydown') {
                    event.preventDefault();
                    editor.reportValidity();
                }
                return;
            }
            commit(value);
            syncValue();
        };
        editor.addEventListener('blur', finishInput, true);
        editor.addEventListener('keydown', finishInput, true);
        field.addEventListener('invalid', event => {
            event.preventDefault();
            editor.setCustomValidity(field.validationMessage);
            editor.reportValidity();
        });
        field.addEventListener('change', syncValue);
        field.form.addEventListener('reset', () => setTimeout(syncValue, 0));
        Object.defineProperty(field, 'value', {
            configurable: true,
            get() { return nativeValue.get.call(this); },
            set(value) {
                nativeValue.set.call(this, value);
                syncValue();
            },
        });
        new MutationObserver(syncAttributes).observe(field, {
            attributes: true,
            attributeFilter: ['disabled', 'readonly', 'required', 'min', 'max', 'value'],
        });
        syncAttributes();
    }

    function scan(root) {
        if (root.matches?.(selector)) enhance(root);
        root.querySelectorAll?.(selector).forEach(enhance);
    }

    scan(document);
    new MutationObserver(records => {
        for (const record of records) {
            record.addedNodes.forEach(node => {
                if (node instanceof HTMLElement) scan(node);
            });
        }
    }).observe(document.body, {childList: true, subtree: true});
})();

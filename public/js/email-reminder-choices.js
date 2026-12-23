(() => {
    'use strict';

    document.querySelectorAll('select[multiple][data-email-reminder-choices]').forEach((select, index) => {
        const label = select.labels[0];
        const group = document.createElement('div');
        group.className = 'email-reminder-choices';
        group.setAttribute('role', 'group');
        if (label) {
            label.id ||= 'email-reminder-label-' + index;
            group.setAttribute('aria-labelledby', label.id);
        } else {
            group.setAttribute('aria-label', 'Email reminders');
        }

        const list = document.createElement('div');
        list.className = 'email-reminder-options';
        const hint = document.createElement('small');
        hint.id = 'email-reminder-hint-' + index;
        hint.textContent = 'Choose when to send reminder emails. You can select more than one option.';
        group.setAttribute('aria-describedby', hint.id);
        group.append(list, hint);

        const choices = [...select.options].filter(option => option.value).map(option => {
            const choice = document.createElement('label');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.addEventListener('change', () => {
                option.selected = checkbox.checked;
                select.dispatchEvent(new Event('change', {bubbles: true}));
            });
            choice.append(checkbox, option.text.trim());
            list.append(choice);
            return {option, checkbox};
        });
        if (!choices.length) return;

        function sync() {
            choices.forEach(({option, checkbox}) => {
                checkbox.checked = option.selected;
                checkbox.disabled = select.disabled || option.disabled;
            });
        }
        select.classList.add('email-reminder-source');
        select.after(group);
        if (window.jQuery) window.jQuery(select).on('change', sync);
        else select.addEventListener('change', sync);
        select.form?.addEventListener('reset', () => setTimeout(sync, 0));
        new MutationObserver(sync).observe(select, {subtree: true, attributes: true, attributeFilter: ['disabled', 'selected']});
        label?.addEventListener('click', event => {
            event.preventDefault();
            list.querySelector('input:enabled')?.focus();
        });
        sync();
    });
})();

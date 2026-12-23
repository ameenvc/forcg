(() => {
    const script = document.currentScript;
    const selector = 'select[data-people-select]';

    function start() {
        const $ = window.jQuery;
        if (!$?.fn.select2) return;

        const SelectAdapter = $.fn.select2.amd.require('select2/data/select');
        const Utils = $.fn.select2.amd.require('select2/utils');
        function PeopleDataAdapter() {
            PeopleDataAdapter.__super__.constructor.apply(this, arguments);
        }
        Utils.Extend(PeopleDataAdapter, SelectAdapter);
        ['select', 'unselect'].forEach(action => {
            PeopleDataAdapter.prototype[action] = function (data) {
                if (!(data.element instanceof HTMLOptionElement)) {
                    return SelectAdapter.prototype[action].call(this, data);
                }
                data.selected = data.element.selected = action === 'select';
                const select = this.$element[0];
                select.dispatchEvent(new Event('input', {bubbles: true}));
                select.dispatchEvent(new Event('change', {bubbles: true}));
            };
        });

        function enhance(select) {
            const field = $(select);
            if (field.data('peopleSelectReady')) return;
            field.data('peopleSelectReady', true);
            if (!field.data('select2')) {
                const dialog = select.closest('.modal, dialog');
                field.select2({
                    width: '100%',
                    dataAdapter: PeopleDataAdapter,
                    dropdownParent: dialog ? $(dialog) : undefined,
                });
            }
            field.on('select2:open.peopleSelect', () => {
                const dropdown = field.data('select2')?.dropdown?.$dropdown;
                dropdown?.addClass('module-people-dropdown');
                dropdown?.find('.select2-search__field').attr({
                    placeholder: 'Search people…',
                    'aria-label': 'Search people',
                });
            });
            select.addEventListener('invalid', () => {
                if (!select.getClientRects().length) return;
                const firstInvalid = select.form?.querySelector(':invalid');
                if (!firstInvalid || firstInvalid === select) {
                    select.nextElementSibling?.querySelector('.select2-selection')?.focus();
                }
            });
        }

        function scan(root) {
            if (root.nodeType !== 1) return;
            if (root.matches(selector)) enhance(root);
            root.querySelectorAll(selector).forEach(enhance);
        }

        scan(document.body);
        new MutationObserver(records => {
            records.forEach(record => record.addedNodes.forEach(scan));
        }).observe(document.body, {childList: true, subtree: true});
        document.addEventListener('reset', event => {
            if (event.target instanceof HTMLFormElement) {
                requestAnimationFrame(() => $(event.target).find(selector).trigger('change.select2'));
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.jQuery) return;
        if (window.jQuery.fn.select2) {
            window.jQuery(start);
            return;
        }
        const dependency = document.createElement('script');
        dependency.src = script.dataset.select2Src;
        dependency.onload = () => window.jQuery(start);
        document.head.append(dependency);
    });
})();

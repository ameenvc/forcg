(() => {
    'use strict';

    const $ = window.jQuery;
    const table = document.querySelector('[data-opportunity-register]');
    if (!$ || !table) return;

    const numberedRows = api => {
        const start = api.page.info().start;
        api.rows({page: 'current'}).nodes().toArray().forEach((row, index) => {
            const cell = row.querySelector('[data-opportunity-row-number]');
            if (cell) cell.textContent = start + index + 1;
        });
    };

    $(table).on('draw.dt init.dt', (event, settings) => numberedRows(new $.fn.dataTable.Api(settings)));
    if ($.fn.dataTable?.isDataTable(table)) numberedRows($(table).DataTable());

    const columnChoices = document.querySelector('[data-opportunity-column-choices]');
    if (columnChoices) {
        const buildColumnChoices = api => {
            if (columnChoices.childElementCount) return;
            api.columns().every(function () {
                const column = this;
                const title = column.header().dataset.opportunityToggleColumn;
                if (!title) return;
                const label = document.createElement('label');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = column.visible();
                checkbox.addEventListener('change', () => {
                    column.visible(checkbox.checked);
                    api.columns.adjust();
                });
                label.append(checkbox, title);
                columnChoices.append(label);
            });
        };
        $(table).on('init.dt', (event, settings) => buildColumnChoices(new $.fn.dataTable.Api(settings)));
        if ($.fn.dataTable?.isDataTable(table)) buildColumnChoices($(table).DataTable());

        const menus = [...document.querySelectorAll('[data-record-table-actions] .register-menu')];
        document.addEventListener('click', event => {
            menus.forEach(menu => {
                if (menu.open && !menu.contains(event.target)) menu.open = false;
            });
        });
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            const menu = menus.find(item => item.open && item.contains(event.target));
            if (!menu) return;
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    }

    const bulkActions = document.querySelector('[data-opportunity-bulk-actions]');
    if (bulkActions?.querySelector('button')) {
        const updateBulkActions = () => {
            bulkActions.hidden = !table.querySelector('tbody input[name="id[]"]:checked');
        };
        table.addEventListener('change', updateBulkActions);
        $(table).on('draw.dt', updateBulkActions);
    }

    table.addEventListener('change', event => {
        const filter = event.target.closest('[data-opportunity-filter]');
        if (filter && $.fn.dataTable?.isDataTable(table)) {
            $(table).DataTable().column(Number(filter.dataset.opportunityFilter)).search(filter.value, false, false).draw();
        }
    });

    document.addEventListener('click', async event => {
        const trigger = event.target.closest('[data-opportunity-view]');
        if (!trigger || trigger.disabled) return;
        const host = document.querySelector('[data-opportunity-preview]');
        if (!host || host.querySelector('.modal.show')) return;
        trigger.disabled = true;
        try {
            const response = await fetch(trigger.dataset.opportunityView, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('Preview unavailable');
            const data = await response.json();
            if (!data.success) throw new Error('Preview unavailable');
            host.innerHTML = data.view;
            const modal = host.querySelector('.modal');
            if (!modal) throw new Error('Preview unavailable');
            $(modal).one('hidden.bs.modal', () => {
                host.replaceChildren();
                trigger.focus();
            }).modal('show');
        } catch (error) {
            document.dispatchEvent(new CustomEvent('record-workflow-error', {detail: 'The preview could not be opened. Use the reference to open the full record.'}));
        } finally {
            trigger.disabled = false;
        }
    });
})();

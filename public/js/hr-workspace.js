(function () {
    'use strict';

    function start() {
        const $ = window.jQuery;
        document.querySelectorAll('[data-hr-training-form]').forEach(form => {
            const delivery = form.querySelector('#in_out');
            const agency = form.querySelector('[data-hr-agency]');
            const input = agency.querySelector('input');
            const update = () => {
                const external = delivery.value === 'Outside';
                agency.hidden = !external;
                input.required = external;
                input.disabled = !external;
            };
            delivery.addEventListener('change', update);
            update();
        });
        document.addEventListener('submit', event => {
            if (event.target.matches('[data-hr-delete]') && !window.confirm('Delete this record?')) event.preventDefault();
        });
        document.querySelectorAll('[data-hr-register]').forEach(register => {
            const table = register.querySelector('[data-hr-table]');
            if (!$?.fn?.DataTable || !table) return;
            const lastColumn = table.querySelector('[data-hr-action]');
            const grid = $(table).DataTable({
                dom: 'trip', order: [], pageLength: 25,
                columnDefs: lastColumn ? [{targets: -1, orderable: false, searchable: false}] : [],
                language: {emptyTable: 'No records yet.', zeroRecords: 'No records match these filters.'}
            });
            const exact = (index, value) => grid.column(Number(index))
                .search(value ? '^' + $.fn.dataTable.util.escapeRegex(value) + '$' : '', true, false).draw();
            const search = register.querySelector('[data-hr-search]');
            search.addEventListener('input', () => grid.search(search.value).draw());
            if (search.value) grid.search(search.value).draw();
            const filter = register.querySelector('[data-hr-filter]');
            filter?.addEventListener('change', () => exact(filter.dataset.hrFilter, filter.value));
            const limit = register.querySelector('[data-hr-rows]');
            limit.addEventListener('change', () => grid.page.len(Number(limit.value)).draw());

            $(register).on('shown.bs.dropdown', '.hr-actions .dropdown', function () {
                const button = this.querySelector('[data-toggle="dropdown"]');
                const menu = this.querySelector('.dropdown-menu');
                const rect = button.getBoundingClientRect();
                const top = rect.bottom + menu.offsetHeight + 12 < window.innerHeight
                    ? rect.bottom + 4 : Math.max(8, rect.top - menu.offsetHeight - 4);
                menu.style.top = top + 'px';
                menu.style.left = Math.max(8, rect.right - menu.offsetWidth) + 'px';
            });
            register.querySelector('.table-responsive').addEventListener('scroll', () => {
                $(register).find('.hr-actions .dropdown.show [data-toggle="dropdown"]').dropdown('hide');
            });

            const dialog = register.querySelector('#hr-quick-view');
            let opener;
            if (dialog) $(dialog).on('hidden.bs.modal', () => opener?.focus());
            register.addEventListener('click', event => {
                const trigger = event.target.closest('[data-hr-view]');
                if (trigger) {
                    const record = document.getElementById(trigger.dataset.hrView);
                    if (!record || !dialog) return;
                    opener = trigger;
                    dialog.querySelector('.modal-title').textContent = record.dataset.title;
                    dialog.querySelector('[data-hr-details]').replaceChildren(record.content.cloneNode(true));
                    $(dialog).appendTo(document.body).modal('show');
                }
                const state = event.target.closest('[data-hr-state]');
                if (state) {
                    register.querySelectorAll('[data-hr-state]').forEach(button => button.setAttribute('aria-pressed', String(button === state)));
                    exact(table.dataset.hrStateColumn, state.dataset.hrState);
                }
                const exportButton = event.target.closest('[data-hr-export]');
                if (exportButton) {
                    const exportTable = document.createElement('table');
                    const headings = Array.from(table.tHead.rows[0].cells).filter(cell => !cell.hasAttribute('data-hr-action'));
                    const copy = cells => {
                        const row = exportTable.insertRow();
                        cells.slice(0, headings.length).forEach(cell => { row.insertCell().textContent = cell.textContent.trim(); });
                    };
                    copy(headings);
                    grid.rows({search: 'applied', order: 'applied'}).nodes().each(row => copy(Array.from(row.cells)));
                    const title = register.querySelector('h1').textContent.trim();
                    const type = exportButton.dataset.hrExport;
                    if (type === 'print') {
                        const page = window.open('', '_blank');
                        if (!page) return;
                        page.document.title = title;
                        const heading = page.document.createElement('h1');
                        heading.textContent = title;
                        const style = page.document.createElement('style');
                        style.textContent = 'body{font:14px system-ui}table{border-collapse:collapse;width:100%}td{border:1px solid #ccd5e3;padding:8px}tr:first-child{font-weight:bold}tr{break-inside:avoid}';
                        page.document.head.append(style);
                        page.document.body.append(heading, exportTable);
                        page.addEventListener('afterprint', () => page.close());
                        page.print();
                    } else {
                        window.CGBODExportBranding?.[type](exportTable.outerHTML, {title});
                    }
                }
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

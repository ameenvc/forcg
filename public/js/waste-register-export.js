function fnCovertTable(format) {
    const register = document.querySelector('#content .js-dataTable-full');
    const branding = window.CGBODExportBranding;
    if (!register || !branding) return false;

    const rows = jQuery.fn.dataTable.isDataTable(register)
        ? jQuery(register).DataTable().rows({ search: 'applied', order: 'applied' }).nodes().toArray()
        : Array.from(register.tBodies[0].rows);
    const exportTable = document.createElement('table');
    exportTable.style.cssText = 'border-collapse:collapse;width:100%';
    const copyRow = (row, target, tag) => {
        const line = target.insertRow();
        Array.from(row.cells).slice(1, -2).forEach(cell => {
            const output = document.createElement(tag);
            output.style.cssText = 'border:1px solid #dce3f0;padding:5px;text-align:left';
            output.textContent = cell.textContent.replace(/\s+/g, ' ').trim();
            line.append(output);
        });
    };
    copyRow(register.tHead.rows[0], exportTable.createTHead(), 'th');
    const body = exportTable.createTBody();
    rows.forEach(row => copyRow(row, body, 'td'));

    const title = document.querySelector('.assessment-heading h1').textContent.trim();
    const html = exportTable.outerHTML;
    if (format === 'pdf') {
        document.getElementById('tvalue1').value = html;
        return true;
    }
    if (format === 'print') {
        const preview = window.open('', '_blank');
        if (preview) {
            preview.document.open();
            preview.document.write(branding.html(html));
            preview.addEventListener('load', () => preview.print(), { once: true });
            preview.document.close();
        }
    } else {
        branding[format](html, { title });
    }
    return false;
}

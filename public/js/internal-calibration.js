(() => {
    const readings = document.getElementById('calibration-readings');
    if (!readings) return;
    const precision = document.getElementById('decimal');
    const template = document.getElementById('calibration-reading-template');

    function calculate(row) {
        const reference = row.querySelector('[data-reference]').valueAsNumber;
        const reading = row.querySelector('[data-reading]').valueAsNumber;
        row.querySelector('[data-error]').value = Number.isFinite(reference) && Number.isFinite(reading)
            ? (reference - reading).toFixed(Number(precision.value)) : '—';
    }

    function renumber() {
        Array.from(readings.rows).forEach((row, index) => {
            row.querySelector('[data-test-point]').textContent = index + 1;
            row.querySelector('[data-reference]').name = `doc[${index}][ins_mreading]`;
            row.querySelector('[data-reading]').name = `doc[${index}][ins_reading]`;
            const remove = row.querySelector('[data-remove-reading]');
            remove.disabled = readings.rows.length === 1;
            remove.setAttribute('aria-label', `Remove test point ${index + 1}`);
            calculate(row);
        });
    }

    readings.addEventListener('input', event => calculate(event.target.closest('tr')));
    readings.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-reading]');
        if (!remove || remove.disabled) return;
        const row = remove.closest('tr');
        const nextRow = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        renumber();
        nextRow.querySelector('[data-reference]').focus();
    });
    precision.addEventListener('change', renumber);
    document.getElementById('calibration-add-reading').addEventListener('click', () => {
        readings.append(template.content.cloneNode(true));
        renumber();
        readings.lastElementChild.querySelector('[data-reference]').focus();
    });
    renumber();
})();

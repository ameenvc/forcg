$(document).on('click', @json($deleteButton), function () {
    const button = $(this);
    const selected = $(@json($deleteSelection ?? 'input[name="id[]"]:checked')).map(function () { return this.id; }).get();
    if (!selected.length) {
        alert('Select at least one item that can be deleted.');
        return;
    }
    if (!confirm('Delete the selected items?')) return;

    button.prop('disabled', true);
    const requests = selected.map(function (item) {
        return new Promise(function (resolve) {
            $.ajax({
                method: 'POST',
                url: @json(route($deleteRoute)),
                data: { _token: @json(csrf_token()), val: item }
            }).done(function () {
                resolve(null);
            }).fail(function (response) {
                resolve(response.responseJSON && response.responseJSON.message || 'The item could not be deleted.');
            });
        });
    });
    Promise.all(requests).then(function (errors) {
        const failures = errors.filter(Boolean);
        if (failures.length) alert(failures.length + ' item(s) could not be deleted. ' + failures[0]);
        if (failures.length < selected.length) window.location.reload();
        button.prop('disabled', false);
    });
});

(() => {
    const form = document.querySelector('[data-course-create]');
    if (!form) return;

    const modal = $('#new_course');
    const title = form.elements.name;
    const labels = form.elements.labels;
    const cover = form.elements.cover;
    const coverPreview = form.querySelector('[data-course-cover-preview]');
    const removeCover = form.querySelector('[data-course-remove-cover]');
    const titlePreview = form.querySelector('[data-course-title-preview]');
    const labelsPreview = form.querySelector('[data-course-labels-preview]');
    const errors = form.querySelector('[data-course-errors]');
    const saveStatus = form.querySelector('[data-course-save-status]');
    let coverUrl;
    let saving = false;

    $('#course-departments').select2({
        width: '100%',
        dropdownParent: modal,
        placeholder: 'Choose departments',
    });

    modal.on('shown.bs.modal', () => title.focus());
    modal.on('hide.bs.modal', event => {
        if (saving) event.preventDefault();
    });

    title.addEventListener('input', () => {
        titlePreview.textContent = title.value.trim() || 'Untitled course';
    });

    labels.addEventListener('input', () => {
        labelsPreview.textContent = '';
        labels.value.split(',').map(value => value.trim()).filter(Boolean).slice(0, 6).forEach(value => {
            const label = document.createElement('li');
            label.textContent = value;
            labelsPreview.appendChild(label);
        });
        labelsPreview.hidden = !labelsPreview.children.length;
    });

    function updateCover() {
        if (coverUrl) URL.revokeObjectURL(coverUrl);
        const file = cover.files[0];
        const valid = file && ['image/png', 'image/jpeg'].includes(file.type) && file.size <= 5 * 1024 * 1024;
        cover.setCustomValidity(file && !valid ? 'Choose a JPEG or PNG image up to 5 MB.' : '');
        if (valid) {
            coverUrl = URL.createObjectURL(file);
            coverPreview.src = coverUrl;
        } else {
            coverUrl = null;
            coverPreview.removeAttribute('src');
        }
        coverPreview.hidden = !valid;
        removeCover.hidden = !file;
    }

    cover.addEventListener('change', updateCover);
    removeCover.addEventListener('click', () => {
        cover.value = '';
        updateCover();
        cover.focus();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        saving = true;
        const submitter = event.submitter;
        const addLessons = submitter && submitter.value === 'lessons';
        const buttons = Array.from(form.querySelectorAll('button'));
        buttons.forEach(button => { button.disabled = true; });
        errors.hidden = true;
        form.setAttribute('aria-busy', 'true');
        saveStatus.textContent = 'Saving course draft…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {Accept: 'application/json'},
            });
            const result = await response.json();
            if (!response.ok || !result.data) {
                const messages = Object.values(result.errors || {}).flat();
                throw messages.length ? messages : ['The course could not be saved. Try again.'];
            }
            const destination = addLessons ? result.data.lessons_url : result.data.catalog_url;
            if (addLessons) {
                window.location.assign(destination);
            } else {
                window.history.replaceState(null, '', destination);
                window.location.reload();
            }
        } catch (failure) {
            errors.textContent = '';
            const messages = Array.isArray(failure) ? failure : ['The course could not be saved. Try again.'];
            messages.forEach(message => {
                const item = document.createElement('li');
                item.textContent = message;
                errors.appendChild(item);
            });
            errors.hidden = false;
            saving = false;
            form.removeAttribute('aria-busy');
            buttons.forEach(button => { button.disabled = false; });
            saveStatus.textContent = '';
            errors.focus();
        }
    });
})();

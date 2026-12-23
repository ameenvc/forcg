(() => {
    'use strict';
    function start() {
        const $ = window.jQuery;
        if (!$) return;
        [
            ['add_change_request_ajax', '/user/doc/governancehubchangerequests', 'Change request submitted successfully.'],
            ['add_read_request_ajax', '/user/doc/governancehubreaderequest', 'Read request submitted successfully.']
        ].forEach(([id, url, successMessage]) => {
            const form = document.getElementById(id);
            if (!form || form.dataset.governanceRequestsReady) return;
            form.dataset.governanceRequestsReady = 'true';
            const button = form.querySelector('[type=submit]');
            const label = button.textContent;
            const notice = document.createElement('div');
            notice.hidden = true;
            notice.dataset.moduleNotice = '';
            form.querySelector('.modal-body').prepend(notice);
            form.querySelectorAll('.alert:not([data-module-notice])').forEach(old => old.remove());
            function show(message, error = false) {
                notice.replaceChildren();
                notice.className = 'alert ' + (error ? 'alert-danger' : 'alert-success');
                notice.removeAttribute('data-notice-ready');
                notice.hidden = false;
                notice.textContent = message;
            }
            $(form).on('submit.documentRequest', function(event) {
                event.preventDefault();
                if (form.dataset.busy === 'true' || form.dataset.saved === 'true' || !form.reportValidity()) return;
                form.dataset.busy = 'true';
                form.setAttribute('aria-busy', 'true');
                notice.hidden = true;
                button.disabled = true;
                button.textContent = 'Saving…';
                $.ajax({
                    method: 'POST', url, data: $(form).serialize(), dataType: 'json', timeout: 60000,
                    headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''},
                    success(response) {
                        if (Number(response.status) === 200) {
                            form.dataset.saved = 'true';
                            show(successMessage);
                        } else show(response.message || 'The request was not saved. Review the information and try again.', true);
                    },
                    error(xhr, status) {
                        const errors = xhr.responseJSON?.errors;
                        const messages = errors ? Object.values(errors).flat().join(' ') : '';
                        show(messages || (status === 'timeout' ? 'The save could not be confirmed. Check the register before trying again.' : xhr.status === 419 ? 'Your session expired. Copy your entered text and reload the page before trying again.' : xhr.status === 403 ? 'You do not have permission to submit this request.' : 'The save could not be confirmed. Check the register before trying again. Your entered information has been kept.'), true);
                    },
                    complete() {
                        delete form.dataset.busy;
                        form.removeAttribute('aria-busy');
                        form.querySelectorAll('.document-upload-status').forEach(note => note.remove());
                        button.textContent = form.dataset.saved === 'true' ? 'Submitted' : label;
                        button.disabled = form.dataset.saved === 'true';
                    }
                });
            });
            $(form.closest('.modal')).on('hidden.bs.modal.documentRequest', () => {
                if (form.dataset.saved === 'true') {
                    form.reset();
                    $(form).find('select').trigger('change');
                    delete form.dataset.saved;
                    button.textContent = label;
                    button.disabled = false;
                    notice.hidden = true;
                }
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

(() => {
    const button = document.querySelector('[data-hse-action-draft]');
    if (!button) return;
    const root = document.querySelector('[data-hse-draft-root]');
    const action = document.querySelector('[data-hse-draft-action]');
    const message = document.querySelector('[data-hse-draft-message]');
    const result = document.querySelector('[data-hse-draft-result]');
    button.addEventListener('click', async () => {
        result.hidden = true;
        button.disabled = true;
        message.textContent = 'Generating suggestions…';
        try {
            const response = await fetch(button.dataset.hseActionDraft, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': button.closest('form').querySelector('[name="_token"]').value
                },
                credentials: 'same-origin'
            });
            const draft = await response.json();
            if (!response.ok || !draft.root_cause || !draft.corrective_action) throw new Error();
            root.textContent = draft.root_cause;
            action.textContent = draft.corrective_action;
            result.hidden = false;
            message.textContent = '';
        } catch {
            message.textContent = 'Suggestions are unavailable. You can still enter the response manually.';
        } finally {
            button.disabled = false;
        }
    });
    document.querySelector('[data-hse-draft-apply]').addEventListener('click', () => {
        const rootField = document.getElementById('rootcause');
        const actionField = document.getElementById('correctiveaction');
        if ((rootField.value.trim() || actionField.value.trim()) &&
            !window.confirm('Replace the current root cause and corrective action with these suggestions?')) return;
        rootField.value = root.textContent;
        actionField.value = action.textContent;
        result.hidden = true;
        rootField.focus();
    });
})();

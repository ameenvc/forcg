(() => {
    'use strict';

    function initialize() {
        document.querySelectorAll('[data-governance-notifications]').forEach(panel => {
            const toggle = panel.querySelector('.governance-notification-toggle');
            const markRead = panel.querySelector('[data-mark-read]');
            const count = panel.querySelector('[data-unread-count]');
            const feedback = panel.querySelector('[data-notification-feedback]');

            markRead.addEventListener('click', async event => {
                event.stopPropagation();
                const unread = Array.from(panel.querySelectorAll('[data-unread-id]'));
                if (!unread.length || markRead.disabled) return;

                markRead.disabled = true;
                feedback.hidden = false;
                feedback.textContent = 'Marking comments as read…';
                try {
                    const response = await fetch(panel.dataset.readUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({
                            kind: panel.dataset.kind,
                            ids: unread.map(row => Number(row.dataset.unreadId))
                        })
                    });
                    if (!response.ok || (await response.json()).status !== 200) throw new Error();
                    unread.forEach(row => row.removeAttribute('data-unread-id'));
                    count.hidden = true;
                    toggle.setAttribute('aria-label', toggle.dataset.title);
                    markRead.hidden = true;
                    panel.querySelector('[data-comment-link]')?.focus();
                    feedback.textContent = 'Comments marked as read.';
                } catch (error) {
                    feedback.textContent = 'Could not mark comments as read. Try again.';
                } finally {
                    markRead.disabled = false;
                }
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();

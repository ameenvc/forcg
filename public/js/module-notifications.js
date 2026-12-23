(() => {
    'use strict';

    function item(tag, className, content = '') {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = content;
        return element;
    }

    function localLink(value) {
        try {
            const url = new URL(value || '', location.origin);
            return value && url.origin === location.origin && ['http:', 'https:'].includes(url.protocol) ? url.href : null;
        } catch (error) {
            return null;
        }
    }

    function initialize() {
        const $ = window.jQuery;
        if (!$) return;
        document.querySelectorAll('[data-module-notifications]').forEach(panel => {
            const status = panel.querySelector('[data-module-notification-status]');
            const coverage = panel.querySelector('[data-module-notification-coverage]');
            const filter = panel.querySelector('[data-notification-filter]');
            const filterWrap = panel.querySelector('[data-notification-filter-wrap]');
            const list = panel.querySelector('[data-module-notification-list]');
            let loading = false;
            let updates = [];

            function render() {
                const visible = updates.filter(update => !filter.value || filter.value === update.module_name);
                list.replaceChildren();
                visible.forEach(update => {
                    const link = localLink(update.url);
                    const row = item('li', '');
                    const entry = item(link ? 'a' : 'div', link ? 'dropdown-item governance-notification-item' : 'governance-notification-item');
                    if (link) entry.href = link;
                    const icon = item('span', 'governance-notification-icon');
                    const symbol = item('i', update.key === 'achievement:on-time-streak' ? 'fas fa-fire' : 'far fa-comment-dots');
                    symbol.setAttribute('aria-hidden', 'true');
                    icon.append(symbol);
                    const body = item('span', 'governance-notification-body');
                    body.append(item('strong', '', update.title), item('span', 'governance-notification-meta',
                        [update.module_name, update.reference, update.time_label].filter(Boolean).join(' · ')),
                    item('span', 'governance-notification-preview', update.status));
                    entry.append(icon, body);
                    row.append(entry);
                    list.append(row);
                });
            }

            filter.addEventListener('click', event => event.stopPropagation());
            filter.addEventListener('change', render);
            $(panel).on('shown.bs.dropdown', async () => {
                if (loading) return;
                loading = true;
                status.hidden = false;
                status.textContent = 'Loading notifications…';
                try {
                    const response = await fetch(panel.dataset.moduleNotifications, {
                        credentials: 'same-origin',
                        headers: {'Accept': 'application/json'}
                    });
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    updates = Array.isArray(data.updates) ? data.updates : [];
                    const selected = filter.value;
                    const modules = [...new Set(updates.map(update => update.module_name))].sort();
                    filter.replaceChildren(new Option('All modules', ''), ...modules.map(module => new Option(module, module)));
                    if (modules.includes(selected)) filter.value = selected;
                    filterWrap.hidden = modules.length < 2;
                    coverage.hidden = !data.has_gaps;
                    status.hidden = updates.length > 0;
                    status.textContent = data.available ? 'No recent updates in your connected work feeds.' : 'This account has no personal work feed.';
                    render();
                } catch (error) {
                    status.textContent = 'Could not load updates. Reopen notifications to try again.';
                } finally {
                    loading = false;
                }
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();

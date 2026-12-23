(() => {
    const form = document.querySelector('[data-readiness-status-url]');
    if (!form) return;

    if (form.dataset.packedChecks === '1') {
        form.addEventListener('formdata', ({formData}) => {
            const checks = {};
            for (const [name, value] of [...formData.entries()]) {
                const match = /^checks\[(\d+)\]\[(status|notes)\]$/.exec(name);
                if (!match) continue;
                const [, index, field] = match;
                if (!checks[index]) checks[index] = {};
                checks[index][field] = value;
                formData.delete(name);
            }
            formData.set('checks_json', JSON.stringify(checks));
        });
    }

    const tablist = form.querySelector('[data-readiness-tablist]');
    if (tablist) {
        const tabs = [...tablist.querySelectorAll('[role="tab"]')];
        const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
        const updateProgress = index => {
            const ratings = [...panels[index].querySelectorAll('select[data-rating]')];
            const assessed = ratings.filter(select => select.value !== 'pending').length;
            tabs[index].dataset.rating = assessed === 0 ? 'pending' : assessed === ratings.length ? 'ready' : 'partial';
            tabs[index].querySelector('[data-readiness-tab-progress]').textContent = `${assessed}/${ratings.length} assessed`;
        };
        form.addEventListener('change', event => {
            if (!event.target.matches('select[data-rating]')) return;
            const index = panels.indexOf(event.target.closest('[data-readiness-standard]'));
            if (index !== -1) updateProgress(index);
        });

        const activate = (selected, focus = false) => {
            tabs.forEach((tab, index) => {
                const active = index === selected;
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
                panels[index].hidden = !active;
            });
            if (focus) tabs[selected].focus();
        };
        const errorControl = link => {
            const match = /^checks\.(\d+)\.(status|notes)$/.exec(link.dataset.auditErrorField ?? '');
            return match ? form.elements.namedItem(`checks[${match[1]}][${match[2]}]`) : null;
        };
        const errorLinks = [...document.querySelectorAll('[data-audit-error-field]')];
        let initial = 0;
        errorLinks.forEach(link => {
            const control = errorControl(link);
            if (!control) return;
            const index = panels.indexOf(control.closest('[data-readiness-standard]'));
            if (index < 0) return;
            if (link === errorLinks.find(errorControl)) initial = index;
            link.addEventListener('click', event => {
                event.preventDefault();
                activate(index);
                control.focus();
            }, true);
        });
        tabs.forEach((tab, index) => {
            updateProgress(index);
            panels[index].setAttribute('role', 'tabpanel');
            panels[index].setAttribute('aria-labelledby', tab.id);
            tab.addEventListener('click', () => activate(index));
            tab.addEventListener('keydown', event => {
                const targets = {
                    ArrowLeft: (index + tabs.length - 1) % tabs.length,
                    ArrowRight: (index + 1) % tabs.length,
                    Home: 0,
                    End: tabs.length - 1,
                };
                if (!(event.key in targets)) return;
                event.preventDefault();
                activate(targets[event.key], true);
            });
        });
        activate(initial);
        tablist.hidden = false;
    }

    const fields = form.querySelectorAll('[data-readiness-system-status]');
    const reasons = form.querySelectorAll('[data-readiness-system-reason]');
    const feedback = document.querySelector('[data-readiness-refresh-feedback]');
    const liveNotice = feedback.textContent;
    let pending = false;
    const suggestions = [...form.querySelectorAll('[data-readiness-use-suggestion]')].map(button => {
        const row = button.closest('tr');
        return {
            button,
            status: row.querySelector('[data-readiness-system-status]'),
            select: row.querySelector('select[data-rating]'),
        };
    });
    const applicableRatings = new Set(['ready', 'partial', 'gap']);

    function syncSuggestions() {
        suggestions.forEach(({button, status, select}) => {
            button.hidden = !applicableRatings.has(status.dataset.rating);
            button.disabled = select.value === status.dataset.rating;
        });
    }

    suggestions.forEach(({button, status, select}) => {
        button.addEventListener('click', () => {
            const rating = status.dataset.rating;
            if (!applicableRatings.has(rating)) return;
            select.value = rating;
            select.dispatchEvent(new Event('change', {bubbles: true}));
            select.focus();
        });
    });

    async function refresh() {
        if (document.hidden || pending) return;
        pending = true;
        try {
            const response = await fetch(form.dataset.readinessStatusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Evidence refresh failed');
            const { statuses } = await response.json();
            fields.forEach(field => {
                const status = statuses[field.dataset.readinessSystemStatus];
                field.textContent = status?.label ?? 'Evidence unavailable';
                field.dataset.rating = status?.rating ?? 'unavailable';
            });
            reasons.forEach(field => {
                field.textContent = statuses[field.dataset.readinessSystemReason]?.reason ?? '';
            });
            feedback.textContent = liveNotice;
        } catch {
            fields.forEach(field => {
                field.textContent = 'Refresh unavailable';
                field.dataset.rating = 'unavailable';
            });
            reasons.forEach(field => { field.textContent = ''; });
            feedback.textContent = 'System evidence could not be refreshed. Manual ratings and notes can still be saved.';
        } finally {
            syncSuggestions();
            pending = false;
        }
    }

    form.addEventListener('change', event => {
        if (event.target.matches('select[data-rating]')) {
            event.target.dataset.rating = event.target.value;
            syncSuggestions();
        }
    });

    syncSuggestions();
    window.setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
})();

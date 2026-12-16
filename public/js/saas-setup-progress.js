// Setup progress: polls the super-admin status endpoint while a workspace setup is queued or running.
(function () {
    var root = document.querySelector('[data-setup-watch]');
    if (!root || root.getAttribute('data-setup-active') !== '1' || !window.fetch) { return; }
    var INTERVAL = 4000, MAX_ERRORS = 3, errors = 0, timer = null;
    var labels = { queued: 'Setup queued', starting: 'Starting setup', database_creating: 'Creating database', database_created: 'Database created',
        schema_initializing: 'Preparing tables', schema_ready: 'Tables ready', owner_initializing: 'Creating owner account', owner_ready: 'Owner account ready', complete: 'Setup complete' };
    var MAX = 7;
    var ids = (root.getAttribute('data-setup-ids') || '').split(',').filter(Boolean);
    var detail = root.hasAttribute('data-setup-detail');
    var url = root.getAttribute('data-setup-url');

    function cell(id) { return document.querySelector('[data-setup-cell="' + id + '"]'); }
    function signature(row) { return row.status + '|' + (row.stage || '') + '|' + row.progress; }
    function watching(row) { return row.status === 'provisioning' || (row.status === 'pending' && row.stage === 'queued') || (row.status === 'pending' && row.stage === 'starting'); }
    function make(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text) { e.textContent = text; } return e; }

    function renderSetup(target, row, failed) {
        var box = make('div', 'saas-setup' + (failed ? ' saas-setup-failed' : ''));
        if (failed) { box.appendChild(make('span', 'saas-status saas-status-failed', 'Failed')); }
        var bar = make('div', 'saas-setup-bar');
        var progress = Math.max(0, Math.min(MAX, parseInt(row.progress, 10) || 0));
        var label = labels[row.stage] || (failed ? 'Setup stopped' : 'Starting setup');
        bar.setAttribute('role', 'progressbar');
        bar.setAttribute('aria-label', 'Workspace setup progress');
        bar.setAttribute('aria-valuemin', '0');
        bar.setAttribute('aria-valuemax', String(MAX));
        bar.setAttribute('aria-valuenow', String(progress));
        bar.setAttribute('aria-valuetext', label + ', stage ' + progress + ' of ' + MAX);
        var fill = make('span');
        fill.style.width = (Math.round(progress / MAX * 10000) / 100) + '%';
        bar.appendChild(fill);
        box.appendChild(bar);
        box.appendChild(make('small', 'saas-setup-label', (failed ? 'Stopped: ' + label.charAt(0).toLowerCase() + label.slice(1) : label)));
        if (failed) { box.appendChild(make('small', 'd-block text-danger', 'Operator review required.')); }
        target.textContent = '';
        target.appendChild(box);
    }

    function renderStatus(target, status) {
        target.textContent = '';
        target.appendChild(make('span', 'saas-status saas-status-' + status.replace(/[^a-z_]/g, ''), status.charAt(0).toUpperCase() + status.slice(1)));
    }

    function apply(row) {
        var target = cell(row.id);
        if (!target) { return false; }
        var sig = signature(row);
        if (target.getAttribute('data-setup-sig') === sig) { return watching(row); }
        var previous = target.getAttribute('data-setup-sig');
        target.setAttribute('data-setup-sig', sig);
        if (detail) {
            // The detail page has stage-dependent actions; reload it once setup finishes.
            if (!watching(row) && previous !== null) { window.location.reload(); return false; }
            if (!watching(row) && previous === null && !target.querySelector('.saas-setup')) { return false; }
        }
        if (row.status === 'failed') { renderSetup(target, row, true); return false; }
        if (watching(row)) { renderSetup(target, row, false); return true; }
        if (!detail && target.querySelector('.saas-setup')) {
            renderStatus(target, row.status);
            var tr = target.closest('tr');
            var host = tr && row.status === 'active' ? tr.querySelector('span.saas-workspace[data-setup-href]') : null;
            if (host) {
                var link = make('a', 'saas-workspace', host.textContent);
                link.href = host.getAttribute('data-setup-href');
                link.target = '_blank';
                link.rel = 'noopener';
                link.appendChild(make('i', 'fa fa-external-link-alt ms-1'));
                link.lastChild.setAttribute('aria-hidden', 'true');
                host.parentNode.replaceChild(link, host);
            }
        }
        return false;
    }

    // Remember what the server rendered so the first poll can detect completion.
    ids.forEach(function (id) { var c = cell(id); if (c && !c.hasAttribute('data-setup-sig')) { c.setAttribute('data-setup-sig', 'initial'); } });

    function poll() {
        fetch(url + '?ids=' + encodeURIComponent(ids.join(',')), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
            .then(function (res) {
                if (res.redirected || res.status === 401 || res.status === 403 || res.status === 419) { throw new Error('stop'); }
                if (!res.ok || (res.headers.get('content-type') || '').indexOf('application/json') === -1) { throw new Error('bad'); }
                return res.json();
            })
            .then(function (data) {
                errors = 0;
                var keep = false;
                (data.tenants || []).forEach(function (row) { if (apply(row)) { keep = true; } });
                if (keep) { schedule(); }
            })
            .catch(function (e) {
                if (e && e.message === 'stop') { return; }
                errors += 1;
                if (errors < MAX_ERRORS) { schedule(); }
            });
    }
    function schedule() { timer = window.setTimeout(function () { if (!document.hidden) { poll(); } else { schedule(); } }, INTERVAL); }
    schedule();
})();

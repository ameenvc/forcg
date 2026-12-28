/* Interaction helpers for the CGBOD OneUI SaaS screens. */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var feedback = document.getElementById('saas-feedback');
        var timer;
        function announce(message) {
            if (!feedback) return;
            clearTimeout(timer);
            feedback.textContent = message;
            feedback.hidden = false;
            timer = setTimeout(function () { feedback.hidden = true; }, 3500);
        }
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.passwordToggle);
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.querySelector('i').className = show ? 'fa fa-fw fa-eye-slash' : 'fa fa-fw fa-eye';
            });
        });
        var slug = document.getElementById('tenant-slug');
        var preview = document.querySelector('[data-slug-preview]');
        if (slug && preview) {
            slug.addEventListener('input', function () { preview.textContent = slug.value || 'your-organization'; });
        }
        document.querySelectorAll('[data-copy]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(button.dataset.copy).then(function () { announce('Provisioning command copied.'); }, function () { announce('Copy the command shown in the dialog.'); });
                } else {
                    announce('Select and copy the provisioning command shown in the dialog.');
                }
            });
        });
        var sectionLinks = document.querySelectorAll('[data-section-link]');
        function highlightSection(hash) {
            sectionLinks.forEach(function (link) {
                var target = new URL(link.href);
                var current = (target.pathname === window.location.pathname && document.getElementById('overview') && target.hash === hash)
                    || (document.querySelector('[data-tenant-detail]') && target.hash === '#tenants');
                link.classList.toggle('active', current);
                if (current) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            });
        }
        highlightSection(window.location.hash || '#overview');
        window.addEventListener('hashchange', function () { highlightSection(window.location.hash || '#overview'); });
        sectionLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                highlightSection(new URL(link.href).hash);
                if (window.innerWidth < 992 && window.One) window.One.layout('sidebar_close');
            });
        });
        document.addEventListener('keydown', function (event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                var search = document.getElementById('tenant-search');
                if (search) { event.preventDefault(); search.focus(); search.scrollIntoView({ block: 'center' }); }
            }
        });
        // Bootstrap 5 (bundled in saas-oneui.app.js) replaces the old jQuery modal plugin.
        if (window.bootstrap && window.bootstrap.Modal) {
            var showModal = function (el) { if (el) window.bootstrap.Modal.getOrCreateInstance(el).show(); };
            document.querySelectorAll('.modal').forEach(function (modal) {
                modal.addEventListener('shown.bs.modal', function () {
                    var first = modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled])');
                    if (first) first.focus();
                });
            });
            showModal(document.querySelector('[data-open-on-error="true"]'));
            if (window.location.hash === '#register') showModal(document.getElementById('createTenantModal'));
            if (window.location.hash === '#setup') showModal(document.getElementById('setupGuideModal'));
        }
    });
}());

// Module selection is submitted as an explicit snapshot; the server validates it again.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-module-picker]').forEach(function (picker) {
        var boxes = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
        var mode = picker.querySelector('[name="modules_mode"]');
        var plan = picker.closest('form').querySelector('[name="plan"]');
        var defaults = JSON.parse(picker.dataset.defaults);
        function count() { picker.querySelector('[data-module-count]').textContent = '(' + boxes.filter(function (b) { return b.checked; }).length + '/' + boxes.length + ')'; }
        function applyPlan() {
            var selected = defaults[plan ? plan.value : ''] || [];
            boxes.forEach(function (b) { b.checked = selected.indexOf(b.value) !== -1; });
            mode.value = 'plan'; count();
        }
        picker.querySelectorAll('[data-modules-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (button.dataset.modulesAction === 'plan') { applyPlan(); return; }
                boxes.forEach(function (b) { b.checked = button.dataset.modulesAction === 'all'; });
                mode.value = 'custom'; count();
            });
        });
        boxes.forEach(function (box) {
            box.addEventListener('change', function () {
                mode.value = 'custom';
                if (box.checked) {
                    (box.dataset.requires || '').split(',').forEach(function (key) { boxes.forEach(function (b) { if (b.value === key) { b.checked = true; } }); });
                } else {
                    boxes.forEach(function (b) { if ((b.dataset.requires || '').split(',').indexOf(box.value) !== -1) { b.checked = false; } });
                }
                count();
            });
        });
        if (plan && plan.tagName === 'SELECT') { plan.addEventListener('change', function () { if (mode.value === 'plan') { applyPlan(); } }); }
        if (mode.value === 'plan') { applyPlan(); } else { count(); }
    });
});

// Explain automatic DNS for the selected hosting location without exposing API credentials.
document.addEventListener('DOMContentLoaded', function () {
    var status = document.querySelector('[data-registration-dns]');
    var location = document.getElementById('tenant-hosting-node');
    if (!status || !location) return;
    var nodes = JSON.parse(status.dataset.nodeStatus);
    function update() {
        var node = nodes[location.value];
        status.querySelector('[data-dns-message]').textContent = node ? node.message : 'Select a hosting location.';
    }
    location.addEventListener('change', update);
    update();
});


// Deleting a tenant needs the exact slug typed first; the server checks it again.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-delete-confirm]').forEach(function (form) {
        var input = form.querySelector('input[name="' + (form.getAttribute('data-delete-field') || 'confirm_slug') + '"]');
        var button = form.querySelector('[data-delete-submit]');
        if (!input || !button) return;
        // Email confirmations ignore upper/lower case, the same way the server checks them.
        function normalize(value) { if (form.hasAttribute('data-delete-field')) value = value.trim(); return form.getAttribute('data-delete-ignore-case') === 'true' ? value.toLowerCase() : value; }
        function matches() { return input.value !== '' && normalize(input.value) === normalize(form.getAttribute('data-delete-confirm') || '') && !(form.hasAttribute('data-delete-field') && form.getAttribute('data-delete-blocked') === 'true'); }
        function sync() { button.disabled = !matches(); }
        input.addEventListener('input', sync);
        form.addEventListener('submit', function (event) { if (!matches()) event.preventDefault(); });
        sync();
    });
});

// Module defaults matrix: each plan is a column of checkboxes that submit through its own form (form attribute).
// Mirrors the [data-module-picker] dependency rules, but keeps each plan's column separate.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-plan-matrix]').forEach(function (matrix) {
        var boxes = Array.from(matrix.querySelectorAll('input[type="checkbox"][data-plan]'));
        function column(plan) { return boxes.filter(function (b) { return b.dataset.plan === plan; }); }
        function count(plan) {
            var group = column(plan);
            var target = matrix.querySelector('[data-plan-count="' + plan + '"]');
            if (target) target.textContent = group.filter(function (b) { return b.checked; }).length + '/' + group.length;
        }
        function requires(box) { return (box.dataset.requires || '').split(',').filter(Boolean); }
        boxes.forEach(function (box) {
            box.addEventListener('change', function () {
                var group = column(box.dataset.plan);
                if (box.checked) {
                    requires(box).forEach(function (key) { group.forEach(function (b) { if (b.value === key) { b.checked = true; } }); });
                } else {
                    group.forEach(function (b) { if (requires(b).indexOf(box.value) !== -1) { b.checked = false; } });
                }
                count(box.dataset.plan);
            });
        });
        boxes.map(function (b) { return b.dataset.plan; }).filter(function (p, i, all) { return all.indexOf(p) === i; }).forEach(count);
    });
});

// Optional trial end date: reveal it when the Trial plan is chosen or a date is already entered.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-trial-end]').forEach(function (field) {
        var form = field.closest('form');
        var plan = form ? form.querySelector('select[name="plan"]') : null;
        var input = field.querySelector('input[name="trial_ends_at"]');
        if (!plan || !input) { return; }
        function sync() { field.hidden = !(plan.value === 'trial' || input.value !== '' || field.querySelector('.is-invalid')); }
        plan.addEventListener('change', sync);
        input.addEventListener('change', sync);
        sync();
    });
});

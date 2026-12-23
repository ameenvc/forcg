/* Risk lookups stay inside their owning modal and submit register IDs only. */
(function () {
    'use strict';
    if (window.riskMitigationForms) { window.riskMitigationForms.init(document); return; }
    function initialize(modal) {
        if (modal.dataset.mitigationReady || !window.jQuery) return;
        modal.dataset.mitigationReady = 'true';
        var $ = window.jQuery, form = modal.querySelector('form');
        if (!form) return;
        modal.querySelectorAll('select[data-mitigation-lookup]').forEach(function (field) {
            if (!$.fn.select2) return;
            var existing = $(field).data('select2');
            if (existing) $(field).select2('destroy');
            $(field).select2({width: '100%', dropdownParent: $(modal), placeholder: field.dataset.placeholder || '', minimumResultsForSearch: 0, tags: false, multiple: field.multiple});
            $(field).on('select2:opening.mitigationLookup', function () {
                $(modal).find('select[data-mitigation-lookup]').not(field).each(function () {
                    if ($(this).data('select2')) $(this).select2('close');
                });
            });
        });
        var primary = form.querySelector('[name="risk_id"]'), links = form.querySelector('[name="link_other_risk[]"]');
        function syncPrimary() {
            if (!links || !primary) return;
            Array.from(links.options).forEach(function (option) {
                option.disabled = !!primary.value && option.value === primary.value;
                if (option.disabled) option.selected = false;
            });
            $(links).trigger('change');
        }
        if (primary) { primary.addEventListener('change', syncPrimary); $(primary).on('change.mitigationPrimary', syncPrimary); }
        syncPrimary();
        var resources = form.querySelector('[name="resource_required"]');
        function syncResources() {
            var values = resources.value.split(',').map(function (value) { return value.trim().toLowerCase(); });
            form.querySelectorAll('.rf-resource-toggle').forEach(function (button) { button.setAttribute('aria-pressed', String(values.includes(button.dataset.value.toLowerCase()))); });
        }
        if (resources) {
            form.querySelectorAll('.rf-resource-toggle').forEach(function (button) {
                button.addEventListener('click', function () {
                    var values = resources.value.split(',').map(function (value) { return value.trim(); }).filter(Boolean);
                    var index = values.findIndex(function (value) { return value.toLowerCase() === button.dataset.value.toLowerCase(); });
                    if (index === -1) values.push(button.dataset.value); else values.splice(index, 1);
                    resources.value = values.join(', ');
                    resources.dispatchEvent(new Event('input', {bubbles: true})); syncResources();
                });
            });
            resources.addEventListener('input', syncResources); syncResources();
        }
        var busy = false, feedback = form.querySelector('[data-mitigation-errors]');
        form.addEventListener('submit', async function (event) {
            if (!feedback || event.defaultPrevented) return;
            event.preventDefault();
            if (busy) return;
            busy = true;
            var button = form.querySelector('[type="submit"]');
            var payload = new FormData(form);
            button.disabled = true;
            feedback.hidden = true;
            try {
                var response = await fetch(form.action, {method: 'POST', body: payload,
                    credentials: 'same-origin', headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                if (response.redirected && response.ok) {
                    window.location.assign(response.url);
                    return;
                }
                var result = await response.json().catch(function () { return {}; });
                if (response.ok && result.redirect) {
                    window.location.assign(result.redirect);
                    return;
                }
                var messages = Object.values(result.errors || {}).flat();
                feedback.textContent = messages.join(' ') || result.message || 'The save could not be confirmed. Check the action before retrying.';
                feedback.hidden = false;
                feedback.focus();
            } catch (error) {
                feedback.textContent = 'The connection was interrupted. Check the action before retrying.';
                feedback.hidden = false;
                feedback.focus();
            } finally {
                button.disabled = false;
                busy = false;
            }
        });
        form.addEventListener('reset', function () { setTimeout(function () { syncPrimary(); if (resources) syncResources(); }, 0); });
        if (modal.dataset.attachmentModal) $('#' + modal.dataset.attachmentModal).off('hidden.bs.modal.mitigationReturn').on('hidden.bs.modal.mitigationReturn', function () { $(modal).modal('show'); });
    }
    function init(scope) {
        if (scope.matches && scope.matches('[data-mitigation-form]')) initialize(scope);
        scope.querySelectorAll('[data-mitigation-form]').forEach(initialize);
    }
    window.riskMitigationForms = {init: init};
    function start() {
        init(document);
        if (window.jQuery) window.jQuery(document).on('shown.bs.modal.mitigationForms', function (event) { init(event.target); });
        new MutationObserver(function (records) { records.forEach(function (record) { record.addedNodes.forEach(function (node) { if (node.nodeType === 1) init(node); }); }); }).observe(document.body, {childList: true, subtree: true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
}());

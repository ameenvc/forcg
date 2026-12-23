/* Progressive enhancement: original selects remain the submitted source of truth. */
(function () {
    'use strict';
    if (window.riskChoiceControlsReady) return;
    window.riskChoiceControlsReady = true;
    var explicitOnly = document.currentScript && document.currentScript.hasAttribute('data-explicit-choice-controls');
    function enhance(select) {
        if(select.classList.contains('module-column-source') || select.hasAttribute('data-mitigation-lookup'))return;
        if(select.closest('[data-native-select],.audit-workspace .dataTables_length'))return;
        var name = (select.name || '').replace(/\[.*$/, '');
        if(name==='unit'&&select.closest('.objective-workspace'))return;
        var explicitCards = select.hasAttribute('data-choice-cards');
        var configuredTypes = select.hasAttribute('data-configured-type-cards');
        var lookup = !explicitCards && (select.multiple || select.dataset.forceLookup==='true' || /^(riskgroup|riskarea|division|area|owner|owners|riskowner|risk_owner|riskreviewer_id|riskreviewer|reviewer_id|reviewers|review_by|approver|approver_id|responsible_person|responsibility|division_select|area_select|objective_type|objective_type_id|objective_types|responsible_department|department|department_id|link_other_risk|risk_id|process_id)$/.test(name));
        if(select.closest('.risk-module-form')&&['riskscr','risk_response'].includes(name)){
            select.dataset.choiceStyle='tiles';
            var explanations=name==='risk_response'?{mitigate:'Reduce likelihood or impact',avoid:'Stop or change the activity',accept:'Retain and monitor the risk',share:'Share exposure with others',transfer:'Transfer specified exposure to another party'}:{internal:'People, processes or systems within the organization',external:'Market, regulatory or other outside influences','internal/external':'A combination of internal and external factors'};
            Array.from(select.options).forEach(function(option){var description=explanations[option.value.trim().toLowerCase()];if(description&&!option.dataset.description)option.dataset.description=description;if(name==='riskscr'&&option.value==='Internal/External'&&option.textContent.trim()!=='Both')option.textContent='Both';});
        }
        var instance=window.jQuery&&window.jQuery(select).data('select2');
        if(select.dataset.choiceReady){
            var missingLookup=lookup&&window.jQuery&&window.jQuery.fn.select2&&(!instance||!instance.$container[0].isConnected);
            var missingMulti=select.multiple&&instance&&!instance.$container.hasClass('rf-multi-select');
            if(!missingLookup&&!missingMulti)return;
        }
        select.dataset.choiceReady = 'true';
        if (lookup) {
            select.dataset.riskLookup = 'true';
            if (window.jQuery && window.jQuery.fn.select2) {
                var $select=window.jQuery(select);
                if(instance&&instance.$container&&!instance.$container[0].isConnected){$select.select2('destroy');instance=null;}
                if(select.multiple&&$select.data('select2'))$select.select2('destroy');
                if(!$select.data('select2')){
                    // A replaced jQuery instance or late plugin can leave an orphaned widget.
                    var sibling=select.nextElementSibling;
                    if(sibling&&sibling.classList.contains('select2-container'))sibling.remove();
                    select.classList.remove('select2-hidden-accessible');select.removeAttribute('aria-hidden');select.removeAttribute('tabindex');
                }
                if(!$select.data('select2'))$select.select2({width:'100%',minimumResultsForSearch:0,tags:false,closeOnSelect:!select.multiple,placeholder:select.multiple?'Search and select…':undefined,maximumSelectionLength:Number(select.dataset.limitSelection)||0,dropdownCssClass:select.multiple?'rf-multi-dropdown':'',dropdownParent:window.jQuery(select.closest('.modal')||document.body),templateResult:select.multiple?function(item){if(!item.id)return item.text;var row=document.createElement('span'),mark=document.createElement('span'),text=document.createElement('span');row.className='rf-multi-option';mark.className='rf-multi-check';mark.setAttribute('aria-hidden','true');text.textContent=item.text;row.append(mark,text);return window.jQuery(row);}:undefined});
                if(select.multiple)$select.data('select2').$container.addClass('rf-multi-select');
            }
            return;
        }
        var originalTabIndex = select.getAttribute('tabindex');
        var group = document.createElement('div');
        group.className = 'rf-choices';
        select.after(group);
        function options() {
            return Array.from(select.options).filter(function (o) {
                if (explicitCards && !select.multiple && !select.required && o.value === '') return !o.disabled;
                return o.value !== '' && !(o.value === '0' && /choose|select/i.test(o.text)) && !(o.disabled && /^(choose|select)\b/i.test(o.text.trim()));
            });
        }
        function render() {
            if(select.classList.contains('module-column-source'))return;
        if(select.closest('[data-native-select]')){group.remove();select.classList.remove('rf-choice-source');return;}
            var list = options(), active = list.length > 0 && (configuredTypes || (list.length <= 6 && list.every(function(option){return option.textContent.trim().length<=40;}))) && !select.querySelector('optgroup');
            group.hidden = !active;
            select.classList.toggle('rf-choice-source', active);
            if (explicitCards) {
                if (active) select.tabIndex = -1;
                else if (originalTabIndex === null) select.removeAttribute('tabindex');
                else select.setAttribute('tabindex', originalTabIndex);
            }
            // Hide only this field's Select2 instance, including dynamically loaded instances.
            var select2 = window.jQuery && window.jQuery(select).data('select2');
            if (select2 && select2.$container) select2.$container[0].classList.toggle('rf-choice-replaced', active);
            if (!active) { group.replaceChildren(); if(window.jQuery && window.jQuery.fn.select2 && !window.jQuery(select).data('select2'))window.jQuery(select).select2({width:'100%',minimumResultsForSearch:0,dropdownParent:window.jQuery(select.closest('.modal')||document.body)}); return; }
            group.dataset.style = (explicitCards ? 'tiles' : select.dataset.choiceStyle) || (/^(riskgroup|riskscr|source|risk_response)$/.test(name) && !select.multiple ? 'radio' : 'buttons');
            group.dataset.layout = list.length <= 3 && list.every(function (o) { return o.textContent.trim().length <= 12; }) ? 'compact' : 'cards';
            var ratingCards = select.hasAttribute('data-rating-cards') && list.every(function (option) {
                return /^(high|moderate|low)$/i.test(option.textContent.trim());
            });
            if (ratingCards) {
                var order = ['high', 'moderate', 'low'];
                list.sort(function (first, second) {
                    return order.indexOf(first.textContent.trim().toLowerCase()) -
                        order.indexOf(second.textContent.trim().toLowerCase());
                });
                group.dataset.layout = 'ratings';
            }
            if (configuredTypes) {
                group.dataset.layout = 'ratings';
                group.classList.add('rf-configured-types');
            }
            group.style.setProperty('--rf-choice-columns', String(Math.min(list.length, 3)));
            var label = select.labels && select.labels[0];
            group.setAttribute('role', select.multiple ? 'group' : 'radiogroup');
            group.setAttribute('aria-label', label ? label.textContent.trim() : (select.getAttribute('aria-label') || select.name || 'Choose an option'));
            group.setAttribute('aria-required', String(select.required));
            if (select.hasAttribute('aria-describedby')) group.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
            else group.removeAttribute('aria-describedby');
            group.setAttribute('aria-invalid', String(!select.validity.valid && select.classList.contains('rf-invalid')));
            var focusOption = list.find(function (o) { return o.selected && !o.disabled; }) || list.find(function (o) { return !o.disabled; });
            group.replaceChildren();
            list.forEach(function (option) {
                var button = document.createElement('button');
                button.type = 'button'; button.textContent = option.value === '' ? 'Not set' : option.textContent.trim();
                if (group.dataset.style === 'tiles') {
                    var title = document.createElement('span'); title.className = 'rf-choice-title'; title.textContent = button.textContent; button.replaceChildren(title);
                    if(option.dataset.description){var description=document.createElement('small');description.textContent=option.dataset.description;button.appendChild(description);}
                }
                button.setAttribute('role', select.multiple ? 'checkbox' : 'radio');
                button.setAttribute('aria-checked', String(option.selected));
                button.disabled = select.disabled || option.disabled;
                button.dataset.value = option.value;
                button.dataset.tone = /^(high|moderate|medium|low)$/i.test(option.textContent.trim()) ? option.textContent.trim().toLowerCase() : '';
                if (configuredTypes) {
                    button.classList.add('rating-choice');
                    button.style.setProperty('--rating-bg', option.dataset.typeBackground);
                    button.style.setProperty('--rating-text', option.dataset.typeText);
                    button.style.setProperty('--rating-border', option.dataset.typeText);
                } else if (ratingCards) {
                    button.classList.add('rating-choice');
                    button.dataset.rating = button.dataset.tone;
                }
                button.tabIndex = select.multiple || option === focusOption ? 0 : -1;
                button.addEventListener('click', function () {
                    if (select.multiple) option.selected = !option.selected;
                    else select.value = option.value;
                    select.dispatchEvent(new Event('change', {bubbles: true}));
                    var replacement = Array.from(group.children).find(function (b) { return b.dataset.value === option.value; });
                    if (replacement) replacement.focus();
                });
                group.appendChild(button);
            });
        }
        group.addEventListener('keydown', function (event) {
            if (!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes(event.key)) return;
            var buttons = Array.from(group.children).filter(function (b) { return !b.disabled; });
            if (!buttons.length) return;
            event.preventDefault();
            var index = buttons.indexOf(document.activeElement);
            index = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (index + (['ArrowLeft','ArrowUp'].includes(event.key) ? -1 : 1) + buttons.length) % buttons.length;
            if (select.multiple) buttons[index].focus(); else buttons[index].click();
        });
        if (explicitCards) {
            select.addEventListener('focus', function () {
                if (!group.hidden) group.querySelector('button[tabindex="0"]:enabled')?.focus();
            });
        }
        select.addEventListener('change', render);
        select.addEventListener('invalid', function (event) {
            if (!group.hidden) { if (select.hasAttribute('aria-describedby')) group.setAttribute('aria-describedby', select.getAttribute('aria-describedby')); group.setAttribute('aria-invalid', 'true'); event.preventDefault(); var button = group.querySelector('button:not(:disabled)'); if (button) button.focus(); }
        });
        if (window.jQuery) window.jQuery(select).on('change.riskChoices', render);
        if (select.form) select.form.addEventListener('reset', function () { setTimeout(render, 0); });
        new MutationObserver(render).observe(select, {childList: true, subtree: true, attributes: true, attributeFilter: ['disabled','selected','label','required']});
        render();
    }
    window.riskRefreshChoice = function(select){delete select.dataset.choiceReady;enhance(select);};
    function scan(scope) {
        var selector = 'select[data-choice-cards]';
        if (!explicitOnly) selector += ', .risk-module-form select, .risk-form-page select';
        scope.querySelectorAll(selector).forEach(enhance);
    }
    function start() {
        scan(document);
        window.addEventListener('load',function(){setTimeout(function(){scan(document);},0);});
        new MutationObserver(function (records) {
            records.forEach(function (record) {
                record.addedNodes.forEach(function (node) { if (node.nodeType === 1 && !node.closest('.rf-choices')) scan(node.parentElement || node); });
            });
        }).observe(document.body, {childList: true, subtree: true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
}());

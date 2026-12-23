/* Enhance existing assessment fields without changing their names, values or handlers. */
(function () {
    'use strict';
    function enhance(scope) {
        scope.querySelectorAll('input.impactbtn, input.likelihoodbtn').forEach(function (button) {
            if (button.closest('.rf-rating-options')) return;
            var kind = button.classList.contains('impactbtn') ? 'impact' : 'likelihood';
            var parent = button.parentElement;
            var buttons = Array.from(parent.querySelectorAll('input.' + (kind === 'impact' ? 'impactbtn' : 'likelihoodbtn')));
            if (!buttons.length) return;
            var field = parent.querySelector('input[type="hidden"]');
            if (!field) return;
            var initialValue=field.value;
            var group = document.createElement('div');
            group.className = 'rf-rating-options';
            var fieldContainer = parent.closest('.form-group');
            if (fieldContainer) fieldContainer.classList.add('rf-selection-field');
            group.setAttribute('role', 'radiogroup');
            group.setAttribute('aria-label', kind === 'impact' ? 'Impact' : 'Likelihood');
            buttons[0].before(group);
            buttons.forEach(function (choice) { group.appendChild(choice); choice.setAttribute('role', 'radio'); });
            function sync() {
                var selected = buttons.find(function (choice) { return choice.value === field.value; });
                buttons.forEach(function (choice) {
                    var checked = choice === selected;
                    choice.setAttribute('aria-checked', String(checked));
                    choice.setAttribute('aria-pressed', String(checked));
                    choice.tabIndex = choice === (selected || buttons[0]) ? 0 : -1;
                });
                var assessmentForm = field.closest('form');
                if (assessmentForm) assessmentForm.dispatchEvent(new CustomEvent('risk-assessment-change'));
            }
            group.addEventListener('click', function (event) {
                var choice=event.target.closest('input.impactbtn,input.likelihoodbtn');
                if(choice&&buttons.includes(choice)){field.value=choice.value;field.dispatchEvent(new Event('input',{bubbles:true}));field.dispatchEvent(new Event('change',{bubbles:true}));}
                sync();
            });
            group.addEventListener('keydown', function (event) {
                if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                var index = buttons.indexOf(document.activeElement);
                if (index < 0) index = 0;
                if (event.key === 'Home') index = 0;
                else if (event.key === 'End') index = buttons.length - 1;
                else index = (index + (['ArrowLeft', 'ArrowUp'].includes(event.key) ? -1 : 1) + buttons.length) % buttons.length;
                buttons[index].click(); buttons[index].focus(); sync();
            });
            // Legacy jQuery handlers and AI/reset flows also update styles or values.
            var observer = new MutationObserver(sync);
            buttons.forEach(function (choice) { observer.observe(choice, {attributes: true, attributeFilter: ['class', 'style']}); });
            observer.observe(field, {attributes: true, attributeFilter: ['value']});
            field.addEventListener('change', sync);
            field.addEventListener('input', sync);
            var form = field.closest('form');
            if (form) form.addEventListener('reset', function () { setTimeout(function(){field.value=initialValue;sync();},0); });
            sync();
        });
    }
    function enhancePreviews(scope) {
        scope.querySelectorAll('form').forEach(function (form) {
            if (form.dataset.assessmentPreviewReady) return;
            var impact = form.querySelector('[name="impa"]'), likelihood = form.querySelector('[name="like"]');
            if (!impact || !likelihood) return;
            // Each pair represents actual risk assessment fields, not percentage reductions.
            var card = form.querySelector('#risk-score-card');
            if (!card) {
                card = document.createElement('div');
                card.className = 'risk-score-card rf-generated-preview';
                card.innerHTML = '<span class="risk-score-icon" aria-hidden="true"><i class="fa fa-th"></i></span><div><span class="risk-score-eyebrow">ASSESSMENT PREVIEW</span><strong data-score-value></strong><p data-score-description></p></div>';
                var container = likelihood.closest('.row');
                if (!container || !form.contains(container)) container = form;
                var footer = container.querySelector('.risk-form-actions');
                if (footer && footer.parentElement === container) footer.before(card);
                else container.appendChild(card);
            }
            card.classList.add('rf-assessment-preview');
            card.setAttribute('role', 'status'); card.setAttribute('aria-live', 'polite'); card.setAttribute('aria-atomic', 'true');
            var result = card.querySelector('#risk-score-value, [data-score-value]');
            var description = card.querySelector('#risk-score-description, [data-score-description]');
            var values = {Low: 1, Moderate: 2, High: 3};
            var layout = document.createElement('div');
            layout.className = 'rf-assessment-layout';
            card.before(layout);
            layout.appendChild(card);
            var matrix = document.createElement('table');
            matrix.className = 'rf-risk-matrix';
            matrix.innerHTML = '<caption>3 × 3 risk matrix <span>Likelihood ↓ · Impact →</span></caption><thead><tr><th scope="col" aria-label="Likelihood">Level</th><th scope="col">Low<br>1</th><th scope="col">Moderate<br>2</th><th scope="col">High<br>3</th></tr></thead><tbody></tbody>';
            var names = ['Low', 'Moderate', 'High'];
            [1, 2, 3].forEach(function (l) {
                var row = document.createElement('tr');
                row.innerHTML = '<th scope="row">' + names[l - 1] + ' · ' + l + '</th>';
                [1, 2, 3].forEach(function (i) {
                    var cell = document.createElement('td'), score = i * l;
                    var rating = score <= 2 ? 'Low' : score <= 4 ? 'Moderate' : 'High';
                    cell.dataset.impact = i; cell.dataset.likelihood = l; cell.dataset.rating = rating;
                    cell.innerHTML = '<b>' + score + '</b><span>' + rating + '</span>';
                    cell.setAttribute('aria-label', 'Likelihood ' + l + ', Impact ' + i + ': ' + rating + ' risk, score ' + score);
                    row.appendChild(cell);
                });
                matrix.tBodies[0].appendChild(row);
            });
            layout.appendChild(matrix);
            // Keep factors, score and matrix in one responsive unit in every assessment form.
            var impactField = impact.closest('.form-group'), likelihoodField = likelihood.closest('.form-group');
            if (impactField && likelihoodField && impactField !== likelihoodField && impactField.parentElement === likelihoodField.parentElement) {
                impactField.classList.add('rf-selection-field');likelihoodField.classList.add('rf-selection-field');
                var previousParent = layout.parentElement;
                var factors = document.createElement('div'); factors.className = 'rf-assessment-inputs';
                impactField.before(layout);
                factors.appendChild(impactField); factors.appendChild(likelihoodField);
                layout.prepend(factors); layout.classList.add('rf-assessment-composition');
                if (!previousParent.children.length && previousParent.matches('[class*="col-"]')) {
                    var resultContainer = previousParent.parentElement;
                    previousParent.remove();
                    if (resultContainer.matches('.rf-assessment-result') && !resultContainer.children.length) resultContainer.remove();
                }
                // Reuse the same presentation in existing review/edit/closure forms.
                if(form.classList.contains('risk-module-form')&&!form.classList.contains('risk-entry-form')){
                    form.classList.add('risk-balanced-form');
                    var workspace=document.createElement('div'),main=document.createElement('div'),support=document.createElement('div');
                    workspace.className='rf-assessment-workspace';main.className='rf-assessment-main';support.className='rf-assessment-support';
                    var heading=document.createElement('h3');heading.className='risk-assessment-panel-title';heading.textContent='Risk assessment';main.appendChild(heading);
                    layout.before(workspace);workspace.appendChild(main);main.appendChild(layout);
                    var fields=Array.from(form.querySelectorAll('select[name="risk_response"],select[name="riskreviewer_id"],select[name="riskowner[]"],select[name="risk_owner[]"],input[name="next_review_date"]'));
                    form.querySelectorAll('label').forEach(function(label){if(/^risk owner\s*\*?$/i.test(label.textContent.trim())){var group=label.closest('.form-group');if(group&&group.querySelector('input[readonly]'))fields.push(group.querySelector('input[readonly]'));}});
                    var moved=new Set();fields.forEach(function(field){var group=field.closest('.form-group');if(group&&group.parentElement.closest('.form-group'))group=group.parentElement.closest('.form-group');if(group&&!moved.has(group)){moved.add(group);support.appendChild(group);}});
                    if(moved.size){var title=document.createElement('h3');title.className='risk-assessment-panel-title';title.textContent='Response & accountability';support.prepend(title);workspace.appendChild(support);}else workspace.classList.add('rf-assessment-only');
                }
                function fitAssessment() {
                    var width = layout.getBoundingClientRect().width;
                    if (!width) return;
                    layout.classList.toggle('rf-assessment-narrow', width < ((form.classList.contains('risk-entry-form') || form.classList.contains('risk-balanced-form')) ? 600 : 760));
                    layout.classList.toggle('rf-assessment-small', width < 480);
                    layout.classList.toggle('rf-assessment-factors-stacked', factors.getBoundingClientRect().width < 640);
                    factors.querySelectorAll('.rf-rating-options').forEach(function(group){group.classList.toggle('rf-rating-vertical',group.getBoundingClientRect().width < 280);});
                }
                if (window.ResizeObserver) new ResizeObserver(fitAssessment).observe(layout);
                else window.addEventListener('resize', fitAssessment);
                fitAssessment();
            }

            function update() {
                var a = values[impact.value], b = values[likelihood.value], score = typeof a === 'number' && typeof b === 'number' ? a * b : null;
                var rating = score === null ? 'unassessed' : (score <= 2 ? 'Low' : score <= 4 ? 'Moderate' : 'High');
                var title = score === null ? 'Not assessed yet' : rating + ' risk · ' + score + ' / 9';
                var note = score === null ? 'Choose impact and likelihood to see your 3 × 3 matrix result.' : 'Impact ' + a + ' × Likelihood ' + b + ' = ' + score + '. Confirm these selections against your approved criteria.';
                card.dataset.rating = rating;
                matrix.querySelectorAll('td').forEach(function (cell) {
                    var selected = Number(cell.dataset.impact) === a && Number(cell.dataset.likelihood) === b;
                    if (selected) cell.setAttribute('aria-current', 'true'); else cell.removeAttribute('aria-current');
                });
                if (result.textContent !== title) result.textContent = title;
                if (description.textContent !== note) description.textContent = note;
            }
            form.dataset.assessmentPreviewReady = 'true';
            form.addEventListener('risk-assessment-change', update);
            [impact, likelihood].forEach(function (field) {
                field.addEventListener('input', update); field.addEventListener('change', update);
                new MutationObserver(update).observe(field, {attributes: true, attributeFilter: ['value']});
                if (window.jQuery) window.jQuery(field).on('change.riskAssessmentPreview', update);
            });
            form.addEventListener('reset', function () { setTimeout(update, 0); });
            update();
        });
    }
    function start() {
        enhance(document);
        enhancePreviews(document);
        if (window.jQuery) window.jQuery(document).off('shown.bs.modal.riskRatingControls').on('shown.bs.modal.riskRatingControls', function (event) { enhance(event.target); enhancePreviews(event.target); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}());

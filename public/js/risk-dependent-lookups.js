/* Shared, cancellable organization lookups for all risk workflow forms. */
(function(){'use strict';
 const script=document.currentScript,divisionUrl=script.dataset.divisionUrl,areaUrl=script.dataset.areaUrl,departmentAreaUrl=script.dataset.departmentAreaUrl;
 function enhance(form){
    // Dependent lookups are enabled only after their parent has applicable records.
    const department = form.querySelector('select[name="riskarea"],select[name="responsible_department"],select[name="department"]');
    const division = form.querySelector('select[name="division"],select[name="division_select"]'), area = form.querySelector('select[name="area"],select[name="area_select"]');
    if (!department || !division || !area || form.dataset.riskDependenciesReady) return;
    form.dataset.riskDependenciesReady = 'true';
    const objective = form.classList.contains('objective-module-form');
    if (!objective) [division, area].forEach(select => {
        const label = Array.from(form.querySelectorAll('label')).find(label => label.htmlFor === select.id);
        if (label && !label.querySelector('[data-optional-scope]')) {
            const hint = document.createElement('small'); hint.dataset.optionalScope = 'true'; hint.textContent = ' (optional)'; label.appendChild(hint);
        }
    });
    const selectedDivision = form.dataset.selectedDivision || department.dataset.division || division.value;
    const selectedArea = form.dataset.selectedArea || department.dataset.area || area.value;
    const requests = {division: null, area: null};
    function refreshLookup(select) {
        if (!window.jQuery) return;
        const handler = select.onchange;
        select.onchange = null;
        window.jQuery(select).trigger('change.select2');
        select.onchange = handler;
    }
    function resetLookup(select, containerId, placeholder) {
        select.replaceChildren(new Option(placeholder, ''));
        select.disabled = true; select.required = false; select.setAttribute('aria-required', 'false');
        const container=form.querySelector('#'+containerId);if(container)container.classList.add('d-none');
        select.setCustomValidity('');
        refreshLookup(select);
    }
    let dependencyStatus;
    function status(message, error = false) {
        if (!dependencyStatus) {
            dependencyStatus = document.createElement('p');
            dependencyStatus.className = 'rf-dependency-status';
            dependencyStatus.setAttribute('role', 'status');
            dependencyStatus.setAttribute('aria-live', 'polite');
            department.closest('.form-group').appendChild(dependencyStatus);
        }
        dependencyStatus.textContent = message; dependencyStatus.hidden = !message;
        dependencyStatus.dataset.error = String(error);
    }
    function cancel(kind) { if (requests[kind]) requests[kind].abort(); requests[kind] = null; }
    async function loadLookup(kind, parentId, selected, selectedArea) {
        const controller = new AbortController(); requests[kind] = controller;
        const isDivision = kind === 'division', select = isDivision ? division : area;
        const url = (isDivision ? (form.dataset.divisionUrl || divisionUrl) : (form.dataset.areaUrl || (objective?departmentAreaUrl:areaUrl))).replace(':id', encodeURIComponent(parentId));
        const parent = isDivision || objective ? department : division;
        parent.setCustomValidity('Please wait for the department details to load.');
        status(isDivision ? 'Loading divisions…' : 'Loading subdivisions…');
        try {
            const response = await fetch(url, {signal: controller.signal, credentials: 'same-origin', headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('Lookup request failed');
            const payload = await response.json();
            if (requests[kind] !== controller) return;
            if (!Array.isArray(payload.data)) throw new Error('Invalid lookup response');
            if (payload.data.length) {
                payload.data.forEach(item => select.add(new Option(item.name, item.id, false, String(item.id) === String(selected || ''))));
                select.disabled = false; select.required = false; select.setAttribute('aria-required', 'false');
                const container=form.querySelector(isDivision?'#division':'#area');if(container)container.classList.remove('d-none');
                refreshLookup(select);
            }
            parent.setCustomValidity('');if(parent.dataset.rfErrorId)parent.dispatchEvent(new Event('input',{bubbles:true}));
            status('');
            if(isDivision&&objective)return loadLookup('area',parentId,selectedArea);
            if (isDivision && select.value) divisionChanged(select.value, selectedArea);
        } catch (error) {
            if (error.name !== 'AbortError' && requests[kind] === controller) {parent.setCustomValidity('Department details could not be loaded. Choose the department or division again to retry.');status('Unable to load ' + (isDivision ? 'divisions. Choose the department again.' : (objective?'subdivisions. Choose the department again.':'subdivisions. Choose the division again.')), true);}
        }
    }
    function departmentChanged(id, selectedDivision, selectedArea) {
        department.setCustomValidity('');cancel('division'); cancel('area');
        resetLookup(division, 'division', 'Choose Division'); resetLookup(area, 'area', 'Choose Subdivision'); status('');
        if (id&&!['0','none'].includes(String(id))) return loadLookup('division', id, selectedDivision, selectedArea);
    }
    function divisionChanged(id, selectedArea) {
        division.setCustomValidity('');cancel('area'); resetLookup(area, 'area', 'Choose Subdivision'); status('');
        if (id) return loadLookup('area', id, selectedArea);
    }
    // Select2 emits jQuery changes; native selectors and autofill emit DOM changes.
    // Observe both without issuing the same lookup twice for one DOM event.
    const handledChanges = new WeakSet();
    function dependencyChange(event) {
        const original = event.originalEvent || event;
        if (handledChanges.has(original)) return;
        handledChanges.add(original);
        const select = event.target;
        if (event.isTrigger && !event.originalEvent) select.dispatchEvent(new Event('input', {bubbles: true}));
        if (select === department) departmentChanged(select.value);
        else if (select === division) divisionChanged(select.value);
    }
    (objective?[department]:[department, division]).forEach(select => {
        select.addEventListener('change', dependencyChange);
        if (window.jQuery) window.jQuery(select).on('change.riskEntryDependencies', dependencyChange);
    });
    if(form.id==='risk-entry-form')window.riskEntryDependencies = {departmentChanged, divisionChanged};
    function restoreDependencies() { departmentChanged(department.value, selectedDivision, selectedArea); }
    restoreDependencies();
    form.addEventListener('reset',()=>setTimeout(restoreDependencies,0));


 }
 function start(){document.querySelectorAll('form.risk-module-form').forEach(enhance);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

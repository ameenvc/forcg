/* Controls for the dedicated Audit findings and checklist pages. */
(function(){
 'use strict';
 function start(){
  const page=document.querySelector('.audit-catalog');if(!page)return;page.classList.add('risk-form-page');
  page.querySelectorAll('select:not(.audit-column-filter)').forEach(select=>select.dataset.forceLookup='true');
  const evidenceError=page.querySelector('[data-audit-open-on-error=true]');if(evidenceError&&window.jQuery)jQuery(evidenceError).modal('show');
  const form=page.querySelector('[data-audit-checklist-form]');
  if(form){
   const department=form.querySelector('[name=department]'),division=form.querySelector('[name=coverage_division]'),area=form.querySelector('[name=coverage_area]');
   function sync(){
    Array.from(division.options).forEach(option=>{if(!option.value)return;option.disabled=option.dataset.department!==department.value;option.hidden=option.disabled;if(option.disabled&&option.selected)option.selected=false;});
    Array.from(area.options).forEach(option=>{if(!option.value)return;option.disabled=!division.value||option.dataset.division!==division.value;option.hidden=option.disabled;if(option.disabled&&option.selected)option.selected=false;});
    if(window.jQuery){jQuery(division).trigger('change.select2');jQuery(area).trigger('change.select2');}
   }
   department.addEventListener('change',sync);division.addEventListener('change',sync);if(window.jQuery)jQuery([department,division]).on('change.auditChecklist',sync);form.addEventListener('reset',()=>setTimeout(sync,0));sync();
  }
  const startButton=page.querySelector('[data-audit-record-start]');
  if(startButton){const startRecord=event=>{const choice=page.querySelector('[data-audit-record-choice]'),status=page.querySelector('[data-audit-record-status]');if(!choice.value){event.preventDefault();status.textContent='Choose an assigned audit first.';if(window.jQuery?.fn.select2&&jQuery(choice).data('select2'))jQuery(choice).select2('open');else choice.focus();return;}if(startButton.form?.hasAttribute('data-audit-native-start'))return;const url=new URL(choice.value,location.href);let path=url.pathname;const legacy=path.match(/^\/user\/internalaudit\/createchecknewrecord\/(\d+)\/(\d+)$/);if(legacy)path='/user/audit-management/'+legacy[2]+'/checklists/'+legacy[1]+'/record';if(url.host!==location.host||!['http:','https:'].includes(url.protocol)||!/^\/user\/audit-management\/\d+\/checklists\/\d+\/record$/.test(path)){event.preventDefault();status.textContent='This audit selection is invalid. Reload the page and choose it again.';return;}if(startButton.form){startButton.form.action=path;return;}event.preventDefault();const token=document.querySelector('meta[name=csrf-token]')?.content||document.querySelector('input[name=_token]')?.value;if(!token){status.textContent='Reload this page before starting a record.';return;}const form=document.createElement('form');form.method='post';form.action=path;const csrf=document.createElement('input');csrf.type='hidden';csrf.name='_token';csrf.value=token;form.append(csrf);document.body.append(form);form.requestSubmit();};startButton.addEventListener('click',startRecord);startButton.form?.addEventListener('submit',startRecord);}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

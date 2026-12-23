(function(){'use strict';
 function start(){document.querySelectorAll('form.objective-module-form').forEach(form=>{
  const method=form.querySelector('[name=nature]'),target=form.querySelector('[name=otarget],[name=target]:not([name="target[]"])');
  if(method&&target){const locked=method.dataset.methodLocked==='true';let manual=target.value,previous=method.value;const unit=form.querySelector('select[name=unit]');
   if(locked&&unit){unit.disabled=true;const mirror=document.createElement('input');mirror.type='hidden';mirror.name='unit';mirror.value=method.dataset.methodUnit;unit.after(mirror);}
   const grid=method.closest('.objective-measurement-grid'),methodGroup=method.closest('.form-group'),extraGroups=Array.from(form.querySelectorAll('[data-measure-field]'));let extras;if(grid){methodGroup.classList.add('objective-method-field');grid.prepend(methodGroup);if(extraGroups.length){extras=document.createElement('div');extras.className='objective-measurement-extras';methodGroup.after(extras);const oldRows=new Set();extraGroups.forEach(g=>{oldRows.add(g.closest('.row'));extras.append(g);});oldRows.forEach(r=>{if(r&&!r.querySelector('input,select,textarea,button')&&!r.textContent.trim())r.remove();});}}
   function sync(){const m=method.value,extended=['range','milestone','yes_no'].includes(m);if(extras)extras.hidden=!extended;target.closest('.form-group').hidden=extended;if(unit)unit.closest('.form-group').hidden=['milestone','yes_no'].includes(m);form.querySelectorAll('[data-measure-field]').forEach(group=>{const show=group.dataset.measureField===m;group.hidden=!show;group.querySelectorAll('input,select,textarea').forEach(field=>{field.disabled=!show||(field.dataset.measureLocked==='true'&&field.tagName==='SELECT');field.required=show&&!field.disabled;});});
    if(!['range','milestone','yes_no'].includes(previous))manual=target.value;
    target.readOnly=extended;target.required=!extended;
    if(m==='range')target.value=form.querySelector('[name=range_upper]')?.value||'';else if(m==='milestone')target.value='1';else if(m==='yes_no')target.value=form.querySelector('[name=desired_answer]')?.value||'';else if(['range','milestone','yes_no'].includes(previous))target.value=manual;
    if(unit){const binary=['milestone','yes_no'].includes(m);if(binary){unit.value='3';unit.dispatchEvent(new Event('change',{bubbles:true}));}const picker=form.querySelector('.objective-unit-picker');if(picker)picker.disabled=binary||locked;const other=form.querySelector('[name=otherunit]');if(binary&&other){other.required=false;other.disabled=true;}else if(other)other.disabled=false;}
    const baseline=form.querySelector('[name=baseline]');if(baseline){if(['milestone','yes_no'].includes(m)){baseline.type='number';baseline.min='0';baseline.max='1';baseline.step='1';baseline.placeholder='Optional: 0 = no/not completed, 1 = yes/completed';}else{baseline.removeAttribute('min');baseline.removeAttribute('max');baseline.step='any';}}
    previous=m;
   }
   method.addEventListener('change',sync);if(window.jQuery)jQuery(method).on('change.measurement',sync);form.querySelectorAll('[data-measure-field] input,[data-measure-field] select').forEach(e=>e.addEventListener('input',sync));sync();form.addEventListener('reset',()=>setTimeout(sync,0));
  }
  const reporting=form.querySelector('[data-measurement-spec]');if(!reporting)return;let spec;try{spec=JSON.parse(reporting.dataset.measurementSpec);}catch(e){return;}
  if(!['range','milestone','yes_no'].includes(spec.method))return;
  function enhance(){form.querySelectorAll('[name="target[]"]').forEach(field=>{field.readOnly=true;field.value=spec.target;if(!field.nextElementSibling?.matches('[data-measure-target-label]')){const text=document.createElement('span');text.dataset.measureTargetLabel='';text.textContent=spec.label;field.after(text);}field.hidden=true;});
   if(spec.method==='range')return;
   form.querySelectorAll('input[name="achieved[]"],input[name=oachieved]').forEach(field=>{const select=document.createElement('select');select.className='form-control';select.name=field.name;select.setAttribute('aria-label',spec.method==='milestone'?'Milestone result':'Yes/no result');select.dataset.nativeSelect='true';select.add(new Option('Not reported',''));select.add(new Option(spec.method==='milestone'?'Completed':'Yes','1'));select.add(new Option(spec.method==='milestone'?'Not completed':'No','0'));select.value=field.value;field.replaceWith(select);});
  }
  enhance();new MutationObserver(enhance).observe(form.querySelector('#frequencyTable')||form,{childList:true,subtree:true});
 });}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

/* Shared navigation and deterministic create-form assistance. */
(function(){
 'use strict';
 var sequence=0;
 function enhance(scope){
  scope.querySelectorAll('form.risk-module-form').forEach(function(form){
   if(form.dataset.assistanceReady||form.closest('.modal'))return;
   form.dataset.assistanceReady='true';
   var page=form.closest('.objective-workspace')||form.closest('.risk-form-page'),header=page&&page.querySelector('.objective-page-header,.rf-page-header');
   if(!page||!header)return;
   var headings=Array.from(form.querySelectorAll('.objective-form-section-heading,.of-section-heading,.rf-section-heading,.cgbod-section-heading')).filter(function(node){return node.querySelector('h2,h3');});
   if(!headings.length)headings=[form];
   var dock=document.createElement('div');dock.className='form-page-dock';
   var title=document.createElement('div');title.className='form-dock-title';
   var heading=header.querySelector('h1'),back=header.querySelector('.rf-back,a');
   if(back){var link=document.createElement('a');link.href=back.href;link.className='form-dock-back';link.setAttribute('aria-label',back.textContent.trim()||'Back');link.innerHTML='<i class="fa fa-arrow-left" aria-hidden="true"></i>';title.appendChild(link);}
   var name=document.createElement('strong');name.textContent=heading?heading.textContent:'Form';name.title=name.textContent;title.appendChild(name);dock.appendChild(title);
   var nav=document.createElement('nav');nav.className='form-section-links';nav.setAttribute('aria-label','Form sections');dock.appendChild(nav);
   headings.forEach(function(node,index){
    if(!node.id)node.id='form-section-'+(++sequence);
    node.classList.add('form-section-anchor');
    var item=document.createElement('a'),caption=node.querySelector('h2,h3');item.href='#'+node.id;
    var number=document.createElement('span');number.textContent=String(index+1).padStart(2,'0');item.appendChild(number);item.appendChild(document.createTextNode(' '+(caption?caption.textContent:'Details')));nav.appendChild(item);
    item.addEventListener('click',function(event){event.preventDefault();var offset=topOffset()+dock.offsetHeight+14;window.scrollTo({top:node.getBoundingClientRect().top+window.scrollY-offset,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});var focus=caption||node;if(!focus.hasAttribute('tabindex'))focus.setAttribute('tabindex','-1');focus.focus({preventScroll:true});});
   });
   var moduleNavigation=page.classList.contains('rf-create-risk') && page.querySelector('[data-module-navigation="risk"]');
   var dockAnchor=moduleNavigation||header;
   dockAnchor.after(dock);page.classList.add('form-navigation-enhanced');
   var dockMargin=moduleNavigation?parseFloat(getComputedStyle(dock).marginTop)||0:0;
   function topOffset(){var global=document.getElementById('page-header');if(!global)return 0;var style=getComputedStyle(global);return /fixed|sticky/.test(style.position)?Math.max(0,Math.min(global.getBoundingClientRect().bottom,180)):0;}
   var scheduled=false;
   function update(){scheduled=false;var top=topOffset();dock.style.top=top+'px';dock.classList.toggle('is-stuck',dockAnchor.getBoundingClientRect().bottom+dockMargin<=top);var offset=top+dock.offsetHeight+14,active=0;headings.forEach(function(node,index){node.style.scrollMarginTop=offset+'px';var section=node.closest('section');if(section&&form.contains(section))section.style.scrollMarginTop=offset+'px';if(node.getBoundingClientRect().top<=offset+24)active=index;});Array.from(nav.children).forEach(function(item,index){if(index===active)item.setAttribute('aria-current','location');else item.removeAttribute('aria-current');});}
   function schedule(){if(!scheduled){scheduled=true;requestAnimationFrame(update);}}
   window.addEventListener('scroll',schedule,{passive:true});window.addEventListener('resize',schedule);new ResizeObserver(schedule).observe(dock);update();
   form.addEventListener('invalid',function(event){var field=event.target;setTimeout(function(){field.scrollIntoView({block:'center'});},0);},true);

   var create=form.matches('.objective-create-form,.audit-create-form')||page.classList.contains('rf-create-risk');
   if(!create)return;
   var dirty=new WeakSet(),automatic=new WeakMap(),writing=false,preserve=form.dataset.preserveValues==='true';
   var notice=document.createElement('p');notice.className='form-assistance-status';notice.setAttribute('role','status');notice.setAttribute('aria-live','polite');notice.hidden=true;form.prepend(notice);
   function announce(message){notice.textContent=message;notice.hidden=false;}
   function usableOption(option){return !option.disabled&&!['','none'].includes(option.value)&&!(option.value==='0'&&/^\s*(choose|select)\b/i.test(option.textContent));}
   function meaningful(field){return field.tagName==='SELECT'?Array.from(field.selectedOptions).some(usableOption):String(field.value).trim()!=='';}
   function write(field,value,explicit){
    if(!field||field.disabled||field.readOnly||dirty.has(field)||(preserve&&meaningful(field)))return false;
    if(!explicit&&meaningful(field)&&field.value!==automatic.get(field))return false;
    if(explicit&&field.name==='department'&&Array.from(form.querySelectorAll('[name=division],[name=division_select],[name=area],[name=area_select]')).some(function(child){return dirty.has(child);}))return false;
    if(field.tagName!=='SELECT'&&String(field.value)===String(value))return false;
    writing=true;
    if(field.tagName==='SELECT'){
     var values=Array.isArray(value)?value.map(String):[String(value)];
     if(!Array.from(field.options).some(function(option){return !option.disabled&&values.includes(option.value); })){writing=false;return false;}
     var wanted=Array.from(field.options).filter(function(option){return !option.disabled&&values.includes(option.value);}).map(function(option){return option.value;}).sort().join('|');
     var current=Array.from(field.selectedOptions).filter(function(option){return !option.disabled;}).map(function(option){return option.value;}).sort().join('|');
     if(wanted===current){writing=false;return false;}
     Array.from(field.options).forEach(function(option){option.selected=!option.disabled&&values.includes(option.value);});
    }else field.value=value;
    automatic.set(field,field.value);field.classList.add('form-auto-filled');field.dispatchEvent(new Event('input',{bubbles:true}));field.dispatchEvent(new Event('change',{bubbles:true}));writing=false;return true;
   }
   function field(name){return form.querySelector('[name="'+name+'"]');}
   function derivedDates(){
    var mode=field('cycle_tracking'),year=field('objective_cycle_year'),group=form.querySelector('[data-cycle-start-month]');
    if(mode&&year&&mode.value==='annual'&&!year.disabled&&/^\d{4}$/.test(year.value)){
     var y=Number(year.value),month=Number(group.dataset.cycleStartMonth)||1;if(y>=1900&&y<=9998&&month>=1&&month<=12){
      var start=y+'-'+String(month).padStart(2,'0')+'-01',end=new Date(Date.UTC(y+1,month-1,0)).toISOString().slice(0,10);
      var changed=write(field('fromdate'),start);changed=write(field('todate'),end)||changed;if(changed)announce('Program dates have been filled from the reporting cycle. Review or edit them before saving.');
     }
    }
    var endField=field('todate');if(endField&&endField.value)write(field('tardate'),endField.value);
   }
   form.addEventListener('input',function(event){if(!writing){dirty.add(event.target);event.target.classList.remove('form-auto-filled');}});
   form.addEventListener('change',function(event){if(!writing){dirty.add(event.target);event.target.classList.remove('form-auto-filled');derivedDates();}});
   var department=field('department')||field('riskarea'),suggested=String(form.dataset.defaultDepartment||'').trim();
   if(department&&suggested&&!meaningful(department)){
    var option=Array.from(department.options).find(function(option){return !option.disabled&&(option.value===suggested||option.textContent.trim()===suggested);});if(option&&write(department,option.value))announce('Your department has been filled in. You can change it before saving.');
   }
   function singleChoices(){form.querySelectorAll('select').forEach(function(select){if(select.closest('[data-objective-template],[data-form-examples]')||select.name==='cycle_tracking'||select.name==='nature'||select.disabled||meaningful(select))return;var options=Array.from(select.options).filter(usableOption);if(options.length===1&&write(select,options[0].value))announce('Available details have been filled in. Review all selections before saving.');});}
   singleChoices();derivedDates();
   var observer=new MutationObserver(singleChoices);observer.observe(form,{childList:true,subtree:true});
   form.addEventListener('reset',function(){setTimeout(function(){dirty=new WeakSet();automatic=new WeakMap();form.querySelectorAll('.form-auto-filled').forEach(function(field){field.classList.remove('form-auto-filled');});notice.hidden=true;singleChoices();derivedDates();},0);});
   var template=form.querySelector('[data-objective-template]');
   if(template)template.querySelector('button').addEventListener('click',async function(){
    var select=template.querySelector('select'),button=this;if(!select.value)return;button.disabled=true;
    try{
     var response=await fetch(template.dataset.endpoint.replace('__id__',encodeURIComponent(select.value)),{headers:{Accept:'application/json'}});if(!response.ok)throw Error('Unable to load this objective. Try again.');var data=(await response.json()).fields,count=0;
     Object.keys(data).forEach(function(name){if(data[name]!==null&&data[name]!==''&&write(field(name),data[name],true))count++;});
     derivedDates();announce('Applied details to '+count+' fields. Your edits were preserved. Review before saving; this creates a separate objective.');
    }catch(error){announce('Unable to load the selected objective. Check your session and try again.');}finally{button.disabled=false;}
   });
  });
 }
 function start(){enhance(document);if(window.jQuery)window.jQuery(document).on('shown.bs.modal',function(event){enhance(event.target);});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

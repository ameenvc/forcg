(() => {
 'use strict';
 // Quick-view fragments may include this shared asset again. Keep one observer
 // and one widget registry for the lifetime of the page.
 if(window.ModuleColumnFilters){window.ModuleColumnFilters.refresh();return;}
 window.ModuleColumnFilters={refresh:()=>{}};
 const widgets=new WeakMap;let active=null;
 const selector='.dataTable thead select.headingselect,.risk-module-page thead select,.compliance-workspace thead select,.objective-workspace thead select,.audit-workspace thead select,.document-workspace thead select';
 // Legacy header builders append a triangle to the label. The trigger draws its own chevron.
 function cleanLabel(value){return (value||'').replace(/\s*[⏷▼▾▽⌄]\s*$/u,'').trim();}
 function close(){if(!active)return;active.popup.remove();active.trigger.setAttribute('aria-expanded','false');active=null;}
 function enhance(select){
  if(select.multiple||select.closest('.modal')||select.matches('[data-native-select]'))return;
  if(window.jQuery?.fn.select2&&jQuery(select).data('select2'))jQuery(select).select2('destroy');
  select.classList.remove('rf-choice-source','select2-hidden-accessible');const oldChoices=select.nextElementSibling;if(oldChoices?.matches('.rf-choices,.select2-container'))oldChoices.remove();
  select.dataset.choiceReady='true';
  const existing=widgets.get(select);let sibling=select.nextElementSibling;while(sibling?.classList.contains('module-column-choice')){const next=sibling.nextElementSibling;if(sibling!==existing?.trigger)sibling.remove();sibling=next;}if(existing){if(!existing.trigger.isConnected)select.after(existing.trigger);select.tabIndex=-1;select.setAttribute('aria-hidden','true');existing.update();return;}
  const trigger=document.createElement('button');trigger.type='button';trigger.className='module-column-choice';trigger.setAttribute('aria-haspopup','listbox');trigger.setAttribute('aria-expanded','false');
  const title=cleanLabel(select.getAttribute('aria-label')||select.title||select.options[0]?.textContent)||'Filter';trigger.setAttribute('aria-label',title);select.classList.add('module-column-source');select.tabIndex=-1;select.setAttribute('aria-hidden','true');select.after(trigger);
  function update(){const label=cleanLabel(select.selectedOptions[0]?.textContent)||title;if(trigger.textContent!==label)trigger.textContent=label;trigger.disabled=select.disabled;trigger.title=title;trigger.classList.toggle('is-filtered',!!select.value);}
  trigger.addEventListener('click',event=>{event.stopPropagation();if(active?.trigger===trigger){close();return;}close();
   const popup=document.createElement('div');popup.className='module-column-popup';popup.setAttribute('aria-label',title);const search=document.createElement('input');search.type='search';search.placeholder='Search options…';search.setAttribute('aria-label','Search '+title);const list=document.createElement('div');list.setAttribute('role','listbox');list.className='module-column-list';popup.append(search,list);
   function render(){list.replaceChildren();const term=search.value.trim().toLowerCase();Array.from(select.options).filter(option=>!option.hidden&&option.textContent.toLowerCase().includes(term)).forEach(option=>{const button=document.createElement('button');button.type='button';button.setAttribute('role','option');button.setAttribute('aria-selected',String(option.selected));button.disabled=option.disabled&&option.value!=='';button.textContent=cleanLabel(option.textContent);button.addEventListener('click',()=>{select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));update();close();if(trigger.isConnected)trigger.focus();});button.addEventListener('keydown',event=>{if(['ArrowDown','ArrowUp'].includes(event.key)){event.preventDefault();const options=Array.from(list.querySelectorAll('button:not(:disabled)')),index=options.indexOf(button);options[(index+(event.key==='ArrowDown'?1:-1)+options.length)%options.length]?.focus();}});list.append(button);});if(!list.children.length){const empty=document.createElement('p');empty.textContent='No matching options';list.append(empty);}}
   search.addEventListener('input',render);search.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key==='ArrowDown'){event.preventDefault();list.querySelector('button:not(:disabled)')?.focus();}});popup.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close();trigger.focus();}});render();document.body.append(popup);active={popup,trigger};trigger.setAttribute('aria-expanded','true');
   const rect=trigger.getBoundingClientRect(),width=Math.min(300,Math.max(230,rect.width)),left=Math.max(8,Math.min(rect.left,innerWidth-width-8));popup.style.width=width+'px';popup.style.left=left+'px';const height=Math.min(360,popup.scrollHeight);popup.style.top=(rect.bottom+height+8>innerHeight?Math.max(8,rect.top-height-6):rect.bottom+6)+'px';search.focus();
  });
  trigger.addEventListener('keydown',event=>{if(event.key==='ArrowDown'){event.preventDefault();trigger.click();}});
  select.addEventListener('change',update);if(window.jQuery)jQuery(select).on('change.moduleColumnChoice',update);widgets.set(select,{trigger,update});update();
 }
 function scan(root=document){if(root instanceof Element&&root.matches(selector))enhance(root);root.querySelectorAll?.(selector).forEach(enhance);}
 function start(){scan();if(window.jQuery)jQuery(document).on('draw.dt.moduleColumnChoices',()=>scan());new MutationObserver(changes=>{for(const change of changes){widgets.get(change.target)?.update();const heading=change.target instanceof Element?change.target.closest('thead'):null;if(heading)scan(heading);for(const node of change.addedNodes)if(node instanceof Element&&!node.closest('.module-column-popup'))scan(node);}}).observe(document.body,{childList:true,subtree:true});document.addEventListener('pointerdown',event=>{if(active&&!active.popup.contains(event.target)&&!active.trigger.contains(event.target))close();});window.addEventListener('resize',close,{passive:true});window.addEventListener('scroll',event=>{if(active&&!active.popup.contains(event.target))close();},{passive:true,capture:true});}
 window.ModuleColumnFilters.refresh=()=>scan();
 window.ModuleColumnFilters.sync=select=>widgets.get(select)?.update();
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

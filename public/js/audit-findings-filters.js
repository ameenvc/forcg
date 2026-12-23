/* Server-filtered register with immediate, in-place updates across all result pages. */
(function(){
 'use strict';
 function start(){
  const page=document.querySelector('.audit-findings-page'),form=page?.querySelector('#audit-findings-filters'),panel=form?.closest('.audit-register-panel');if(!form||form.dataset.liveFilters||page.querySelector('#audit-findings-local'))return;form.dataset.liveFilters='true';
  const status=document.createElement('p');status.className='audit-filter-status';status.setAttribute('role','status');status.setAttribute('aria-live','polite');form.after(status);
  let controller,timer,ticket=0;
  const controls=()=>Array.from(document.querySelectorAll('select[form="audit-findings-filters"]'));
  controls().forEach(select=>select.removeAttribute('onchange'));
  function urlFor(source){const url=new URL(new URL(form.action,location.href).pathname,location.origin),values=new FormData(source||form);for(const [key,value] of values)if(String(value)!=='')url.searchParams.set(key,value);controls().forEach(field=>{if(field.value!=='')url.searchParams.set(field.name,field.value);else url.searchParams.delete(field.name);});return url;}
  async function update(url,push=true){
   clearTimeout(timer);controller?.abort();controller=new AbortController();const own=++ticket;panel.setAttribute('aria-busy','true');status.textContent='Updating findings…';
   try{
    const response=await fetch(url,{credentials:'same-origin',signal:controller.signal,cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Audit-Register':'findings'}});if(!response.ok)throw Error('Unable to update findings. Try again or reload the page.');
    const payload=await response.json(),doc=new DOMParser().parseFromString(payload.html||'','text/html'),next=doc.querySelector('.audit-register-panel');if(!next)throw Error('Your session may have expired. Reload the page to continue.');if(own!==ticket)return;
    const table=panel.querySelector('#audit-findings-register'),hidden=Array.from(table.tHead.rows[0].cells).map(cell=>cell.hidden);
    const pairs=[['#audit-findings-register tbody'],['.audit-table-footer'],['.audit-stage-filters'],['.audit-table-caption>span'],['.audit-export-menu']];
    pairs.forEach(([selector])=>{const current=panel.querySelector(selector),fresh=next.querySelector(selector);if(current&&fresh)current.innerHTML=fresh.innerHTML;});
    Array.from(table.tBodies[0].rows).forEach(row=>{if(row.cells.length===hidden.length)Array.from(row.cells).forEach((cell,index)=>cell.hidden=hidden[index]);});
    const nextForm=next.querySelector('#audit-findings-filters');for(const field of form.querySelectorAll('input[type=hidden]')){const fresh=nextForm?.querySelector('input[name="'+field.name+'"]');if(fresh)field.value=fresh.value;}
    const clear=panel.querySelector('.audit-clear-filters'),freshClear=next.querySelector('.audit-clear-filters');if(clear&&!freshClear)clear.remove();else if(freshClear){if(clear)clear.href=freshClear.href;else form.append(document.importNode(freshClear,true));}
    const rowSelect=panel.querySelector('.audit-view-settings [name=rows]');if(rowSelect)rowSelect.value=url.searchParams.get('rows')||'25';
    panel.querySelectorAll('.audit-view-settings input[type=hidden]').forEach(field=>field.remove());const settings=panel.querySelector('.audit-view-settings');for(const [key,value]of url.searchParams){if(key==='rows'||key==='page'||!settings)continue;const field=document.createElement('input');field.type='hidden';field.name=key;field.value=value;settings.append(field);}
    if(push)history.pushState({auditFindings:true},'',url);status.textContent=next.querySelector('.audit-table-caption>span')?.textContent||'Findings updated.';document.dispatchEvent(new CustomEvent('audit:registerupdated'));
   }catch(error){if(error.name!=='AbortError'&&own===ticket)status.textContent=error.message;}finally{if(own===ticket)panel.removeAttribute('aria-busy');}
  }
  function changed(){clearTimeout(timer);controller?.abort();ticket++;timer=setTimeout(()=>update(urlFor()),0);}
  page.addEventListener('change',event=>{if(event.target.matches('.audit-column-filter'))changed();});
  if(window.jQuery)jQuery(page).on('change.auditLiveFilters','.audit-column-filter',function(event){if(!event.originalEvent)changed();});
  form.querySelector('[name=q]')?.addEventListener('input',()=>{clearTimeout(timer);controller?.abort();ticket++;timer=setTimeout(()=>update(urlFor()),300);});
  page.addEventListener('submit',event=>{if(event.target===form||event.target.matches('.audit-view-settings')){event.preventDefault();update(urlFor(event.target));}});
  page.addEventListener('click',event=>{const link=event.target.closest('.audit-stage-filters a,.audit-table-footer .pagination a,.audit-clear-filters');if(!link||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;event.preventDefault();const target=new URL(link.href,location.href),url=new URL(target.pathname+target.search,location.origin);if(link.matches('.audit-clear-filters')){form.querySelector('[name=q]').value='';controls().forEach(select=>select.value='');}update(url);});
  window.addEventListener('popstate',()=>{const url=new URL(location.href);for(const field of form.elements)if(field.name&&field.type!=='submit')field.value=url.searchParams.get(field.name)||(field.name==='view'?'open':field.name==='rows'?'25':field.name==='sort'?'newest':'');update(url,false);});
 }
 document.addEventListener('audit:local-unavailable',start);
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

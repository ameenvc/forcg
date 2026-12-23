(() => {'use strict';function start(){
 const page=document.querySelector('[data-document-server-register]');if(!page)return;
 const pinsDialog = page.querySelector('[data-master-pins-dialog]');
 if (pinsDialog) {
  const opener = page.querySelector('[data-master-pins-open]');
  opener.addEventListener('click', () => pinsDialog.showModal());
  pinsDialog.querySelector('[data-master-pins-close]').addEventListener('click', () => pinsDialog.close());
  pinsDialog.addEventListener('close', () => opener.focus());
  if (pinsDialog.hasAttribute('data-master-pins-invalid')) pinsDialog.showModal();
 }
 const table=page.querySelector('[data-server-master-table]'),form=page.querySelector('#document-master-filters');
 const actions=page.querySelector('[data-server-master-actions]'),bulk=page.querySelector('[data-document-bulk-actions]');if(bulk)actions.prepend(bulk);
 page.querySelectorAll('[data-server-column]').forEach(select=>table.tHead.rows[0].cells[Number(select.dataset.serverColumn)].replaceChildren(select));
 const selectPage=document.createElement('input');selectPage.type='checkbox';selectPage.setAttribute('aria-label','Select all records on this page');table.tHead.rows[0].cells[0].replaceChildren(selectPage);
 function syncSelection(){const checks=Array.from(table.querySelectorAll('tbody input[name="id[]"]')),count=checks.filter(input=>input.checked).length;selectPage.checked=checks.length>0&&count===checks.length;selectPage.indeterminate=count>0&&count<checks.length;if(bulk){bulk.querySelectorAll('#edit,#del').forEach(button=>button.hidden=!count);bulk.querySelectorAll('#change,#delete').forEach(button=>button.disabled=!count);}}
 selectPage.onchange=()=>{table.querySelectorAll('tbody input[name="id[]"]').forEach(input=>input.checked=selectPage.checked);syncSelection();};table.addEventListener('change',event=>{if(event.target.matches('input[name="id[]"]'))syncSelection();});syncSelection();
 const headings=Array.from(table.tHead.rows[0].cells),menu=page.querySelector('[data-server-master-columns]');
 headings.forEach((th,index)=>{if(index===0||index===1){if(index===1)Array.from(table.rows).forEach(row=>{if(row.cells[index])row.cells[index].hidden=true;});return;}
  const label=document.createElement('label'),input=document.createElement('input'),name=document.createElement('span');input.type='checkbox';input.checked=true;name.textContent=th.querySelector('select')?.options[0].textContent||th.textContent.trim();label.append(input,name);menu.append(label);input.onchange=()=>Array.from(table.rows).forEach(row=>{if(row.cells[index])row.cells[index].hidden=!input.checked;});
 });
 let timer;form.querySelector('[name=q]').addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>form.requestSubmit(),500);});form.addEventListener('submit',()=>clearTimeout(timer));
 page.querySelectorAll('[data-server-master-export]').forEach(button=>button.onclick=()=>{
  const target=page.querySelector('[data-document-export-form]');target.querySelectorAll('[data-export-field]').forEach(field=>field.remove());
  function add(name,value){const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;input.dataset.exportField='';target.append(input);}
  add('kind','master');add('format',button.dataset.serverMasterExport);add('filtered_master','1');
  // Export the loaded filter state, not a newly typed/unsubmitted search.
  const filters=JSON.parse(page.querySelector('[data-server-master-filter-state]').textContent);Object.entries(filters).forEach(([key,value])=>add('master_filters['+key+']',value));
  target.target=button.dataset.serverMasterExport==='print'?'_blank':'_self';target.submit();button.closest('details').open=false;
 });
 table.querySelectorAll('tbody [data-toggle=dropdown],tbody [data-document-full]').forEach(button=>{button.classList.add('document-icon-button');if(button.dataset.toggle==='dropdown'){button.setAttribute('aria-label','Document actions');}else button.setAttribute('aria-label','View document');});
}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();})();

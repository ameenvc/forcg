(() => {
 'use strict';
 function enhance(table){
  const body=table.tBodies[0];if(!body)return;let previous=null;
  Array.from(body.rows).forEach(row=>{
   if(row.classList.contains('table-active')){
    if(previous)previous.classList.add('procedure-section-end');
    row.classList.add('procedure-section-start');Array.from(row.cells).forEach(cell=>{cell.style.setProperty('background','var(--procedure-section-fill, #eae5fb)','important');});previous=row;
   }else if(row.cells.length===1&&row.querySelector('.modal')){
    row.classList.add('procedure-modal-host');
   }else if(row.cells.length>=3){row.classList.add('procedure-content-row');previous=row;}
  });
  previous?.classList.add('procedure-section-end');table.classList.add('procedure-reader');
 }
 function start(){document.querySelectorAll('.document-procedure-table').forEach(enhance);document.querySelectorAll('.document-workspace').forEach(page=>{new MutationObserver(changes=>{const tables=new Set;changes.forEach(change=>change.addedNodes.forEach(node=>{if(!(node instanceof Element))return;if(node.matches('.document-procedure-table'))tables.add(node);node.querySelectorAll('.document-procedure-table').forEach(table=>tables.add(table));if(node.matches('tr')){const table=node.closest('.document-procedure-table');if(table)tables.add(table);}}));tables.forEach(enhance);}).observe(page,{childList:true,subtree:true});});document.addEventListener('pointerdown',event=>{document.querySelectorAll('[data-record-export-bar] details[open],details[data-procedure-export][open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false;});});document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('[data-record-export-bar] details[open],details[data-procedure-export][open]').forEach(menu=>{menu.open=false;menu.querySelector('summary')?.focus();});});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

(function(){'use strict';
 var scope=document.currentScript?.dataset.viewScope||'user',initial=new WeakMap();
 function options(table){
  var key='cgbod-table-view:'+scope+':'+location.pathname+location.search+':'+table.id;
  return {stateSave:true,stateDuration:-1,stateSaveCallback:function(settings,data){try{sessionStorage.setItem(key,JSON.stringify(data));}catch(e){}},stateLoadCallback:function(settings){initial.set(table,settings.aoColumns.map(c=>c.bVisible));try{var value=JSON.parse(sessionStorage.getItem(key)||'null');return value&&value.columns?.length===settings.aoColumns.length?value:null;}catch(e){return null;}}};
 }
 window.ModuleTableState={options};
 function start(){
  if(!window.jQuery||!jQuery.fn.dataTable)return;
  document.querySelectorAll('#objective-portfolio').forEach(function(table){var settings=options(table);Object.keys(settings).forEach(key=>jQuery(table).data(key,settings[key]));});
  jQuery(document).on('init.dt.moduleState',function(event,settings){
   var table=settings.nTable;if(!['tabledata','objective-portfolio'].includes(table.id))return;
   var api=new jQuery.fn.dataTable.Api(settings),wrapper=table.closest('.dataTables_wrapper');if(!wrapper||wrapper.querySelector('[data-reset-table-view]'))return;
   var button=document.createElement('button');button.type='button';button.dataset.resetTableView='';button.className='btn btn-sm btn-outline-primary module-reset-view';button.textContent='Reset table view';button.addEventListener('click',function(){api.search('');api.columns().search('');api.order([]);api.page.len(25);document.querySelectorAll('#risk-register-length,#objective-register-rows').forEach(input=>input.value='25');var columns=initial.get(table);if(columns)columns.forEach((visible,index)=>api.column(index).visible(visible,false));api.draw();document.querySelectorAll('#risk-register-search,#objective-register-search').forEach(input=>input.value='');});
   var footer=wrapper.querySelector('.register-table-footer')||wrapper;footer.append(button);
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

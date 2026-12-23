/* Short tasks reuse their existing authorized endpoints inside a lean document. */
(function(){'use strict';
 if(window.moduleTaskDialogsReady)return;window.moduleTaskDialogsReady=true;
 const tasks=[[/^\/user\/actionsystem\/(?:hundred|five|two|zero|delete)\/?$/,'Update audit finding'],[/^\/user\/risks\/changeriskowner\/\d+\/?$/,'Change risk owners'],[/^\/user\/risks\/disapprove\/?$/,'Request risk improvements'],[/^\/user\/objectives\/changeresponsibleperson\/\d+(?:\/[^/]+)?\/?$/,'Change responsible people'],[/^\/user\/objectives\/reject(?:\/[^/]+)?\/?$/,'Request objective improvements'],
  [/^\/user\/opportunity\/changeresponsib\/\d+\/?$/, 'Change responsibility'],
  [/^\/user\/opportunity\/disapprove\/\d+\/?$/, 'Decline opportunity'],
  [/^\/user\/corrective\/editresp\/?$/, 'Change responsibility'],
  [/^\/user\/corrective\/disapprovereason\/\d+\/?$/, 'Record rejection reason'],
  [/^\/user\/corrective\/reviewed_notok\/?$/, 'Reject action plan'],
  [/^\/user\/complaint\/disapprove\/?$/, 'Record rejection reason'],
  [/^\/user\/complaint\/reviewnotok\/?$/, 'Record review findings'],
  [/^\/user\/(?:corrective|complaint)\/changes\/[^/]+(?:\/[^/]+){0,2}\/?$/, 'Request changes'],
  [/^\/user\/incident\/change\/investigators\/\d+\/[^/]+\/?$/, 'Change investigators'],
  [/^\/user\/incident\/(?:changereviewer|changeinvestigationreviewer)\/\d+\/?$/, 'Change reviewer'],
  [/^\/user\/incident\/(?:changeapprover|changeinvestigationapprover)\/\d+\/?$/, 'Change approver'],
  [/^\/user\/(?:hseobservation|nearmiss)\/editresp\/\d+\/?$/, 'Change responsibility'],
  [/^\/user\/(?:hseobservation|nearmiss)\/(?:initial_)?reviewed_notok(?:\/\d+)?\/?$/, 'Record review remarks'],
  [/^\/user\/(?:hseobservation|nearmiss)\/changes(?:\/\d+)?\/?$/, 'Request changes'],
  [/^\/user\/calibration\/viewstatus\/?$/, 'Update calibration status']];
 if(window.frameElement?.dataset.moduleTaskFrame!==undefined)return;
 let dialog,frame,trigger,observer,resizeFrame,dirty=false,submitted=false;
 function close(){if(dirty&&!confirm('Discard the unsaved changes in this form?'))return;observer?.disconnect();resizeFrame=null;frame.dataset.moduleTaskDiscard='true';dialog.close();frame.src='about:blank';dialog.remove();dialog=null;frame=null;trigger?.focus();}
 function create(){
  dialog=document.createElement('dialog');dialog.className='module-task-dialog';dialog.setAttribute('aria-labelledby','module-task-title');
  dialog.innerHTML='<header class="module-task-heading"><h2 id="module-task-title"></h2><button type="button" aria-label="Close form">×</button></header><iframe data-module-task-frame title="Update record"></iframe><footer><p role="status" aria-live="polite">Loading form…</p><a data-task-full>Open full page</a></footer>';
  document.body.append(dialog);frame=dialog.querySelector('iframe');dialog.querySelector('button').onclick=close;
  dialog.addEventListener('cancel',e=>{e.preventDefault();close();});dialog.addEventListener('click',e=>{if(e.target===dialog)close();});
  frame.addEventListener('load',()=>{
   if(!dialog?.open||!frame||frame.src==='about:blank')return;
   const status=dialog.querySelector('[role=status]');
   try{
    const doc=frame.contentDocument;if(!doc)return;
    doc.documentElement.dataset.riskTheme=document.documentElement.dataset.riskTheme||'light';
    observer?.disconnect();const main=doc.querySelector('#main-container');resizeFrame=()=>{if(main&&dialog.open)frame.style.height=Math.min(660,Math.max(180,innerHeight-150),Math.max(180,Math.ceil(main.getBoundingClientRect().height)))+'px';};resizeFrame();if(main&&window.ResizeObserver){observer=new ResizeObserver(resizeFrame);observer.observe(main);}
    const completion=doc.querySelector('script[data-task-status][data-task-location]');
    const result=completion || doc.querySelector('script[data-task-status]');
    if((submitted || completion?.dataset.taskLocation) && result?.dataset.taskStatus==='saved'){
     const destination = new URL(result.dataset.taskLocation || location.href, location.href);
     const next = destination.origin === location.origin ? destination : new URL(location.href);
     try{sessionStorage.setItem('module-task-result',JSON.stringify({path:next.pathname+next.search,message:result.dataset.taskMessage||'Changes saved successfully.'}));}catch(e){}
     dirty=false;if(next.href===location.href)location.reload();else location.assign(next.href);return;
    }
    submitted=false;status.textContent=result?.dataset.taskStatus==='error'?'Please check the fields shown in the form.':'Complete the form, then save your changes.';
    doc.addEventListener('input',()=>{dirty=true;});doc.addEventListener('change',()=>{dirty=true;});
    doc.addEventListener('submit',e=>{queueMicrotask(()=>{if(!e.defaultPrevented){submitted=true;status.textContent='Saving…';}});});
    doc.addEventListener('click',e=>{const a=e.target.closest('.risk-form-actions a');if(a){e.preventDefault();close();}});
    doc.addEventListener('keydown',e=>{if(e.key==='Escape'&&!doc.querySelector('.select2-container--open,.modal.show')){e.preventDefault();close();}});
   }catch(e){status.textContent='Use “Open full page” to continue this task.';}
  });
 }
 window.addEventListener('resize',()=>resizeFrame?.());
 window.addEventListener('beforeunload',e=>{if(dialog?.open&&dirty&&!submitted){e.preventDefault();e.returnValue='';}});
 function start(){
  try{const saved=JSON.parse(sessionStorage.getItem('module-task-result')||'null');if(saved&&saved.path===location.pathname+location.search){sessionStorage.removeItem('module-task-result');const alert=document.createElement('div');alert.className='alert alert-success module-task-result';alert.role='status';alert.textContent=saved.message;document.querySelector('#main-container')?.prepend(alert);}}catch(e){}
  window.openModuleTask = (href, opener = document.activeElement) => {
   if (dialog?.open || typeof window.HTMLDialogElement?.prototype?.showModal !== 'function') return false;
   const url = new URL(href, location.href);
   const task = url.origin === location.origin && tasks.find(([pattern]) => pattern.test(url.pathname));
   if (!task) return false;
   create();
   trigger = opener?.closest('.dropdown, .btn-group')?.querySelector('.register-action-menu') || opener;
   dirty = false;
   submitted = false;
   dialog.querySelector('h2').textContent = task[1];
   frame.title = task[1];
   dialog.querySelector('[data-task-full]').href = url.href;
   url.searchParams.set('_dialog', '1');
   frame.src = url.href;
   dialog.showModal();
   return true;
  };
  document.addEventListener('click', e => {
   const a = e.target.closest('a[href]');
   if (a?.hasAttribute('data-task-full')) {
    if (dirty && !confirm('Open the full page and discard these unsaved changes?')) e.preventDefault();
    else { dirty = false; frame.dataset.moduleTaskDiscard = 'true'; }
    return;
   }
   if (!a || a.matches('.disabled, .disabled-link, [aria-disabled="true"]') || e.defaultPrevented || e.button !== 0
       || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target === '_blank') return;
   if (window.openModuleTask(a.href, a)) e.preventDefault();
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

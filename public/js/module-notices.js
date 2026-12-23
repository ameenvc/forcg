/* Dismissible Risk/Objective notices, independent of Bootstrap's alert plugin. */
(function(){'use strict';
 const selector='#main-container .alert,.risk-module-page .alert,.objective-workspace .alert,.risk-module-form .alert,[data-module-notice]';
 function enhance(notice){
  if(notice._noticeDetached){const content=notice.querySelector(':scope > .module-notice-content');if(content)notice.replaceChildren(...content.childNodes);notice._noticeDetached=false;delete notice.dataset.noticeReady;}
  if(notice.querySelector('form,input,select,textarea'))return;
  if(notice.dataset.noticeReady&&notice.querySelector(':scope > .module-notice-content')&&notice.querySelector(':scope > .module-notice-close'))return;
  if(notice._noticeCleanup)notice._noticeCleanup();
  const events=new AbortController();const eventOptions={signal:events.signal};
  notice.dataset.noticeReady='true';notice.classList.add('module-notice');
  const tone=notice.classList.contains('alert-danger')?'error':notice.classList.contains('alert-warning')?'warning':notice.classList.contains('alert-success')?'success':'info';
  notice.dataset.noticeTone=tone;notice.setAttribute('role',['warning','error'].includes(tone)?'alert':'status');
  notice.querySelectorAll('.close,[data-dismiss="alert"],[data-bs-dismiss="alert"]').forEach(old=>old.remove());
  const content=document.createElement('div');content.className='module-notice-content';while(notice.firstChild)content.appendChild(notice.firstChild);
  const icon=document.createElement('span');icon.className='module-notice-icon';icon.setAttribute('aria-hidden','true');icon.textContent={success:'✓',warning:'!',error:'!',info:'i'}[tone];
  const close=document.createElement('button');close.type='button';close.className='module-notice-close';close.setAttribute('aria-label','Dismiss notification');close.title='Dismiss notification';close.textContent='×';
  notice.append(icon,content,close);
  let timer,stateObserver;
  function stop(){clearTimeout(timer);}
  notice._noticeCleanup=()=>{stop();events.abort();stateObserver?.disconnect();};
  function dismiss(){stop();const focused=notice.contains(document.activeElement);notice.hidden=true;if(focused){const target=notice.closest('form')?.querySelector('input:not([type=hidden]):not(:disabled),select:not(:disabled),textarea:not(:disabled),button[type=submit]')||document.querySelector('h1,h2');if(target){const temporary=!target.hasAttribute('tabindex')&&!target.matches('input,select,textarea,button');if(temporary)target.tabIndex=-1;target.focus({preventScroll:true});if(temporary)target.addEventListener('blur',()=>target.removeAttribute('tabindex'),{once:true});}}}
  close.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();dismiss();},eventOptions);
  // Never time out warnings, errors, validation feedback, or notices with actions.
  const automatic=tone==='success'&&!content.querySelector('a,button,input,select,textarea');
  function schedule(){stop();if(automatic&&!notice.hidden&&notice.getClientRects().length&&!notice.matches(':hover')&&!notice.contains(document.activeElement)&&!document.hidden)timer=setTimeout(dismiss,8000);}
  if(automatic){notice.addEventListener('mouseenter',stop,eventOptions);notice.addEventListener('mouseleave',schedule,eventOptions);notice.addEventListener('focusin',stop,eventOptions);notice.addEventListener('focusout',schedule,eventOptions);document.addEventListener('visibilitychange',schedule,eventOptions);stateObserver=new MutationObserver(schedule);stateObserver.observe(notice,{attributes:true,attributeFilter:['style','class','hidden']});schedule();}
 }
 function scan(root=document){
  if(root instanceof Element&&root.matches(selector))enhance(root);
  if(root===document||root.childElementCount)root.querySelectorAll(selector).forEach(enhance);
 }
 function start(){
  scan();
  new MutationObserver(changes=>{
   const roots=new Set,notices=new Set;
   for(const change of changes){
    const owner=change.target instanceof Element?change.target.closest(selector):null;if(owner)notices.add(owner);
    for(const node of change.addedNodes)if(node instanceof Element)roots.add(node);
    for(const node of change.removedNodes)if(node instanceof Element&&!node.isConnected){
     if(node.matches('.module-notice')){node._noticeCleanup?.();node._noticeDetached=true;}
     node.querySelectorAll('.module-notice').forEach(notice=>{notice._noticeCleanup?.();notice._noticeDetached=true;});
    }
   }
   // Datatable redraws often insert a whole subtree plus nested fragments.
   // Visit each changed subtree once; never rescan every module on every mutation.
   for(const root of roots){let parent=root.parentElement;while(parent&&!roots.has(parent))parent=parent.parentElement;if(!parent&&root.isConnected)scan(root);}
   notices.forEach(notice=>{if(notice.isConnected)enhance(notice);});
  }).observe(document.body,{childList:true,subtree:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

(function(){'use strict';
 function start(){const root=document.getElementById('mishal');if(!root||root.dataset.ready)return;root.dataset.ready='true';
 const embedded=root.classList.contains('mishal-embedded'),panel=root.querySelector('.mishal-panel'),launcher=root.querySelector('.mishal-launcher'),backdrop=root.querySelector('.mishal-backdrop'),form=root.querySelector('form'),input=form.querySelector('textarea'),send=form.querySelector('[type=submit]'),messages=root.querySelector('.mishal-messages'),scope=root.querySelector('[data-mishal-scope]'),feedback=root.querySelector('.mishal-feedback');let loaded=false,busy=false,previousOverflow='',ticket=0,request,history=[],pending=null,actionBusy=false;
 const tools=root.querySelector('[data-mishal-tools]'),clearButton=root.querySelector('[data-mishal-clear]'),retryButton=root.querySelector('[data-mishal-refresh]');
 function updateTools(){
  tools.hidden=clearButton.hidden&&retryButton.hidden&&scope.closest('label').hidden;
 }
 updateTools();
 const element=(tag,text,className)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(className)el.className=className;return el;};
 const questionLimit=12;
 const questionHistory=root.querySelector('[data-mishal-question-history]');
 const questionList=root.querySelector('[data-mishal-history-list]');
 const questionEmpty=root.querySelector('[data-mishal-history-empty]');
 const clearQuestions=root.querySelector('[data-mishal-history-clear]');
 let recentQuestions=[];
 function questionKey(){return root.dataset.dailyKey+':questions:'+scope.value;}
 function loadQuestions(){
  try {
   const saved=JSON.parse(sessionStorage.getItem(questionKey())||'[]');
   recentQuestions=Array.isArray(saved)?saved.filter(item=>typeof item==='string'&&item.trim()).slice(0,questionLimit):[];
  } catch(error){recentQuestions=[];}
  renderQuestions();
 }
 function saveQuestions(){
  try {
   if(recentQuestions.length)sessionStorage.setItem(questionKey(),JSON.stringify(recentQuestions));
   else sessionStorage.removeItem(questionKey());
  } catch(error){
   // Keep the list available on this page when browser storage is disabled.
  }
  renderQuestions();
 }
 function rememberQuestion(message){
  recentQuestions=[message,...recentQuestions.filter(item=>item!==message)].slice(0,questionLimit);
  saveQuestions();
 }
 function renderQuestions(){
  questionList.replaceChildren();
  questionEmpty.hidden=recentQuestions.length>0;
  clearQuestions.hidden=!recentQuestions.length;
  recentQuestions.forEach(question=>{
   const item=element('li'),button=element('button',question);
   button.type='button';
   button.addEventListener('click',()=>{
    if(busy||actionBusy)return;
    input.value=question;
    input.focus();
   });
   item.append(button);
   questionList.append(item);
  });
 }
 clearQuestions.addEventListener('click',()=>{
  recentQuestions=[];
  saveQuestions();
  questionHistory.querySelector('summary').focus();
 });
 loadQuestions();
 function watchAvatar(image){
  const fallback=()=>{
   const embeddedImage=root.dataset.avatarImageFallback;
   if(embeddedImage && image.src!==embeddedImage){
    image.addEventListener('error',fallback,{once:true});
    image.src=embeddedImage;
    return;
   }
   image.hidden=true;
   image.parentElement.dataset.avatarFallback='M';
  };
  image.addEventListener('error',fallback,{once:true});
  if(image.complete&&!image.naturalWidth)fallback();
 }
 root.querySelectorAll('.mishal-avatar-face img').forEach(watchAvatar);
 function status(text){feedback.hidden=!text;feedback.textContent=text;}
 function localLink(url){if(!url)return null;try{const link=new URL(url,location.origin);return link.origin===location.origin&&['http:','https:'].includes(link.protocol)?link.href:null;}catch(e){return null;}}
 function scroll(){const box=root.querySelector('.mishal-scroll');box.scrollTop=box.scrollHeight;}
 function clear(){pending=null;history=[];ticket++;request?.abort();busy=false;send.disabled=false;input.disabled=false;messages.replaceChildren();clearButton.hidden=true;updateTools();input.value='';status('');}
 function close(){if(embedded)return;panel.hidden=true;backdrop.hidden=true;launcher.setAttribute('aria-expanded','false');document.body.style.overflow=previousOverflow;launcher.focus();}
 function open(){if(!panel.hidden)return;previousOverflow=document.body.style.overflow;panel.hidden=false;backdrop.hidden=false;launcher.setAttribute('aria-expanded','true');document.body.style.overflow='hidden';if(!loaded||loadedDay!==localDay())load();input.focus();}
 launcher?.addEventListener('click',open);root.querySelector('[data-mishal-close]')?.addEventListener('click',close);backdrop?.addEventListener('click',close);
 panel.addEventListener('keydown',event=>{if(event.key==='Escape'&&!embedded){event.preventDefault();close();}if(event.key==='Tab'&&!embedded){const focusable=Array.from(panel.querySelectorAll('a[href],button,input,select,textarea,[tabindex="0"]')).filter(el=>!el.disabled&&el.getClientRects().length);const first=focusable[0],last=focusable.at(-1);if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}}});
 const dailyKey=root.dataset.dailyKey;
 const unreadBadge=root.querySelector('[data-mishal-unread]');
 let loadedDay,seenDay,previousDay;

 function localDay(){
  const now=new Date();
  return [now.getFullYear(),now.getMonth()+1,now.getDate()].join('-');
 }

 function checkInSeen(day){
  if(seenDay===day)return true;
  try{return localStorage.getItem(dailyKey)===day;}catch(error){return false;}
 }

 function updateLauncher(){
  if(!launcher||!unreadBadge||!dailyKey)return;
  const unread=!checkInSeen(localDay());
  unreadBadge.hidden=!unread;
  if(unread)launcher.setAttribute('aria-label','Ask Michael, 1 unread message');
  else launcher.removeAttribute('aria-label');
 }

 function appendSuggestedPrompts(container,prompts){
  const row=element('div',undefined,'mishal-check-in-actions');
  prompts.slice(0,3).forEach(item=>{
   const prompt=typeof item==='string'?item:item?.prompt;
   if(typeof prompt!=='string'||!prompt.trim())return;
   const button=element('button',typeof item==='string'?item:item.label);
   button.type='button';
   button.addEventListener('click',()=>{
    if(busy||actionBusy)return;
    input.value=prompt;
    input.focus({preventScroll:true});
   });
   row.append(button);
  });
  if(row.childElementCount){
   const section=element('section',undefined,'mishal-suggestions');
   section.append(element('strong','Suggested questions'),row);
   container.append(section);
  }
 }
 function renderCheckIn(data){
  const section=root.querySelector('[data-mishal-check-in]');
  const day=localDay();
  const counts=data.counts;
  if(section.dataset.scope===data.scope&&section.dataset.day===day&&!section.hidden)return;
  section.hidden=true;
  section.replaceChildren();
  if(!dailyKey||checkInSeen(day))return;

  const hour=new Date().getHours();
  const greeting=hour<12?'Good morning':hour<18?'Good afternoon':'Good evening';
  const name=root.dataset.userName?.trim();
  section.append(element('strong',name?greeting+', '+name+'!':greeting+'!'));
  section.append(element('p','How can I help you today?'));

  const actions=element('div',undefined,'mishal-check-in-actions');
  if(data.scope==='personal'){
   const priority=(data.sources||[]).find(source=>(source.overdue||source.due_soon)&&localLink(source.url));
   if(priority){
    const title=[priority.reference,priority.title].filter(Boolean).join(' · ');
    section.append(element('p','Worth checking today: '+title+(priority.due?' · Due '+priority.due:'')));
    actions.append(Object.assign(element('a','Open assignment'),{href:localLink(priority.url)}));
   }else if(counts?.overdue>0||counts?.due_soon>0){
    section.append(element('p',`Your connected work has ${counts.overdue||0} overdue and ${counts.due_soon||0} due within 7 days.`));
   }
  }else if(data.scope==='organization'&&data.proactive_briefing?.items?.length){
   const item=data.proactive_briefing.items[0];
   section.append(element('p',`Worth checking today: ${item.count} ${item.label}.`));
  }
  if(data.gaps?.length){
   section.append(element('p','Some work feeds are unavailable, so this check-in may be incomplete.','mishal-scope-note'));
  }
  const dismiss=element('button','Dismiss');
  dismiss.type='button';
  dismiss.addEventListener('click',()=>{
   section.hidden=true;
   input.focus({preventScroll:true});
  });
  actions.append(dismiss);
  section.append(actions);
  appendSuggestedPrompts(section,data.proactive_briefing?.items?.length ? data.proactive_briefing.suggestions||[] : []);
  section.dataset.day=day;
  section.dataset.scope=data.scope;
  section.hidden=false;
  seenDay=day;
  try{localStorage.setItem(dailyKey,day);}catch(error){}
  updateLauncher();
 }

 function checkDay(){
  updateLauncher();
  const day=localDay();
  if(previousDay&&previousDay!==day&&!panel.hidden&&!busy&&!actionBusy)load();
  previousDay=day;
 }
 if(dailyKey){
  checkDay();
  window.addEventListener('storage',event=>{if(event.key===dailyKey)updateLauncher();});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)checkDay();});
  window.setInterval(()=>{if(!document.hidden)checkDay();},60000);
 }
 async function load(){
  retryButton.hidden=true;
  updateTools();
  status('Loading your connected work…');
  const current=++ticket;
  request?.abort();
  request=new AbortController();
  const checkIn=root.querySelector('[data-mishal-check-in]');
  if(checkIn.dataset.scope!==scope.value||loadedDay!==localDay())checkIn.hidden=true;
  try{
   const response=await fetch(root.dataset.contextUrl+'?scope='+encodeURIComponent(scope.value),{
    credentials:'same-origin',headers:{Accept:'application/json'},signal:request.signal
   });
   if(!response.ok)throw Error();
   const data=await response.json();
   if(current!==ticket)return;
   loaded=true;
   loadedDay=localDay();
   renderCheckIn(data);
   status('');
  }catch(error){
   if(error.name!=='AbortError'&&current===ticket){
    loaded=false;
    retryButton.hidden=false;
    updateTools();
    status('Could not load your work.');
   }
  }
 }
 function reply(data){const article=element('article',undefined,'mishal-reply'),identity=element('strong','Michael','mishal-reply-identity');if(root.dataset.avatarUrl){const avatar=element('img');avatar.src=root.dataset.avatarUrl;avatar.alt='';avatar.width=28;avatar.height=28;avatar.decoding='async';const face=element('span',undefined,'mishal-avatar-face');face.setAttribute('aria-hidden','true');face.append(avatar);watchAvatar(avatar);identity.prepend(face);}article.append(identity);
 if(data.mode==='local')article.append(element('small','Private AI'));
 if(data.warning)article.append(element('strong',data.warning,'mishal-safety-warning'));
 article.append(element('p',data.answer));
 if(data.provider_notice)article.append(element('p',data.provider_notice,'mishal-provider-notice'));if(data.checks?.length){const list=element(data.ordered_checks?'ol':'ul');data.checks.forEach(check=>list.append(element('li',check)));article.append(list);}if(data.draft){const draft=element('section',undefined,'mishal-draft'),copy=element('button','Copy draft');copy.type='button';copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(data.draft);copy.textContent='Copied';}catch(e){copy.textContent='Select draft text to copy';}});draft.append(element('strong','Draft · review before use'),element('pre',data.draft),copy);article.append(draft);}if(data.help_links?.length){
 const links=element('section',undefined,'mishal-sources');
 links.append(element('strong','Open in cgbod'));
 data.help_links.forEach(link=>{
  const url=localLink(link.url);
  if(url)links.append(Object.assign(element('a',link.label),{href:url}));
 });
 article.append(links);
}if(data.sources?.length){const records=element('section',undefined,'mishal-sources');records.append(element('strong','Source records'));data.sources.forEach(source=>{const row=element('div'),url=localLink(source.url);row.append(url?Object.assign(element('a',source.reference+' · '+source.title),{href:url}):element('span',source.reference+' · '+source.title),element('small',source.module+' · '+source.status+(source.due?' · Due '+source.due:(source.date?' · '+source.date:''))+(source.owner?' · Owner '+source.owner:'')+(source.days_overdue?' · '+source.days_overdue+' days overdue':'')));records.append(row);});article.append(records);}if(data.basis)article.append(element('p','Workflow reference · '+data.basis,'mishal-scope-note'));appendSuggestedPrompts(article,data.suggested_actions?.length?data.suggested_actions:(data.proactive_briefing?.suggestions||[]));messages.append(article);if(data.action)renderAction(data.action);scroll();}
 form.addEventListener('submit',async event=>{event.preventDefault();const message=input.value.trim();if(busy||actionBusy||message.length<1)return;busy=true;send.disabled=true;input.disabled=true;status('Michael is reviewing your request…');const current=++ticket;request?.abort();const chatRequest=new AbortController();request=chatRequest;let timedOut=false;const timeout=setTimeout(()=>{timedOut=true;chatRequest.abort();},25000);const user=element('article',undefined,'mishal-question');user.append(element('strong','You'),element('p',message));messages.append(user);clearButton.hidden=false;updateTools();scroll();try{const response=await fetch(root.dataset.chatUrl,{method:'POST',credentials:'same-origin',signal:chatRequest.signal,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''},body:JSON.stringify({message,scope:scope.value,history,...(pending&&['collecting','ready'].includes(pending.state)?{pending_action_id:pending.id,action_version:pending.version}:{})})});if(!response.ok){const problem=await response.json().catch(()=>({}));throw Error(Object.values(problem.errors||{}).flat().join(' ')||problem.message||(response.status===429?'Please wait a moment before sending another message.':'Michael could not answer. Try again; your records have not changed.'));}const data=await response.json();if(current!==ticket)return;reply(data);if(!data.action)rememberQuestion(message);history.push({role:'user',content:message},{role:'assistant',content:data.answer.slice(0,2000)});history=history.slice(-8);input.value='';status('');}catch(error){if(current===ticket){if(timedOut)status('Michael did not respond in time. Your message is still in the input. Try again.');else if(error.name!=='AbortError')status(error.message);}}finally{clearTimeout(timeout);if(current===ticket){busy=false;send.disabled=false;input.disabled=false;input.focus({preventScroll:true});}}});

 async function taskRequest(path,method,body){
  const response=await fetch(root.dataset.actionsUrl+path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''},body:JSON.stringify(body)});
  const data=await response.json().catch(()=>({}));
  if(!response.ok)throw Error(Object.values(data.errors||{}).flat().join(' ')||data.message||'This task could not be completed. Refresh the plan before trying again.');return data.action;
 }
 function renderAction(action){
  messages.querySelectorAll('.mishal-action').forEach(card=>{card.querySelectorAll('button,input,select,textarea').forEach(control=>control.disabled=true);card.classList.add('mishal-action-previous');});
  pending=['collecting','ready'].includes(action.state)?action:null;
  clearButton.hidden=false;updateTools();
  const card=element('section',undefined,'mishal-action');card.append(element('h3',action.label));
  if(action.state==='executed'){
   card.append(element('strong','Completed'),element('p',action.result.message));(action.result.records||[]).forEach(record=>{const url=localLink(record.url);card.append(url?Object.assign(element('a',record.reference),{href:url}):element('span',record.reference));});messages.append(card);return;
  }
  if(action.state==='cancelled'){card.append(element('p','Task cancelled. No records were created.'));messages.append(card);return;}
  card.append(element('p',action.question),element('small','Nothing is saved to the module until you confirm. Plan expires '+new Date(action.expires_at).toLocaleTimeString()+'.'));
  const editor=element('details');editor.open=action.state==='collecting';editor.append(element('summary','Task details'));
  const form=element('form',undefined,'mishal-action-editor');const controls={};
  action.schema.forEach(field=>{
   const wrapper=element('div',undefined,'mishal-task-field'),id='task-'+action.id+'-'+field.key,label=element('label',field.label+(field.required?' *':''));label.htmlFor=id;wrapper.append(label);
   if(field.type==='multi'){
    const group=element('div',undefined,'mishal-task-options');group.id=id;group.setAttribute('role','group');group.setAttribute('aria-label',field.label);
    const search=element('input');search.type='search';search.placeholder='Search options…';search.setAttribute('aria-label','Search '+field.label);wrapper.append(search);
    const selected=Array.isArray(action.fields[field.key])?action.fields[field.key].map(String):[];const boxes=[];
    field.options.forEach(option=>{const row=element('label'),box=element('input');box.type='checkbox';box.value=option.value;box.checked=selected.includes(String(option.value));row.append(box,document.createTextNode(option.label));group.append(row);boxes.push(box);});
    search.addEventListener('input',()=>group.querySelectorAll('label').forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(search.value.toLowerCase())));controls[field.key]=()=>boxes.filter(box=>box.checked).map(box=>box.value);wrapper.append(group);
   }else{
    const control=element(field.type==='select'?'select':field.type==='textarea'?'textarea':'input');control.id=id;control.required=field.required;
    if(field.type==='select'){const blank=element('option','Choose…');blank.value='';control.append(blank);field.options.forEach(option=>{const choice=element('option',option.label);choice.value=option.value;control.append(choice);});}else if(field.type==='textarea')control.rows=3;else{control.type=['date','time','number'].includes(field.type)?field.type:'text';if(field.type==='number')control.step='any';}
    control.value=action.fields[field.key]??'';if(['text','textarea'].includes(field.type))control.maxLength=field.max;controls[field.key]=()=>control.value;wrapper.append(control);
   }form.append(wrapper);
  });
  const prepare=element('button','Prepare / refresh plan');prepare.type='submit';form.append(prepare);editor.append(form);card.append(editor);
  const error=element('p',undefined,'mishal-action-error');error.setAttribute('role','alert');card.append(error);
  const footer=element('div',undefined,'mishal-task-buttons'),cancel=element('button','Cancel task');cancel.type='button';footer.append(cancel);
  async function perform(path,method,body){if(busy||actionBusy)return;actionBusy=true;const current=ticket;card.querySelectorAll('button').forEach(button=>button.disabled=true);error.textContent='';try{const updated=await taskRequest('/'+action.id+path,method,body);if(current!==ticket)return;renderAction(updated);scroll();}catch(problem){if(current===ticket){error.textContent=problem.message;card.querySelectorAll('button').forEach(button=>button.disabled=false);}}finally{actionBusy=false;}}
  form.addEventListener('submit',event=>{event.preventDefault();const fields={};Object.entries(controls).forEach(([key,get])=>fields[key]=get());perform('','PATCH',{version:action.version,fields});});
  cancel.addEventListener('click',()=>perform('/cancel','POST',{version:action.version}));
  if(action.preview){
   card.append(element('h4','Review '+action.preview.record_count+' record(s)'));const list=element('dl');action.preview.summary.forEach(row=>list.append(element('dt',row.label),element('dd',row.value)));card.append(list);
   action.preview.notices.forEach(notice=>card.append(element('p',notice,'mishal-scope-note')));
   const confirm=element('button','Confirm and create '+action.preview.record_count+' record(s)');confirm.type='button';confirm.className='mishal-task-confirm';confirm.addEventListener('click',()=>perform('/confirm','POST',{version:action.version}));footer.append(confirm);
   form.addEventListener('input',()=>{confirm.disabled=true;error.textContent='Details changed. Prepare the plan again before confirming.';});form.addEventListener('change',()=>{confirm.disabled=true;});
  }card.append(footer);messages.append(card);
 }
 input.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();if(!busy)form.requestSubmit();}});
 root.querySelectorAll('[data-mishal-prompt]').forEach(button=>button.addEventListener('click',()=>{if(busy)return;input.value=button.dataset.mishalPrompt;form.requestSubmit();}));clearButton.addEventListener('click',()=>{clear();input.focus();});retryButton.addEventListener('click',load);scope.addEventListener('change',()=>{clear();loadQuestions();load();});if(embedded)load();
 }if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

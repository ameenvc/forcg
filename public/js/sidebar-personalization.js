(()=>{'use strict';function start(){
 const context=document.getElementById('sidebar-personalization-context'),sidebar=document.getElementById('sidebar');if(!context||!sidebar)return;const config=JSON.parse(context.textContent),root=sidebar.querySelector('.content-side>.nav-main');if(!root)return;
 const nodes=new Map();sidebar.querySelectorAll('[data-sidebar-module]').forEach(node=>{if(!nodes.has(node.dataset.sidebarModule))nodes.set(node.dataset.sidebarModule,node);});
 const fixed=Array.from(sidebar.querySelectorAll('[data-sidebar-fixed-last]'));fixed.forEach(node=>root.append(node));if(!nodes.size)return;const anchor=document.createElement('li');anchor.hidden=true;anchor.setAttribute('aria-hidden','true');root.insertBefore(anchor,fixed[0]||null);
 const original=Array.from(nodes.keys()),known=new Set(config.keys),key='cgbod:sidebar:v1:'+config.scope;let version=config.version,persistent=config.persistent,local=null;try{local=JSON.parse(localStorage.getItem(key)||'null');}catch(error){}
 function clean(value){const unique=list=>Array.from(new Set(Array.isArray(list)?list.filter(id=>known.has(id)):[]));return {mode:['frequent','manual','default'].includes(value?.mode)?value.mode:'default',pins:unique(value?.pins),order:unique(value?.order),usage:value?.usage&&typeof value.usage==='object'?value.usage:{}};}
 let state=clean(persistent&&version>0?config.state:local||config.state);if(persistent&&version===0)Object.entries(config.state.usage||{}).forEach(([id,usage])=>{if((usage.count||0)>(state.usage[id]?.count||0))state.usage[id]=usage;});
 if (version === 0 && !local?.customized && !state.pins.length && !state.order.length) state.mode = 'default';
 let customized = version > 0 || Boolean(local?.customized) || state.pins.length > 0 || state.order.length > 0;
 function saveLocal(){try{localStorage.setItem(key,JSON.stringify({...state, customized}));return true;}catch(error){return false;}}
 function ids(){return original.slice().sort((a,b)=>{const ap=state.pins.indexOf(a),bp=state.pins.indexOf(b);if(ap>=0||bp>=0)return ap<0?1:bp<0?-1:ap-bp;if(state.mode==='manual'){const ai=state.order.indexOf(a),bi=state.order.indexOf(b);return (ai<0?999:ai)-(bi<0?999:bi)||original.indexOf(a)-original.indexOf(b);}if(state.mode==='frequent'){const aa=state.usage[a]||{},bb=state.usage[b]||{};return (bb.count||0)-(aa.count||0)||(bb.last||0)-(aa.last||0)||original.indexOf(a)-original.indexOf(b);}return original.indexOf(a)-original.indexOf(b);});}
 const allowed = new Set(config.available || original);
 const heading = root.querySelector('[data-sidebar-modules-heading]');
 function render(){
  const ordered = ids();
  const frequent = state.mode === 'frequent';
  const visible = frequent ? new Set(ordered.filter(id => allowed.has(id) && (state.pins.includes(id) || state.usage[id]?.count > 0)).slice(0, 4)) : new Set(ordered);
  ordered.forEach(id => {
   const node = nodes.get(id);
   node.hidden = !visible.has(id);
   root.insertBefore(node, anchor);
  });
  if (heading) {
   heading.textContent = frequent ? 'Frequently used' : 'Modules';
   heading.hidden = visible.size === 0;
  }
  fixed.forEach(node => root.append(node));
 }
 render();
 const control = document.createElement('li');
 control.className = 'sidebar-arrange-control';
 const open = document.createElement('button');
 open.type = 'button';
 open.className = 'sidebar-arrange-icon';
 open.title = 'Arrange sidebar';
 open.setAttribute('aria-label', 'Arrange sidebar');
 open.setAttribute('aria-haspopup', 'dialog');
 const icon = document.createElement('i');
 icon.className = 'fas fa-sliders-h';
 icon.setAttribute('aria-hidden', 'true');
 open.append(icon);
 control.append(open);
 root.insertBefore(control, heading?.nextElementSibling || nodes.get(ids()[0]) || anchor);

 const label=id=>nodes.get(id).querySelector(':scope>a .nav-main-link-name')?.textContent.trim()||id;
 const dialog=document.createElement('dialog');dialog.className='sidebar-preferences-dialog';dialog.setAttribute('aria-labelledby','sidebar-preferences-title');dialog.innerHTML='<form><header><h2 id="sidebar-preferences-title">My sidebar</h2><button type="button" data-close aria-label="Close sidebar settings">×</button></header><p>Frequent first shows up to four pinned or frequently used modules. Choose My order or Original order to show the full sidebar module list.</p><label class="sidebar-mode">Order other modules <select name="mode"><option value="frequent">Frequent first</option><option value="manual">My order</option><option value="default">Original order</option></select></label><div data-rows></div><p class="sidebar-preferences-status" role="status" aria-live="polite"></p><footer><button type="button" data-reset>Reset to original</button><button type="button" data-close>Cancel</button><button type="submit">Save sidebar</button></footer></form>';document.body.append(dialog);
 const form=dialog.querySelector('form'),mode=form.elements.mode,list=dialog.querySelector('[data-rows]'),status=dialog.querySelector('[role=status]');let draft=[],pins=[],busy=false;
 function rows(){list.replaceChildren();draft.forEach((id,index)=>{const row=document.createElement('div');row.className='sidebar-preference-row';const wrap=document.createElement('label'),pin=document.createElement('input'),name=document.createElement('span');pin.type='checkbox';pin.checked=pins.includes(id);pin.setAttribute('aria-label','Pin '+label(id));pin.onchange=()=>{pins=pin.checked?pins.concat(id):pins.filter(value=>value!==id);};name.textContent=label(id);wrap.append(pin,name);row.append(wrap);['Up','Down'].forEach((direction,offset)=>{const button=document.createElement('button');button.type='button';button.textContent=offset?'↓':'↑';button.setAttribute('aria-label',direction+' '+label(id));button.disabled=offset?index===draft.length-1:index===0;button.onclick=()=>{const other=index+(offset?1:-1);[draft[index],draft[other]]=[draft[other],draft[index]];mode.value='manual';rows();list.children[other].querySelectorAll('button')[offset].focus();};row.append(button);});list.append(row);});}
 open.onclick=()=>{draft=ids();pins=state.pins.slice();mode.value=state.mode;rows();status.textContent=persistent?'Press Save sidebar to sync this arrangement with your account across devices.':'Settings are saved for this account in this browser. Server sync becomes available after the sidebar migration and deployment cache refresh.';dialog.showModal();};dialog.querySelectorAll('[data-close]').forEach(button=>button.onclick=()=>dialog.close());dialog.querySelector('[data-reset]').onclick=()=>{draft=original.slice();pins=[];mode.value='default';rows();status.textContent='Original order restored in this preview. Press Save sidebar to apply.';};
 async function post(url,data,keepalive=false){const response=await fetch(url,{method:'POST',credentials:'same-origin',keepalive,headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''},body:JSON.stringify(data)});const body=await response.json().catch(()=>({}));if(!response.ok)throw Error(response.status===409?'Settings changed on another page. Reload before saving.':body.message||'Could not sync sidebar settings.');return body;}
 form.onsubmit=async event=>{event.preventDefault();if(busy)return;busy=true;const submit=form.querySelector('[type=submit]');submit.disabled=true;const next=clean({...state,mode:mode.value,pins:[...draft.filter(id=>pins.includes(id)),...pins.filter(id=>!draft.includes(id))],order:[...draft,...state.order.filter(id=>!draft.includes(id))]});try{if(persistent){const result=await post(config.saveUrl,{version,mode:next.mode,pins:next.pins,order:next.order});version=result.version;state=clean(result.state);}else state=next;customized=true;const stored=saveLocal();render();if(!persistent&&!stored){status.textContent='Applied for this page. Browser storage is unavailable.';}else dialog.close();}catch(error){status.textContent=error.message;}finally{busy=false;submit.disabled=false;}};
 document.addEventListener('click',event=>{const link=event.target.closest('a[href]');if(!link||!link.getAttribute('href')||link.getAttribute('href').startsWith('#')||link.getAttribute('aria-disabled')==='true'||link.classList.contains('disabled-color'))return;const group=link.closest('[data-sidebar-module]'),id=group?.dataset.sidebarModule||link.dataset.moduleOpen;if(!known.has(id))return;const current=state.usage[id]||{count:0,last:0};state.usage[id]={count:Math.min(1000000,(Number(current.count)||0)+1),last:Math.floor(Date.now()/1000)};saveLocal();if(persistent)post(config.visitUrl,{module:id},true).catch(()=>{});},true);
 window.addEventListener('storage',event=>{if(event.key===key&&event.newValue&&!dialog.open){try{state=clean(JSON.parse(event.newValue));render();}catch(error){}}});
}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();})();

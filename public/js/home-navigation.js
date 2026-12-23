(function(){'use strict';
 function start(){
  const context=document.getElementById('home-module-context');if(!context||context.dataset.ready)return;context.dataset.ready='true';let config;try{config=JSON.parse(context.textContent);}catch(error){return;}
  const modules=new Map(config.modules.map(module=>[module.key,module])),key='cgbod:module-preferences:v1:'+config.scope;let state={pins:[],recent:[]},persisted=true;
  function sanitize(value){const unique=list=>Array.from(new Set(Array.isArray(list)?list.filter(id=>typeof id==='string'&&modules.has(id)):[]));return {pins:unique(value?.pins).slice(0,6),recent:unique(value?.recent).slice(0,6)};}
  try{state=sanitize(JSON.parse(localStorage.getItem(key)||'{}'));}catch(error){persisted=false;}
  function save(){try{localStorage.setItem(key,JSON.stringify(state));persisted=true;}catch(error){persisted=false;}}
  const directory=document.querySelector('[data-module-directory]'),cards=directory?Array.from(directory.querySelectorAll('[data-module-card]')):[];let view='all',category='',term='';
  const make=(tag,text,className)=>{const node=document.createElement(tag);if(text!==undefined)node.textContent=text;if(className)node.className=className;return node;};
  function quick(){document.querySelectorAll('[data-module-quick]').forEach(grid=>{grid.replaceChildren();const ids=Array.from(new Set([...state.pins,...state.recent])).slice(0,6);ids.forEach(id=>{const module=modules.get(id);if(!module)return;const link=make('a',undefined,'home-quick-link');link.href=module.url;link.dataset.moduleOpen=id;const icon=make('i',undefined,'fa '+module.icon);icon.setAttribute('aria-hidden','true');const text=make('span');text.append(make('strong',module.name),make('small',state.pins.includes(id)?'Pinned':'Recently used'));link.append(icon,text);grid.append(link);});const empty=grid.closest('section').querySelector('[data-quick-empty]');empty.hidden=!!ids.length;if(!modules.size)empty.textContent='No module shortcuts are available for your current access.';});}
  function render(){
   quick();if(!directory)return;let count=0;
   cards.forEach(card=>{const id=card.dataset.moduleCard,pinned=state.pins.includes(id),pin=card.querySelector('[data-module-pin]'),module=modules.get(id);pin.setAttribute('aria-pressed',String(pinned));pin.setAttribute('aria-label',(pinned?'Unpin ':'Pin ')+module.name);pin.title=(pinned?'Unpin ':'Pin ')+module.name;pin.querySelector('i').className=(pinned?'fas':'far')+' fa-star';
    card.hidden=!!((category&&card.dataset.category!==category)||(term&&!card.dataset.search.includes(term))||(view==='pinned'&&!pinned)||(view==='recent'&&!state.recent.includes(id)));if(!card.hidden)count++;card.style.order=view==='recent'?state.recent.indexOf(id):'';
   });
   directory.querySelector('[data-pinned-count]').textContent=state.pins.length;
   directory.querySelector('[data-directory-status]').textContent=count+' of '+modules.size+' modules'+(view==='recent'?' · most recently used first':'');
   const empty=directory.querySelector('[data-module-empty]');empty.hidden=count>0;directory.querySelector('[data-module-empty-title]').textContent=!modules.size?'No modules available':view==='pinned'&&!state.pins.length?'No pinned modules yet':view==='recent'&&!state.recent.length?'No recently used modules yet':'No matching modules';
   directory.querySelector('[data-module-empty-text]').textContent=!modules.size?'Your administrator can enable modules and assign access.':view==='pinned'&&!state.pins.length?'Choose All modules and use the star to pin a module.':view==='recent'&&!state.recent.length?'Open a module and it will appear here.':'Try another search or category.';
   directory.querySelector('.home-preference-note').textContent=persisted?'Pin up to 6 modules. Pins and recently used modules are saved on this browser for your account.':'Browser storage is unavailable. Your choices will last until you leave this page.';
  }
  if(directory){directory.addEventListener('click',event=>{const pin=event.target.closest('[data-module-pin]'),tab=event.target.closest('[data-module-view]'),filter=event.target.closest('[data-module-category]');
    if(pin){const id=pin.dataset.modulePin;if(!modules.has(id))return;if(state.pins.includes(id))state.pins=state.pins.filter(value=>value!==id);else if(state.pins.length<6)state.pins.push(id);else{directory.querySelector('[data-directory-status]').textContent='You can pin up to 6 modules. Unpin one to choose another.';return;}save();render();}
    if(tab){view=tab.dataset.moduleView;directory.querySelectorAll('[data-module-view]').forEach(button=>button.setAttribute('aria-pressed',String(button===tab)));render();}
    if(filter){category=filter.dataset.moduleCategory;directory.querySelectorAll('[data-module-category]').forEach(button=>button.setAttribute('aria-pressed',String(button===filter)));render();}
    if(event.target.closest('[data-module-reset]')){view='all';category='';term='';directory.querySelector('[data-module-search]').value='';directory.querySelectorAll('[data-module-view]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.moduleView==='all')));directory.querySelectorAll('[data-module-category]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.moduleCategory==='')));render();}
   });directory.querySelector('[data-module-search]').addEventListener('input',event=>{term=event.target.value.trim().toLocaleLowerCase();render();});}
  function record(id){if(!modules.has(id))return;state.recent=[id,...state.recent.filter(value=>value!==id)].slice(0,6);save();render();}
  function match(url){try{const target=new URL(url,location.origin);if(target.origin!==location.origin)return null;let best=null,length=0;modules.forEach(module=>{const path=new URL(module.url,location.origin).pathname.replace(/\/$/,'');if(path.length>length&&(target.pathname===path||target.pathname.startsWith(path+'/'))){best=module.key;length=path.length;}});return best;}catch(error){return null;}}
  document.addEventListener('click',event=>{const link=event.target.closest('a[href]');if(!link||event.defaultPrevented)return;const id=link.dataset.moduleOpen||match(link.href);if(id)record(id);});
  window.addEventListener('storage',event=>{if(event.key===key){try{state=sanitize(JSON.parse(event.newValue||'{}'));}catch(error){state={pins:[],recent:[]};}render();}});
  const current=match(location.href);if(current)record(current);else render();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

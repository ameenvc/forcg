(() => {
    'use strict';
    function decorateMenu(summary){if(summary.querySelector('svg'))return;const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.6');svg.setAttribute('aria-hidden','true');svg.innerHTML=summary.textContent.trim()==='Export'?'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>':'<path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5"/>';summary.prepend(svg);}
    function enhanceTables() {
        const $ = window.jQuery;
        document.querySelectorAll('.document-workspace table').forEach(table => {
            if (table.closest('.modal') || !table.tHead || table.hidden || getComputedStyle(table).display === 'none' || table.classList.contains('move')) return;
            if (!table.matches('.js-dataTable-full,.js-dataTable-full-pagination,[id="tabledata"],.dataTable')) return;
            table.classList.add('document-table');
            if (table.dataset.documentEnhanced || !$?.fn.dataTable?.isDataTable(table)) return;
            table.dataset.documentEnhanced = 'true';
            const api=$(table).DataTable(), wrapper=table.closest('.dataTables_wrapper')||table.parentElement;
            const scroll=document.createElement('div');scroll.className='document-table-scroll';table.before(scroll);scroll.append(table);
            const page=table.closest(".document-workspace");
            const governanceHub=page.dataset.documentPage==="governancehub";
            const toolbar=document.createElement('div');toolbar.className='document-toolbar';
            const search=document.createElement('input');search.type='search';search.value=new URLSearchParams(location.search).get('q')||'';search.placeholder='Search documents, IDs or owners…';search.setAttribute('aria-label','Search documents, IDs or owners');const applySearch = event => { if(event.isComposing)return; const query = search.value.trim(); if (api.search() !== query) api.search(query).draw(); };search.addEventListener('input', applySearch);search.addEventListener('search', applySearch);
            search.addEventListener("compositionend",applySearch);
            if(governanceHub){
                search.placeholder="Search Governance Hub…";
                search.setAttribute("aria-label","Search Governance Hub");
                wrapper.querySelectorAll(".dataTables_filter").forEach(control=>{control.hidden=true;});
            }
            const reset=document.createElement('button');reset.type='button';reset.className='btn document-secondary';reset.textContent='Clear filters';
            const rows=document.createElement('select');rows.setAttribute('aria-label','Rows per page');[10,25,50,100].forEach(n=>{const option=new Option(n,n,n===25,n===25);rows.add(option);});rows.addEventListener('change',()=>api.page.len(Number(rows.value)).draw());
            toolbar.append(search,reset,document.createTextNode('Rows '),rows);wrapper.prepend(toolbar);
            const print=document.createElement('button');print.type='button';print.className='btn document-secondary';print.textContent='Print';print.onclick=()=>window.print();toolbar.append(print);
            const kinds={viewlogs:'master',register:'request',governancehub:'hub',document_draft:'draft'},kind=kinds[page.dataset.documentPage];
            if (kind) {
                const submitExport = format => {
                    const ids = api.rows({search: 'applied'}).nodes().toArray().map(row =>
                        row.dataset.documentRecordId || row.querySelector('input[type=checkbox][id]')?.id ||
                        row.querySelector('[data-id]')?.dataset.id
                    ).filter(id => /^\d+$/.test(id));
                    if (!ids.length || ids.length > 1000) {
                        window.alert('Filter the register to between 1 and 1,000 records before exporting.');
                        return;
                    }
                    const form = page.querySelector('[data-document-export-form]');
                    if (!form) return;
                    form.querySelectorAll('[data-export-field]').forEach(input => input.remove());
                    for (const [name, value] of [['kind', kind], ['format', format], ...ids.map(id => ['ids[]', id])]) {
                        const field = document.createElement('input');
                        field.type = 'hidden';
                        field.name = name;
                        field.value = value;
                        field.dataset.exportField = '';
                        form.append(field);
                    }
                    form.target = format === 'print' ? '_blank' : '_self';
                    form.submit();
                };
                print.onclick = () => submitExport('print');
                for (const format of ['PDF', 'Word', 'Excel']) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn document-secondary';
                    button.textContent = format;
                    button.addEventListener('click', () => submitExport(format.toLowerCase()));
                    toolbar.append(button);
                }
            }

            api.columns().every(function(index){
                const column=this,th=column.header(),existing=th.querySelector('select');
                const title=th.dataset.documentColumnTitle||(existing?existing.options[0]?.textContent:th.querySelector('.filter-header')?.textContent||th.textContent)?.replace(/[▾▿▼⌄⌃⌄⏷⏬]/g,'').trim()||'';
                th.dataset.documentTitle=title;
                if(!title||/^(actions?|view|views|read & rate|files)$/i.test(title)){column.settings()[0].aoColumns[index].bSortable=false;th.classList.remove('sorting','sorting_asc','sorting_desc');th.removeAttribute('aria-sort');th.classList.add('document-unsortable');}
                if(/^(s\.?\s*no\.?|serial|sl\.?\s*no\.?|#)$/i.test(title)){column.visible(false,false);return;}
                if(!title||/^(actions?|view|views|read & rate|files|document (name|number|id)|document #|document|title)$/i.test(title)){if(th.dataset.documentColumnTitle)th.textContent=title;return;}
                const rawValues=column.cache('search').toArray(),terms=new Map();
                Array.from(column.nodes()).forEach((cell,index)=>{const clone=cell.cloneNode(true);clone.querySelectorAll('.d-none,[hidden],script,.document-avatar').forEach(node=>node.remove());const label=clone.textContent.trim().replace(/\s+/g,' ');if(!label)return;if(!terms.has(label))terms.set(label,new Set());terms.get(label).add(String(rawValues[index]??cell.textContent).trim());});
                const values=Array.from(terms.keys()).sort((a,b)=>a.localeCompare(b,undefined,{numeric:true}));

                if(existing&&$(existing).hasClass('select2-hidden-accessible'))$(existing).select2('destroy');
                column.settings()[0].aoColumns[index].bSortable=false;th.classList.remove('sorting','sorting_asc','sorting_desc');th.removeAttribute('aria-sort');th.classList.add('document-unsortable');
                const select=document.createElement('select');select.className='document-column-filter';select.style.setProperty('appearance','none','important');select.style.setProperty('-webkit-appearance','none','important');select.setAttribute('aria-label','Filter '+title);select.title='Filter '+title;select.add(new Option(title,''));values.forEach(value=>select.add(new Option(value,value)));th.replaceChildren(select);
                select.addEventListener('click',event=>event.stopPropagation());$(select).on('change',()=>{const matches=Array.from(terms.get(select.value)||[]).map(term=>$.fn.dataTable.util.escapeRegex(term).replace(/\s+/g,'\\s+'));column.search(select.value?'^\\s*(?:'+matches.join('|')+')\\s*$':'',true,false).draw();select.classList.toggle('is-filtered',!!select.value);});
            });
            const headers=api.columns().indexes().toArray(),actionIndex=headers.find(index=>/^actions?$/i.test(api.column(index).header().dataset.documentTitle||'')),viewIndex=headers.find(index=>/^view$/i.test(api.column(index).header().dataset.documentTitle||''));
            if(actionIndex!==undefined&&viewIndex!==undefined){api.rows().every(function(){const actionCell=api.cell(this.index(),actionIndex).node(),viewCell=api.cell(this.index(),viewIndex).node();const group=document.createElement('div');group.className='document-row-actions';while(actionCell.firstChild)group.append(actionCell.firstChild);while(viewCell.firstChild)group.append(viewCell.firstChild);actionCell.append(group);});api.column(viewIndex).visible(false,false);}
            table.querySelectorAll('tbody [data-toggle="dropdown"],tbody [data-document-full],tbody [data-toggle="modal"][data-target^="#viewModal"]').forEach(button=>{button.classList.add('document-icon-button');const menu=button.dataset.toggle==='dropdown';button.setAttribute('aria-label',menu?'Document actions':'View document');button.title=menu?'Document actions':'View document';button.innerHTML=menu?'<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>':'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';});
            const columnsMenu=document.createElement('details');columnsMenu.className='document-columns';const summary=document.createElement('summary');summary.textContent='Columns';summary.className='btn document-secondary';const columnOptions=document.createElement('div');columnOptions.className='document-column-options';headers.forEach(index=>{const column=api.column(index),title=column.header().dataset.documentTitle;if(!title||/^(s\.?\s*no\.?|#|view)$/i.test(title))return;const label=document.createElement('label'),input=document.createElement('input');input.type='checkbox';input.checked=column.visible();input.addEventListener('change',()=>column.visible(input.checked));const name=document.createElement('span');name.className='document-column-name';name.textContent=title;label.append(input,name);columnOptions.append(label);});columnsMenu.append(summary,columnOptions);toolbar.append(columnsMenu);
            const actionBar=document.createElement('div');actionBar.className='document-toolbar-actions';const meta=document.createElement('div');meta.className='document-table-meta';
            const metaControls=document.createElement('div');metaControls.className='document-meta-controls';const rowLabel=document.createElement('label');rowLabel.textContent='Rows';rowLabel.append(rows);metaControls.append(rowLabel);meta.append(metaControls);toolbar.after(meta);
            const exports=document.createElement('details');exports.className='document-columns document-export-menu';const exportLabel=document.createElement('summary');exportLabel.className='btn document-secondary';exportLabel.textContent='Export';const exportOptions=document.createElement('div');exportOptions.className='document-column-options';
            Array.from(toolbar.querySelectorAll(':scope>button')).filter(button=>button!==reset).forEach(button=>exportOptions.append(button));exports.append(exportLabel,exportOptions);
            const searchBox=document.createElement('label');searchBox.className='document-table-search';const searchIcon=document.createElementNS('http://www.w3.org/2000/svg','svg');searchIcon.setAttribute('viewBox','0 0 24 24');searchIcon.setAttribute('fill','none');searchIcon.setAttribute('stroke','currentColor');searchIcon.setAttribute('stroke-width','1.7');searchIcon.setAttribute('aria-hidden','true');searchIcon.innerHTML='<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>';searchBox.append(searchIcon,search);toolbar.replaceChildren(searchBox,actionBar);if(!governanceHub)actionBar.before(reset);actionBar.append(columnsMenu,exports);const tableActions=page.querySelector('[data-document-table-actions]');if(tableActions)actionBar.prepend(tableActions);actionBar.querySelectorAll('summary').forEach(decorateMenu);const bulk=page.querySelector('[data-document-bulk-actions]');if(bulk)actionBar.prepend(bulk);
            const selectionHeader=api.column(0).header();let selectPage=null;
            if(!selectionHeader.dataset.documentTitle&&table.querySelector('tbody input[name="id[]"]')){selectPage=document.createElement('input');selectPage.type='checkbox';selectPage.setAttribute('aria-label','Select all records on this page');selectionHeader.replaceChildren(selectPage);selectPage.addEventListener('click',event=>event.stopPropagation());selectPage.addEventListener('change',()=>{table.querySelectorAll('tbody input[name="id[]"]').forEach(input=>input.checked=selectPage.checked);syncBulk();});}
            function syncBulk(){const checks=Array.from(table.querySelectorAll('tbody input[name="id[]"]')),selected=checks.filter(input=>input.checked).length;if(selectPage){selectPage.checked=checks.length>0&&selected===checks.length;selectPage.indeterminate=selected>0&&selected<checks.length;}if(bulk){bulk.querySelectorAll('#edit,#del').forEach(button=>button.hidden=selected===0);bulk.querySelectorAll('#change,#delete').forEach(button=>{button.disabled=selected===0;button.title=selected?'Apply to selected records':'Select one or more master-list records first';});}}
            table.addEventListener('change',event=>{if(event.target.matches('input[name="id[]"]'))syncBulk();});
            reset.addEventListener('click',()=>{search.value='';wrapper.querySelectorAll('.cke-filter').forEach(input=>input.checked=false);wrapper.querySelectorAll('.document-category').forEach((button,index)=>button.setAttribute('aria-pressed',String(index===0)));api.search('').columns().search('');table.querySelectorAll('.document-column-filter').forEach(select=>{$(select).val('').trigger('change');});api.draw();});
            function decorate(){
                syncBulk();reset.hidden=!api.search()&&!api.columns().search().toArray().some(Boolean);
                api.rows({page:'current'}).nodes().toArray().forEach(row=>{
                    Array.from(row.cells).forEach(cell=>{
                        const text=cell.textContent.trim();
                        if (cell.querySelector('input,button,select,.badge,.document-stage,.document-id') || !text) return;
                        const index=api.cell(cell).index()?.column,title=index===undefined?'':api.column(index).header().dataset.documentTitle||api.column(index).header().textContent;
                        if (/^(requester name|prepared by|drafted by|responsible person)$/i.test(title)&&!cell.querySelector('.document-person')){const person=document.createElement('div');person.className='document-person';const avatar=document.createElement('span');avatar.className='document-avatar';avatar.setAttribute('aria-hidden','true');avatar.textContent=text.split(/\s+/).slice(0,2).map(part=>part[0]).join('').toUpperCase();const name=document.createElement('span');while(cell.firstChild)name.append(cell.firstChild);person.append(avatar,name);cell.append(person);}
                        if (/^(document|document name|document title)$/i.test(title))cell.classList.add('document-row-title');
                        if (/document (id|number|#)/i.test(title) && text.length<80) {const badge=document.createElement('span');badge.className='document-id';badge.textContent=text;if(!cell.querySelector('a'))cell.replaceChildren(badge);}
                        if (/^(draft|under review|pending|approved|rejected|released|active|obsolete|.*request (raised|approved|disapproved)|reviewed (ok|not ok))$/i.test(text)) {const badge=document.createElement('span');badge.className='badge '+(/reject|disapprov|not ok|obsolete/i.test(text)?'badge-danger':/approved|released|active|reviewed ok/i.test(text)?'badge-success':'badge-warning');badge.textContent=text;if(!cell.querySelector('a'))cell.replaceChildren(badge);}
                    });
                });
            }
            $(table).on('draw.dt',decorate);api.page.len(25).search(search.value.trim()).draw();decorate();
        });
    }
    function start(){
        document.querySelectorAll('.document-workspace').forEach(page=>{
            page.querySelectorAll('.dropdown-menu[id^="dropdownMenu"]').forEach(menu=>{
                menu.classList.add('document-action-menu');
                const trigger=page.querySelector('[id="'+menu.id.replace('dropdownMenu','drop')+'"]');
                if(trigger){menu.setAttribute('aria-labelledby',trigger.id);trigger.setAttribute('aria-haspopup','true');trigger.setAttribute('aria-expanded','false');}
                menu.querySelectorAll('.dropdown-item').forEach(item=>{
                    // Legacy menus used non-breaking spaces and inline colours for alignment.
                    Array.from(item.childNodes).filter(node=>node.nodeType===Node.TEXT_NODE).forEach(node=>{node.textContent=node.textContent.replace(/\u00a0/g,' ').replace(/\s+/g,' ');});
                    if(!item.querySelector('i')){const icon=document.createElement('i');icon.className='fa fa-sliders-h';icon.setAttribute('aria-hidden','true');item.prepend(icon);}
                    if(item.classList.contains('disabled-link')){
                        item.setAttribute('aria-disabled','true');item.setAttribute('tabindex','-1');item.removeAttribute('href');
                        item.title='Unavailable for your role or the current document stage.';
                    }
                });
                if(menu.querySelector('[aria-disabled="true"]')){const note=document.createElement('p');note.className='document-action-menu-note';note.textContent='Available actions depend on your role and the document stage.';menu.append(note);}
            });
            page.addEventListener('click',event=>{if(event.target.closest('.document-action-menu [aria-disabled="true"]')){event.preventDefault();event.stopImmediatePropagation();}},true);
            page.querySelectorAll('.modal').forEach(modal=>{page.append(modal);modal.classList.add('fade');modal.setAttribute('aria-hidden','true');if(!modal.querySelector('[data-dismiss="modal"]')){const close=document.createElement('button');close.type='button';close.className='close';close.setAttribute('data-dismiss','modal');close.setAttribute('aria-label','Close');close.textContent='×';modal.querySelector('.modal-header')?.append(close);}});
            page.querySelectorAll('[data-document-full]').forEach(trigger=>{const modal=page.querySelector(trigger.dataset.target);if(!modal||modal.querySelector('.document-modal-footer'))return;const footer=document.createElement('div');footer.className='document-modal-footer';const link=document.createElement('a');link.className='btn document-primary';link.href=trigger.dataset.documentFull;link.textContent='Open full record';footer.append(link);modal.querySelector('.modal-content')?.append(footer);});
            if(page.querySelector('[data-document-record-export]'))document.querySelectorAll('[onclick*=fnCovertTable]').forEach(button=>{button.closest('.input-group')?.setAttribute('hidden','');button.hidden=true;});
            page.querySelectorAll('.block-header').forEach(header=>{if(header.closest('.modal'))return;if(/Document Management/i.test(header.textContent)&&header.querySelector('.block-options')){const back=Array.from(header.querySelectorAll('a')).find(link=>/^back/i.test(link.textContent.trim()));if(back){back.className='btn document-secondary';back.removeAttribute('style');const actions=page.querySelector('.document-header-actions');Array.from(actions.querySelectorAll('a')).filter(a=>/^back/i.test(a.textContent.trim())).forEach(a=>a.remove());actions.append(back);}header.classList.add('document-legacy-heading');}});
            const old=JSON.parse(page.querySelector('[data-document-old-input]')?.textContent||'{}');
            if(Array.isArray(old.docu)&&old.docu.length>1){const first=page.querySelector('input[name^="docu[0]"]')?.closest('tr');if(first)old.docu.slice(1).forEach((item,offset)=>{const clone=first.cloneNode(true);clone.querySelectorAll('[name]').forEach(input=>{input.name=input.name.replace('docu[0]','docu['+(offset+1)+']');input.removeAttribute('id');});clone.querySelectorAll('button').forEach(button=>{button.removeAttribute('id');button.type='button';button.textContent='Remove';button.addEventListener('click',()=>clone.remove());});first.parentElement.append(clone);});}
            if(Array.isArray(old.docu)&&typeof window.i==='number')window.i=Math.max(window.i,old.docu.length-1);
            page.querySelectorAll('input[name],textarea[name],select[name]').forEach(input=>{if(input.closest('[data-document-section-editor]'))return;if(input.closest('[data-document-register-controls]')||input.form?.matches('[data-document-register-controls]')||input.type==='file'||input.type==='hidden'||input.readOnly)return;const keys=input.name.replace(/\]/g,'').split('[');let value=old;for(const key of keys){if(value===null||typeof value!=='object'||!(key in value))return;value=value[key];}if(input.type==='checkbox'||input.type==='radio')input.checked=Array.isArray(value)?value.includes(input.value):String(value)===input.value;else input.value=value??'';if(input.tagName==='SELECT'&&window.jQuery)window.jQuery(input).trigger('change');});
            if(window.jQuery?.fn.select2)window.jQuery(page).find('select.js-select2,select.js-select2-single').not('.select2-hidden-accessible').each(function(){window.jQuery(this).select2({width:'100%',multiple:this.multiple,placeholder:this.dataset.placeholder||'Select an option'});});
            page.querySelectorAll('input[type=file]').forEach(input=>{
                if(input.closest('.document-file-field,[data-content-upload]'))return;
                const box=document.createElement('div');box.className='document-file-field';input.before(box);box.append(input);const list=document.createElement('div');list.className='document-file-list';list.setAttribute('aria-live','polite');box.append(list);
                input.addEventListener('change',()=>{list.replaceChildren();Array.from(input.files).forEach(file=>{const item=document.createElement('span');item.textContent=file.name+' · '+Math.ceil(file.size/1024)+' KB';list.append(item);});});
            });
            page.querySelectorAll('form:not([hidden])').forEach(form=>{if(form.matches('[data-document-register-controls],[data-document-section-editor]'))return;if(!form.querySelector('.form-control,textarea'))return;if(form.matches('[data-document-comment-form],#comment_form,#reply_form')){form.classList.add('document-comment-form');const button=form.querySelector('button[type=submit]');if(button){button.className='btn document-primary';button.setAttribute('aria-label',form.id==='reply_form'?'Post reply':'Post comment');if(!button.querySelector('.document-comment-label')){const label=document.createElement('span');label.className='document-comment-label';label.textContent=form.id==='reply_form'?'Post reply':'Post comment';button.append(label);}}return;}form.classList.add('risk-module-form','document-module-form');if(!form.closest('.modal,[data-procedure-ai]')&&!form.querySelector('.cgbod-section-heading')){const heading=document.createElement('div');heading.className='cgbod-section-heading';const number=document.createElement('span');number.className='cgbod-section-number';number.textContent='01';const copy=document.createElement('div'),title=document.createElement('h2'),description=document.createElement('p');title.textContent=/review|approve|reject/i.test(page.dataset.documentPage)?'Review & decision':'Document details';description.textContent=/review|approve|reject/i.test(page.dataset.documentPage)?'Review the recorded information and complete the current workflow action.':'Complete the document information below. Required fields are marked with an asterisk.';copy.append(title,description);heading.append(number,copy);form.prepend(heading);}});
            page.querySelectorAll('.document-module-form .form-group[style*="width:"]').forEach(group=>{if(group.closest('table'))return;const parent=group.parentElement,groups=Array.from(parent.children).filter(child=>child.classList.contains('form-group'));if(groups.length<2)return;parent.classList.add('document-form-grid');groups.forEach(item=>{const width=parseFloat(item.style.width);item.style.width='';item.style.marginTop='';item.style.display='';if(width>90)item.style.gridColumn='1 / -1';});});
            page.querySelectorAll('[data-document-request-form]').forEach(form=>{const rows=form.querySelector('[data-document-request-rows]');let next=Math.max(...Array.from(rows.querySelectorAll('input[name]')).map(input=>Number(input.name.match(/docu\[(\d+)\]/)?.[1]||0)))+1;form.querySelector('[data-document-add-row]').addEventListener('click',()=>{if(rows.children.length>=100){alert('Add up to 100 documents at a time.');return;}const item=rows.firstElementChild.cloneNode(true),index=next++;item.querySelector('legend').textContent='Document '+(index+1);item.querySelectorAll('input').forEach(input=>{const oldId=input.id;input.id=oldId.replace(/-\d+$/,'-'+index);item.querySelector('[for="'+oldId+'"]').htmlFor=input.id;input.name=input.name.replace(/docu\[\d+\]/,'docu['+index+']');input.value='';});item.querySelector('[data-document-remove-row]').hidden=false;rows.append(item);item.querySelector('input').focus();});rows.addEventListener('click',event=>{if(event.target.closest('[data-document-remove-row]'))event.target.closest('.document-request-item').remove();});});
            page.querySelectorAll('.document-detail-actions').forEach(actions=>{const items=Array.from(actions.children).filter(item=>/^(PDF|Word|Excel|Print)$/.test(item.textContent.trim()));if(!items.length)return;const menu=document.createElement('details');menu.className='document-columns document-export-menu';const title=document.createElement('summary');title.className='btn document-secondary';title.textContent='Export';const options=document.createElement('div');options.className='document-column-options';items.forEach(item=>options.append(item));menu.append(title,options);actions.append(menu);});
            page.querySelectorAll('.modal').forEach(modal=>{if(modal.querySelector('form')||!/^viewModal/i.test(modal.id))return;modal.classList.add('risk-quick-view','document-record-preview');const content=modal.querySelector('.modal-content');if(!content)return;const body=document.createElement('div');body.className='modal-body';content.querySelectorAll('table').forEach(table=>{if(table.closest('form'))return;const section=document.createElement('section');section.className='rq-section';const facts=document.createElement('dl');facts.className='rq-facts rq-two';table.querySelectorAll('tr').forEach(row=>{const cells=Array.from(row.children);if(cells.length<2)return;const item=document.createElement('div'),term=document.createElement('dt'),value=document.createElement('dd');term.textContent=cells[0].textContent.trim();while(cells[1].firstChild)value.append(cells[1].firstChild);if(!value.textContent.trim()&&!value.querySelector('a,img,button'))value.textContent='Not recorded';item.append(term,value);if(/reason|description|requirement|remark/i.test(term.textContent))item.className='document-preview-wide';facts.append(item);});section.append(facts);body.append(section);table.remove();});if(body.children.length)content.querySelector('.modal-header')?.after(body);const title=modal.querySelector('.modal-title'),reference=Array.from(body.querySelectorAll('dl>div')).find(item=>/document (number|id|name)/i.test(item.querySelector('dt')?.textContent||''));if(title){title.id=title.id||modal.id+'-title';modal.setAttribute('aria-labelledby',title.id);title.textContent=reference?.querySelector('dd')?.textContent.trim()||'Document details';const label=document.createElement('span');label.className='document-eyebrow';label.textContent='DOCUMENT DETAILS';title.before(label);}const footer=content.querySelector('.modal-footer,.document-modal-footer');if(footer){footer.classList.add('modal-footer');footer.querySelectorAll('[data-dismiss=modal]').forEach(button=>{button.className='btn document-secondary';button.type='button';});}});
            page.querySelectorAll('.document-export-menu>summary,.document-columns>summary').forEach(decorateMenu);
            page.addEventListener('click',event=>{page.querySelectorAll('.document-columns[open]').forEach(menu=>{if(!menu.contains(event.target)||event.target.closest('.document-export-menu .document-column-options>:is(button,a)'))menu.open=false;});});
            page.addEventListener('keydown',event=>{if(event.key==='Escape'){page.querySelectorAll('.document-columns[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary').focus();});}});
            page.querySelectorAll('.document-columns').forEach(menu=>menu.addEventListener('toggle',()=>{if(menu.open)page.querySelectorAll('.document-columns[open]').forEach(other=>{if(other!==menu)other.open=false;});}));
            page.querySelectorAll('form table').forEach(table=>{if(table.closest('.document-form-table-scroll'))return;const scroll=document.createElement('div');scroll.className='document-form-table-scroll';table.before(scroll);scroll.append(table);});
            page.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{queueMicrotask(()=>{if(event.defaultPrevented||!form.checkValidity())return;const submit=form.querySelector('[type=submit]');if(submit&&form.enctype==='multipart/form-data'){form.querySelectorAll('.document-upload-status').forEach(note=>note.remove());const note=document.createElement('p');note.className='document-upload-status';note.setAttribute('role','status');note.textContent=Array.from(form.querySelectorAll('input[type=file]')).some(input=>input.files.length)?'Uploading and saving… Keep this page open.':'Saving…';submit.after(note);}});}));

        });
        enhanceTables();setTimeout(enhanceTables,300);
        if(window.jQuery){const $=window.jQuery;$(document).on('init.dt',enhanceTables);
            $(document).on('shown.bs.modal','.document-workflow-modal',function(){if(!$.fn.select2)return;const modal=this;$(modal).find('select').each(function(){const selected=$(this).val();if($(this).data('select2'))$(this).select2('destroy');$(this).select2({width:'100%',dropdownParent:$(modal),placeholder:this.dataset.placeholder||'Choose an option'}).val(selected).trigger('change.select2');});});
            $(document).on('shown.bs.dropdown','.document-workspace .dropdown,.document-workspace .btn-group',function(){const menu=this.querySelector('.dropdown-menu.show'),button=this.querySelector('[data-toggle=dropdown]'),root=this.closest('.document-workspace');if(!menu||!button||!this.closest('.document-table-scroll'))return;menu._documentParent=this;root.append(menu);menu.classList.add('document-floating-menu');const position=()=>{const a=button.getBoundingClientRect(),b=menu.getBoundingClientRect();menu.style.setProperty('--document-menu-left',Math.max(12,Math.min(a.right-b.width,innerWidth-b.width-12))+'px');menu.style.setProperty('--document-menu-top',Math.max(12,a.bottom+b.height+8>innerHeight?a.top-b.height-6:a.bottom+6)+'px');};position();menu._documentPosition=position;window.addEventListener('resize',position);window.addEventListener('scroll',position,true);});
            $(document).on('hidden.bs.dropdown',()=>document.querySelectorAll('.document-floating-menu').forEach(menu=>{window.removeEventListener('resize',menu._documentPosition);window.removeEventListener('scroll',menu._documentPosition,true);menu._documentParent?.append(menu);menu.classList.remove('document-floating-menu');}));
        }
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

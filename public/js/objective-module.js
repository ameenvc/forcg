(function () {
 'use strict';
 if(window.objectiveModuleReady)return;window.objectiveModuleReady=true;
 document.addEventListener('error',function(event){if(event.target.matches&&event.target.matches('.objective-person-avatar img'))event.target.remove();},true);
 function start() {
  document.body.classList.add('objective-module-active');
  document.querySelectorAll('[data-report-suggestion]').forEach(function(panel){
   var suggestion;try{suggestion=JSON.parse(panel.dataset.reportSuggestion);}catch(e){return;}
   var table=document.getElementById('frequencyTable'),feedback=panel.querySelector('[data-period-feedback]');if(!table)return;
   function openPeriod(){
    var rows=Array.from(table.tBodies[0].rows),row=rows.find(function(candidate){
     var period=candidate.querySelector('[name="'+suggestion.field+'[]"]'),year=suggestion.yearField?candidate.querySelector('[name="'+suggestion.yearField+'[]"]'):null;
     if(!period)return false;var text=period.value;
     return suggestion.field==='db_year'?text===suggestion.year:(!year||year.value===suggestion.year)&&(text.replaceAll(' ','')===suggestion.period.replaceAll(' ','')||text.replaceAll(' ','')===suggestion.period.split('/').pop().replaceAll(' ',''));
    });
    if(!row){
     var select=table.querySelector('select[name="'+suggestion.field+'[]"]');
     if(select&&!select.disabled&&Array.from(select.options).some(o=>o.value===suggestion.period)){
      select.value=suggestion.period;select.dispatchEvent(new Event('change',{bubbles:true}));row=select.closest('tr');
     }else{
      row=table.tBodies[0].insertRow();
      function input(cell,name,value,readonly){var field=document.createElement('input');field.className='form-control';field.name=name+'[]';field.value=value;field.readOnly=readonly;cell.append(field);return field;}
      input(row.insertCell(),'state',suggestion.state,true);
      var periodCell=row.insertCell();input(periodCell,suggestion.field,suggestion.period,true);
      if(suggestion.yearField){var year=input(periodCell,suggestion.yearField,suggestion.year,true);year.type='hidden';}
      input(row.insertCell(),'target','',false).required=true;
      input(row.insertCell(),'achieved','',false);
      var remove=document.createElement('button');remove.type='button';remove.className='btn objective-secondary';remove.textContent='Remove';remove.addEventListener('click',()=>row.remove());row.insertCell().append(remove);
     }
    }
    var target=row.querySelector('[name="target[]"]'),actual=row.querySelector('[name="achieved[]"]');
    if(panel.dataset.approvedTarget!==''&&target&&!target.value&&!row.querySelector('[data-use-approved-target]')){
     var use=document.createElement('button');use.type='button';use.dataset.useApprovedTarget='';use.className='btn objective-secondary';use.textContent='Use overall target';use.title='Use only if the approved overall target also applies to this period';target.parentElement.append(use);
     use.addEventListener('click',function(){target.value=panel.dataset.approvedTarget;target.dispatchEvent(new Event('input',{bubbles:true}));feedback.textContent='Overall target copied. Confirm it applies to this reporting period.';use.remove();});
    }
    row.scrollIntoView({block:'center'});if(actual)actual.focus({preventScroll:true});feedback.textContent='Period opened. Existing values are preserved; enter the measured actual.';
   }
   panel.querySelector('[data-open-next-period]').addEventListener('click',openPeriod);
  });

  // Normalize form labels without changing values, names, validation or submission handlers.
  document.querySelectorAll('.objective-module-form').forEach(function(form){
   var dateNames=['fromdate','todate','tardate'],dateLabels=['Start date','End date','Target date'],dateFields=dateNames.map(function(name){return form.querySelector('[name="'+name+'"]');});
   if(dateFields.every(Boolean)&&!form.querySelector('.objective-schedule')){
    var anchor=dateFields[2].closest('.row'),schedule=document.createElement('section'),heading=document.createElement('h3'),intro=document.createElement('p'),grid=document.createElement('div'),oldRows=new Set();
    schedule.className='objective-schedule';heading.textContent='Schedule & reporting period';intro.textContent='Set the work period and the deadline for achieving the target.';grid.className='objective-date-grid';schedule.append(heading,intro);
    if(anchor)anchor.after(schedule);else dateFields[2].closest('.form-group').before(schedule);
    var cycle=form.querySelector('.objective-cycle-fields');if(cycle)schedule.append(cycle);
    dateFields.forEach(function(field,index){var group=field.closest('.form-group'),row=group.closest('.row'),label=group.querySelector('label');if(row)oldRows.add(row);if(label){label.replaceChildren(document.createTextNode(dateLabels[index]));if(field.required){var star=document.createElement('span');star.className='text-danger';star.textContent=' *';label.append(star);}}group.classList.add('objective-date-field');grid.append(group);});schedule.append(grid);var frequency=form.querySelector('[name=frequency]:not([type=hidden])');if(frequency){var monitoring=frequency.closest('.form-group'),oldRow=monitoring.closest('.row');monitoring.classList.add('objective-monitoring-field');schedule.append(monitoring);if(oldRow&&!oldRow.querySelector('input,select,textarea,button')&&!oldRow.textContent.trim())oldRow.remove();}
    oldRows.forEach(function(row){if(!row.querySelector('input,select,textarea,button')&&!row.textContent.trim())row.remove();});
   }
   var peopleFields=['responsibility[]','reviewers[]','approver'].map(function(name){return form.querySelector('[name="'+name+'"]');});
   if(peopleFields.every(Boolean)&&!form.querySelector('.objective-people-grid')){
    var peopleGrid=document.createElement('div'),peopleRows=new Set();peopleGrid.className='objective-people-grid';var firstGroup=peopleFields[0].closest('.form-group');firstGroup.closest('.row').before(peopleGrid);
    peopleFields.forEach(function(field){var group=field.closest('.form-group');peopleRows.add(group.closest('.row'));peopleGrid.append(group);});
    peopleRows.forEach(function(row){if(row&&!row.querySelector('input,select,textarea,button')&&!row.textContent.trim())row.remove();});
   }
   var measureFields=['[name=baseline]','[name=otarget],[name=target]','select[name=unit]','[name=nature]','[name=span]'].map(function(selector){return form.querySelector(selector);});
   if(measureFields.every(Boolean)&&!form.querySelector('.objective-measurement-grid')){
    var measurement=document.createElement('div'),measureRows=new Set();measurement.className='objective-measurement-grid';var baselineGroup=measureFields[0].closest('.form-group');baselineGroup.closest('.row').before(measurement);
    measureFields.forEach(function(field,index){var group=field.closest('.form-group');measureRows.add(group.closest('.row'));if(index===4)group.classList.add('objective-duration-field');measurement.append(group);});
    measureRows.forEach(function(row){if(row&&!row.querySelector('input,select,textarea,button')&&!row.textContent.trim())row.remove();});
   }
   form.querySelectorAll('input:not([type=hidden]),select,textarea').forEach(function(field,index){
    if(!field.id) field.id='objective-field-'+index;
    var group=field.closest('.form-group'),label=group&&group.querySelector('label');
    if(label && !field.matches('[type=radio],[type=checkbox]')) label.htmlFor=field.id;

   });
  });
  if(window.jQuery){
   var $=window.jQuery;
   // Fixed menus escape the responsive table rather than being clipped at its last row.
   $(document).on('shown.bs.dropdown','.objective-row-actions',function(){
    var parent=this,menu=parent.querySelector('.dropdown-menu'),trigger=parent.querySelector('[data-toggle=dropdown]');if(!menu)return;
    var rect=trigger.getBoundingClientRect();parent._objectiveMenu=menu;menu.classList.add('objective-portal-menu');document.body.appendChild(menu);
    Object.assign(menu.style,{position:'fixed',transform:'none',top:'0',left:'0',willChange:'auto'});
    var box=menu.getBoundingClientRect();menu.style.left=Math.max(8,Math.min(innerWidth-box.width-8,rect.right-box.width))+'px';
    menu.style.top=(rect.bottom+box.height+8<=innerHeight?rect.bottom+6:Math.max(8,rect.top-box.height-6))+'px';
   });
   $(document).on('hidden.bs.dropdown','.objective-row-actions',function(){var menu=this._objectiveMenu;if(menu){menu.classList.remove('objective-portal-menu');menu.removeAttribute('style');this.appendChild(menu);delete this._objectiveMenu;}});
   window.addEventListener('resize',function(){$('.objective-row-actions>[data-toggle=dropdown][aria-expanded=true]').dropdown('hide');});
   $(document).on('click','.objective-quick-trigger,[data-performance-preview]',function(event){
    if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
    event.preventDefault();var trigger=this;if(trigger.getAttribute('aria-busy')==='true')return;
    trigger.setAttribute('aria-busy','true');
    $.getJSON(trigger.dataset.performancePreview||('/user/objectives/'+encodeURIComponent(trigger.dataset.recordId)+'/show')).done(function(data){
     if(!data.success||!data.view){location.href=trigger.href;return;}
     $('#objective-register-view').html(data.view);$('#objective-register-view .modal').modal('show');
    }).fail(function(){location.href=trigger.href;}).always(function(){trigger.removeAttribute('aria-busy');});
   });
   var assignment=document.querySelector('.objective-assignment-form');
   if(assignment){
    var assignmentKind,assignmentId,people=assignment.querySelector('select'),error=assignment.querySelector('[data-assignment-error]'),assignmentOptions=Array.from(assignment.querySelector('select').options).map(function(option){return option.cloneNode(true);});
    $(document).on('click','[data-objective-assignment]',function(){
     assignmentKind=this.dataset.objectiveAssignment;assignmentId=this.dataset.recordId;
     if($(people).data('select2'))$(people).select2('destroy');
     people.replaceChildren();people.multiple=assignmentKind==='reviewer';people.size=1;people.name=people.multiple?'reviewers[]':'approver';
     assignmentOptions.filter(function(option){return option.dataset[assignmentKind]==='1';}).forEach(function(option){people.append(option.cloneNode(true));});
     var chosen=(this.dataset.assigned||'').split(',');
     if(!people.multiple){var blank=document.createElement('option');blank.value='';blank.textContent='Choose an approver';blank.dataset.approver='1';people.prepend(blank);}
     Array.from(people.options).forEach(function(option){option.hidden=option.dataset[assignmentKind]!=='1';option.disabled=option.hidden;option.selected=!option.hidden&&chosen.includes(option.value);});
     if(window.riskRefreshChoice)window.riskRefreshChoice(people);
     assignment.querySelector('[data-assignment-help]').textContent=people.multiple?'Search and select one or more reviewers.':'Search and select one approver.';
     error.hidden=true;assignment.querySelector('[data-assignment-reference]').textContent=this.dataset.reference;
     document.getElementById('objective-assignment-title').textContent='Change '+(people.multiple?'reviewers':'approver');
     $('#objective-assignment-modal').modal('show');
    });
    assignment.addEventListener('submit',async function(event){
     event.preventDefault();var chosenPeople=Array.from(people.selectedOptions).filter(function(option){return !option.disabled&&option.value;});if(!chosenPeople.length){error.textContent='Choose '+(people.multiple?'at least one reviewer.':'an approver.');error.hidden=false;var widget=people.nextElementSibling;var focus=widget&&widget.querySelector('[tabindex]');(focus||people).focus();return;}
     var submit=assignment.querySelector('[type=submit]');submit.disabled=true;error.hidden=true;
     var data=new FormData();data.append('Oid',assignmentId);data.append(assignmentKind,Array.from(people.selectedOptions).filter(function(o){return !o.disabled&&o.value;}).map(function(o){return o.value;}).join(','));data.append('_token',assignment.querySelector('[name=_token]').value);
     try{var response=await fetch(assignment.dataset[assignmentKind+'Url'],{method:'POST',headers:{Accept:'application/json'},body:data});var result=await response.json();if(!response.ok||result.error){throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'The assignment could not be saved. Check your selection and try again.');}location.reload();}
     catch(failure){error.textContent=failure.message;error.hidden=false;submit.disabled=false;}
    });
   }
   $(document).on('click keydown','#objective-portfolio thead select,#objective-portfolio thead input,#objective-portfolio thead details',function(event){event.stopPropagation();});
   function objectiveRegisterTable(){return $.fn.dataTable&&$.fn.dataTable.isDataTable('#objective-portfolio')?$('#objective-portfolio').DataTable():null;}
   function updateRegisterInfo(){var table=objectiveRegisterTable(),info=document.querySelector('[data-objective-table-info]');if(!table||!info)return;var page=table.page.info();info.textContent=page.recordsDisplay+' of '+page.recordsTotal+' objectives in this view';}
   function initializeRegisterTools(){var table=objectiveRegisterTable();if(!table)return;if(!table.state.loaded())table.page.len(25).draw(false);var search=document.getElementById('objective-register-search'),rows=document.getElementById('objective-register-rows');if(search)search.value=table.search();if(rows)rows.value=table.page.len();updateRegisterInfo();}
   $(document).on('init.dt',function(event,settings){if(settings.nTable.id==='objective-portfolio')initializeRegisterTools();});
   $(document).on('draw.dt',function(event,settings){if(settings.nTable.id==='objective-portfolio')updateRegisterInfo();});
   initializeRegisterTools();
   var registerSearch=document.getElementById('objective-register-search'),registerRows=document.getElementById('objective-register-rows');
   if(registerSearch)registerSearch.addEventListener('input',function(){var table=objectiveRegisterTable();if(table)table.search(this.value).draw();});
   if(registerRows)registerRows.addEventListener('change',function(){var table=objectiveRegisterTable();if(table)table.page.len(Number(this.value)).draw();});
   $(document).on('change','[data-objective-column]',function(){var table=objectiveRegisterTable();if(!table){this.checked=!this.checked;return;}table.column(Number(this.dataset.objectiveColumn)).visible(this.checked);});
   document.querySelectorAll('[data-objective-decision]').forEach(function(decision){
    var proposal=decision.closest('form')?.querySelector('[data-objective-proposal]');
    if(!proposal)return;
    function syncProposal(){proposal.required=Boolean(decision.querySelector('input[value="1"]:checked'));}
    decision.addEventListener('change',syncProposal);
    syncProposal();
   });
   document.querySelectorAll('[data-objective-target-date]').forEach(function(input){
    if(window.flatpickr)window.flatpickr(input,{dateFormat:'Y-m-d',altInput:true,altFormat:'d-M-Y',disableMobile:true});
   });
   $(document).on('click','[data-objective-detail-excel]',function(){
    var template=document.getElementById('objective-detail-export');
    if(template)window.CGBODExportBranding?.excel(template.innerHTML,{title:'Objective details'});
   });
   $(document).on('click','[data-objective-analysis-export]',async function(){
    var template=document.getElementById('objective-analysis-export');
    var scope=document.querySelector('#objective-overview-year-toolbar .module-analysis-date')?.textContent.trim();
    if(this.dataset.objectiveAnalysisExport==='excel'){
     window.CGBODExportBranding?.excel(template.innerHTML,{title:'Objective analysis',scope:scope});
     return;
    }
    this.disabled=true;
    try{
     if (!window.PptxGenJS) {
      await new Promise((resolve,reject) => {
       const script=document.createElement('script');
       script.src=template.dataset.pptxSrc;
       script.onload=resolve;
       script.onerror=reject;
       document.head.append(script);
      });
     }
     var slides=new window.PptxGenJS();
     slides.layout='LAYOUT_WIDE';
     JSON.parse(template.dataset.charts || '[]').filter(chart => chart.values.some(value => value > 0)).forEach(chart => {
      const slide = slides.addSlide();
      slide.addText(chart.title, {x: .5, y: .25, w: 12.3, h: .4, fontSize: 22, bold: true, color: '223653'});
      if (scope) slide.addText(scope, {x: .5, y: .72, w: 12.3, h: .35, fontSize: 11, color: '526B88'});
      slide.addChart(slides.ChartType.bar, [{name: 'Objectives', labels: chart.labels, values: chart.values}], {
       x: .55, y: 1.25, w: 12.1, h: 5.7, barDir: 'bar', catAxisLabelPos: 'low', valAxisMinVal: 0,
       chartColors: ['5668B1'], showLegend: false, showValue: true, dataLabelPosition: 'outEnd',
       dataLabelFormatCode: '0', dataLabelColor: '223653', showCatName: false, showTitle: false
      });
     });
     template.content.querySelectorAll('table').forEach(function(table){
      var slide=slides.addSlide();
      slide.addText(table.caption.textContent.trim(),{x:0.5,y:0.25,w:12.3,h:0.4,fontSize:22,bold:true});
      slide.addText(scope||'',{x:0.5,y:0.72,w:12.3,h:0.45,fontSize:11});
      var rows=Array.from(table.rows,function(row){return Array.from(row.cells,function(cell){return cell.textContent.trim();});});
      slide.addTable(rows,{x:0.5,y:1.3,w:12.3,fontSize:11,margin:0.08,autoPage:true,autoPageRepeatHeader:true,autoPageSlideStartY:0.5,border:{color:'DCE3F0',pt:0.5}});
     });
     await slides.writeFile({fileName:'Objective-analysis.pptx'});
    }catch(error){window.alert('PowerPoint export failed. Please try again.');}
    finally{this.disabled=false;}
   });
   $(document).on('click','[data-objective-register-export]',function(){
    var table=objectiveRegisterTable();if(!table)return;
    var indices=table.columns().indexes().toArray().filter(function(index){return !table.column(index).header().hasAttribute('data-no-export')&&table.column(index).visible();});
    function plain(value){var node=document.createElement('div');node.innerHTML=String(value??'').replace(/<\/(div|small|strong|span|a|p)>/gi,'$& ');return node.textContent.replace(/\s+/g,' ').trim();}
    function escaped(value){value=plain(value);if(/^[=+@-]/.test(value))value="'"+value;return '"'+value.replace(/"/g,'""')+'"';}
    var rows=[indices.map(function(index){var header=table.column(index).header();return header.dataset.exportLabel||header.querySelector('select option[value=""]')?.textContent||header.textContent;})];
    table.rows({search:'applied',order:'applied'}).data().toArray().forEach(function(row){rows.push(indices.map(function(index){return row[index];}));});
    if(this.dataset.objectiveRegisterExport==='excel'){
     var exportTable=document.createElement('table');
     rows.forEach(function(row){var line=exportTable.insertRow();row.forEach(function(value){line.insertCell().textContent=plain(value);});});
     window.CGBODExportBranding?.excel(exportTable.outerHTML,{title:'Objective register'});
     return;
    }
    var csv=rows.map(function(row){return row.map(escaped).join(',');}).join('\r\n'),url=URL.createObjectURL(new Blob(['\ufeff'+(window.CGBODExportBranding?.csvPrefix()||'')+csv],{type:'text/csv;charset=utf-8;'})),link=document.createElement('a');link.href=url;link.download='objectives.csv';link.click();setTimeout(function(){URL.revokeObjectURL(url);},1000);
   });
   var stage='';
   if($.fn.dataTable && document.querySelector('#tabledata')){
    $.fn.dataTable.ext.search.push(function(settings,data,index){if(settings.nTable.id!=='tabledata'||!settings.nTable.closest('.objective-module-page'))return true;var row=settings.aoData[index].nTr;return !stage || row.dataset.objectiveStatus===stage;});
    document.querySelectorAll('[data-objective-stage]').forEach(function(button){button.addEventListener('click',function(){stage=button.dataset.objectiveStage;document.querySelectorAll('[data-objective-stage]').forEach(function(item){item.setAttribute('aria-pressed',String(item===button));});if($.fn.dataTable.isDataTable('#tabledata'))$('#tabledata').DataTable().draw();});});
   }
   $('.objective-module-page').on('init.dt' ,function(event,settings){
    var table=new $.fn.dataTable.Api(settings);
    if(settings.nTable.id==='tabledata') table.column(1).visible(false,false);
    table.settings()[0].oLanguage.sInfo='Showing _START_–_END_ of _TOTAL_ entries';
    table.settings()[0].oLanguage.sInfoEmpty='Showing 0 entries';
    table.draw(false);
   });
   $(document).on('shown.bs.modal',function(event){
    if(!event.target.matches('.objective-ai-modal')) return;
    var form=document.querySelector('.objective-module-form');
    var title=form&&form.querySelector('[name=objectives]');
    var concern=document.getElementById('objective-ai-concern');
    if(!concern.value && title) concern.value=title.value;
   });
  }
  function normalizeResultInputs(){document.querySelectorAll('.objective-results-form input[name="target[]"],.objective-results-form input[name="achieved[]"]').forEach(function(input,index){input.id='objective-period-value-'+index;input.type='number';input.step='any';input.setAttribute('aria-label',input.name==='target[]'?'Period target':'Period actual');});}
  normalizeResultInputs();var periodTable=document.getElementById('frequencyTable');if(periodTable)new MutationObserver(normalizeResultInputs).observe(periodTable,{childList:true,subtree:true});
  document.addEventListener('click',function(event){
   if(!event.target.closest('[data-performance-export]'))return;
   var table=document.querySelector('.objective-performance-table');if(!table)return;
   var csv=Array.from(table.rows).map(function(row){return Array.from(row.cells).map(function(cell){var value=cell.textContent.trim();if(/^[=+@-]/.test(value)&&!/^[-+]?\d+(\.\d+)?$/.test(value))value="'"+value;return '"'+value.replace(/"/g,'""')+'"';}).join(',');}).join('\r\n');
   var url=URL.createObjectURL(new Blob(['\ufeff'+(window.CGBODExportBranding?.csvPrefix()||'')+csv],{type:'text/csv;charset=utf-8;'})),link=document.createElement('a');link.href=url;link.download='objective-performance.csv';link.click();setTimeout(function(){URL.revokeObjectURL(url);},1000);
  });
  var recordNavigation=document.querySelector('.objective-record-navigation');
  if(recordNavigation){
   var recordLinks=Array.from(recordNavigation.querySelectorAll('a')),recordScheduled=false;
   function updateRecordNavigation(){recordScheduled=false;var header=document.getElementById('page-header'),top=header&&/fixed|sticky/.test(getComputedStyle(header).position)?Math.max(0,Math.min(header.getBoundingClientRect().bottom,180)):0;recordNavigation.style.top=top+'px';var offset=top+recordNavigation.offsetHeight+14,active=0,nearest=-Infinity;recordLinks.forEach(function(link,index){var section=document.getElementById(link.hash.slice(1));if(!section)return;section.style.scrollMarginTop=offset+'px';var sectionTop=section.getBoundingClientRect().top;if(sectionTop<=offset+24&&sectionTop>nearest){active=index;nearest=sectionTop;}});recordLinks.forEach(function(link,index){if(index===active)link.setAttribute('aria-current','location');else link.removeAttribute('aria-current');});}
   function scheduleRecordNavigation(){if(!recordScheduled){recordScheduled=true;requestAnimationFrame(updateRecordNavigation);}}
   window.addEventListener('scroll',scheduleRecordNavigation,{passive:true});window.addEventListener('resize',scheduleRecordNavigation);new ResizeObserver(scheduleRecordNavigation).observe(recordNavigation);updateRecordNavigation();
  }
  var scopeDepartment=document.getElementById('objective-scope-department');
  if(scopeDepartment)scopeDepartment.addEventListener('change',function(){var form=this.form;if(form){form.querySelectorAll('input[name=division],input[name=area]').forEach(function(field){field.remove();});var division=form.querySelector('select[name=division]');if(division)division.value='';}});
  var search=document.getElementById('objective-department-search'),departmentScope=document.getElementById('objective-department-scope');
  function filterDepartments(){
   var visible=0,scope=departmentScope?departmentScope.value:'all',term=search?search.value.toLowerCase().trim():'';
   document.querySelectorAll('[data-objective-department]').forEach(function(card){
    var matches=card.dataset.objectiveDepartment.includes(term);
    if(scope==='active')matches=matches&&Number(card.dataset.count)>0;
    if(scope==='attention')matches=matches&&Number(card.dataset.attention)>0;
    card.hidden=!matches;if(matches)visible++;
   });
   var empty=document.getElementById('objective-department-empty');if(empty)empty.hidden=visible>0;
  }
  if(search)search.addEventListener('input',filterDepartments);
  if(departmentScope)departmentScope.addEventListener('change',filterDepartments);
  if(search||departmentScope)filterDepartments();
  document.querySelectorAll('.objective-cycle-fields').forEach(function(group){
   var tracking=group.querySelector('[name=cycle_tracking]'),year=group.querySelector('[name=objective_cycle_year]'),preview=group.querySelector('[data-cycle-dates]');
   function update(){if(!tracking||!year)return;var annual=tracking.value==='annual';year.disabled=!annual;year.required=annual;(year.closest('.form-group')||year.parentElement).hidden=!annual;if(!annual){preview.textContent='This objective follows its start and end dates; no annual reporting year is needed.';return;}var y=Number(year.value),month=Math.max(1,Math.min(12,Number(group.dataset.cycleStartMonth)||1));if(!Number.isInteger(y)||y<1900||y>9998){preview.textContent='Enter the year in which the reporting cycle starts.';return;}var format=new Intl.DateTimeFormat(undefined,{day:'numeric',month:'short',year:'numeric',timeZone:'UTC'});preview.textContent='Cycle: '+format.format(new Date(Date.UTC(y,month-1,1)))+' – '+format.format(new Date(Date.UTC(y+1,month-1,0)));}
   if(tracking)tracking.addEventListener('change',update);if(year)year.addEventListener('input',update);if(tracking&&tracking.form)tracking.form.addEventListener('reset',function(){setTimeout(update,0);});update();
  });
  document.querySelectorAll('.objective-module-form').forEach(function(form){var carry=form.querySelector('[name=objective_carry_forward]'),note=form.querySelector('[name=objective_carry_note]'),state=form.querySelector('[name=objective_lifecycle]');if(!carry||!note||!state)return;function syncCarry(){var open=state.value==='open';carry.disabled=!open;if(!open)carry.checked=false;note.required=open&&carry.checked;}carry.addEventListener('change',syncCarry);state.addEventListener('change',syncCarry);syncCarry();});
  document.querySelectorAll('[data-objective-cycle-year-filter]').forEach(function(field){field.addEventListener('input',function(){var period=field.form.querySelector('[name=period]');if(period)period.value='all';});});
  var modal=document.getElementById('objective-ai-modal');if(!modal)return;
  var output=document.getElementById('objective-ai-results'),status=document.getElementById('objective-ai-status');
  var picker=document.getElementById('objective-ai-record');if(picker)picker.addEventListener('change',function(){if(picker.value)document.getElementById('objective-ai-concern').value=JSON.parse(picker.selectedOptions[0].dataset.fields).objectives;output.replaceChildren();status.textContent='';});
  var labels={objectives:'Objective name',description:'Description',methodology:'Methodology',resources:'Resources'};
  function fields(){
   var result={},form=document.querySelector('.objective-module-form');
   var picker=document.getElementById('objective-ai-record');if(picker&&picker.value){try{return JSON.parse(picker.selectedOptions[0].dataset.fields);}catch(error){return {};}}
   if(form) ['objectives','description','baseline','otarget','unit','nature','tardate','methodology','resources','responsibility','frequency','department'].forEach(function(name){
    var field=form.querySelector('[name="'+name+'"],[name="'+name+'[]"]');
    if(!field)return;
    result[name]=field.tagName==='SELECT'?Array.from(field.selectedOptions).filter(function(o){return o.value && !o.disabled && !/^(choose|select)\b/i.test(o.text.trim());}).map(function(o){return name==='nature'||name==='frequency'?o.value:o.text;}).join(', '):field.value;
   });
   else document.querySelectorAll('[data-objective-ai-field]').forEach(function(el){var text=el.textContent.trim();result[el.dataset.objectiveAiField]=/^(Not recorded|Not assigned|Not reported)$/.test(text)?'':text;});
   if(form&&result.unit==='Other'){var other=form.querySelector('[name=otherunit]');result.unit=other?other.value:'';}
   return result;
  }
  function render(data){
   output.replaceChildren();
   var summary=document.createElement('p');summary.textContent=data.notice+' '+data.summary;output.appendChild(summary);
   Object.keys(labels).forEach(function(name){
    if(!data.draft||!data.draft[name])return;
    var card=document.createElement('section');card.className='objective-ai-field';
    var title=document.createElement('h3');title.textContent=labels[name];card.appendChild(title);
    var value=document.createElement('p');value.textContent=data.draft[name];card.appendChild(value);
    var field=document.querySelector('.objective-module-form [name="'+name+'"]');
    if(field&&!field.readOnly&&!field.disabled){var button=document.createElement('button');button.type='button';button.className='btn objective-secondary';button.textContent='Use this suggestion';button.onclick=function(){if(field.value.trim()&&field.value!==data.draft[name]&&!window.confirm('Replace the current '+labels[name].toLowerCase()+'?'))return;field.value=data.draft[name];field.dispatchEvent(new Event('input',{bubbles:true}));field.dispatchEvent(new Event('change',{bubbles:true}));button.textContent='Applied';};card.appendChild(button);}
    output.appendChild(card);
   });
   var card=document.createElement('section');card.className='objective-ai-field';var h=document.createElement('h3');h.textContent='Checks & next steps';card.appendChild(h);var list=document.createElement('ul');(data.checks||[]).forEach(function(item){var li=document.createElement('li');li.textContent=item;list.appendChild(li);});card.appendChild(list);output.appendChild(card);
  }
  function localChecklist(context){
   var checks=[];var names={objectives:'clear intended outcome',baseline:'verified baseline',otarget:'measurable numeric target',unit:'measurement unit',tardate:'target date',methodology:'measurement and delivery method',responsibility:'accountable person',frequency:'reporting frequency'};
   Object.keys(names).forEach(function(key){if(!String(context.fields[key]||'').trim())checks.push('Add a '+names[key]+'.');});
   checks.push('Confirm the baseline, target and actual result use the same scope and unit.');
   return {notice:'Local checklist — no AI model called.',summary:'Review the missing details and validate evidence before submission.',draft:{},checks:checks};
  }
  modal.querySelectorAll('[data-objective-ai]').forEach(function(button){button.addEventListener('click',async function(){
   var concern=document.getElementById('objective-ai-concern').value.trim();
   if(concern.length<3){status.textContent='Describe the objective in at least three characters.';document.getElementById('objective-ai-concern').focus();return;}
   var context={action:button.dataset.objectiveAi,concern:concern,fields:fields()};
   if(modal.dataset.enabled!=='true'){render(localChecklist(context));status.textContent='Checklist ready.';return;}
   var buttons=modal.querySelectorAll('[data-objective-ai]');buttons.forEach(function(b){b.disabled=true;});status.textContent='Preparing suggestions…';output.replaceChildren();
   try{var response=await fetch(modal.dataset.endpoint,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':(document.querySelector('meta[name=csrf-token]')||{}).content||''},body:JSON.stringify(context)});var data=await response.json();if(!response.ok)throw new Error(data.message||'Unable to prepare suggestions. Please try again.');render(data);status.textContent='Ready for your review.';}
   catch(error){status.textContent=error.message||'Unable to prepare suggestions. Please try again.';}
   finally{buttons.forEach(function(b){b.disabled=false;});}
  });});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
}());

/* Branded exports for the full analysis, selected graphs, or one graph. */
(function(){'use strict';
 const page=document.querySelector('[data-audit-pptx-library]');if(!page)return;
 const status=page.querySelector('[data-audit-export-status]'),button=document.getElementById('audit-analysis-export');let busy=false,library;
 const scope=()=>page.querySelector('[data-audit-export-scope]').textContent.replace(/\s+/g,' ').trim()+(page.dataset.auditTrendRange?' Trends: '+page.dataset.auditTrendRange+'.':'');
 const branding=()=>window.CGBODExportBranding?.data||{};
 const definitions=()=>{
  const charts=window.auditAnalysisVisibleCharts?window.auditAnalysisVisibleCharts():Array.from(page.querySelectorAll('[data-audit-analysis-charts]')).reduce((all,node)=>all.concat(JSON.parse(node.textContent)),[]);
  const currentRating=page.querySelector('[data-audit-rating-chart]')?.dataset.auditRatingChart;
  if(!currentRating)return charts;
  const rating=JSON.parse(currentRating);
  return charts.map(chart=>chart.id===rating.id?rating:chart);
 };
 const selected=()=>Array.from(page.querySelectorAll('[data-audit-chart-select]:checked')).filter(box=>!box.closest('[data-audit-finding-mode][hidden]')).map(box=>box.dataset.auditChartSelect);
 const metrics=()=>{const summary=Array.from(page.querySelectorAll('[data-audit-summary-metric]'));return summary.length?summary.map(node=>[node.dataset.auditSummaryMetric,node.dataset.auditSummaryCount]):Array.from(page.querySelectorAll('.audit-analysis-kpis>a')).map(node=>[node.querySelector('span').textContent.trim(),node.querySelector('strong').textContent.trim()]);};
 const individual=page.querySelector('[data-audit-single-chart]');
 const notify=(message,id)=>{
  if(id&&individual){status.hidden=true;individual.querySelector('[data-audit-single-chart-status]').textContent=message;return;}
  status.hidden=false;status.textContent=message;
 };
 const quote=value=>'"'+String(value??'').replace(/^(?:[\u0000-\u0020]*[=+@-]|[\t\r\n])/u,"'$&").replace(/"/g,'""')+'"';
 function download(blob,name){const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download=name;document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);}
 function syncSelection(){const ids=selected();page.querySelectorAll('[data-audit-chart-panel]').forEach(panel=>panel.classList.toggle('is-export-selected',ids.includes(panel.dataset.auditChartPanel)));const count=page.querySelector('[data-audit-chart-selection-count]');if(count)count.textContent=ids.length?ids.length+' graph'+(ids.length===1?'':'s')+' selected · Export analysis will include only these graphs':'No selection · export includes the full analysis';const label=button.querySelector('[data-audit-export-label]');if(label)label.textContent=ids.length?'Export selected ('+ids.length+')':'Export';button.setAttribute('aria-label',ids.length?'Export '+ids.length+' selected audit graph'+(ids.length===1?'':'s'):'Export Audit Overview');}
 page.querySelectorAll('[data-audit-chart-select]').forEach(box=>box.addEventListener('change',syncSelection));
 page.querySelectorAll('[data-audit-charts-select]').forEach(control=>control.addEventListener('click',()=>{page.querySelectorAll('[data-audit-chart-select]').forEach(box=>box.checked=control.dataset.auditChartsSelect==='all'&&!box.closest('[data-audit-finding-mode][hidden]'));syncSelection();}));syncSelection();
 function csv(list,only){
  const brand=branding(),rows=[['Company',brand.name||''],['Company logo',brand.url||''],[only?'Selected internal audit graphs':'Internal audit analysis'],['Scope',scope()]];
  if(!only){rows.push([],['Current finding status','Count'],...metrics());page.querySelectorAll('.audit-analysis-surface>.audit-panel>.audit-table-scroll>table').forEach(table=>{rows.push([],[table.closest('.audit-panel').querySelector('h2')?.textContent||'Summary']);table.querySelectorAll('tr').forEach(row=>rows.push(Array.from(row.cells).map(cell=>cell.querySelector('.audit-analysis-bar')?.getAttribute('aria-label')||cell.textContent.trim())));});}
  list.forEach(chart=>{rows.push([],[chart.title],[chart.note],['Department / period',...chart.series.map(series=>series.label)]);chart.labels.forEach((label,index)=>rows.push([label,...chart.series.map(series=>series.data[index]??0)]));});
  download(new Blob(['\ufeff'+rows.map(row=>row.map(quote).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}),only?'internal-audit-selected-graphs.csv':'internal-audit-analysis.csv');
 }
 function load(){if(window.PptxGenJS)return Promise.resolve();if(!library)library=new Promise((resolve,reject)=>{const script=document.createElement('script');script.src=page.dataset.auditPptxLibrary;script.onload=()=>window.PptxGenJS?resolve():reject(Error('PowerPoint library unavailable'));script.onerror=()=>{script.remove();reject(Error('PowerPoint library unavailable'));};document.head.appendChild(script);}).catch(error=>{library=null;throw error;});return library;}
 async function pptx(list,only){
  await load();const book=new window.PptxGenJS(),brand=branding(),context=scope();book.layout='LAYOUT_WIDE';book.author=brand.name||'cgbod';book.company=brand.name||'';book.title='Internal audit analysis';book.subject=context;book.lang='en-GB';let count=0;
  function slide(title,note){const sheet=book.addSlide();sheet.background={color:'FFFFFF'};sheet.addText(title,{x:.55,y:.35,w:12.2,h:.55,fontSize:24,bold:true,color:'263B60',fit:'shrink',margin:0});sheet.addText(context,{x:.55,y:1,w:12.2,h:.5,fontSize:11,color:'526478',fit:'shrink',margin:0});if(note)sheet.addText(note,{x:.55,y:6.45,w:12.2,h:.36,fontSize:9,color:'526478',fit:'shrink',margin:0});if(brand.logo){const ratio=Math.min(.8/(brand.width||1),.35/(brand.height||1));sheet.addImage({data:brand.logo,x:.55,y:7,w:(brand.width||1)*ratio,h:(brand.height||1)*ratio});}sheet.addText((brand.name||'')+' · Internal audit analysis',{x:brand.logo?1.5:.55,y:7.05,w:10,h:.2,fontSize:9,color:'526478',margin:0});sheet.addText(String(++count),{x:12,y:7.05,w:.7,h:.2,align:'right',fontSize:9,color:'526478',margin:0});return sheet;}
  if(!only){const overview=slide('Internal audit analysis','Current finding statuses for the selected creation-year population. Workflow groups may overlap.');overview.addTable([['Finding status','Count'],...metrics()],{x:.55,y:1.85,w:12.2,h:3.7,fontSize:16,color:'263B60',border:{pt:1,color:'DAE2ED'},rowH:.5,margin:.12});}
  list.forEach(chart=>{if(!chart.labels.length||!chart.series.length){slide(chart.title,chart.note).addText('No matching or dated records for this graph.',{x:.7,y:3,w:11.8,h:1,fontSize:18,color:'526478'});return;}
   for(let offset=0;offset<chart.labels.length;offset+=20){const labels=chart.labels.slice(offset,offset+20),sheet=slide(chart.title+(chart.labels.length>20?' · '+(offset+1)+'–'+(offset+labels.length):''),chart.note);sheet.addChart(chart.type==='line'?book.ChartType.line:chart.type==='doughnut'?book.ChartType.doughnut:book.ChartType.bar,chart.series.map(series=>({name:series.label,labels,values:series.data.slice(offset,offset+20)})),{x:.55,y:1.75,w:12.2,h:4.45,chartColors:['4969D8','C34A63','279078','AA720D','8A62C1','33849F','6E798E'],showLegend:true,legendPos:'b',legendFontSize:10,catAxisLabelFontSize:10,valAxisLabelFontSize:10,valAxisMinVal:0,showBorder:false,showShadow:false,showValue:!['line','doughnut'].includes(chart.type),showMarker:chart.type==='line',catAxisLineShow:false,valAxisLineShow:false,valGridLine:{color:'E1E7F0',width:.5}});}
  });await book.writeFile({fileName:only?'internal-audit-selected-graphs.pptx':'internal-audit-analysis.pptx'});
 }
 async function png(data){
  if(!window.Chart)throw Error('The graph is not ready. Try again once it has loaded.');const findingConfig=data.id.startsWith('findings-overview-')&&window.auditFindingChartConfig;const original=Object.values(Chart.instances).find(chart=>(chart.canvas||chart.chart?.canvas)?.id===data.id);if(!findingConfig&&!original)throw Error('No graph is available to copy. Use its CSV data instead.');
  const brand=branding(),canvas=document.createElement('canvas');canvas.width=1200;canvas.height=620;canvas.setAttribute('data-theme-preserve','true');let graph;
  try{
   graph=findingConfig?new Chart(canvas,findingConfig(data)):new Chart(canvas,{type:original.config.type,plugins:window.overviewBarValues ? [window.overviewBarValues] : [],data:{labels:data.labels.slice(),datasets:original.data.datasets.map((series,index)=>({label:series.label,data:series.data.slice(),borderColor:series.borderColor,backgroundColor:series.backgroundColor,fill:series.fill,borderWidth:original.config.type==='line'?series.borderWidth:0,hoverBorderWidth:0,borderSkipped:false,lineTension:0,pointRadius:series.pointRadius,maxBarThickness:72,hidden:!original.isDatasetVisible(index)}))},options:{responsive:false,maintainAspectRatio:false,devicePixelRatio:1,animation:{duration:0},legend:{position:'bottom',labels:{fontColor:'#293d61',fontSize:18,boxWidth:16}},scales:{xAxes:[{ticks:{beginAtZero:original.config.type==='horizontalBar',precision:0,fontColor:'#293d61',fontSize:17,autoSkip:false},gridLines:{display:false}}],yAxes:[{ticks:{autoSkip:false,beginAtZero:original.config.type!=='horizontalBar',precision:0,fontColor:'#293d61',fontSize:17},gridLines:{color:'#e0e6ee'}}]},tooltips:{enabled:false}}});graph.update(0);
   let logo;if(brand.logo){logo=await new Promise((resolve,reject)=>{const img=new Image();img.onload=()=>resolve(img);img.onerror=()=>reject(Error('The company logo could not be embedded. Please retry.'));img.src=brand.logo;});}
   const output=document.createElement('canvas');output.width=1200;const ctx=output.getContext('2d');
   function lines(text,font,width){ctx.font=font;const result=[];let current='';String(text||'').split(/\s+/).forEach(word=>{if(current&&ctx.measureText(current+' '+word).width>width){result.push(current);current=word;}else current=current?current+' '+word:word;});if(current)result.push(current);return result;}
   const title=lines(data.title,'600 30px Arial',1120),context=lines(scope(),'18px Arial',1120),notes=lines(data.note,'17px Arial',1120),company=lines(brand.name||'Internal audit analysis','600 21px Arial',logo?900:1120);const header=40+Math.max(logo?55:0,company.length*26)+30+title.length*38+context.length*25+20;output.height=header+620+notes.length*24+58;
   ctx.fillStyle='#fff';ctx.fillRect(0,0,output.width,output.height);let y=40;const lineText=(items,font,color,x,lineHeight)=>{ctx.font=font;ctx.fillStyle=color;items.forEach(text=>{ctx.fillText(text,x,y);y+=lineHeight;});};
   if(logo){const scale=Math.min(140/logo.naturalWidth,55/logo.naturalHeight);ctx.drawImage(logo,40,23,logo.naturalWidth*scale,logo.naturalHeight*scale);}lineText(company,'600 21px Arial','#293d61',logo?205:40,26);y=Math.max(y,logo?85:y)+20;lineText(title,'600 30px Arial','#233b60',40,38);y+=6;lineText(context,'18px Arial','#526478',40,25);y+=20;ctx.drawImage(canvas,0,y,1200,620);y+=642;lineText(notes,'17px Arial','#526478',40,24);
   return await new Promise((resolve,reject)=>output.toBlob(blob=>blob?resolve(blob):reject(Error('Image export could not finish.')),'image/png'));
  }finally{if(graph)graph.destroy();}
 }
 async function word(list,only){
  const images=[];for(const chart of list){let image=null;if(chart.labels.length&&chart.series.length){const blob=await png(chart);image=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(Error('Chart image could not be read.'));reader.readAsDataURL(blob);});}images.push({id:chart.id,image});}
  const filters=JSON.parse(page.dataset.auditWordFilters||'{}'),response=await fetch(page.dataset.auditWordUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''},body:JSON.stringify({...filters,only,trend_range:Number(page.querySelector('[data-audit-trend-years]')?.value||0),charts:images})});
  if([401,419].includes(response.status))throw Error('Your session expired. Refresh and sign in again before exporting.');if(!response.ok){let message='Word export could not finish. Try fewer graphs or refresh the page.';try{message=(await response.json()).message||message;}catch(e){}throw Error(message);}if(!response.headers.get('content-type')?.includes('wordprocessingml.document'))throw Error('The server did not return a Word document. Refresh the page before retrying.');download(await response.blob(),only?'internal-audit-selected-graphs.docx':'internal-audit-analysis.docx');
 }
 function print(list,only){delete page.dataset.auditPrintSelection;if(only){page.dataset.auditPrintSelection='true';const ids=list.map(chart=>chart.id);page.querySelectorAll('[data-audit-chart-panel]').forEach(panel=>panel.classList.toggle('is-print-selected',ids.includes(panel.dataset.auditChartPanel)));}page.querySelector('[data-audit-print-scope]').textContent=scope();window.print();}
 window.addEventListener('afterprint',()=>{delete page.dataset.auditPrintSelection;page.querySelectorAll('.is-print-selected').forEach(panel=>panel.classList.remove('is-print-selected'));});
 async function run(format,list,only,id){
  if(busy)return;busy=true;const controls=[button,...page.querySelectorAll('[data-audit-analysis-export],[data-audit-chart-action],[data-audit-chart-select],[data-audit-charts-select],[data-audit-trend-years],[data-audit-single-chart] select')].map(control=>[control,control.disabled]);controls.forEach(([control])=>control.disabled=true);button.setAttribute('aria-busy','true');notify('Preparing '+(only?list.length+' selected graph'+(list.length===1?'':'s'):'analysis')+'…',id);
  try{if(format==='csv')csv(list,only);else if(format==='pptx')await pptx(list,only);else if(format==='word')await word(list,only);else if(format==='png')download(await png(list[0]),'internal-audit-'+list[0].id+'.png');else if(format==='copy'){if(!navigator.clipboard?.write||!window.ClipboardItem)throw Error('Clipboard image copying is unavailable here. Use PNG to download this graph.');await navigator.clipboard.write([new ClipboardItem({'image/png':png(list[0])})]);}else print(list,only);notify(format==='copy'?'Graph copied with company branding and the current scope.':format==='print'?'Print view prepared.':(only?list.length+' selected graph'+(list.length===1?'':'s'):'Analysis')+' exported with the displayed scope.',id);
  }catch(error){notify(format==='copy'?'The graph could not be copied. Check clipboard permission, or use PNG to download it.':error.message||'Export could not finish. Please retry.',id);}finally{controls.forEach(([control,disabled])=>control.disabled=disabled);button.removeAttribute('aria-busy');busy=false;}
 }
 page.querySelectorAll('[data-audit-analysis-export]').forEach(action=>action.addEventListener('click',()=>{const ids=selected(),list=definitions().filter(chart=>!ids.length||ids.includes(chart.id));run(action.dataset.auditAnalysisExport,list,!!ids.length);}));
 if(individual){
  const picker=individual.querySelector('select');
  const actions=individual.querySelectorAll('[data-audit-chart-action]');
  const syncIndividual=()=>actions.forEach(action=>{
   action.disabled=!picker.value||(action.dataset.auditChartAction!=='csv'&&picker.selectedOptions[0]?.dataset.hasChart!=='true');
  });
  picker.addEventListener('change',()=>{
   individual.querySelector('[data-audit-single-chart-status]').textContent='';
   syncIndividual();
  });
  actions.forEach(action=>action.addEventListener('click',()=>{
   const chart=definitions().find(chart=>chart.id===picker.value);
   if(chart)run(action.dataset.auditChartAction,[chart],true,chart.id);
  }));
  syncIndividual();
 }
})();

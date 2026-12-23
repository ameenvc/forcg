(function(){
 'use strict';
 function findingConfig(data, ink, exported = false) {
  const dark = !exported && document.documentElement.dataset.riskTheme === 'dark';
  const gauge = data.id === 'findings-overview-closure';
  const ring = data.type === 'doughnut';
  const horizontal = data.type === 'horizontalBar';
  const colors = dark ? ['#a2b2ff','#63cfb9','#df9a8e','#b48ef2'] : ['#5668b1','#197665','#9b4239','#8173aa'];
  let datasets = data.series.map((series, index) => ({
   label: series.label, data: series.data, fill: false, lineTension: 0,
   borderColor: ring ? (dark ? '#24283a' : '#fff') : colors[index % colors.length],
   backgroundColor: gauge ? [colors[1], dark ? '#4c5269' : '#e4dde7']
    : ring ? series.data.map((_, i) => colors[i % colors.length])
    : colors[index % colors.length],
   borderWidth: data.type === 'line' ? 2.5 : (ring ? 1 : 0),
   borderDash: data.type === 'line' && index === 1 ? [5,3] : [],
   pointRadius: data.type === 'line' ? 3 : undefined, maxBarThickness: 32
  }));
  if (data.pareto) {
   datasets[0].backgroundColor = data.id.endsWith('overdue') ? colors[2] : colors[3];
   datasets.unshift({type:'line',label:'Cumulative share',data:data.pareto,yAxisID:'share',borderColor:colors[0],
    backgroundColor:colors[0],fill:false,lineTension:0,borderWidth:2.5,pointRadius:3});
  }
  const fontFamily = getComputedStyle(document.body).fontFamily;
  const ticks = {fontColor:ink,fontFamily,fontSize:11};
  const grid = {color:dark ? '#3b4862' : '#e0e6ef'};
  const xTicks = {...ticks,beginAtZero:horizontal,precision:0,minRotation:0,maxRotation:0,
   autoSkip:!data.pareto,maxTicksLimit:7};
  if (data.pareto) {
   xTicks.callback = value => {
    const label = String(value);
    const words = label.split(/\s+/);
    if (label.length <= 12) return label;
    if (words.length === 2 && words.every(word=>word.length<=12)) return words;
    return label.slice(0,11)+'…';
   };
  }
  const scales = {
   xAxes:[{display:!ring,ticks:xTicks,gridLines:{display:horizontal}}],
   yAxes:[{display:!ring,ticks:{...ticks,beginAtZero:!horizontal,precision:0,maxTicksLimit:6},gridLines:grid}]
  };
  if (data.pareto) scales.yAxes.push({id:'share',position:'right',ticks:{...ticks,min:0,max:100,stepSize:25,callback:value=>value+'%'},gridLines:{drawOnChartArea:false}});
  return {
   type:data.type, plugins:window.overviewBarValues ? [window.overviewBarValues] : [], data:{labels:data.labels,datasets},
   options:{responsive:!exported,maintainAspectRatio:false,animation:{duration:0},
    ...(gauge ? {rotation:-Math.PI,circumference:Math.PI} : {}),cutoutPercentage:gauge ? 84 : 68,
    legend:{display:!gauge&&data.series.length>0,position:'bottom',reverse:!!data.pareto,
     labels:{...ticks,usePointStyle:true,boxWidth:8,padding:14}},
    scales,tooltips:{mode:ring?'nearest':'index',intersect:ring,callbacks:{label:(item, config)=>{
     const series=config.datasets[item.datasetIndex];
     if (ring) return config.labels[item.index]+': '+series.data[item.index];
     return series.label+': '+(series.yAxisID==='share' ? item.yLabel+'%' : horizontal ? item.xLabel : item.yLabel);
    }}}}
  };
 }
 window.auditFindingChartConfig = data => findingConfig(data, '#293d61', true);
 function start(){
  const source=document.querySelectorAll('[data-audit-analysis-charts]');if(!source.length||!window.Chart)return;
  const palette=['#4969d8','#c34a63','#279078','#aa720d','#8a62c1','#33849f','#6e798e'];
  const charts=[];const originals=new Map();let definitions;try{definitions=Array.from(source).reduce((all,node)=>all.concat(JSON.parse(node.textContent)),[]);}catch(e){return;}
  function text(){return getComputedStyle(document.querySelector('.audit-workspace')).getPropertyValue('--au-ink').trim()||'#293d61';}
  definitions.forEach(data=>{originals.set(data.id,JSON.parse(JSON.stringify(data)));const canvas=document.getElementById(data.id);if(!canvas)return;
   if(data.id.startsWith('findings-overview-')) {
    const chart=new Chart(canvas,findingConfig(data,text()));
    charts.push(chart);
    return;
   }
   const horizontal=['findings-open-due','findings-open-types','findings-all-types','findings-progress','findings-timing','findings-awaiting','audit-nc'].includes(data.id);
   const stacked=['findings-progress','findings-timing','findings-open-types','findings-all-types'].includes(data.id);
   const wrap=value=>{const words=String(value).split(/\s+/),lines=[];let line='';words.forEach(word=>{if(line&&(line+' '+word).length>28){lines.push(line);line=word;}else line=line?line+' '+word:word;});if(line)lines.push(line);return lines;};
   const chart=new Chart(canvas,{type:horizontal?'horizontalBar':data.type,plugins:window.overviewBarValues ? [window.overviewBarValues] : [],data:{labels:data.labels,datasets:data.series.map((s,i)=>({label:s.label,data:s.data,borderColor:palette[i%palette.length],backgroundColor:data.type==='line'?palette[i%palette.length]:palette[i%palette.length]+'99',fill:false,borderWidth:data.type==='line'?2.5:0,hoverBorderWidth:data.type==='line'?2.5:0,borderSkipped:false,pointRadius:3,pointHoverRadius:5,lineTension:0,maxBarThickness:24,categoryPercentage:.76,barPercentage:.85}))},options:{responsive:true,maintainAspectRatio:false,animation:{duration:matchMedia('(prefers-reduced-motion: reduce)').matches?0:200},legend:{position:'bottom',labels:{fontColor:text(),boxWidth:9,fontSize:10,padding:8}},scales:{xAxes:[{stacked,ticks:horizontal?{beginAtZero:true,precision:0,fontColor:text(),fontSize:10,maxTicksLimit:6}:{fontColor:text(),fontSize:10,autoSkip:true,maxTicksLimit:6},gridLines:{display:horizontal}}],yAxes:[{stacked,ticks:horizontal?{fontColor:text(),fontSize:10,autoSkip:true,maxTicksLimit:6,callback:wrap}:{beginAtZero:true,precision:0,fontColor:text(),fontSize:10,maxTicksLimit:6},gridLines:{display:!horizontal,color:'rgba(128,145,170,.18)'}}]},tooltips:{mode:'index',intersect:false}}});charts.push(chart);
  });
  const activeDefinitions = () => definitions.filter(data => {
   const panel = document.querySelector('[data-audit-chart-panel="'+data.id+'"]');
   return !panel?.matches('[data-audit-finding-mode][hidden]');
  });
  window.auditAnalysisVisibleCharts = activeDefinitions;
  document.querySelectorAll('[data-audit-finding-switch]').forEach(section => {
   const panels = [...section.querySelectorAll('[data-audit-finding-mode]')];
   const buttons = [...section.querySelectorAll('[data-audit-finding-view]')];
   buttons.forEach(button => button.addEventListener('click', () => {
    const current = panels.find(panel => !panel.hidden);
    const next = panels.find(panel => panel.dataset.auditFindingMode === button.dataset.auditFindingView);
    if (!next || next === current) return;
    const previousBox = current?.querySelector('[data-audit-chart-select]');
    const nextBox = next.querySelector('[data-audit-chart-select]');
    if (previousBox) {
     nextBox.checked = previousBox.checked;
     previousBox.checked = false;
    }
    panels.forEach(panel => { panel.hidden = panel !== next; });
    buttons.forEach(control => control.setAttribute('aria-pressed', String(control === button)));
    const chart = charts.find(item => item.canvas?.id === next.dataset.auditChartPanel);
    if (chart) { chart.resize(); chart.update(0); }
    nextBox.dispatchEvent(new Event('change'));
   }));
  });
  const range=document.querySelector('[data-audit-trend-years]'),scope=document.querySelector('[data-audit-trend-scope]');
  function applyTrendRange(){
   const span=Number(range?.value||0),monthly=['findings-months','findings-closure-months'];
   const years=definitions.filter(d=>monthly.includes(d.id)).flatMap(d=>originals.get(d.id).series.map(s=>Number(s.label))).filter(Number.isFinite);
   const annual=originals.get('findings-years');if(annual)years.push(...annual.labels.map(Number).filter(Number.isFinite));
   const latest=years.length?Math.max(...years):null,first=latest===null?null:(span?latest-span+1:Math.min(...years));
   const label=latest===null?'No dated findings':(first===latest?String(latest):first+'–'+latest);
   if(scope)scope.textContent=label+' · based on the latest recorded year';
   definitions.forEach(data=>{
    if(!monthly.includes(data.id)&&data.id!=='findings-years')return;
    const base=originals.get(data.id);data.labels=base.labels.slice();data.series=JSON.parse(JSON.stringify(base.series));
    if(first!==null&&span){if(monthly.includes(data.id))data.series=data.series.filter(series=>Number(series.label)>=first);else{const indices=base.labels.map((year,i)=>Number(year)>=first?i:-1).filter(i=>i>=0);data.labels=indices.map(i=>base.labels[i]);data.series=data.series.map(series=>({...series,data:indices.map(i=>series.data[i])}));}}
    data.note=base.note+' Displayed years: '+label+'.';
    const chart=charts.find(chart=>chart.canvas.id===data.id);if(chart){chart.data.labels=data.labels;chart.data.datasets=data.series.map(series=>{const original=base.series.findIndex(s=>s.label===series.label),color=palette[(monthly.includes(data.id)?Number(series.label):original)%palette.length];return {label:series.label,data:series.data,borderColor:color,backgroundColor:color,fill:false,borderWidth:2.5,pointRadius:3,pointHoverRadius:5,lineTension:0};});chart.update(0);}
    const panel=document.querySelector('[data-audit-chart-panel="'+data.id+'"]'),table=panel?.querySelector('.audit-chart-data table');
    if(table){const head=document.createElement('tr');['Period',...data.series.map(series=>series.label)].forEach(label=>{const cell=document.createElement('th');cell.scope='col';cell.textContent=label;head.append(cell);});table.tHead.replaceChildren(head);table.tBodies[0].replaceChildren();data.labels.forEach((label,i)=>{const row=table.tBodies[0].insertRow(),heading=document.createElement('th');heading.scope='row';heading.textContent=label;row.append(heading);data.series.forEach(series=>row.insertCell().textContent=series.data[i]??0);});}
    const note=panel?.querySelector('.audit-chart-context p');if(note)note.textContent=data.note;
   });
   window.auditAnalysisVisibleCharts=activeDefinitions;
   document.querySelector('.audit-analysis-page')?.setAttribute('data-audit-trend-range',label);
  }
  if(range){range.addEventListener('change',applyTrendRange);applyTrendRange();}
  new MutationObserver(()=>charts.forEach(c=>{const color=text();
   const data=definitions.find(item=>item.id===c.canvas?.id);
   if(data?.id.startsWith('findings-overview-')){
    const config=findingConfig(data,color);
    c.data.datasets.forEach((series,index)=>{
     series.backgroundColor=config.data.datasets[index].backgroundColor;
     series.borderColor=config.data.datasets[index].borderColor;
    });
    c.options.scales.yAxes[0].gridLines.color=config.options.scales.yAxes[0].gridLines.color;
    c.options.scales.yAxes.forEach(axis=>{axis.ticks.fontColor=color;});
   }
   c.options.legend.labels.fontColor=color;c.options.scales.xAxes[0].ticks.fontColor=color;c.options.scales.yAxes[0].ticks.fontColor=color;c.update(0);})).observe(document.documentElement,{attributes:true,attributeFilter:['data-risk-theme']});
  let printDetails=[],printing=false;window.addEventListener('beforeprint',()=>{if(!printing){printDetails=Array.from(document.querySelectorAll('.audit-chart-data')).filter(n=>!n.open);printing=true;}printDetails.forEach(n=>n.open=true);charts.forEach(c=>{const canvas=c.canvas||c.chart?.canvas;if(canvas&&!canvas.hasAttribute('data-theme-preserve')){canvas.dataset.auditPrintPreserve='true';canvas.setAttribute('data-theme-preserve','true');}c.options.legend.labels.fontColor='#293d61';c.options.scales.xAxes[0].ticks.fontColor='#293d61';c.options.scales.yAxes[0].ticks.fontColor='#293d61';c.update(0);c.resize();});});window.addEventListener('afterprint',()=>{printDetails.forEach(n=>n.open=false);printDetails=[];printing=false;charts.forEach(c=>{const canvas=c.canvas||c.chart?.canvas;if(canvas?.dataset.auditPrintPreserve){canvas.removeAttribute('data-theme-preserve');delete canvas.dataset.auditPrintPreserve;}const color=text();c.options.legend.labels.fontColor=color;c.options.scales.xAxes[0].ticks.fontColor=color;c.options.scales.yAxes[0].ticks.fontColor=color;c.update(0);c.resize();});});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

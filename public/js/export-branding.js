/* Shared company identity for browser exports. CSV carries a logo link; document formats embed it. */
(function(){'use strict';
 const source=document.getElementById('company-export-branding');if(!source||window.CGBODExportBranding)return;
 let data;try{data=JSON.parse(source.textContent);}catch(error){return;}
 const quote=value=>'"'+String(value??'').replace(/^[=+@\-\t\r]/,"'$&").replace(/"/g,'""')+'"';
 const csvPrefix=()=>[["Company",data.name],["Company logo",data.url||'']].map(row=>row.map(quote).join(',')).join('\r\n')+'\r\n';
 function html(content){
  if(String(content).includes('data-export-brand-header'))return content;
  const header=document.createElement('table');header.setAttribute('data-export-brand-header','true');header.style.cssText='width:100%;border-bottom:2px solid #6964ba;margin-bottom:16px;font-family:Arial,sans-serif';
  const row=header.insertRow(),logo=row.insertCell(),name=row.insertCell();logo.style.width='140px';
  if(data.logo){const image=document.createElement('img');image.src=data.logo;image.alt='Company logo';image.style.cssText='max-width:120px;max-height:50px';logo.append(image);}name.textContent=data.name;name.style.cssText='font-size:18px;font-weight:bold;padding:12px';
  return /<body\b[^>]*>/i.test(content)?String(content).replace(/<body\b[^>]*>/i,match=>match+header.outerHTML):header.outerHTML+content;
 }
 let exporting=false;
 async function generate(content,format,options={}){
  if(exporting)return false;exporting=true;
  try{
   const doc=new DOMParser().parseFromString(content,'text/html');const rows=Array.from(doc.querySelectorAll('table tr')).map(row=>Array.from(row.cells).map(cell=>cell.textContent.trim()));
   const title=(options.title||document.querySelector('h1')?.textContent||document.title||'Company export').trim().slice(0,190);
   const response=await fetch(data.spreadsheetUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},body:JSON.stringify({title,rows,format,scope:options.scope})});
   if(!response.ok){const error=await response.json().catch(()=>({}));throw Error(error.message||'The document could not be generated.');}
   const blob=await response.blob(),url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download=title.replace(/[^a-z0-9_-]+/gi,'-')+({word:'.docx',excel:'.xlsx',pdf:'.pdf'}[format]);document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
  }catch(error){window.alert(error.message||'Export failed. Please try again.');}finally{exporting=false;}return false;
 }
 const excel=(content,options)=>generate(content,'excel',options),word=(content,options)=>generate(content,'word',options);
 const pdf=(content,options)=>generate(content,'pdf',options);
 window.CGBODExportBranding={data,csvPrefix,html,excel,word,pdf};
 const parse=xml=>new DOMParser().parseFromString(xml,'application/xml'),serialize=doc=>new XMLSerializer().serializeToString(doc);
 const ss='http://schemas.openxmlformats.org/spreadsheetml/2006/main',rel='http://schemas.openxmlformats.org/package/2006/relationships',officeRel='http://schemas.openxmlformats.org/officeDocument/2006/relationships';

 function brandWorkbook(zip,files){
  if(!files.sheet||files.sheet.includes('company-brand'))return;
  const sheet=parse(files.sheet);if(sheet.querySelector('drawing'))return; // Preserve existing drawings rather than replace them.
  const shift=value=>String(value).replace(/(\$?[A-Z]+\$?)(\d+)/g,(_,col,row)=>col+(Number(row)+3));
  sheet.querySelectorAll('row').forEach(row=>row.setAttribute('r',Number(row.getAttribute('r'))+3));
  sheet.querySelectorAll('c[r]').forEach(cell=>cell.setAttribute('r',shift(cell.getAttribute('r'))));
  sheet.querySelectorAll('mergeCell[ref],dimension[ref],autoFilter[ref]').forEach(node=>node.setAttribute('ref',shift(node.getAttribute('ref'))));
  const dimension=sheet.querySelector('dimension');if(dimension){let end=dimension.getAttribute('ref').split(':').pop();end=end.replace(/^([AB])(\d+)$/,'C$2');dimension.setAttribute('ref','A1:'+end);}
  const rows=sheet.querySelector('sheetData');const row=sheet.createElementNS(ss,'row');row.setAttribute('r','1');row.setAttribute('ht','30');row.setAttribute('customHeight','1');
  const cell=sheet.createElementNS(ss,'c');cell.setAttribute('r','C1');cell.setAttribute('t','inlineStr');const inline=sheet.createElementNS(ss,'is'),text=sheet.createElementNS(ss,'t');text.textContent=data.name;inline.append(text);cell.append(inline);row.append(cell);rows.prepend(row);
  const drawing=sheet.createElementNS(ss,'drawing');drawing.setAttributeNS(officeRel,'r:id','rIdCompanyBrand');sheet.documentElement.append(drawing);
  const relations=parse(files.rels||'<Relationships xmlns="'+rel+'"/>'),relation=relations.createElementNS(rel,'Relationship');relation.setAttribute('Id','rIdCompanyBrand');relation.setAttribute('Type',officeRel+'/drawing');relation.setAttribute('Target','../drawings/company-brand.xml');relations.documentElement.append(relation);
  const match=/^data:(image\/(?:png|jpeg|gif));base64,(.+)$/.exec(data.logo||'');if(!match)return;
  const ext=match[1]==='image/jpeg'?'jpg':match[1].split('/')[1];
  const scale=Math.min(110/(data.width||110),50/(data.height||50)),cx=Math.round((data.width||110)*scale*9525),cy=Math.round((data.height||50)*scale*9525);
  const drawingXml='<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="'+cx+'" cy="'+cy+'"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Company logo"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip xmlns:r="'+officeRel+'" r:embed="rIdLogo"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';
  const types=parse(files.types),root=types.documentElement,ns=root.namespaceURI;
  if(!Array.from(root.children).some(node=>node.getAttribute('Extension')===ext)){const type=types.createElementNS(ns,'Default');type.setAttribute('Extension',ext);type.setAttribute('ContentType',match[1]);root.append(type);}
  const type=types.createElementNS(ns,'Override');type.setAttribute('PartName','/xl/drawings/company-brand.xml');type.setAttribute('ContentType','application/vnd.openxmlformats-officedocument.drawing+xml');root.append(type);
  zip.file('xl/worksheets/sheet1.xml',serialize(sheet));zip.file('xl/worksheets/_rels/sheet1.xml.rels',serialize(relations));zip.file('xl/drawings/company-brand.xml',drawingXml);
  zip.file('xl/drawings/_rels/company-brand.xml.rels','<Relationships xmlns="'+rel+'"><Relationship Id="rIdLogo" Type="'+officeRel+'/image" Target="../media/company-brand.'+ext+'"/></Relationships>');zip.file('xl/media/company-brand.'+ext,match[2],{base64:true});zip.file('[Content_Types].xml',serialize(types));
  if(files.workbook){const workbook=parse(files.workbook);workbook.querySelectorAll('definedName').forEach(node=>{node.textContent=node.textContent.replace(/(!)(.+)$/,(_,bang,range)=>bang+shift(range));});zip.file('xl/workbook.xml',serialize(workbook));}
 }
 function patchZip(Zip){
  if(!Zip?.prototype||Zip.prototype.companyBrandReady||!data.logo)return;const proto=Zip.prototype;proto.companyBrandReady=true;
  const paths={sheet:'xl/worksheets/sheet1.xml',rels:'xl/worksheets/_rels/sheet1.xml.rels',types:'[Content_Types].xml',workbook:'xl/workbook.xml'};
  if(proto.generateAsync){const original=proto.generateAsync;proto.generateAsync=async function(){if(this.file(paths.sheet)){const files={};await Promise.all(Object.entries(paths).map(async([key,path])=>{files[key]=this.file(path)?await this.file(path).async('string'):'';}));brandWorkbook(this,files);}return original.apply(this,arguments);};}
  if(proto.generate){const original=proto.generate;proto.generate=function(){const entry=this.file(paths.sheet);if(entry?.asText){const files={};Object.entries(paths).forEach(([key,path])=>files[key]=this.file(path)?.asText()||'');brandWorkbook(this,files);}return original.apply(this,arguments);};}
 }
 function install(){
  const printHeader=document.querySelector('.company-print-brand');if(printHeader&&document.body.firstElementChild!==printHeader)document.body.prepend(printHeader);
  const $=window.jQuery,buttons=$?.fn?.dataTable?.ext?.buttons;if(!buttons)return;
  for(const key of ['csvHtml5','excelHtml5','pdfHtml5','print']){
   const definition=buttons[key];if(!definition||definition.companyBrandReady)continue;definition.companyBrandReady=true;const original=definition.action;
   definition.action=function(event,dt,node,configuration){const config=Object.assign({},configuration),customize=config.customize;
    if(key==='csvHtml5')config.customize=function(csv){return csvPrefix()+(customize?customize.apply(this,arguments):csv);};
    if(key==='excelHtml5'){const message=config.messageTop;config.messageTop=function(){return [data.name,typeof message==='function'?message.apply(this,arguments):message].filter(Boolean).join('\n');};patchZip(window.JSZip||$.fn.dataTable.Buttons.jszip?.());}
    if(key==='pdfHtml5')config.customize=function(doc){if(customize)customize.apply(this,arguments);doc.content.unshift({columns:[data.logo?{image:data.logo,fit:[110,48],width:120}:{text:'',width:0},{text:data.name,bold:true,fontSize:15,margin:[8,10,0,10]}],margin:[0,0,0,16]});};
    if(key==='print')config.customize=function(win){if(customize)customize.apply(this,arguments);const header=win.document.createElement('div');header.style.cssText='display:flex;align-items:center;gap:20px;padding-bottom:14px;border-bottom:2px solid #6964ba;margin-bottom:18px';if(data.logo){const image=win.document.createElement('img');image.src=data.logo;image.style.cssText='max-width:120px;max-height:50px';image.alt='Company logo';header.append(image);}const name=win.document.createElement('strong');name.textContent=data.name;name.style.fontSize='18px';header.append(name);win.document.body.prepend(header);};
    return original.call(this,event,dt,node,config);
   };
  }
 }
 install();if(window.jQuery)jQuery(document).on('preInit.dt.companyBrand',install);document.addEventListener('DOMContentLoaded',install);document.addEventListener('load',event=>{if(event.target.tagName==='SCRIPT')install();},true);window.addEventListener('load',install);
})();

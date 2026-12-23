/* Keep legacy unit submission values while presenting one searchable catalogue. */
(function(){'use strict';
var catalogue={
'General':['%','No sign','count','items','units','points','ratio','score','index','ppm','ppb'],
'Time':['seconds','minutes','hours','days','weeks','months','years','person-hours','working days'],
'Mass & materials':['mg','g','kg','tonnes','kg/unit','kg/product','kg/person','tonnes/year'],
'Energy':['J','kJ','W','Wh','kWh','MWh','GWh','MJ','GJ','kW','MW','kWh/unit','kWh/tonne','kWh/m²','kWh/person'],
'Water & volume':['mL','L','m³','L/day','m³/day','L/unit','m³/tonne','L/person'],
'Emissions & waste':['kg CO₂e','t CO₂e','kg CO₂e/unit','t CO₂e/tonne','kg CO₂e/kWh','kg waste','tonnes waste','kg waste/unit'],
'Distance & area':['mm','cm','m','km','m²','hectares','km/unit','tonne-km'],
'Finance':['USD','EUR','GBP','AED','SAR','INR','BDT','PKR','QAR','OMR','KWD','BHD','CNY','JPY','SGD','MYR','AUD','CAD','CHF','ZAR','USD/unit','cost/unit','cost/tonne','cost/hour','currency units'],
'Operations & people':['units/hour','units/day','units/person','defects','defects/million','incidents','incidents/million hours','employees','training hours','training hours/person','customers','complaints','audits','projects'],
'Other measures':['°C','°F','K','Pa','kPa','MPa','bar','psi','dB','dBA','pH','mg/L','g/L','µg/m³','mg/m³','% RH','V','A','Hz','lux','rpm','m/s','L/min','m³/hour','kg/hour','tonnes/hour']};
function start(){document.querySelectorAll('.objective-workspace select[name=unit]').forEach(function(source){
if(source.dataset.unitCatalogue)return;source.dataset.unitCatalogue='true';
var form=source.form,other=form&&form.querySelector('[name=otherunit]');if(!other)return;
var box=other.closest('#otherunit')||other.parentElement,picker=document.createElement('select'),busy=false;
picker.className='form-control objective-unit-picker';picker.id=(source.id||'objective-unit')+'-catalogue';picker.setAttribute('aria-label','Measurement unit');picker.disabled=source.disabled;picker.required=!source.disabled;source.required=false;picker.dataset.nativeSelect='true';
picker.add(new Option('Choose a measurement unit',''));
Object.keys(catalogue).forEach(function(group){var node=document.createElement('optgroup');node.label=group;catalogue[group].forEach(function(unit){node.appendChild(new Option(unit==='No sign'?'Number (no unit)':unit,unit));});picker.appendChild(node);});picker.add(new Option('Other — enter a custom unit','__custom__'));
Array.from(source.labels||[]).forEach(function(label){label.htmlFor=picker.id;});source.after(picker);source.classList.add('objective-unit-source');
if(window.jQuery&&window.jQuery(source).data('select2'))window.jQuery(source).select2('destroy');
function sync(){if(busy)return;var raw=source.value,value=['','0','none'].includes(raw)?'':raw==='2'?'%':raw==='3'?'No sign':raw==='4'?(other.value.trim()||'__custom__'):raw;
if(value&&!Array.from(picker.options).some(function(o){return o.value===value;}))picker.add(new Option(value,value));picker.value=value;other.required=picker.value==='__custom__'||raw==='4';box.style.display=picker.value==='__custom__'?'':'none';if(window.jQuery)window.jQuery(picker).trigger('change.select2');}
picker.addEventListener('change',function(){busy=true;var unit=picker.value,code=unit===''?'':unit==='%'?'2':unit==='No sign'?'3':'4';if(!Array.from(source.options).some(function(o){return o.value===code;}))source.add(new Option(code==='2'?'%':code==='3'?'No sign':'Other',code));source.value=code;source.dispatchEvent(new Event('change',{bubbles:true}));if(unit!=='__custom__')other.value=code==='4'?unit:'';other.dispatchEvent(new Event('input',{bubbles:true}));other.required=code==='4';box.style.display=unit==='__custom__'?'':'none';busy=false;});
source.addEventListener('change',function(){if(!busy)setTimeout(sync,0);});if(window.jQuery)window.jQuery(source).on('change.unitCatalogue',function(){if(!busy)setTimeout(sync,0);});if(form)form.addEventListener('reset',function(){setTimeout(sync,0);});
sync();if(window.jQuery&&window.jQuery.fn.select2)window.jQuery(picker).select2({width:'100%',minimumResultsForSearch:0,dropdownParent:window.jQuery(source.closest('.modal')||document.body)});if(window.jQuery)window.jQuery(sync);
});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();})();

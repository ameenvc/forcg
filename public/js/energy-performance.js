(()=>{'use strict';const page=document.querySelector('.energy-workspace');if(!page)return;page.querySelectorAll('[data-energy-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!window.confirm(form.dataset.energyConfirm))event.preventDefault();}));page.querySelector('[data-energy-print]')?.addEventListener('click',()=>window.print());const source=page.querySelector('[data-energy-series]'),host=page.querySelector('[data-energy-charts]');if(!source||!host)return;const rows=JSON.parse(source.textContent),groups=new Map();rows.forEach(row=>{if(!groups.has(row.id))groups.set(row.id,[]);groups.get(row.id).push(row);});const ns='http://www.w3.org/2000/svg';function svgEl(name,attributes={},text){const el=document.createElementNS(ns,name);Object.entries(attributes).forEach(([key,value])=>el.setAttribute(key,value));if(text!==undefined)el.textContent=text;return el;}
for(const list of groups.values()){const section=document.createElement('section');section.className='energy-chart';const title=document.createElement('h3');title.textContent=list[0].name+' · '+list[0].energy_unit;section.append(title);const svg=svgEl('svg',{viewBox:'0 0 900 260',role:'img','aria-label':title.textContent+' actual, baseline and target trend. Exact values are in the period results table.'});const values=list.flatMap(row=>[Number(row.energy),Number(row.expected_energy),Number(row.expected_energy)*(1-(row.direction==='lower'?1:-1)*Number(row.target_percent)/100)]),max=Math.max(...values,1)*1.1,x=index=>60+(list.length===1?390:index/(list.length-1)*790),y=value=>210-value/max*180;for(let tick=0;tick<=4;tick++){const value=max*tick/4;svg.append(svgEl('line',{x1:55,x2:865,y1:y(value),y2:y(value),stroke:'currentColor',opacity:'.12'}),svgEl('text',{x:50,y:y(value)+4,'text-anchor':'end'},Intl.NumberFormat(undefined,{notation:'compact',maximumFractionDigits:1}).format(value)));}for(const [key,label]of [['energy','actual'],['expected_energy','expected'],['target','target']]){const points=list.map((row,index)=>{const value=key==='target'?Number(row.expected_energy)*(1-(row.direction==='lower'?1:-1)*Number(row.target_percent)/100):Number(row[key]);return x(index)+','+y(value);});svg.append(svgEl('polyline',{points:points.join(' '),fill:'none','stroke-width':2.5,class:label}));list.forEach((row,index)=>{const value=key==='target'?Number(row.expected_energy)*(1-(row.direction==='lower'?1:-1)*Number(row.target_percent)/100):Number(row[key]);const dot=svgEl('circle',{cx:x(index),cy:y(value),r:3,class:label,fill:'var(--en-panel)','stroke-width':2});dot.append(svgEl('title',{},row.period_start+' · '+label+': '+value.toFixed(3)+' '+row.energy_unit));svg.append(dot);});}const every=Math.max(1,Math.ceil(list.length/7));list.forEach((row,index)=>{if(index%every===0||index===list.length-1)svg.append(svgEl('text',{x:x(index),y:240,'text-anchor':'middle'},row.period_start));});section.append(svg);const legend=document.createElement('div');legend.className='energy-chart-legend';['Actual','Expected baseline','Target'].forEach(label=>{const span=document.createElement('span');span.textContent=label;legend.append(span);});section.append(legend);host.append(section);}
})();

document.querySelectorAll('[data-energy-drafting]').forEach(panel => {
    const form = panel.closest('form');
    const brief = panel.querySelector('[data-energy-brief]');
    const suggest = panel.querySelector('[data-energy-suggest]');
    const result = panel.querySelector('[data-energy-draft-result]');
    const apply = panel.querySelector('[data-energy-apply]');
    const target = form.elements.namedItem(panel.dataset.energyDrafting === 'enpi' ? 'measurement_plan' : 'basis');
    let draft = '';

    suggest.addEventListener('click', async () => {
        apply.hidden = true;
        const description = brief.value.trim();
        if (!description) {
            result.textContent = 'Describe your measurement or available data first.';
            brief.focus();
            return;
        }

        suggest.disabled = true;
        result.textContent = 'Preparing drafting help…';
        try {
            const response = await fetch(panel.dataset.draftUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                body: JSON.stringify({brief: description}),
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            draft = data.draft;
            result.textContent = (['openai', 'local'].includes(data.mode) ? 'AI draft · ' : 'Guided template · ') + draft;
            apply.hidden = Boolean(target.value.trim());
        } catch (error) {
            result.textContent = 'Drafting help could not load. You can still use the examples above.';
        } finally {
            suggest.disabled = false;
        }
    });

    apply.addEventListener('click', () => {
        if (!target.value.trim()) {
            target.value = draft;
            target.focus();
        }
        apply.hidden = true;
    });
});

document.querySelectorAll('.energy-form [data-energy-required-with]').forEach(field => {
    const other = field.form.elements.namedItem(field.dataset.energyRequiredWith);
    const marker = field.closest('.energy-field').querySelector('[data-energy-required-marker]');
    const sync = () => {
        field.required = other.value.trim() !== '';
        marker.hidden = !field.required;
    };
    other.addEventListener('input', sync);
    other.addEventListener('change', sync);
    sync();
});

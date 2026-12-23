(function () {
    'use strict';
    function start() {
        const panel = document.querySelector('[data-legal-discovery]');
        if (!panel) return;
        const button = panel.querySelector('[data-discover]'), status = panel.querySelector('[data-research-status]'), results = panel.querySelector('[data-research-results]');
        const form = document.querySelector('#legal-entry-form');
        const node = (tag, text, parent) => { const el = document.createElement(tag); el.textContent = text; parent.append(el); return el; };
        button.addEventListener('click', async () => {
            const context = {};
            panel.querySelectorAll('[data-research]').forEach(input => { context[input.dataset.research] = input.value.trim(); });
            if (context.country.length < 2 || context.industry.length < 2 || context.activities.length < 5) {
                status.textContent = 'Enter a country, industry and a short description of your activities.';
                panel.querySelector(!context.country ? '#legal-country' : !context.industry ? '#legal-industry' : '#legal-activities').focus();
                return;
            }
            button.disabled = true;
            panel.setAttribute('aria-busy', 'true');
            results.replaceChildren();
            status.textContent = 'Researching official sources…';
            const controller = new AbortController(), timeout = setTimeout(() => controller.abort(), 75000);
            try {
                const response = await fetch(panel.dataset.endpoint, {method:'POST', credentials:'same-origin', signal:controller.signal, headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('[name="_token"]').value}, body:JSON.stringify(context)});
                const data = await response.json();
                if (!response.ok) throw Error(data.message || 'Research could not be completed. Please try again.');
                if (!Array.isArray(data.requirements)) throw Error('Research returned an unreadable response. Please try again.');
                status.textContent = data.summary + (data.requirements.length ? ' Review the source before applying a suggestion.' : ' No source-backed suggestions were returned. Refine the scope or enter the requirement manually.');
                data.requirements.forEach(item => {
                    let source;
                    try { source = new URL(item.source_url); } catch (_) { return; }
                    if (source.protocol !== 'https:' || source.username || source.password) return;
                    const card = document.createElement('article'); results.append(card);
                    node('h3', item.title, card);
                    node('p', [item.authority,item.document,item.version].filter(Boolean).join(' · '), card);
                    node('p', item.requirement, card);
                    node('p', 'Applicability to review: ' + item.applicability, card);
                    const link = node('a', 'Review source: ' + source.hostname, card); link.href = source.href; link.target = '_blank'; link.rel = 'noopener noreferrer';
                    const apply = node('button', 'Apply to form', card); apply.type = 'button'; apply.className = 'btn compliance-secondary';
                    apply.addEventListener('click', () => {
                        const fields = ['regulation','requirement','version'].map(name => form.elements.namedItem(name));
                        if (fields.some(field => field.value.trim()) && !window.confirm('Replace the current title, requirement and version with this suggestion?')) return;
                        const values = [item.title, item.requirement + '\n\nApplicability to review: ' + item.applicability + '\nCountry: ' + context.country + (context.region ? ' / ' + context.region : '') + '\nIndustry: ' + context.industry + '\nAuthority: ' + item.authority + '\nDocument: ' + item.document + '\nSource: ' + source.href + '\nResearched: ' + (data.researched_at || ''), item.version];
                        fields.forEach((field,index) => { field.value = values[index]; field.dispatchEvent(new Event('input',{bubbles:true})); field.dispatchEvent(new Event('change',{bubbles:true})); });
                        status.textContent = 'Suggestion applied to the draft. Select the matching authority and legal document, verify the text and assign responsibilities before saving.';
                        document.querySelector('#legal-details').scrollIntoView({behavior:'smooth',block:'start'});
                        fields[0].focus({preventScroll:true});
                        apply.textContent = 'Applied to draft';
                    });
                });
            } catch (error) {
                status.textContent = error.name === 'AbortError' ? 'Research timed out. Your form has not changed. Please try again.' : (error.message || 'Research is unavailable. Please try again.');
            } finally {
                clearTimeout(timeout); button.disabled = false; panel.removeAttribute('aria-busy');
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start); else start();
})();

/* Shared Audit content layout. Move existing controls; retain names, values and handlers. */
(function () {
    'use strict';
    const fieldGroups = {
        identity: ['Audit context', 'Confirm the record and its department before continuing.'],
        finding: ['Finding details', 'Describe the finding and the evidence that supports it.'],
        action: ['Actions & response', 'Record the cause, correction and actions needed.'],
        assignment: ['People & dates', 'Assign accountability and agree when the work is due.'],
        competence: ['Competence & qualifications', 'Record the experience and qualifications relevant to this auditor.'],
        question: ['Checklist content', 'Define the question, purpose and items to verify.'],
        evidence: ['Evidence & attachments', 'Add supporting records and review the attached evidence.'],
        decision: ['Review & decision', 'Record your conclusion and any changes still required.']
    };
    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }
    function category(group, leaf) {
        const fields = Array.from(group.querySelectorAll('input:not([type=hidden]),select,textarea'));
        const names = fields.map(field => field.name.replace(/\[.*$/, '').toLowerCase());
        const matches = pattern => names.some(name => pattern.test(name));
        if (fields.some(field => field.type === 'file')) return 'evidence';
        if (matches(/^(reason|other_reason|delete_reason|remarks|action_remarks|action_modified|confirm_propose|is_need_verify|suggest_improvements|conformance)$/)) return 'decision';
        if (matches(/^(experience|overall_experience|certifications_licensing|specialization_area)$/)) return 'competence';
        if (matches(/^(point|pointsname|purpose|items_verified|items_verified_new|checklist_name_value|title_value)$/)) return 'question';
        if (matches(/^(rootcause|root_cause|correction|correctiveaction|corrective_action|agreedaction|proposal|action)$/)) return 'action';
        if (matches(/^(responsibility|responsi|resp|reviewers|approver|hod_user|duedate|target_date|due_date|frequency|notification|date|enddate|time|budgeted|contact|auditors)$/)) return 'assignment';
        if (matches(/^(department|division|area|type|category|scope|checklist|checklistname|audit_id)$/)) return 'identity';
        if (matches(/^(title|observation|description|focus)$/) && fields.some(field => !field.readOnly)) return 'finding';
        if (leaf.includes('auditor') && matches(/^auditorsemail$/)) return 'identity';
        return fields.length && fields.every(field => field.readOnly || field.disabled) ? 'identity' : 'finding';
    }
    function organiseForm(form, leaf) {
        if (form.closest('.modal,.audit-page-tools,.dropdown-menu') || form.dataset.auditContentReady) return;
        form.dataset.auditContentReady = 'true';
        form.classList.add('audit-content-form');
        form.closest('.block')?.classList.add('audit-form-container');
        form.querySelectorAll('textarea,select,input:not([type=hidden]):not([type=submit]):not([type=reset]):not([type=button])').forEach(field => {
            if (field.closest('.form-group,table,.modal')) return;
            const group = element('div', 'form-group');
            const previous = field.previousElementSibling;
            const previousCaption = previous?.matches('span.small,span.font-weight-bold') ? previous : null;
            const label = field.labels?.[0] || element('label', '', previousCaption?.textContent.trim() || ({action_remarks:'Review remarks',reason:'Reason for changes',suggest_improvements:'Suggested improvements'})[field.name] || field.name.replace(/[_\[\]]/g,' ').replace(/^./,c=>c.toUpperCase()));
            field.before(group);group.append(label,field);previousCaption?.remove();
        });
        const groups = Array.from(form.querySelectorAll('.form-group')).filter(group =>
            !group.closest('table,.modal') && !group.parentElement.closest('.form-group') &&
            group.querySelector('input:not([type=hidden]),select,textarea') &&
            !group.querySelector('table,form,.modal')
        );
        // Spreadsheet-style checklist editors retain their row/index structure.
        if (groups.length) {
            const sections = new Map();
            groups.forEach(group => {
                const key = category(group, leaf);
                if (!sections.has(key)) {
                    const section = element('section', 'audit-form-section audit-content-section');
                    section.dataset.auditSection = key;
                    const heading = element('div', 'rf-section-heading');
                    heading.append(element('span', 'rf-step-number'), element('div'));
                    heading.lastChild.append(element('h2', '', fieldGroups[key][0]), element('p', '', fieldGroups[key][1]));
                    section.append(heading, element('div', 'audit-fields-grid'));
                    sections.set(key, section);
                }
                group.classList.add('audit-field');
                if (group.querySelector('textarea,input[type=file]')) group.classList.add('audit-field-wide');
                if (key === 'identity') group.classList.add('audit-reference-field');
                sections.get(key).lastChild.append(group);
            });
            const order = ['identity', 'finding', 'competence', 'question', 'action', 'assignment', 'evidence', 'decision'];
            const anchor = form.querySelector(':scope > input[type=hidden]');
            const fragment = document.createDocumentFragment();
            let number = 0;
            order.forEach(key => {
                const section = sections.get(key);
                if (!section) return;
                section.querySelector('.rf-step-number').textContent = String(++number).padStart(2, '0');
                fragment.append(section);
            });
            if (anchor) anchor.after(fragment); else form.prepend(fragment);
            // Remove only wrappers emptied by moving the field nodes.
            form.querySelectorAll('.row,.container-fluid,[class^="col-"],.form-group').forEach(node => {
                if (!node.id && !node.querySelector('[id],input,select,textarea,button,a,img,table,.audit-content-section') && !node.textContent.trim()) node.hidden = true;
            });
        }
        {
            const tables = Array.from(form.querySelectorAll('table')).filter(table => !table.parentElement.closest('table,.modal,.audit-content-section'));
            const existingSections = form.querySelectorAll('.audit-content-section').length;
            tables.forEach((table,index) => {
                const section = element('section','audit-form-section audit-sheet-section');
                const heading = element('div','rf-section-heading'), copy = element('div');
                copy.append(element('h2','',leaf.includes('checklist') ? (table.querySelector('select,textarea:not([readonly])') ? 'Checklist responses' : 'Audit details') : 'Supporting records'),element('p','',index ? 'Record verified evidence, conformance and remarks for each checklist item.' : 'Confirm the checklist, audit and recorded progress.'));
                heading.append(element('span','rf-step-number',String(existingSections+index+1).padStart(2,'0')),copy);section.append(heading);table.before(section);section.append(table);
            });
        }
        const submitters = Array.from(form.querySelectorAll('button[type=reset],input[type=reset],button[type=submit],input[type=submit]')).filter(button => !button.closest('.modal'));
        if (submitters.length && !form.querySelector(':scope > .audit-form-actions')) {
            const footer = element('div', 'risk-form-actions audit-form-actions');
            const cancel = element('a', 'btn audit-secondary', 'Cancel');
            cancel.href = form.closest('.audit-workspace').querySelector('.rf-back')?.href || '/user/audit-management';
            footer.append(cancel);
            submitters.forEach((button, index) => {
                button.classList.add('btn');
                const secondary = button.type === 'reset' || /more|reject|return|change/i.test(button.value || button.textContent) && submitters.length > 1;
                button.classList.add(secondary ? 'audit-secondary' : 'audit-primary');
                footer.append(button);
            });
            form.append(footer);
        }
        form.querySelectorAll('input[type=radio]').forEach(input => {
            if(input.closest('.audit-radio-option'))return;
            const label=input.closest('label')||input.nextElementSibling;
            if(!label?.matches('label'))return;
            if(label.contains(input)){label.classList.add('audit-radio-option');return;}
            const option=element('label','audit-radio-option');input.before(option);option.append(input);while(label.firstChild)option.append(label.firstChild);label.remove();
        });
        form.querySelectorAll('textarea').forEach(field => {
            if (field.rows < 3) field.rows = 3;
        });
    }
    function tableLayout(table) {
        if (table.dataset.auditLayoutReady || Array.from(table.querySelectorAll('table')).some(n=>!n.closest('.modal')) || table.closest('[hidden],.d-none,[style*="display:none"],[style*="display: none"]')) return;
        table.dataset.auditLayoutReady = 'true';
        if (table.classList.contains('move') && !table.querySelector('tbody > tr:nth-child(3)')) {
            const toolbar = element('div', 'audit-inline-tools');
            Array.from(table.rows).forEach(row => Array.from(row.cells).forEach(cell => {
                const item = element('div');while(cell.firstChild)item.append(cell.firstChild);
                if (item.querySelector('a,button,input,select') && !item.querySelector('.breadcrumb')) toolbar.append(item);
            }));
            if(toolbar.children.length)table.replaceWith(toolbar);else table.hidden=true;
            return;
        }
        const fixedHeader = table.querySelector('tr.freezestand');
        if (!table.tHead && fixedHeader) table.createTHead().append(fixedHeader);
        const header = table.tHead?.rows[0];
        const editable = !!table.closest('form.risk-module-form') && !!table.querySelector('input:not([type=hidden]):not([type=checkbox]):not([readonly]),select:not([disabled]),textarea:not([readonly])');
        if (!header && !editable) {
            table.classList.add('audit-summary-table');
            return;
        }
        table.classList.add(editable ? 'audit-sheet-table' : 'audit-register-table');
        table.classList.remove('table-bordered', 'table-striped');
        const columns = header?.cells.length || Math.max(1, ...Array.from(table.rows).map(row => row.cells.length));
        table.style.setProperty('--audit-table-min', (columns <= 4 ? 520 : columns <= 6 ? 760 : Math.min(1800, columns * 132)) + 'px');
        if (!table.closest('.audit-table-scroll')) {
            const parent = table.parentElement;
            if (parent.classList.contains('table-responsive') && parent.children.length === 1) {
                parent.classList.add('audit-table-scroll');
            } else {
                const scroll = element('div', 'audit-table-scroll');
                table.before(scroll); scroll.append(table);
            }
        }
        const scroll = table.closest('.audit-table-scroll');
        scroll.setAttribute('tabindex', '0');
        scroll.setAttribute('role', 'region');
        scroll.setAttribute('aria-label', editable ? 'Audit checklist editor, scroll for more columns' : 'Audit records, scroll for more columns');
        if (header) {
            Array.from(header.cells).forEach((cell, index) => {
                if (/^(actions?|view|edit)$/i.test(cell.textContent.trim())) {
                    cell.classList.add('audit-actions-column');
                    Array.from(table.tBodies).forEach(body => Array.from(body.rows).forEach(row => {
                        const target = row.cells[index];
                        if (!target || target.colSpan > 1) return;
                        target.classList.add('audit-actions-cell');
                        target.querySelectorAll('a,button').forEach(control => {
                            if (control.closest('.dropdown-menu')) return;
                            const text = control.textContent.trim();
                            if (!control.getAttribute('aria-label')) control.setAttribute('aria-label', control.title || text || (/eye/.test(control.innerHTML) ? 'View details' : 'More actions'));
                        });
                    }));
                }
            });
        }
    }
    function start() {
        const workspace = document.querySelector('.audit-workspace');
        if (!workspace) return;
        workspace.classList.add('risk-module-page');
        const legacy = workspace.querySelector('.audit-legacy-content');
        if (legacy) {
            const main = workspace.closest('main');
            // Old unmatched layout tags sometimes left a content block beside the page shell.
            if (main) Array.from(main.children).forEach(node => {
                if (node !== workspace && node.matches('.content,.block,.row,.table-responsive,form,table') && !node.classList.contains('module-task-result')) legacy.append(node);
            });
            legacy.querySelectorAll('.modal form[method=post],.modal form[method=POST]').forEach(form=>{form.classList.add('risk-module-form');form.dataset.draftModule='audit';});
            legacy.querySelectorAll('form.risk-module-form').forEach(form => organiseForm(form, workspace.dataset.auditLegacy || ''));
            legacy.querySelectorAll('table').forEach(tableLayout);
            legacy.querySelectorAll('select').forEach(select => select.dataset.forceLookup = 'true');
            legacy.querySelectorAll('.btn-group > .btn,.audit-actions-cell .btn').forEach(control => control.classList.add('audit-action-control'));
        }
        workspace.querySelectorAll('.audit-page-tools :is(a,button)').forEach(control => {
            if (control.closest('.dropdown-menu') || control.textContent.trim()) return;
            const icon = control.querySelector('i');
            const vector = control.querySelector('[data-audit-icon]')?.dataset.auditIcon;
            const label = control.id === 'del' || control.id === 'delete' ? 'Delete selected' : control.id === 'edit' ? 'Edit selected' : (vector === 'download' || /file-export/.test(icon?.className || '')) ? 'Export' : (vector === 'print' || /print/.test(icon?.className || '')) ? 'Print' : /bell/.test(icon?.className || '') ? 'Notifications' : /addauditors/.test(control.href || '') ? 'Add auditor' : /addaudit/.test(control.href || '') ? 'Schedule audit' : 'More actions';
            control.append(document.createTextNode(' ' + label));
            control.setAttribute('aria-label', label);
        });
        if (legacy) new MutationObserver(records => {
            records.forEach(record => record.addedNodes.forEach(node => {
                if (node.nodeType !== 1) return;
                if (node.matches('table')) tableLayout(node);
                node.querySelectorAll('table').forEach(tableLayout);
                if (node.matches('form.risk-module-form')) organiseForm(node, workspace.dataset.auditLegacy || '');
                node.querySelectorAll('form.risk-module-form').forEach(form => organiseForm(form, workspace.dataset.auditLegacy || ''));
            }));
        }).observe(legacy, {childList:true, subtree:true});
        if (window.jQuery) {
            jQuery(document).on('shown.bs.dropdown.auditMenus', '.audit-workspace .dropdown,.audit-workspace .btn-group', function () {
                if (!this.closest('table,.audit-table-scroll,.audit-detail-toolbar')) return;
                const menu = this.querySelector('.dropdown-menu.show'), trigger = this.querySelector('[data-toggle=dropdown]');
                if (!menu || !trigger || menu.dataset.auditPortal) return;
                const parent = menu.parentElement, next = menu.nextSibling;
                menu.dataset.auditPortal = 'true';menu.classList.add('audit-floating-menu');document.body.append(menu);
                function position() {
                    const rect = trigger.getBoundingClientRect(), width = menu.offsetWidth, height = menu.offsetHeight;
                    menu.style.setProperty('--audit-menu-left', Math.max(8, Math.min(innerWidth-width-8, rect.right-width))+'px');
                    menu.style.setProperty('--audit-menu-top', Math.max(8, rect.bottom+height+8 > innerHeight ? rect.top-height-4 : rect.bottom+4)+'px');
                }
                position();window.addEventListener('resize', position);document.addEventListener('scroll', position, true);
                const escape = event => {const items=Array.from(menu.querySelectorAll('a[href],button:not(:disabled)')).filter(n=>n.getClientRects().length);if(event.key==='Escape'){event.preventDefault();jQuery(trigger).dropdown('toggle');trigger.focus();}else if(['ArrowDown','ArrowUp','Home','End'].includes(event.key)&&items.length){event.preventDefault();const index=items.indexOf(document.activeElement),next=event.key==='Home'?0:event.key==='End'?items.length-1:(index+(event.key==='ArrowDown'?1:-1)+items.length)%items.length;items[next].focus();}else if(event.key==='Tab'){jQuery(trigger).dropdown('toggle');trigger.focus();}};menu.addEventListener('keydown', escape);menu.querySelector('a[href],button:not(:disabled)')?.focus();
                jQuery(this).one('hidden.bs.dropdown', () => {delete menu.dataset.auditPortal;menu.classList.remove('audit-floating-menu');parent.insertBefore(menu,next);window.removeEventListener('resize',position);document.removeEventListener('scroll',position,true);menu.removeEventListener('keydown',escape);});
            });
            jQuery(document).on('init.dt.auditLayout draw.dt.auditLayout', () => {
                legacy?.querySelectorAll('.dataTables_wrapper').forEach(wrapper => {
                    const outer = wrapper.parentElement;
                    if (!outer?.classList.contains('audit-table-scroll')) return;
                    outer.before(wrapper);outer.remove();
                    wrapper.querySelectorAll('table').forEach(table => {
                        if (table.closest('.audit-table-scroll') || table.closest('.modal')) return;
                        const scroll = element('div','audit-table-scroll');scroll.tabIndex=0;scroll.setAttribute('role','region');scroll.setAttribute('aria-label','Audit records, scroll for more columns');table.before(scroll);scroll.append(table);
                    });
                });

                legacy?.querySelectorAll('table').forEach(tableLayout);
                legacy?.querySelectorAll('.dataTables_scrollBody').forEach(scroll => scroll.classList.add('audit-table-scroll'));
            });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

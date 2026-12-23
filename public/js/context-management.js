(function () {
    'use strict';

    const $ = window.jQuery;
    const modal = document.getElementById('context-preview');
    let previewRequest;
    let previewTrigger;
    let menu;
    let menuTrigger;

    function closeMenu(restoreFocus) {
        if (!menu) return;
        menu.remove();
        menu = null;
        menuTrigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) menuTrigger.focus();
        menuTrigger = null;
    }

    function placeMenu() {
        if (!menu) return;
        const anchor = menuTrigger.getBoundingClientRect();
        if (anchor.bottom < 0 || anchor.top > window.innerHeight || anchor.right < 0 || anchor.left > window.innerWidth) {
            closeMenu(false);
            return;
        }
        const left = Math.max(8, Math.min(anchor.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8));
        const top = anchor.bottom + menu.offsetHeight + 8 <= window.innerHeight
            ? anchor.bottom + 4
            : Math.max(8, anchor.top - menu.offsetHeight - 4);
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
    }

    document.addEventListener('click', function (event) {
        const exportMenu = document.querySelector('details.context-export[open]');
        if (exportMenu && !exportMenu.contains(event.target)) exportMenu.open = false;
        const trigger = event.target.closest('[data-context-menu]');
        if (trigger) {
            const wasOpen = menuTrigger === trigger;
            closeMenu(false);
            if (wasOpen) return;
            menuTrigger = trigger;
            menu = document.createElement('div');
            menu.className = 'dropdown-menu context-floating-menu show';
            menu.appendChild(document.getElementById(trigger.dataset.contextMenu).content.cloneNode(true));
            document.body.appendChild(menu);
            trigger.setAttribute('aria-expanded', 'true');
            placeMenu();
            if (!menu) return;
            const first = menu.querySelector('a, button');
            if (first) first.focus();
            return;
        }
        if (menu && !menu.contains(event.target)) closeMenu(false);

        const link = event.target.closest('[data-context-preview]');
        if (!link || !modal || !$ || !$.fn.modal || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (previewRequest) previewRequest.abort();
        previewRequest = new AbortController();
        const currentRequest = previewRequest;
        previewTrigger = link;
        const body = modal.querySelector('.modal-body');
        const title = modal.querySelector('.modal-title');
        title.textContent = 'Record preview';
        body.textContent = 'Loading record…';
        modal.querySelector('[data-context-full]').href = link.href;
        $(modal).modal('show');
        const url = new URL(link.href);
        const sectionId = url.hash.slice(1);
        url.hash = '';
        url.searchParams.set('preview', '1');
        fetch(url, { signal: currentRequest.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok || response.redirected) throw new Error('Preview unavailable');
                return response.text();
            })
            .then(function (html) {
                if (previewRequest !== currentRequest) return;
                body.innerHTML = html;
                const heading = body.querySelector('[data-context-preview-title]');
                if (heading) {
                    title.textContent = heading.textContent;
                    heading.remove();
                }
                if (sectionId) {
                    const section = body.querySelector('#' + CSS.escape(sectionId));
                    if (section) section.focus();
                }
            })
            .catch(function (error) {
                if (error.name !== 'AbortError' && previewRequest === currentRequest) {
                    body.textContent = 'The preview could not be loaded. Open the full record to continue.';
                }
            });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        if (menu) {
            event.preventDefault();
            closeMenu(true);
        }
        const exportMenu = event.target.closest('details.context-export[open]');
        if (exportMenu) {
            event.preventDefault();
            exportMenu.open = false;
            exportMenu.querySelector('summary').focus();
        }
    });
    document.addEventListener('focusin', function (event) {
        if (menu && !menu.contains(event.target) && event.target !== menuTrigger) closeMenu(false);
    });
    window.addEventListener('scroll', placeMenu, true);
    window.addEventListener('resize', placeMenu);

    document.addEventListener('submit', function (event) {
        const message = event.target.dataset.contextConfirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });

    const liveRegister = document.querySelector('[data-context-live-register]');
    if (liveRegister) setupLiveFilters(liveRegister);

    function setupLiveFilters(register) {
        const kind = register.dataset.contextLiveRegister;
        const form = register.querySelector('#context-filters');
        const search = form.elements.namedItem('q');
        const searchClear = form.querySelector('[data-context-clear-search]');
        const limit = form.elements.namedItem('limit');
        const filters = Array.from(register.querySelectorAll('[data-context-column-filter]'));
        const legacyStatus = form.querySelector('input[type="hidden"][name="status"]');
        const filterCount = register.querySelector('[data-context-filter-count]');
        const clear = register.querySelector('[data-context-clear-filters]');
        const error = register.querySelector('[data-context-filter-error]');
        const matchCount = register.querySelector('.context-match-count');
        const updating = register.querySelector('[data-context-updating]');
        const tableRegion = register.querySelector('.risk-table-scroll');
        const refreshSelection = setupBulkSelection(register, tableRegion);
        const selectionFilters = [search, ...filters].map(function (field) { return field.name; });
        if (legacyStatus) selectionFilters.push(legacyStatus.name);
        let selectionScope = selectionScopeFor(new URL(window.location.href));
        const typeTabs = register.querySelector('[data-context-type-filters]');
        const typeFilter = form.elements.namedItem('type');
        const typeButtons = typeTabs ? typeTabs.querySelectorAll('[data-context-type-filter]') : [];
        let timer;
        let request;

        function selectionScopeFor(url) {
            return JSON.stringify(selectionFilters.map(function (name) { return url.searchParams.get(name) || ''; }));
        }

        function syncSearchClear() {
            searchClear.hidden = search.value === '';
        }

        function resetSearch() {
            search.value = '';
            search.focus();
            syncSearchClear();
        }

        function syncColumnFilters() {
            let active = 0;
            filters.forEach(function (field) {
                const selected = field.value !== '';
                if (selected) active++;
                field.classList.toggle('is-filtered', selected);
                const label = field.getAttribute('aria-label');
                const summary = selected ? label + ': ' + field.options[field.selectedIndex].text : label;
                field.title = summary;
            });
            filterCount.textContent = active === 1 ? '1 column filter active' : active + ' column filters active';
            filterCount.hidden = active === 0;
        }

        function setFilterValue(field, value) {
            if (kind === 'parties' && field === typeFilter && ['internal', 'external'].includes(value.toLowerCase())) {
                value = value.toLowerCase();
            }
            field.value = value;
            if (field.selectedIndex === -1) field.value = '';
            window.ModuleColumnFilters?.sync?.(field);
        }

        function filterUrl() {
            const url = new URL(form.action);
            for (const [name, value] of new FormData(form)) {
                if (value.trim()) url.searchParams.set(name, value.trim());
            }
            return url;
        }

        function cancelUpdate() {
            clearTimeout(timer);
            if (request) request.abort();
        }

        async function update(url, pushHistory = true) {
            cancelUpdate();
            syncColumnFilters();
            const currentRequest = new AbortController();
            request = currentRequest;
            tableRegion.setAttribute('aria-busy', 'true');
            if (updating) updating.hidden = false;
            error.hidden = true;
            try {
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    signal: currentRequest.signal,
                    headers: {'X-Context-Register': kind}
                });
                if (currentRequest.signal.aborted) return;
                if (response.redirected) {
                    window.location.assign(url.href);
                    return;
                }
                if (!response.ok) throw new Error('Could not update register');
                const html = await response.text();
                if (currentRequest.signal.aborted) return;
                const next = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-context-live-register]');
                if (!next || next.dataset.contextLiveRegister !== kind) throw new Error('Missing register results');

                closeMenu(false);
                for (const selector of ['.context-table tbody', '.context-pagination']) {
                    register.querySelector(selector).replaceWith(next.querySelector(selector));
                }
                const nextSelectionScope = selectionScopeFor(url);
                refreshSelection(nextSelectionScope !== selectionScope);
                selectionScope = nextSelectionScope;
                matchCount.textContent = next.querySelector('.context-match-count').textContent.trim();
                const exportLinks = register.querySelectorAll('.context-export .register-menu-body a');
                next.querySelectorAll('.context-export .register-menu-body a').forEach(function (link, index) {
                    exportLinks[index].href = link.href;
                });
                const nextClear = next.querySelector('[data-context-clear-filters]');
                clear.href = nextClear.href;
                clear.hidden = nextClear.hidden;
                typeButtons.forEach(function (button) {
                    button.setAttribute('aria-pressed', String(button.dataset.contextTypeFilter === typeFilter.value));
                });
                if (pushHistory && url.href !== window.location.href) history.pushState(null, '', url.href);
            } catch (failure) {
                if (currentRequest.signal.aborted) return;
                error.textContent = 'Results could not be updated. Try again or press Enter in Search.';
                error.hidden = false;
            } finally {
                if (request === currentRequest) {
                    if (updating) updating.hidden = true;
                    tableRegion.removeAttribute('aria-busy');
                }
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            update(filterUrl());
        });
        function queueSearch(event) {
            syncSearchClear();
            cancelUpdate();
            if (event.isComposing) return;
            timer = setTimeout(function () { update(filterUrl()); }, 300);
        }
        search.addEventListener('input', queueSearch);
        search.addEventListener('compositionend', queueSearch);
        searchClear.addEventListener('click', function () {
            resetSearch();
            update(filterUrl());
        });
        search.parentElement.classList.add('context-search-enhanced');
        syncSearchClear();
        limit.addEventListener('change', function () { update(filterUrl()); });
        filters.forEach(function (field) {
            field.addEventListener('change', function () { update(filterUrl()); });
        });
        syncColumnFilters();
        if (typeTabs && typeFilter) {
            typeTabs.hidden = false;
            typeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    setFilterValue(typeFilter, button.dataset.contextTypeFilter);
                    update(filterUrl());
                });
            });
        }
        clear.addEventListener('click', function (event) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            resetSearch();
            filters.forEach(function (field) { setFilterValue(field, ''); });
            if (legacyStatus) legacyStatus.value = '';
            update(filterUrl());
        });
        window.addEventListener('popstate', function () {
            const url = new URL(window.location.href);
            if (url.pathname !== new URL(form.action).pathname) return;
            search.value = url.searchParams.get('q') || '';
            syncSearchClear();
            if (legacyStatus) legacyStatus.value = url.searchParams.get(legacyStatus.name) || '';
            limit.value = url.searchParams.get('limit') || '25';
            if (!limit.value) limit.value = '25';
            filters.forEach(function (field) {
                setFilterValue(field, url.searchParams.get(field.name) || '');
            });
            update(url, false);
        });
    }

    function searchable(root) {
        if (!$ || !$.fn.select2) return;
        $(root).find('.context-select').each(function () {
            const field = $(this);
            field.select2({
                width: '100%',
                placeholder: field.data('placeholder') || 'Choose an option',
                allowClear: !this.required && !this.multiple
            });
            const description = this.getAttribute('aria-describedby');
            if (description) {
                field.next('.select2-container').find('[role="combobox"], .select2-search__field').attr('aria-describedby', description);
            }
        });
    }

    searchable(document);
    const rows = document.querySelector('[data-context-rows]');
    let nextIndex = 0;
    if (rows) {
        rows.querySelectorAll('[name]').forEach(function (field) {
            const index = field.name.match(/^doc\[(\d+)\]/);
            if (index) nextIndex = Math.max(nextIndex, Number(index[1]) + 1);
        });
        document.addEventListener('click', function (event) {
            const add = event.target.closest('[data-context-add-row]');
            const remove = event.target.closest('[data-context-remove-row]');
            if (add && rows.children.length < 100) {
                const template = document.querySelector('[data-context-row-template]');
                rows.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
                const row = rows.lastElementChild;
                searchable(row);
                const first = row.querySelector('input, textarea, select');
                if (first && first.classList.contains('select2-hidden-accessible')) {
                    $(first).select2('open');
                } else if (first) {
                    first.focus();
                }
            }
            if (remove) {
                const row = remove.closest('fieldset');
                if ($ && $.fn.select2) $(row).find('.select2-hidden-accessible').select2('destroy');
                row.remove();
                document.querySelector('[data-context-add-row]').focus();
            }
        });
    }

    document.addEventListener('click', function (event) {
        const example = event.target.closest('[data-context-example]');
        if (example) {
            const field = example.closest('[data-context-field]').querySelector('textarea, input[type="text"]');
            if (field.value.trim() && !window.confirm('Replace the current text with this example?')) return;
            field.value = example.dataset.contextExample;
            field.dispatchEvent(new Event('input', {bubbles: true}));
            field.focus();
            return;
        }
        const suggestion = event.target.closest('[data-context-suggestion]');
        if (!suggestion) return;
        const reason = document.querySelector('textarea[name="reason"]');
        if (!reason) return;
        if (reason.value.trim() && !window.confirm('Replace the current reason with this suggestion?')) return;
        reason.value = suggestion.dataset.contextSuggestion;
        reason.focus();
    });

    function setupBulkSelection(register, tableRegion) {
        const toolbar = register.querySelector('[data-context-bulk]');
        const selectAll = tableRegion.querySelector('[data-context-select-all]');
        const clear = toolbar.querySelector('[data-context-clear-selection]');
        const edit = toolbar.querySelector('[data-context-edit-selected]');
        const deleteForm = toolbar.querySelector('[data-context-delete-selected]');
        const deleteButton = deleteForm?.querySelector('button[type="submit"]');
        const count = toolbar.querySelector('[data-context-selected]');
        const note = toolbar.querySelector('[data-context-selection-note]');
        const limit = toolbar.querySelector('[data-context-selection-limit]');
        const status = register.querySelector('[data-context-selection-status]');
        const selected = new Set();
        let choices = [];

        function sync() {
            let onPage = 0;
            choices.forEach(function (choice) {
                choice.checked = selected.has(choice.value);
                choice.closest('tr').classList.toggle('is-selected', choice.checked);
                if (choice.checked) onPage++;
            });
            toolbar.hidden = selected.size === 0;
            const label = selected.size + ' selected';
            count.textContent = label;
            if (status.textContent !== label) status.textContent = label;
            note.hidden = onPage === selected.size;
            selectAll.disabled = choices.length === 0;
            selectAll.checked = onPage > 0 && onPage === choices.length;
            selectAll.indeterminate = onPage > 0 && onPage < choices.length;
            const unavailable = selected.size === 0 || selected.size > 100;
            if (edit) edit.disabled = unavailable;
            if (deleteButton) deleteButton.disabled = unavailable;
            if (limit) limit.hidden = selected.size <= 100;
        }

        function refresh(reset) {
            if (reset) selected.clear();
            choices = Array.from(tableRegion.querySelectorAll('[data-context-selection]'));
            choices.forEach(function (choice) { choice.disabled = false; });
            sync();
        }

        function setSelected(choice, checked) {
            if (checked) selected.add(choice.value);
            else selected.delete(choice.value);
        }

        tableRegion.addEventListener('change', function (event) {
            if (event.target === selectAll) {
                choices.forEach(function (choice) { setSelected(choice, selectAll.checked); });
            } else if (event.target.matches('[data-context-selection]')) {
                setSelected(event.target, event.target.checked);
            } else {
                return;
            }
            sync();
        });
        clear.addEventListener('click', function () {
            selected.clear();
            (selectAll.disabled ? tableRegion : selectAll).focus();
            sync();
        });
        if (edit) edit.addEventListener('click', function () {
            if (edit.disabled) return;
            const url = new URL(edit.dataset.editUrl);
            url.searchParams.set('val', [...selected].join(','));
            window.location.assign(url.href);
        });
        if (deleteForm) deleteForm.addEventListener('submit', function (event) {
            if (deleteButton.disabled) {
                event.preventDefault();
                return;
            }

            const action = new URL(deleteForm.action);
            action.search = window.location.search;
            deleteForm.action = action.href;
            deleteForm.dataset.contextConfirm = selected.size === 1
                ? 'Delete the selected issue?'
                : 'Delete the ' + selected.size + ' selected issues?';

            const ids = deleteForm.querySelector('[data-context-delete-ids]');
            ids.replaceChildren();
            selected.forEach(function (id) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                ids.append(input);
            });
        });
        refresh(false);
        return refresh;
    }

    document.querySelectorAll('[data-context-bulk][data-selection]').forEach(function (toolbar) {
        const name = toolbar.dataset.selection;
        const choices = Array.from(document.querySelectorAll('[data-context-selection="' + name + '"]'));
        const selectAll = document.querySelector('[data-context-select-all="' + name + '"]');
        const edit = toolbar.querySelector('[data-context-edit-selected]');
        const selected = toolbar.querySelector('[data-context-selected]');
        toolbar.hidden = false;

        function sync() {
            const count = choices.filter(function (choice) { return choice.checked; }).length;
            edit.disabled = count === 0;
            selected.textContent = count + ' selected';
            if (selectAll) {
                selectAll.checked = count > 0 && count === choices.length;
                selectAll.indeterminate = count > 0 && count < choices.length;
            }
        }

        choices.forEach(function (choice) { choice.addEventListener('change', sync); });
        if (selectAll) selectAll.addEventListener('change', function () {
            choices.forEach(function (choice) { choice.checked = selectAll.checked; });
            sync();
        });
        edit.addEventListener('click', function () {
            const ids = choices.filter(function (choice) { return choice.checked; }).map(function (choice) { return choice.value; });
            if (!ids.length) return;
            const url = new URL(toolbar.dataset.editUrl);
            url.searchParams.set('val', ids.join(','));
            window.location.assign(url.href);
        });
        sync();
    });

    const uploadForm = document.querySelector('[data-context-upload]');
    if (uploadForm) uploadForm.addEventListener('submit', function (event) {
        const hasUpload = Array.from(uploadForm.querySelectorAll('input[type="file"]')).some(function (input) { return input.files.length > 0; });
        if (!hasUpload || event.defaultPrevented) return;

        event.preventDefault();
        const status = uploadForm.querySelector('[data-context-upload-status]');
        const progress = status.querySelector('progress');
        const progressLabel = status.querySelector('[data-context-upload-label]');
        const errors = uploadForm.querySelector('[data-context-upload-errors]');
        const submit = uploadForm.querySelector('button[type="submit"]:not([form])');
        const xhr = new XMLHttpRequest();
        const data = new FormData(uploadForm);
        uploadForm.querySelectorAll('[data-context-field-error]').forEach(function (field) { field.textContent = ''; });
        uploadForm.querySelectorAll('[aria-invalid=true]').forEach(function (field) { field.removeAttribute('aria-invalid'); });
        submit.disabled = true;
        status.hidden = false;
        progress.removeAttribute('value');
        progressLabel.textContent = 'Uploading…';
        errors.hidden = true;

        function fail(message, fields) {
            status.hidden = true;
            errors.textContent = message;
            errors.hidden = false;
            errors.focus();
            submit.disabled = false;
            if (!fields) return;
            uploadForm.querySelectorAll('[data-context-field]').forEach(function (field) {
                const key = field.dataset.contextField;
                const match = Object.keys(fields).find(function (name) { return name === key || name.startsWith(key + '.'); });
                if (!match) return;
                field.querySelector('[data-context-field-error]').textContent = fields[match][0];
                field.querySelector('input, textarea, select').setAttribute('aria-invalid', 'true');
            });
        }

        xhr.open('POST', uploadForm.action);
        xhr.responseType = 'json';
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.addEventListener('progress', function (update) {
            if (!update.lengthComputable) return;
            const percent = Math.round(update.loaded * 100 / update.total);
            progress.value = percent;
            progressLabel.textContent = percent === 100 ? 'Saving record…' : percent + '% uploaded';
        });
        xhr.addEventListener('load', function () {
            const response = xhr.response || {};
            if (xhr.status >= 200 && xhr.status < 300 && response.redirect) {
                window.location.assign(response.redirect);
            } else {
                fail(response.errors ? 'Check the highlighted fields and try again.' : (response.message || 'The upload could not be completed. Try again.'), response.errors);
            }
        });
        xhr.addEventListener('error', function () { fail('The connection was interrupted. Try again.'); });
        xhr.send(data);
    });

    if (modal && $) {
        $(modal).on('hidden.bs.modal', function () {
            if (previewRequest) previewRequest.abort();
            if (previewTrigger) previewTrigger.focus();
        });
    }
}());

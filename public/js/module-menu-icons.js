(() => {
    const ellipsis = '.fa-ellipsis-v, .fa-ellipsis-h, .fa-ellipsis, .fa-ellipsis-vertical, .fa-ellipsis-horizontal';
    const actions = [
        [/^(request edit|edit|update|modify|rename)/i, 'edit'],
        [/^(delete|remove)/i, 'trash-alt'],
        [/^archive/i, 'archive'],
        [/^(restore|reopen|undo)/i, 'undo'],
        [/^(reject|disapprove|return|cancel|withdraw)/i, 'times-circle'],
        [/^(approve|accept|complete|close|verify|confirm)/i, 'check-circle'],
        [/^(review|evaluat|assess)/i, 'clipboard-check'],
        [/^(view|show|open|detail|preview)/i, 'eye'],
        [/^(download|export)/i, 'download'],
        [/^(print)/i, 'print'],
        [/^(add|create|new)/i, 'plus'],
        [/^(assign|reassign|change responsib)/i, 'user-plus'],
        [/^(send|submit|request|notify)/i, 'paper-plane'],
        [/^(copy|duplicate|clone)/i, 'copy'],
        [/^(history|activity)/i, 'history'],
        [/^(permission|access)/i, 'key'],
    ];

    function addIcons(menu) {
        if (!menu) return;
        menu.querySelectorAll('.dropdown-item, a[href], button').forEach(item => {
            const label = item.textContent.trim();
            if (!label || item.querySelector('i, svg, img, [class*="icon"], [data-menu-icon]')) return;
            const glyph = actions.find(([pattern]) => pattern.test(label))?.[1] ?? 'arrow-right';
            const icon = document.createElement('i');
            icon.className = 'fas fa-' + glyph;
            icon.setAttribute('aria-hidden', 'true');
            icon.setAttribute('data-menu-icon', '');
            item.prepend(icon);
        });
    }

    function decorateMenu(event) {
        const trigger = event.target.closest?.('[data-toggle="dropdown"], [data-bs-toggle="dropdown"], summary');
        if (!trigger) return;
        const label = trigger.getAttribute('aria-label') ?? '';
        if (!trigger.matches('.register-action-menu') && !trigger.querySelector(ellipsis) && !/^more actions\b/i.test(label)) return;

        const group = trigger.closest('details, .dropdown, .btn-group, .dropup, .dropright, .dropleft') ?? trigger.parentElement;
        addIcons(group.querySelector('.dropdown-menu, .register-menu-body, [role="menu"]'));
    }

    document.addEventListener('click', decorateMenu, true);
    document.addEventListener('keydown', event => {
        if (['Enter', ' ', 'ArrowUp', 'ArrowDown'].includes(event.key)) decorateMenu(event);
    }, true);
})();

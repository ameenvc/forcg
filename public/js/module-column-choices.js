(() => {
    document.querySelectorAll('a[data-column-activate]').forEach(link => {
        const menu = link.closest('.dropdown-menu');
        if (!menu) return;
        menu.classList.add('module-column-choices');

        const choice = document.createElement('input');
        choice.type = 'checkbox';
        choice.addEventListener('change', () => {
            if (choice.checked) window.location.assign(link.href);
        });
        const label = document.createElement('label');
        label.append(choice, link.textContent.trim());
        link.replaceWith(label);
    });

    // Keep Bootstrap column menus open while changing several choices.
    document.querySelectorAll('.dropdown-menu.module-column-choices').forEach(menu => {
        menu.addEventListener('click', event => {
            if (event.target.closest('label')) event.stopPropagation();
        });
    });
})();

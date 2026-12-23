(() => {
    const $ = window.jQuery;
    if (!$?.fn.dropdown) return;

    const rowMenus = $('[data-vendor-register] .register-row-actions .btn-group, .vendor-queue-page .vendor-evaluation-menu');
    rowMenus.on('shown.bs.dropdown', function () {
        const menu = this.querySelector('.dropdown-menu');
        const trigger = this.querySelector('[data-toggle="dropdown"]');
        const rect = trigger.getBoundingClientRect();
        const width = menu.offsetWidth;
        const height = menu.offsetHeight;
        const below = rect.bottom + 5;

        menu.style.left = `${Math.max(8, Math.min(innerWidth - width - 8, rect.right - width))}px`;
        menu.style.top = `${below + height + 8 <= innerHeight ? below : Math.max(8, rect.top - height - 5)}px`;
        this.closest('td').style.zIndex = '12';
    }).on('hidden.bs.dropdown', function () {
        this.querySelector('[data-toggle="dropdown"]').setAttribute('aria-expanded', 'false');
        this.closest('td').style.zIndex = '';
    });

    const closeRowMenus = () => rowMenus.find('[aria-expanded="true"]').dropdown('hide');
    window.addEventListener('scroll', event => {
        if (event.target instanceof Element && event.target.closest('.dropdown-menu')) return;
        closeRowMenus();
    }, true);
    window.addEventListener('resize', closeRowMenus);
})();

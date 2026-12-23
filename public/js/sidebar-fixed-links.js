(() => {
    'use strict';
    function placeFixedLinks() {
        const sidebar = document.getElementById('sidebar');
        const root = sidebar?.querySelector('.content-side > .nav-main');
        if (!root) return;
        // Legacy navigation has nested lists. Fixed admin links belong to the
        // top-level list so they inherit the same indentation as other modules.
        sidebar.querySelectorAll('[data-sidebar-fixed-last]').forEach(item => root.append(item));
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', placeFixedLinks);
    else placeFixedLinks();
})();

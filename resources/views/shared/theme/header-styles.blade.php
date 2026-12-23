<style>
    button.risk-theme-control {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        width: 38px;
        height: 38px;
        padding: 0;
        border: 1px solid #dce3f0;
        border-radius: 9px;
        background: #fff;
        color: #526bb0;
        cursor: pointer;
    }
    button.risk-theme-control:hover { background: #eef2ff; border-color: #a7b7df; }
    button.risk-theme-control:focus-visible { outline: 3px solid #a99ae6; outline-offset: 3px; }
    html[data-risk-theme=dark] button.risk-theme-control { background: #233148; border-color: #3c506e; color: #d5c6ff; }
    html[data-risk-theme=dark] button.risk-theme-control:hover { background: #30405c; }
    .risk-theme-control .cgbod-theme-sun { display: none; }
    html[data-risk-theme=dark] .risk-theme-control .cgbod-theme-moon { display: none; }
    html[data-risk-theme=dark] .risk-theme-control .cgbod-theme-sun { display: block; }
    #page-header .cgbod-header-controls {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        min-width: 0;
    }
    #page-header .cgbod-header-controls > :is(.dropdown,.risk-theme-control) { margin: 0 !important; flex-shrink: 0; }
    #page-header .cgbod-header-controls :is(.risk-theme-control,.governance-notification-toggle,#page-header-user-dropdown) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        min-width: 38px;
        border: 1px solid var(--app-line,#dce3f0);
        border-radius: 9px;
        background: var(--app-surface,#fff);
        color: var(--app-text,#263b5b);
    }
    #page-header .cgbod-header-controls :is(.risk-theme-control,.governance-notification-toggle,#page-header-user-dropdown):hover {
        background: var(--app-raised,#f3f6fc);
    }
    #page-header .cgbod-header-controls #page-header-user-dropdown { gap: 7px; padding: 0 8px; }
    #page-header .cgbod-header-account-name { max-width: 145px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    @media(max-width: 575px) { #page-header .cgbod-header-controls { gap: 5px; } }
</style>
<style>
    .cgbod-page-progress {
        position: fixed;
        inset: 0 0 auto;
        height: 4px;
        z-index: 2000;
        overflow: hidden;
        pointer-events: none;
        background: #cbd7fa;
    }
    .cgbod-page-progress[hidden] { display: none !important; }
    .cgbod-page-progress::after {
        content: "";
        display: block;
        width: 32%;
        height: 100%;
        background: #345de0;
        animation: cgbod-page-progress 1.15s ease-in-out infinite alternate;
    }
    @keyframes cgbod-page-progress {
        from { transform: translateX(-80%); }
        to { transform: translateX(305%); }
    }
    @media (prefers-reduced-motion: reduce) {
        .cgbod-page-progress::after { width: 100%; animation: none; }
    }
    .cgbod-page-load-note {
        position: fixed;
        top: 12px;
        left: 50%;
        z-index: 2000;
        transform: translateX(-50%);
        border: 1px solid var(--app-line, #dce3f0);
        border-radius: 8px;
        background: var(--app-surface, #fff);
        color: var(--app-text, #263b5b);
        padding: 6px 12px;
        font-size: 12px;
        pointer-events: none;
    }
    .cgbod-page-load-note[hidden] { display: none !important; }
    @media print { .cgbod-page-progress, .cgbod-page-load-note { display: none !important; } }
</style>
<script>
    (() => {
        const progress = document.createElement('div');
        progress.className = 'cgbod-page-progress';
        progress.setAttribute('role', 'progressbar');
        progress.setAttribute('aria-label', 'Loading page');
        const note = document.createElement('div');
        note.className = 'cgbod-page-load-note';
        note.textContent = 'Still loading this page…';
        note.setAttribute('role', 'status');
        let timer;
        let noteTimer;
        let expiry;
        let observer;

        function stop() {
            clearTimeout(timer);
            clearTimeout(expiry);
            clearTimeout(noteTimer);
            progress.hidden = true;
            note.hidden = true;
        }

        function start(stillLoading, outgoing = false) {
            stop();
            timer = setTimeout(() => {
                if (!document.body || !stillLoading()) return;
                if (!progress.isConnected) document.body.append(progress);
                progress.hidden = false;
                noteTimer = setTimeout(() => {
                    if (!stillLoading()) return;
                    if (!note.isConnected) document.body.append(note);
                    note.hidden = false;
                }, 2200);
                if (outgoing) expiry = setTimeout(stop, 30000);
            }, 300);
        }

        if (document.readyState === 'loading') {
            const contentReady = () => Boolean(document.getElementById('page-footer')) || document.readyState !== 'loading';
            observer = new MutationObserver(() => {
                if (contentReady()) {
                    observer.disconnect();
                    stop();
                } else if (document.body && !timer) {
                    start(() => !contentReady());
                }
            });
            observer.observe(document.documentElement, {childList: true, subtree: true});
            document.addEventListener('DOMContentLoaded', () => { observer.disconnect(); stop(); }, {once: true});
        }

        window.navigation?.addEventListener('navigate', event => {
            if (event.destination.sameDocument || event.hashChange || event.downloadRequest != null) return;
            if (new URL(event.destination.url).origin !== window.location.origin) return;
            event.signal.addEventListener('abort', stop, {once: true});
            start(() => !event.signal.aborted && !event.defaultPrevented, true);
        });
        window.navigation?.addEventListener('navigateerror', stop);
        window.addEventListener('pageshow', stop);
    })();
</script>

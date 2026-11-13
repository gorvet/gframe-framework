(function () {
    'use strict';
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    const key = 'gframe:sidebar-scroll:' + new URL(site_url, location.href).pathname;
    function restore() {
        try {
            const saved = sessionStorage.getItem(key);
            const position = Number(saved);
            if (saved !== null && Number.isFinite(position) && position >= 0) sidebar.scrollTop = position;
        } catch (_) {}
    }
    function save() {
        try { sessionStorage.setItem(key, String(sidebar.scrollTop)); } catch (_) {}
    }
    restore();
    sidebar.addEventListener('scroll', save, {passive: true});
    window.addEventListener('pagehide', save);
    window.addEventListener('pageshow', restore);
})();

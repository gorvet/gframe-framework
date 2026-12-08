(function ($) {
    'use strict';

    function scopeID() {
        const base = String(window.site_url || window.location.origin + '/');
        return base.replace(/^https?:\/\//i, '').replace(/\/+$/g, '').toLowerCase()
            .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'default';
    }

    const scope = scopeID();
    const channel = 'BroadcastChannel' in window ? new BroadcastChannel('auth_' + scope) : null;
    const closedKey = 'session_closed_' + scope;
    const expiredKey = 'session_expired_' + scope;
    const restoredKey = 'session_restored_' + scope;
    let handling = false;
    let closedAt = 0;
    let restoredAt = 0;

    function redirectTarget(reason) {
        const base = String(window.site_url || '/');
        if (reason === 'logout') return base + 'login';
        const current = window.location.href.startsWith(base) ? window.location.href.slice(base.length) : '';
        return base + 'login/resume?rd=' + encodeURIComponent(current);
    }

    function stop(reason) {
        window.__gfAuthInactive = true;
        window.is_protected = false;
        window.GFHeartbeat?.stop(reason);
    }

    function showClosed(reason, timestamp = Date.now()) {
        if (!window.is_protected || handling || !Number.isFinite(timestamp) || timestamp <= restoredAt) return;
        handling = true;
        closedAt = timestamp;
        stop(reason);
        const title = reason === 'expired'
            ? 'Tu sesión se cerró por inactividad'
            : 'Tu sesión se cerró';

        if (typeof window.swalAlert === 'function') {
            window.swalAlert({icon: 'info', title: title, confirmButtonText: 'Acceder', allowOutsideClick: false})
                .then(() => {
                    if (closedAt) window.location.assign(redirectTarget());
                });
            return;
        }

        window.location.assign(redirectTarget());
    }

    function restore(timestamp) {
        if (!Number.isFinite(timestamp) || timestamp <= restoredAt) return;
        restoredAt = timestamp;
        if (closedAt && timestamp >= closedAt) {
            closedAt = 0;
            window.location.reload();
        }
    }

    function publish(type, key, timestamp) {
        channel?.postMessage({type, timestamp});
        try { localStorage.setItem(key, String(timestamp)); } catch (_) {}
    }

    function csrfData() {
        const explicit = $('#tokens, #media-tokens, #self-account-tokens, #user-admin-tokens').first();
        if (explicit.length) return explicit.serialize();
        return $('input[name="csrfToken"], input[name="csrfTimestamp"]').serialize();
    }

    $(document).on('click', '[data-gf-logout]', function (event) {
        event.preventDefault();
        const proceed = typeof window.swalAlert === 'function'
            ? window.swalAlert({icon: 'warning', title: '¿Deseas cerrar la sesión?', showCancelButton: true, confirmButtonText: 'Cerrar sesión', cancelButtonText: 'Cancelar'})
                .then(result => !!result.isConfirmed)
            : Promise.resolve(false);

        proceed.then(confirmed => {
            if (!confirmed) return;
            $.post(window.site_url + 'ajax/logout', csrfData(), function (response) {
                if (response?.status === 'success') {
                    publish('logout', closedKey, Date.now());
                    handling = true;
                    stop('logout');
                    window.location.assign(redirectTarget('logout'));
                } else {
                    window.alertToast?.({ icon: 'error', title: response?.message || 'No se pudo cerrar la sesión.' });
                }
            }, 'json').fail(() => window.alertToast?.({ icon: 'error', title: 'No se pudo cerrar la sesión.' }));
        });
    });

    channel && (channel.onmessage = event => {
        const {type, timestamp} = event.data ?? {};
        if (type === 'restored') restore(timestamp);
        else if (type === 'logout' || type === 'expired') showClosed(type, timestamp);
    });

    window.addEventListener('storage', event => {
        if (!event.newValue) return;
        const timestamp = Number(event.newValue);
        if (event.key === closedKey) showClosed('logout', timestamp);
        if (event.key === expiredKey) showClosed('expired', timestamp);
        if (event.key === restoredKey) restore(timestamp);
    });

    document.addEventListener('gf:heartbeat:expired', () => {
        const timestamp = Date.now();
        publish('expired', expiredKey, timestamp);
        showClosed('expired', timestamp);
    });
    $(document).on('ajaxSuccess', (event, xhr, settings) => {
        if (settings.url === window.site_url + 'ajax/login' && xhr.responseJSON?.status === 'success') {
            publish('restored', restoredKey, Date.now());
        }
    });
    window.GFHeartbeat?.triggerNow();
})(jQuery);

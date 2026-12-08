(function () {
    'use strict';

    const search = document.querySelector('[data-admin-navigation-search]');
    if (!search) return;

    const form = search.querySelector('form');
    const input = form.querySelector('input');
    const toggle = search.querySelector('[data-admin-search-toggle]');
    const results = form.querySelector('.admin-navigation-results');
    const list = results.querySelector('ul');
    const empty = results.querySelector('[role="status"]');
    const template = form.querySelector('template');
    const normalize = (value) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
    const destinations = new Map();

    document.querySelectorAll('#sidebar-nav a[href]').forEach((link) => {
        const label = link.textContent.trim();
        if (!label) return;
        let url;
        try {
            url = new URL(link.href);
        } catch {
            return;
        }
        if (!/^https?:$/.test(url.protocol) || url.origin !== window.location.origin || destinations.has(url.href)) return;
        destinations.set(url.href, { label, terms: normalize(label + ' ' + url.pathname.replace(/[-_/]/g, ' ')) });
    });

    function render() {
        list.replaceChildren();
        const query = normalize(input.value);
        results.hidden = query === '';
        if (results.hidden) return;

        const terms = query.split(/\s+/);
        for (const [href, destination] of destinations) {
            if (!terms.every((term) => destination.terms.includes(term))) continue;
            const item = template.content.cloneNode(true);
            const link = item.querySelector('a');
            link.href = href;
            link.textContent = destination.label;
            list.append(item);
            if (list.children.length === 8) break;
        }
        empty.hidden = list.children.length > 0;
    }

    function close(restoreFocus = false) {
        const wasExpanded = toggle.getAttribute('aria-expanded') === 'true';
        results.hidden = true;
        form.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) (wasExpanded ? toggle : input).focus();
    }

    toggle.addEventListener('click', () => {
        if (form.classList.contains('is-open')) {
            close(true);
            return;
        }
        form.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        input.focus();
    });
    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        render();
        list.querySelector('a')?.click();
    });
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
            results.hidden = true;
        }
    });
    search.addEventListener('focusout', (event) => {
        if (!search.contains(event.relatedTarget)) close();
    });
    document.addEventListener('click', (event) => {
        if (!search.contains(event.target)) close();
    });
})();

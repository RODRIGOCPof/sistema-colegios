/* Interacciones del panel: tema, búsqueda, toast y accesos rápidos. */
(function () {
    'use strict';

    const root = document.documentElement;
    const savedTheme = localStorage.getItem('sistema-tema');
    if (savedTheme === 'light' || savedTheme === 'dark') {
        root.dataset.theme = savedTheme;
    }

    let toastTimer;
    function showToast(message) {
        const toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 2800);
    }
    window.showToast = showToast;

    document.addEventListener('click', (event) => {
        const themeBtn = event.target.closest('[data-theme-toggle]');
        if (themeBtn) {
            const next = root.dataset.theme === 'light' ? 'dark' : 'light';
            root.dataset.theme = next;
            localStorage.setItem('sistema-tema', next);
            return;
        }

        const passBtn = event.target.closest('[data-toggle-password]');
        if (passBtn) {
            const input = passBtn.closest('.field-wrap')?.querySelector('input');
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
            }
            return;
        }

        const soonBtn = event.target.closest('[data-soon]');
        if (soonBtn) {
            showToast(soonBtn.dataset.soon + ': próximamente');
            return;
        }

        const card = event.target.closest('.module-card');
        if (card) {
            const url = (card.dataset.url || '').trim();
            if (url) {
                window.location.href = url;
            } else {
                showToast('Módulo «' + card.dataset.module + '» en construcción');
            }
        }
    });

    const search = document.getElementById('module-search');
    const cards = Array.from(document.querySelectorAll('.module-card'));
    const empty = document.getElementById('empty-search');

    function filterModules() {
        const term = (search?.value || '').trim().toLowerCase();
        let visible = 0;
        cards.forEach((card) => {
            const haystack = ((card.dataset.module || '') + ' ' + (card.dataset.description || '')).toLowerCase();
            const match = haystack.includes(term);
            card.classList.toggle('is-hidden', !match);
            if (match) visible++;
        });
        if (empty) empty.hidden = visible > 0;
    }

    search?.addEventListener('input', filterModules);

    document.addEventListener('keydown', (event) => {
        if (event.key === '/' && document.activeElement !== search && search) {
            const tag = document.activeElement?.tagName;
            if (tag !== 'INPUT' && tag !== 'TEXTAREA') {
                event.preventDefault();
                search.focus();
            }
        }
        if (event.key === 'Escape' && search && document.activeElement === search) {
            search.value = '';
            filterModules();
            search.blur();
        }
    });
})();

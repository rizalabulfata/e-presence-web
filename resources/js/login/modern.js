/**
 * Modern theme: time-of-day greeting and today's date in the hero.
 * Text comes from data attributes rendered by Blade (translatable).
 */
(() => {
    const root = document.documentElement;
    if (root.dataset.loginTheme !== 'modern') return;

    const greeting = document.querySelector('[data-lp-greeting]');
    const date = document.querySelector('[data-lp-date]');

    if (greeting) {
        let words = {};
        try { words = JSON.parse(greeting.dataset.words || '{}'); } catch (_) { /* keep default text */ }
        const h = new Date().getHours();
        const key = h < 4 ? 'night' : h < 11 ? 'morning' : h < 15 ? 'noon' : h < 18 ? 'afternoon' : 'night';
        if (words[key]) greeting.textContent = words[key];
    }
    if (date) {
        const locale = document.documentElement.lang || 'id-ID';
        try {
            date.textContent = new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());
        } catch (_) { /* leave empty */ }
    }
})();

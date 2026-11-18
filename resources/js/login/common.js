/**
 * Shared login behaviour (all non-classic themes).
 * - Caps Lock hint under the password field.
 * Uses event delegation so it survives Livewire re-renders.
 */
(() => {
    const root = document.documentElement;
    if (!root.dataset.loginTheme || root.dataset.loginTheme === 'classic') return;
    if (root.dataset.lpCaps === 'off') return;

    const SELECTOR = 'input[autocomplete="current-password"], input[type="password"]';
    let hint = null;

    const ensureHint = (input) => {
        const field = input.closest('.fi-fo-field') || input.parentElement;
        if (hint && hint.isConnected && field.contains(hint)) return hint;
        hint?.remove();
        hint = document.createElement('p');
        hint.className = 'lp-capslock';
        hint.setAttribute('role', 'status');
        hint.hidden = true;
        hint.innerHTML =
            '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 2 3 10h4v3h6v-3h4L10 2Zm-3 13h6v2H7v-2Z"/></svg><span></span>';
        hint.querySelector('span').textContent = root.dataset.lpCapsText || 'Caps Lock is on';
        field.appendChild(hint);
        return hint;
    };

    const update = (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.matches(SELECTOR)) return;
        if (typeof event.getModifierState !== 'function') return;
        ensureHint(input).hidden = !event.getModifierState('CapsLock');
    };

    document.addEventListener('keydown', update, true);
    document.addEventListener('keyup', update, true);
    document.addEventListener('focusout', (e) => {
        if (e.target instanceof HTMLInputElement && e.target.matches(SELECTOR) && hint) hint.hidden = true;
    }, true);
})();

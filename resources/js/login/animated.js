/**
 * Animated theme behaviour.
 *  1. Particles (constellation) canvas, only when data-lp-style="particles".
 *  2. Rings speed up while the form is submitting.
 *  3. Card shakes once when a validation error appears.
 * Everything is skipped or degraded for reduced-motion and low-end devices.
 */
(() => {
    const root = document.documentElement;
    if (root.dataset.loginTheme !== 'animated') return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const lowEnd = (navigator.hardwareConcurrency || 4) <= 2;
    if (reduced || lowEnd) root.dataset.lpMotion = 'off';

    /* 2. busy state ---------------------------------------------------------- */
    document.addEventListener('submit', (e) => {
        if (!e.target.closest?.('.fi-simple-main')) return;
        root.classList.add('lp-busy');
        setTimeout(() => root.classList.remove('lp-busy'), 4000);
    });

    /* 3. shake on validation error -------------------------------------------- */
    if (!reduced) {
        const ERROR = '.fi-fo-field-wrp-error-message';
        let armed = true;
        new MutationObserver((records) => {
            if (!armed) return;
            const hit = records.some((r) => [...r.addedNodes].some((n) =>
                n.nodeType === 1 && (n.matches?.(ERROR) || n.querySelector?.(ERROR))));
            if (!hit) return;
            const card = document.querySelector('.fi-simple-main');
            if (!card) return;
            armed = false;
            root.classList.remove('lp-busy');
            card.classList.add('lp-shake');
            card.addEventListener('animationend', () => { card.classList.remove('lp-shake'); armed = true; }, { once: true });
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* 1. particles ------------------------------------------------------------ */
    const canvas = document.querySelector('.lp-canvas');
    if (!canvas || root.dataset.lpStyle !== 'particles' || root.dataset.lpMotion === 'off') return;

    const ctx = canvas.getContext('2d');
    const SPEED = { slow: 0.5, normal: 1, fast: 1.8 }[root.dataset.lpSpeed] || 1;
    const LINK = 130;
    let w = 0, h = 0, dots = [], raf = 0, last = 0;

    const colour = (name, fallback) => getComputedStyle(root).getPropertyValue(name).trim() || fallback;
    let ca = colour('--lp-a', '#14b8a6');
    let cb = colour('--lp-b', '#7c6cf6');

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        w = canvas.clientWidth; h = canvas.clientHeight;
        canvas.width = w * dpr; canvas.height = h * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const count = Math.min(46, Math.floor((w * h) / 24000));
        dots = Array.from({ length: count }, (_, i) => ({
            x: Math.random() * w, y: Math.random() * h,
            vx: (Math.random() - 0.5) * 0.35, vy: (Math.random() - 0.5) * 0.35,
            r: 1.2 + Math.random() * 1.6, c: i % 2 ? ca : cb,
        }));
    };

    const frame = (t) => {
        raf = requestAnimationFrame(frame);
        if (t - last < 33) return;            // ~30 fps is plenty for slow drift
        const k = Math.min((t - last) / 16.7, 3) * SPEED; last = t;
        ctx.clearRect(0, 0, w, h);
        for (const d of dots) {
            d.x += d.vx * k; d.y += d.vy * k;
            if (d.x < -10) d.x = w + 10; else if (d.x > w + 10) d.x = -10;
            if (d.y < -10) d.y = h + 10; else if (d.y > h + 10) d.y = -10;
        }
        ctx.lineWidth = 1;
        for (let i = 0; i < dots.length; i++) {
            for (let j = i + 1; j < dots.length; j++) {
                const dx = dots[i].x - dots[j].x, dy = dots[i].y - dots[j].y;
                const dist = Math.hypot(dx, dy);
                if (dist > LINK) continue;
                ctx.globalAlpha = (1 - dist / LINK) * 0.35;
                ctx.strokeStyle = dots[i].c;
                ctx.beginPath(); ctx.moveTo(dots[i].x, dots[i].y); ctx.lineTo(dots[j].x, dots[j].y); ctx.stroke();
            }
        }
        ctx.globalAlpha = 0.85;
        for (const d of dots) { ctx.fillStyle = d.c; ctx.beginPath(); ctx.arc(d.x, d.y, d.r, 0, 6.2832); ctx.fill(); }
    };

    const start = () => { if (!raf) raf = requestAnimationFrame(frame); };
    const stop = () => { cancelAnimationFrame(raf); raf = 0; };

    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    let timer;
    window.addEventListener('resize', () => { clearTimeout(timer); timer = setTimeout(resize, 150); });

    resize();
    start();
})();

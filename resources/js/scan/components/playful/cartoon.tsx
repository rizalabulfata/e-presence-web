import React, { useEffect, useId } from 'react';
import { useScanI18n } from '../../ScanLocaleContext';

/* -------------------------------------------------------------------------- */
/*  Shared cartoon design system for the kiosk.                               */
/*  Injected ONCE into <head> at import time (no flash of unstyled content,   */
/*  no duplicate <style> tags). Animations are transform/opacity only and are */
/*  disabled under prefers-reduced-motion. No web fonts (kiosk is offline).   */
/* -------------------------------------------------------------------------- */
export const CARTOON_CSS = `
.sc-root,.sc-modal{
  --ink:#1F1633; --cream:#FFF4DC; --sun:#FFD23F; --sky:#4CC9F0; --pink:#FF6B9D; --mint:#3DDC97; --grape:#7C5CFF; --tang:#FF8A3D; --muted:#6B6384;
  font-family: ui-rounded,"SF Pro Rounded","Nunito","Varela Round","Trebuchet MS",system-ui,sans-serif;
  color:var(--ink);
}
.sc-btn{
  border:3px solid var(--ink); border-radius:1rem; box-shadow:0 4px 0 var(--ink);
  font-weight:800; min-height:44px; cursor:pointer; color:var(--ink);
  transition:transform .09s ease, box-shadow .09s ease;
}
.sc-btn:hover:not(:disabled){transform:translateY(-2px); box-shadow:0 6px 0 var(--ink)}
.sc-btn:active:not(:disabled){transform:translateY(4px); box-shadow:0 0 0 var(--ink)}
.sc-btn:disabled{opacity:.5; cursor:not-allowed}
.sc-btn:focus-visible,.sc-field:focus-visible{outline:3px solid var(--grape); outline-offset:3px}
.sc-sticker{border:3px solid var(--ink); border-radius:.9rem; background:#fff; box-shadow:3px 3px 0 var(--ink); font-weight:800; letter-spacing:.02em}
.sc-card{border:3px solid var(--ink); border-radius:1.5rem; box-shadow:6px 6px 0 var(--ink); background:#fff; overflow:hidden; color:var(--ink)}

.sc-label{display:block; font-size:.75rem; font-weight:800; margin-bottom:.4rem}
.sc-field{
  width:100%; border:3px solid var(--ink); border-radius:.9rem; background:#fff; color:var(--ink);
  padding:.6rem .85rem; font-size:.9rem; font-weight:700; transition:box-shadow .12s ease;
}
.sc-field::placeholder{color:#9a93b3; font-weight:600}
.sc-field:focus{outline:none; box-shadow:0 0 0 4px rgba(124,92,255,.45)}
.sc-alert{border:3px solid var(--ink); border-radius:1rem; padding:.6rem .85rem; font-size:.75rem; font-weight:800}

.sc-overlay{position:fixed; inset:0; z-index:50; display:flex; align-items:center; justify-content:center; padding:1rem; background:rgba(31,22,51,.65)}
.sc-overlay-lock{
  background-color:var(--cream);
  background-image:radial-gradient(rgba(31,22,51,.10) 1.5px,transparent 1.5px); background-size:22px 22px;
}
.sc-modal-card{
  background:#fff; border:3px solid var(--ink); border-radius:1.75rem; box-shadow:8px 8px 0 var(--ink);
  animation:sc-modal-in .28s cubic-bezier(.2,1.4,.4,1) both;
}
@keyframes sc-modal-in{from{opacity:0; transform:translateY(18px) scale(.94) rotate(-.8deg)}to{opacity:1; transform:none}}
.sc-shake{animation:sc-shake .35s}
@keyframes sc-shake{20%{transform:translateX(-8px)}40%{transform:translateX(8px)}60%{transform:translateX(-5px)}80%{transform:translateX(5px)}}
.sc-float{animation:sc-float 2.4s ease-in-out infinite}
@keyframes sc-float{50%{transform:translateY(-8px)}}
.sc-pulse{animation:sc-pulse 1.8s ease-in-out infinite}
.sc-pulse:nth-child(2){animation-delay:.25s}
.sc-pulse:nth-child(3){animation-delay:.5s}
@keyframes sc-pulse{0%,100%{opacity:.2}50%{opacity:1}}

@media (prefers-reduced-motion:reduce){
  .sc-modal-card,.sc-shake,.sc-float,.sc-pulse{animation:none!important}
  .sc-btn{transition:none}
}
`;

if (typeof document !== 'undefined' && !document.getElementById('sc-cartoon-css')) {
    const el = document.createElement('style');
    el.id = 'sc-cartoon-css';
    el.textContent = CARTOON_CSS;
    document.head.appendChild(el);
}

/* --------------------------------- Icons ----------------------------------- */
export const ICON = {
    close: 'M6 18L18 6M6 6l12 12',
    search: 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
    lock: 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    card: 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
    chart:
        'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    link:
        'M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4',
    backspace:
        'M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414 6.414a2 2 0 001.414.586H19a2 2 0 002-2V7a2 2 0 00-2-2h-8.172a2 2 0 00-1.414.586L3 12z',
    history: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
};

export function Icon({ d, className = 'w-5 h-5' }: { d: string; className?: string }) {
    return (
        <svg className={className} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d={d} />
        </svg>
    );
}

/* ------------------------------- Modal shell ------------------------------- */
interface ModalShellProps {
    title: React.ReactNode;
    subtitle?: string;
    icon?: React.ReactNode;
    accent?: string;
    onClose?: () => void;
    maxWidth?: string;
    lock?: boolean;
    children: React.ReactNode;
}

/** Shared dialog: solid overlay (no backdrop-blur, which is costly on low-end kiosks), pop-in card, Esc to close. */
export function ModalShell({
    title,
    subtitle,
    icon,
    accent = 'var(--sun)',
    onClose,
    maxWidth = 'max-w-lg',
    lock = false,
    children,
}: ModalShellProps) {
    const titleId = useId();
    const { content } = useScanI18n();

    useEffect(() => {
        if (!onClose) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [onClose]);

    return (
        <div className={`sc-modal sc-overlay ${lock ? 'sc-overlay-lock' : ''}`}>
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                className={`sc-modal-card w-full ${maxWidth} flex flex-col max-h-[90vh]`}
            >
                <div className="flex items-start justify-between gap-3 px-6 pt-6 pb-4">
                    <div className="flex items-center gap-3 min-w-0">
                        {icon && (
                            <div
                                className="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 -rotate-3"
                                style={{ background: accent, border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                            >
                                {icon}
                            </div>
                        )}
                        <div className="min-w-0">
                            <h2 id={titleId} className="text-lg font-black leading-tight">
                                {title}
                            </h2>
                            {subtitle && <p className="text-xs font-bold mt-0.5" style={{ color: 'var(--muted)' }}>{subtitle}</p>}
                        </div>
                    </div>
                    {onClose && (
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label={content.pairingModal.closeAria}
                            className="sc-btn w-10 h-10 shrink-0 flex items-center justify-center bg-white"
                        >
                            <Icon d={ICON.close} className="w-4 h-4" />
                        </button>
                    )}
                </div>
                <div className="px-6 pb-6 overflow-y-auto space-y-4">{children}</div>
            </div>
        </div>
    );
}

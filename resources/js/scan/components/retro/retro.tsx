import React, { useEffect, useId, memo } from 'react';
import { useScanI18n } from '../../ScanLocaleContext';

/* -------------------------------------------------------------------------- */
/*  RETRO / VINTAGE theme: shared design system                               */
/*  Palette: aged paper, brown-black ink, burnt orange, mustard, teal, brick. */
/*  Motifs: double-rule cards, brass nameplates, bakelite push buttons,       */
/*  rubber stamps, split-flap clock, receipt tape, 70s stripes + sunburst.    */
/*                                                                            */
/*  Performance: CSS injected once at import; paper grain is ONE tiny tiled   */
/*  SVG (no images, no web fonts, no backdrop-blur). Animations use only      */
/*  transform / opacity (+ a tiny clip-path), all off under reduced-motion.   */
/*  Every class is prefixed `rt-` so it can live next to PlayfulTheme (`sc-`).*/
/* -------------------------------------------------------------------------- */

const GRAIN_SVG =
    "<svg xmlns='http://www.w3.org/2000/svg' width='180' height='180'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 .23  0 0 0 0 .16  0 0 0 0 .12  0 0 0 .22 0'/></filter><rect width='100%' height='100%' filter='url(#n)'/></svg>";
const GRAIN = `url("data:image/svg+xml,${encodeURIComponent(GRAIN_SVG)}")`;

export const RETRO_CSS = `
.rt-root,.rt-modal{
  --paper:#F4E9D0; --paper2:#FBF3DF; --paper3:#FFFDF6; --ink:#3A2A1F; --ink2:#6A5646;
  --orange:#C9531C; --mustard:#E3A82B; --teal:#2C7A78; --brick:#A6372A; --blue:#346F8C; --green:#3F7D3F; --plum:#6B4C8A;
  --dark:#2B2118; --glow:#FBE7A1; --grain:${GRAIN};
  --serif:Georgia,"Times New Roman",serif;
  --display:"Cooper Black","Rockwell Extra Bold","Rockwell",Georgia,"Times New Roman",serif;
  --mono:"Courier New",Courier,monospace;
  font-family:var(--serif); color:var(--ink);
}
.rt-root{
  background-color:var(--paper);
  background-image:var(--grain), radial-gradient(ellipse 80% 60% at 50% 0%, rgba(255,255,255,.45), transparent 70%), radial-gradient(ellipse at 50% 120%, rgba(166,55,42,.10), transparent 60%);
}
.rt-display{font-family:var(--display); font-weight:900; letter-spacing:.02em}
.rt-mono{font-family:var(--mono)}
.rt-caps{text-transform:uppercase; letter-spacing:.14em; font-weight:800}
.rt-muted{color:var(--ink2)}

/* Paper card: double rule border */
.rt-card{
  position:relative; background-color:var(--paper2); background-image:var(--grain);
  border:3px solid var(--ink); border-radius:12px; overflow:hidden; color:var(--ink);
  box-shadow: inset 0 0 0 4px var(--paper2), inset 0 0 0 5px var(--ink), 5px 5px 0 rgba(58,42,31,.35);
}
.rt-stripes{height:12px; background:linear-gradient(180deg,var(--orange) 0 33.3%,var(--mustard) 33.3% 66.6%,var(--teal) 66.6%)}
.rt-stripes-top{position:absolute; left:0; right:0; top:0; height:9px; border-bottom:2px solid var(--ink)}

/* Bakelite push buttons */
.rt-btn{
  --c:var(--paper3); background-color:var(--c);
  background-image:linear-gradient(180deg,rgba(255,255,255,.30),rgba(255,255,255,0) 55%,rgba(0,0,0,.13));
  border:2px solid var(--ink); border-radius:9px; color:var(--ink);
  font-weight:800; letter-spacing:.06em; text-transform:uppercase; min-height:44px; cursor:pointer;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.6), 0 4px 0 var(--ink), 0 6px 8px rgba(58,42,31,.30);
  transition:transform .08s ease, box-shadow .08s ease;
}
.rt-btn:hover:not(:disabled):not([aria-pressed="true"]){transform:translateY(-1px); box-shadow:inset 0 1px 0 rgba(255,255,255,.6), 0 5px 0 var(--ink), 0 8px 10px rgba(58,42,31,.30)}
.rt-btn:active:not(:disabled){transform:translateY(3px); box-shadow:inset 0 1px 0 rgba(255,255,255,.4), 0 1px 0 var(--ink)}
.rt-btn:disabled{opacity:.5; cursor:not-allowed}
.rt-btn:focus-visible,.rt-field:focus-visible,.rt-input:focus-visible{outline:3px solid var(--mustard); outline-offset:3px}
.rt-b-teal{--c:var(--teal); color:#FFF8E8}
.rt-b-brick{--c:var(--brick); color:#FFF8E8}
.rt-b-blue{--c:var(--blue); color:#FFF8E8}
.rt-b-orange{--c:var(--orange); color:#FFF8E8}
.rt-b-plum{--c:var(--plum); color:#FFF8E8}
.rt-b-green{--c:var(--green); color:#FFF8E8}
.rt-b-mustard{--c:var(--mustard)}
.rt-b-paper{--c:var(--paper3)}
/* Radio-preset style toggle: stays pressed in */
.rt-key[aria-pressed="true"]{background-color:var(--press,var(--mustard)); transform:translateY(3px); box-shadow:inset 0 3px 7px rgba(0,0,0,.38), 0 1px 0 var(--ink)}

/* Brass nameplate + jewel lamp + knob */
.rt-plate{
  background:linear-gradient(180deg,#F3D17A,#DDA92E 55%,#C28E1D); border:2px solid #6E4D0E; border-radius:6px;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.65), 0 2px 0 rgba(58,42,31,.45);
  color:var(--ink); text-shadow:0 1px 0 rgba(255,255,255,.45); font-weight:800; letter-spacing:.1em; text-transform:uppercase;
}
.rt-lamp{--l:#6FCF5A; display:inline-block; width:12px; height:12px; border-radius:50%; flex:none;
  background:radial-gradient(circle at 35% 30%,rgba(255,255,255,.95) 0 10%,var(--l) 40%,rgba(0,0,0,.45) 100%);
  box-shadow:0 0 8px var(--l), 0 0 0 2px var(--ink)}
.rt-lamp-sm{width:9px; height:9px; box-shadow:0 0 5px var(--l), 0 0 0 1.5px var(--ink)}
.rt-knob{
  width:38px; height:38px; border-radius:50%; flex:none; display:flex; align-items:center; justify-content:center; cursor:pointer;
  background:radial-gradient(circle at 35% 30%,#F8DE92,#D9A32B 60%,#B07F18); border:2px solid var(--ink);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.6), 0 3px 0 var(--ink); color:var(--ink);
  transition:transform .08s ease, box-shadow .08s ease;
}
.rt-knob:active{transform:translateY(2px); box-shadow:inset 0 1px 0 rgba(255,255,255,.4), 0 1px 0 var(--ink)}
.rt-knob:focus-visible{outline:3px solid var(--mustard); outline-offset:3px}

/* Forms */
.rt-label{display:block; font-size:.68rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--ink2); margin-bottom:.35rem}
.rt-field,.rt-input{
  width:100%; background:var(--paper3); border:2px solid var(--ink); border-radius:6px; color:var(--ink);
  padding:.6rem .8rem; font-size:.95rem; font-weight:600; box-shadow:inset 2px 2px 0 rgba(58,42,31,.13);
}
.rt-field::placeholder,.rt-input::placeholder{color:#9C8B78; font-style:italic; font-weight:500}
.rt-field:focus,.rt-input:focus{outline:none; box-shadow:inset 2px 2px 0 rgba(58,42,31,.13), 0 0 0 3px rgba(227,168,43,.75)}
.rt-note{border:2px solid var(--ink); border-left-width:9px; border-radius:4px; padding:.6rem .8rem; font-size:.8rem; font-weight:700; background:var(--paper3)}
.rt-chip{display:inline-block; border:1.5px solid currentColor; border-radius:4px; padding:1px 6px; font-size:10px; font-weight:800; letter-spacing:.1em; text-transform:uppercase}
.rt-ledger{background:var(--paper3); border:2px solid var(--ink); border-radius:6px; box-shadow:3px 3px 0 rgba(58,42,31,.28)}
.rt-track{height:14px; border:2px solid var(--ink); border-radius:3px; background:#E8DCC0; overflow:hidden; box-shadow:inset 0 2px 0 rgba(58,42,31,.2)}
.rt-fill{height:100%; width:100%; transform-origin:left; transition:transform .5s ease;
  background-image:repeating-linear-gradient(-45deg,rgba(255,255,255,.30) 0 6px,transparent 6px 12px)}

/* Overlay + modal */
.rt-overlay{position:fixed; inset:0; z-index:50; display:flex; align-items:center; justify-content:center; padding:1rem;
  background:radial-gradient(rgba(0,0,0,.28) 1px,transparent 1.6px) 0 0/6px 6px, rgba(43,29,21,.74)}
.rt-overlay-lock{background:var(--teal) repeating-conic-gradient(from 0deg at 50% 38%,rgba(255,248,232,.11) 0 6deg,transparent 6deg 12deg)}
.rt-modal-card{animation:rt-modal-in .32s cubic-bezier(.2,1.25,.4,1) both}

/* Flip clock */
.rt-flap{position:relative; display:inline-flex; align-items:center; justify-content:center; width:1.55rem; height:2.4rem; perspective:240px;
  background:linear-gradient(180deg,#3B2D22 0 50%,#241A12 50%); border-radius:4px; border:1.5px solid #120C07;
  box-shadow:inset 0 1px 0 rgba(255,255,255,.12), 0 2px 0 rgba(58,42,31,.5)}
.rt-flap::after{content:""; position:absolute; left:0; right:0; top:50%; height:1.5px; background:#0E0905}
.rt-flap > span{display:block; color:var(--glow); font-family:var(--mono); font-weight:900; font-size:1.5rem; transform-origin:50% 0; animation:rt-flip .28s ease-out}
.rt-colon{color:var(--ink); font-family:var(--mono); font-weight:900; font-size:1.5rem; padding:0 1px}

/* Background decor */
.rt-deco{position:fixed; inset:0; overflow:hidden; pointer-events:none; contain:strict; z-index:0}
.rt-sunburst{position:absolute; left:50%; top:-80vmax; width:160vmax; height:160vmax; margin-left:-80vmax; will-change:transform;
  background:repeating-conic-gradient(from 0deg,rgba(201,83,28,.085) 0 7.5deg,transparent 7.5deg 15deg); animation:rt-spin 240s linear infinite}

/* Robot + telegram */
.rt-bob{animation:rt-bob 3s ease-in-out infinite; transform-origin:50% 100%}
.rt-jump{animation:rt-jump .5s cubic-bezier(.3,1.6,.5,1)}
.rt-eye{transform-box:fill-box; transform-origin:center; animation:rt-eyeblink 4.5s infinite}
.rt-lampblink{animation:rt-lampblink 1.6s ease-in-out infinite}
.rt-telegram{position:relative; background-color:var(--paper3); background-image:var(--grain); border:2px solid var(--ink); border-radius:4px;
  box-shadow:3px 3px 0 rgba(58,42,31,.3); font-family:var(--mono); font-weight:700; text-transform:uppercase; letter-spacing:.06em}
.rt-telegram::before{content:""; position:absolute; inset:4px; border:1.5px dashed rgba(58,42,31,.45); border-radius:2px; pointer-events:none}
.rt-type{display:inline-block; animation:rt-type .9s steps(22) both}
.rt-drop{animation:rt-drop .38s cubic-bezier(.2,1.2,.4,1) both}
.rt-stamp{animation:rt-stamp .38s cubic-bezier(.2,1.4,.5,1) both}
.rt-insert{animation:rt-insert 3.2s ease-in-out infinite}
.rt-float{animation:rt-float 2.4s ease-in-out infinite}
.rt-pulse{animation:rt-pulse 1.8s ease-in-out infinite}
.rt-shake{animation:rt-shake .35s}
.rt-burst{position:absolute; left:50%; top:36%; width:0; height:0; pointer-events:none; z-index:5}
.rt-burst i{position:absolute; width:18px; height:18px; margin:-9px 0 0 -9px; background:var(--c);
  clip-path:polygon(50% 0,61% 39%,100% 50%,61% 61%,50% 100%,39% 61%,0 50%,39% 39%); animation:rt-burst .95s cubic-bezier(.1,.7,.3,1) forwards; will-change:transform,opacity}

@keyframes rt-modal-in{from{opacity:0; transform:translateY(-22px) rotate(-1deg)}to{opacity:1; transform:none}}
@keyframes rt-flip{from{transform:rotateX(-90deg); opacity:.3}to{transform:none; opacity:1}}
@keyframes rt-spin{to{transform:rotate(360deg)}}
@keyframes rt-bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
@keyframes rt-jump{0%{transform:translateY(0) scale(1)}35%{transform:translateY(-14px) scale(1.05,.95)}100%{transform:translateY(0) scale(1)}}
@keyframes rt-eyeblink{0%,94%,100%{transform:scaleY(1)}97%{transform:scaleY(.1)}}
@keyframes rt-lampblink{0%,100%{opacity:1}50%{opacity:.35}}
@keyframes rt-type{from{clip-path:inset(0 100% 0 0)}to{clip-path:inset(0 0 0 0)}}
@keyframes rt-drop{from{opacity:0; transform:translateY(-16px) rotate(.8deg)}to{opacity:1; transform:none}}
@keyframes rt-stamp{0%{opacity:0; transform:scale(2.3) rotate(-22deg)}60%{opacity:1; transform:scale(.93) rotate(-6deg)}100%{opacity:.94; transform:scale(1) rotate(-7deg)}}
@keyframes rt-insert{0%,12%{transform:translateY(0)}45%,62%{transform:translateY(40px)}100%{transform:translateY(0)}}
@keyframes rt-float{50%{transform:translateY(-6px)}}
@keyframes rt-pulse{0%,100%{opacity:.25}50%{opacity:1}}
@keyframes rt-shake{20%{transform:translateX(-8px)}40%{transform:translateX(8px)}60%{transform:translateX(-5px)}80%{transform:translateX(5px)}}
@keyframes rt-burst{0%{opacity:1; transform:translate3d(0,0,0) rotate(0) scale(.6)}100%{opacity:0; transform:translate3d(var(--x),var(--y),0) rotate(var(--r)) scale(1.1)}}

@media (prefers-reduced-motion:reduce){
  .rt-sunburst,.rt-bob,.rt-jump,.rt-eye,.rt-lampblink,.rt-type,.rt-drop,.rt-stamp,.rt-insert,.rt-float,.rt-pulse,.rt-shake,.rt-modal-card,.rt-burst i,.rt-flap>span{animation:none!important}
  .rt-btn,.rt-knob,.rt-fill{transition:none}
  .rt-stamp{opacity:.94; transform:rotate(-7deg)}
}
`;

if (typeof document !== 'undefined' && !document.getElementById('rt-retro-css')) {
    const el = document.createElement('style');
    el.id = 'rt-retro-css';
    el.textContent = RETRO_CSS;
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

/** Shared dialog: halftone overlay (no backdrop-blur), striped header, brass close knob, Esc to close. */
export function ModalShell({
    title,
    subtitle,
    icon,
    accent = 'var(--mustard)',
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
        <div className={`rt-modal rt-overlay ${lock ? 'rt-overlay-lock' : ''}`}>
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                className={`rt-card rt-modal-card w-full ${maxWidth} flex flex-col max-h-[90vh]`}
                style={{ boxShadow: 'inset 0 0 0 4px var(--paper2), inset 0 0 0 5px var(--ink), 8px 8px 0 rgba(0,0,0,.4)' }}
            >
                <div className="rt-stripes shrink-0" style={{ borderBottom: '2px solid var(--ink)' }} />
                <div className="flex items-start justify-between gap-3 px-7 pt-5 pb-3">
                    <div className="flex items-center gap-3 min-w-0">
                        {icon && (
                            <div
                                className="w-12 h-12 rounded-full flex items-center justify-center shrink-0"
                                style={{
                                    background: accent,
                                    border: '3px solid var(--ink)',
                                    boxShadow: 'inset 0 0 0 3px var(--paper2), inset 0 0 0 4.5px var(--ink)',
                                }}
                            >
                                {icon}
                            </div>
                        )}
                        <div className="min-w-0">
                            <h2 id={titleId} className="rt-display text-lg md:text-xl uppercase leading-tight tracking-wide">
                                {title}
                            </h2>
                            {subtitle && <p className="text-xs italic mt-0.5 rt-muted">{subtitle}</p>}
                        </div>
                    </div>
                    {onClose && (
                        <button type="button" onClick={onClose} aria-label={content.retro.closeAria} className="rt-knob">
                            <Icon d={ICON.close} className="w-4 h-4" />
                        </button>
                    )}
                </div>
                <div className="mx-7 border-t-2 border-dashed" style={{ borderColor: 'rgba(58,42,31,.35)' }} />
                <div className="px-7 pt-4 pb-7 overflow-y-auto space-y-4">{children}</div>
            </div>
        </div>
    );
}

/* ----------------------------- Mascot "Robo Absen" ------------------------- */
export type Mood = 'idle' | 'happy' | 'worried' | 'sad' | 'sleep';

const HEAD: Record<Mood, string> = { idle: '#E3A82B', happy: '#86C27E', worried: '#EA9A5E', sad: '#D6796C', sleep: '#9DB8B4' };
const LAMP: Record<Mood, string> = { idle: '#FFC53D', happy: '#6FCF5A', worried: '#FF8A3D', sad: '#E2483A', sleep: '#6A5646' };

export const RoboAbsen = memo(function RoboAbsen({ mood, className = 'w-24 h-24 sm:w-28 sm:h-28' }: { mood: Mood; className?: string }) {
    const ink = '#3A2A1F';
    const glow = '#FBE7A1';
    const stroke = { stroke: glow, strokeWidth: 3.5, strokeLinecap: 'round' as const, fill: 'none' };
    return (
        <svg viewBox="0 0 120 124" className={`${className} shrink-0 overflow-visible`} role="img" aria-label="Maskot Robo Absen">
            <g className={mood === 'idle' ? 'rt-bob' : mood === 'sleep' ? '' : 'rt-jump'} key={mood}>
                {/* antenna + status lamp */}
                <path d="M60 28 V16" stroke={ink} strokeWidth="4" strokeLinecap="round" />
                <circle className={mood === 'idle' || mood === 'sleep' ? '' : 'rt-lampblink'} cx="60" cy="11" r="7" fill={LAMP[mood]} stroke={ink} strokeWidth="3" />
                {/* ears */}
                <rect x="13" y="46" width="10" height="20" rx="3" fill="#C9B48A" stroke={ink} strokeWidth="3" />
                <rect x="97" y="46" width="10" height="20" rx="3" fill="#C9B48A" stroke={ink} strokeWidth="3" />
                {/* neck + body */}
                <rect x="50" y="86" width="20" height="8" fill={ink} />
                <rect x="32" y="93" width="56" height="26" rx="8" fill="#C9B48A" stroke={ink} strokeWidth="4" />
                <circle cx="48" cy="106" r="5" fill="#A6372A" stroke={ink} strokeWidth="2.5" />
                <circle cx="72" cy="106" r="5" fill="#2C7A78" stroke={ink} strokeWidth="2.5" />
                {/* head */}
                <rect x="22" y="28" width="76" height="60" rx="14" fill={HEAD[mood]} stroke={ink} strokeWidth="4" />
                <path d="M30 36 q8 -4 20 -4" stroke="#fff" strokeOpacity=".45" strokeWidth="4" strokeLinecap="round" fill="none" />
                {/* screen face */}
                <rect x="30" y="38" width="60" height="42" rx="8" fill="#2B2118" stroke={ink} strokeWidth="3" />
                {mood === 'idle' && (
                    <g>
                        <circle className="rt-eye" cx="47" cy="54" r="6" fill={glow} />
                        <circle className="rt-eye" cx="73" cy="54" r="6" fill={glow} />
                        <path d="M50 68 q10 7 20 0" {...stroke} />
                    </g>
                )}
                {mood === 'happy' && (
                    <g>
                        <path d="M40 58 q7 -10 14 0" {...stroke} />
                        <path d="M66 58 q7 -10 14 0" {...stroke} />
                        <path d="M46 65 q14 14 28 0 z" fill={glow} stroke={glow} strokeWidth="2" strokeLinejoin="round" />
                    </g>
                )}
                {mood === 'worried' && (
                    <g>
                        <circle className="rt-eye" cx="47" cy="56" r="5" fill={glow} />
                        <circle className="rt-eye" cx="73" cy="56" r="5" fill={glow} />
                        <path d="M38 45 l16 4 M82 45 l-16 4" {...stroke} strokeWidth="3" />
                        <path d="M48 70 q4 -4 8 0 t8 0 t8 0" {...stroke} />
                        <path d="M106 30 q7 10 0 16 q-7 -6 0 -16z" fill="#7FB3CC" stroke={ink} strokeWidth="2.5" />
                    </g>
                )}
                {mood === 'sad' && (
                    <g>
                        <circle className="rt-eye" cx="47" cy="56" r="5" fill={glow} />
                        <circle className="rt-eye" cx="73" cy="56" r="5" fill={glow} />
                        <path d="M38 48 l16 -5 M82 48 l-16 -5" {...stroke} strokeWidth="3" />
                        <path d="M50 72 q10 -8 20 0" {...stroke} />
                        <path d="M42 62 q4 7 0 11 q-4 -4 0 -11z" fill="#7FB3CC" />
                    </g>
                )}
                {mood === 'sleep' && (
                    <g>
                        <path d="M40 56 h14 M66 56 h14" {...stroke} />
                        <path d="M54 68 h12" {...stroke} />
                        <g className="rt-float" fontWeight="900" fill={ink} fontFamily="Georgia,serif">
                            <text x="100" y="30" fontSize="16">Z</text>
                            <text x="109" y="16" fontSize="11">z</text>
                        </g>
                    </g>
                )}
            </g>
        </svg>
    );
});

/* -------------------------------- Star burst -------------------------------- */
const BURST = [
    { x: '-130px', y: '-120px', r: '-200deg', c: '#E3A82B' },
    { x: '-70px', y: '-175px', r: '160deg', c: '#C9531C' },
    { x: '0px', y: '-195px', r: '280deg', c: '#2C7A78' },
    { x: '75px', y: '-170px', r: '-150deg', c: '#E3A82B' },
    { x: '135px', y: '-115px', r: '220deg', c: '#A6372A' },
    { x: '-155px', y: '-40px', r: '120deg', c: '#2C7A78' },
    { x: '155px', y: '-35px', r: '-240deg', c: '#C9531C' },
    { x: '-95px', y: '-85px', r: '190deg', c: '#3F7D3F' },
    { x: '100px', y: '-90px', r: '-170deg', c: '#E3A82B' },
];

export const StarBurst = memo(function StarBurst() {
    return (
        <div className="rt-burst" aria-hidden="true">
            {BURST.map((p, i) => (
                <i key={i} style={{ '--x': p.x, '--y': p.y, '--r': p.r, '--c': p.c } as React.CSSProperties} />
            ))}
        </div>
    );
});

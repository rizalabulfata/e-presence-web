import React from 'react';
import type { OutboxRecord, PersonRecord } from '../../types';
import { formatIndonesianTime } from '../../scan-content';

interface RecentItem {
    outbox: OutboxRecord;
    person?: PersonRecord;
}

interface RecentScansProps {
    items: RecentItem[];
    timezone?: string;
}

const AVATAR_COLORS = ['#E3A82B', '#7FB3CC', '#D6796C', '#86C27E', '#C9B6E4', '#EA9A5E'];

function avatarColor(name?: string) {
    if (!name) return '#E8DCC0';
    let sum = 0;
    for (let i = 0; i < name.length; i++) sum += name.charCodeAt(i);
    return AVATAR_COLORS[sum % AVATAR_COLORS.length];
}

function syncTag(status: string): { label: string; color: string } {
    if (status === 'synced') return { label: 'Sinkron', color: '#2F7A3E' };
    if (status === 'failed') return { label: 'Gagal', color: '#A6372A' };
    if (status === 'syncing') return { label: 'Mengunggah', color: '#2B6A8C' };
    return { label: 'Lokal', color: '#B86E0B' };
}

const receiptStyle: React.CSSProperties = {
    position: 'relative',
    background: 'var(--paper3)',
    backgroundImage: 'var(--grain)',
    border: '2px solid var(--ink)',
    borderBottom: 0,
    boxShadow: '4px 4px 0 rgba(58,42,31,.3)',
    marginBottom: 12,
};

/** Torn-paper zigzag edge, drawn with two tiny gradients (no images). */
function Tear() {
    return (
        <div
            aria-hidden="true"
            style={{
                position: 'absolute',
                left: -2,
                right: -2,
                bottom: -10,
                height: 10,
                background:
                    'linear-gradient(135deg,var(--paper3) 5px,transparent 0) 0 0/14px 10px, linear-gradient(225deg,var(--paper3) 5px,transparent 0) 0 0/14px 10px',
            }}
        />
    );
}

export function RecentScans({ items, timezone = 'Asia/Jakarta' }: RecentScansProps) {
    if (items.length === 0) {
        return (
            <div style={receiptStyle} className="p-8 text-center space-y-2">
                <p className="rt-mono text-xs font-bold tracking-widest rt-muted">*** STRUK PRESENSI ***</p>
                <p className="text-sm italic rt-muted">Belum ada riwayat tap presensi sesi ini.</p>
                <Tear />
            </div>
        );
    }

    return (
        <div style={receiptStyle}>
            <div className="px-5 pt-4 pb-3 text-center space-y-2" style={{ borderBottom: '2px dashed rgba(58,42,31,.4)' }}>
                <p className="rt-mono text-[11px] font-bold tracking-[.25em] rt-muted">*** STRUK PRESENSI ***</p>
                <div className="flex items-center justify-between gap-3">
                    <h3 className="rt-display text-base md:text-lg uppercase tracking-wide">Riwayat Tap Terakhir</h3>
                    <span className="rt-plate text-[11px] px-2 py-0.5 rt-mono">{items.length} aktivitas</span>
                </div>
            </div>

            <ul className="max-h-[360px] overflow-y-auto">
                {items.map((item, index) => {
                    const time = formatIndonesianTime(item.outbox.device_timestamp, undefined, false, timezone);
                    const name = item.person?.name;
                    const initials = name
                        ? name
                              .split(' ')
                              .slice(0, 2)
                              .map((n) => n[0])
                              .join('')
                        : '?';
                    const tag = syncTag(item.outbox.sync_status);

                    return (
                        <li
                            key={item.outbox.event_uuid}
                            className="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-[rgba(227,168,43,.16)] transition-colors"
                            style={index > 0 ? { borderTop: '1.5px dashed rgba(58,42,31,.3)' } : undefined}
                        >
                            <div className="flex items-center gap-3 min-w-0">
                                <span className="rt-mono text-[11px] font-bold rt-muted w-5 shrink-0">
                                    {String(index + 1).padStart(2, '0')}
                                </span>
                                <div
                                    className="w-9 h-9 rounded-full flex items-center justify-center rt-display text-xs uppercase shrink-0"
                                    style={{
                                        background: avatarColor(name),
                                        border: '2px solid var(--ink)',
                                        boxShadow: 'inset 0 0 0 2px var(--paper3)',
                                    }}
                                >
                                    {initials}
                                </div>
                                <div className="min-w-0">
                                    <h4 className="text-sm font-bold leading-tight truncate">{name ?? 'Kartu Belum Dikenali'}</h4>
                                    <p className="rt-mono text-[11px] rt-muted truncate">
                                        {item.person?.class_group_name ?? item.person?.type ?? 'RFID Tag'} • {time}
                                    </p>
                                </div>
                            </div>
                            <span className="rt-chip shrink-0 -rotate-3" style={{ color: tag.color }}>
                                {tag.label}
                            </span>
                        </li>
                    );
                })}
            </ul>
            <Tear />
        </div>
    );
}

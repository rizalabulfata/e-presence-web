import React from 'react';
import type { OutboxRecord, PersonRecord } from '../../types';
import { Icon } from './cartoon';
import { formatScanTime, type ScanContent } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';

interface RecentItem {
    outbox: OutboxRecord;
    person?: PersonRecord;
}

interface RecentScansProps {
    items: RecentItem[];
    timezone?: string;
}

const AVATAR_COLORS = ['#FFD23F', '#4CC9F0', '#FF6B9D', '#3DDC97', '#C9BBFF', '#FF8A3D'];

function avatarColor(name?: string) {
    if (!name) return '#E9E3F5';
    let sum = 0;
    for (let i = 0; i < name.length; i++) sum += name.charCodeAt(i);
    return AVATAR_COLORS[sum % AVATAR_COLORS.length];
}

function syncBadge(status: string, labels: ScanContent['recentScans']['syncStatus']): { label: string; bg: string } {
    if (status === 'synced') return { label: labels.synced, bg: 'var(--mint)' };
    if (status === 'failed') return { label: labels.failed, bg: 'var(--pink)' };
    if (status === 'syncing') return { label: labels.syncing, bg: 'var(--sky)' };
    return { label: labels.pending, bg: 'var(--sun)' };
}

export function RecentScans({ items, timezone = 'Asia/Jakarta' }: RecentScansProps) {
    const { locale, content } = useScanI18n();

    if (items.length === 0) {
        return (
            <div className="sc-card p-8 text-center space-y-3">
                <div
                    className="w-14 h-14 mx-auto rounded-2xl flex items-center justify-center rotate-3"
                    style={{ background: 'var(--sun)', border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                >
                    <Icon d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" className="w-7 h-7" />
                </div>
                <p className="text-sm font-bold" style={{ color: 'var(--muted)' }}>
                    {content.recentScans.empty}
                </p>
            </div>
        );
    }

    return (
        <div className="sc-card">
            <div
                className="px-5 py-3.5 flex items-center justify-between gap-3"
                style={{ background: 'var(--sun)', borderBottom: '3px solid var(--ink)' }}
            >
                <h3 className="text-sm md:text-base font-black">{content.recentScans.title}</h3>
                <span className="sc-sticker text-xs font-mono px-2 py-0.5" style={{ boxShadow: '2px 2px 0 var(--ink)' }}>
                    {content.recentScans.activitiesCount(items.length)}
                </span>
            </div>
            <ul className="max-h-[360px] overflow-y-auto">
                {items.map((item, index) => {
                    const time = formatScanTime(item.outbox.device_timestamp, undefined, false, timezone, locale);
                    const name = item.person?.name;
                    const initials = name
                        ? name
                              .split(' ')
                              .slice(0, 2)
                              .map((n) => n[0])
                              .join('')
                        : '?';
                    const badge = syncBadge(item.outbox.sync_status, content.recentScans.syncStatus);

                    return (
                        <li
                            key={item.outbox.event_uuid}
                            className="px-4 py-3 flex items-center justify-between gap-3 hover:bg-[#FFF4DC] transition-colors"
                            style={index > 0 ? { borderTop: '2px dashed rgba(31,22,51,.25)' } : undefined}
                        >
                            <div className="flex items-center gap-3 min-w-0">
                                <div
                                    className="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm uppercase shrink-0"
                                    style={{ background: avatarColor(name), border: '3px solid var(--ink)' }}
                                >
                                    {initials}
                                </div>
                                <div className="min-w-0">
                                    <h4 className="text-sm font-black leading-tight truncate">
                                        {name ?? content.recentScans.unknownCard}
                                    </h4>
                                    <p className="text-xs font-bold truncate" style={{ color: 'var(--muted)' }}>
                                        {item.person?.class_group_name ?? item.person?.type ?? content.recentScans.rfidTag} • {time}
                                    </p>
                                </div>
                            </div>
                            <span
                                className="sc-sticker px-2 py-0.5 text-[10px] uppercase tracking-wider shrink-0"
                                style={{ background: badge.bg, boxShadow: '2px 2px 0 var(--ink)', borderWidth: 2 }}
                            >
                                {badge.label}
                            </span>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

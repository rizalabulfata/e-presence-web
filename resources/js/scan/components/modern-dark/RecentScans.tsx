import React from 'react';
import type { OutboxRecord, PersonRecord } from '../../types';
import { formatScanTime } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';

interface RecentItem {
    outbox: OutboxRecord;
    person?: PersonRecord;
}

interface RecentScansProps {
    items: RecentItem[];
    timezone?: string;
}

export function RecentScans({ items, timezone = 'Asia/Jakarta' }: RecentScansProps) {
    const { locale, content } = useScanI18n();

    if (items.length === 0) {
        return (
            <div className="p-6 rounded-2xl bg-slate-900/60 border border-slate-800 text-center text-slate-500">
                <p className="text-sm">{content.recentScans.empty}</p>
            </div>
        );
    }

    return (
        <div className="rounded-2xl bg-slate-900/60 border border-slate-800 overflow-hidden">
            <div className="px-5 py-3.5 border-b border-slate-800/80 flex items-center justify-between">
                <h3 className="text-sm font-bold text-slate-200">{content.recentScans.title}</h3>
                <span className="text-xs font-mono text-slate-400 bg-slate-800 px-2 py-0.5 rounded">
                    {content.recentScans.activitiesCount(items.length)}
                </span>
            </div>
            <div className="divide-y divide-slate-800/50 max-h-[360px] overflow-y-auto">
                {items.map((item) => {
                    const time = formatScanTime(item.outbox.device_timestamp, undefined, false, timezone, locale);
                    const isSynced = item.outbox.sync_status === 'synced';
                    const syncLabel =
                        item.outbox.sync_status === 'synced'
                            ? content.recentScans.syncStatus.synced
                            : item.outbox.sync_status === 'failed'
                            ? content.recentScans.syncStatus.failed
                            : item.outbox.sync_status === 'syncing'
                            ? content.recentScans.syncStatus.syncing
                            : content.recentScans.syncStatus.pending;

                    return (
                        <div key={item.outbox.event_uuid} className="px-5 py-3 flex items-center justify-between hover:bg-slate-800/30 transition">
                            <div className="flex items-center gap-3">
                                <div className="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center font-bold text-xs text-slate-300 uppercase shrink-0">
                                    {item.person?.name ? item.person.name.substring(0, 2) : '?'}
                                </div>
                                <div>
                                    <h4 className="text-sm font-semibold text-white leading-tight">
                                        {item.person?.name ?? content.recentScans.unknownCard}
                                    </h4>
                                    <p className="text-xs text-slate-400">
                                        {item.person?.class_group_name ?? item.person?.type ?? content.recentScans.rfidTag} • {time}
                                    </p>
                                </div>
                            </div>
                            <div className="flex items-center gap-2">
                                <span
                                    className={`px-2 py-0.5 text-[10px] font-bold rounded uppercase tracking-wider ${
                                        isSynced
                                            ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20'
                                            : item.outbox.sync_status === 'failed'
                                            ? 'bg-red-500/10 text-red-400 border border-red-500/20'
                                            : 'bg-amber-500/10 text-amber-300 border border-amber-500/20'
                                    }`}
                                >
                                    {syncLabel}
                                </span>
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

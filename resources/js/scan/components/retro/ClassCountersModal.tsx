import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { useScanI18n } from '../../ScanLocaleContext';
import type { ClassAttendanceCount } from '../../types';
import { ModalShell, Icon, ICON } from './retro';

interface ClassCountersModalProps {
    isOpen: boolean;
    onClose: () => void;
}

export function ClassCountersModal({ isOpen, onClose }: ClassCountersModalProps) {
    const { content } = useScanI18n();
    const [classCounts, setClassCounts] = useState<ClassAttendanceCount[]>([]);
    const [totalPresent, setTotalPresent] = useState(0);
    const [totalAllStudents, setTotalAllStudents] = useState(0);

    useEffect(() => {
        if (!isOpen) return;
        let cancelled = false;

        const loadCounters = async () => {
            const allPersons = await db.persons.filter((p) => p.type === 'student').toArray();
            const allTodayAttendance = await db.attendance_today.toArray();
            // Map lookup keeps this O(n); a per-student .find() would be O(n²).
            const attendanceById = new Map(allTodayAttendance.map((a) => [a.person_id, a]));

            // Group by class group
            const groups: { [key: string]: { total: number; arrived: number; late: number; id: number | null } } = {};

            for (const p of allPersons) {
                const className = p.class_group_name || content.countersModal.noClass;
                if (!groups[className]) {
                    groups[className] = { total: 0, arrived: 0, late: 0, id: p.class_group_id };
                }
                groups[className].total += 1;

                const att = attendanceById.get(p.id);
                if (att) {
                    groups[className].arrived += 1;
                    if (att.status === 'late') {
                        groups[className].late += 1;
                    }
                }
            }

            const list: ClassAttendanceCount[] = Object.entries(groups).map(([className, data]) => ({
                classGroupId: data.id,
                className,
                totalStudents: data.total,
                arrivedCount: data.arrived,
                lateCount: data.late,
            }));

            // Sort alphabetically by class name
            list.sort((a, b) => a.className.localeCompare(b.className));

            if (cancelled) return;
            setClassCounts(list);
            setTotalPresent(allTodayAttendance.length);
            setTotalAllStudents(allPersons.length);
        };

        loadCounters();
        return () => {
            cancelled = true;
        };
    }, [isOpen, content.countersModal.noClass]);

    if (!isOpen) return null;

    const overallPercent = totalAllStudents > 0 ? Math.round((totalPresent / totalAllStudents) * 100) : 0;

    return (
        <ModalShell
            title={content.countersModal.title}
            subtitle={content.countersModal.subtitle}
            icon={<Icon d={ICON.chart} />}
            accent="#7FB3CC"
            onClose={onClose}
        >
            {/* Overall gauge panel */}
            <div
                className="p-4 space-y-3"
                style={{
                    background: 'var(--teal)',
                    color: '#FFF8E8',
                    border: '2px solid var(--ink)',
                    borderRadius: 8,
                    boxShadow: 'inset 0 0 0 3px #2C7A78, inset 0 0 0 4.5px rgba(255,248,232,.55), 4px 4px 0 rgba(58,42,31,.35)',
                }}
            >
                <div className="flex items-end justify-between gap-3">
                    <div>
                        <p className="rt-caps text-[10px] opacity-90">{content.countersModal.totalLabel}</p>
                        <p className="rt-mono text-xs font-bold mt-0.5">
                            {content.countersModal.studentsCount(totalPresent, totalAllStudents, overallPercent)}
                        </p>
                    </div>
                    <span className="rt-display text-4xl leading-none" style={{ textShadow: '2px 2px 0 rgba(0,0,0,.3)' }}>
                        {overallPercent}%
                    </span>
                </div>
                <div className="rt-track" style={{ background: '#1E5654' }} role="progressbar" aria-valuenow={overallPercent} aria-valuemin={0} aria-valuemax={100}>
                    {/* scaleX instead of width: animates on the GPU without layout */}
                    <div className="rt-fill" style={{ backgroundColor: 'var(--mustard)', transform: `scaleX(${overallPercent / 100})` }} />
                </div>
            </div>

            {/* Class Breakdown List */}
            <ul className="space-y-3 max-h-[40vh] overflow-y-auto pr-1 pb-1">
                {classCounts.map((cls) => {
                    const pct = cls.totalStudents > 0 ? Math.round((cls.arrivedCount / cls.totalStudents) * 100) : 0;
                    const isComplete = cls.arrivedCount >= cls.totalStudents && cls.totalStudents > 0;

                    return (
                        <li key={cls.className} className="rt-ledger p-3.5 space-y-2">
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-2 min-w-0">
                                    <span className="text-sm font-bold truncate">{cls.className}</span>
                                    {isComplete && (
                                        <span className="rt-chip -rotate-3 shrink-0" style={{ color: '#2F7A3E' }}>
                                            {content.countersModal.completeBadge}
                                        </span>
                                    )}
                                </div>
                                <span className="rt-mono text-xs font-bold shrink-0">
                                    {cls.arrivedCount}
                                    <span className="rt-muted"> / {cls.totalStudents}</span>
                                    <span className="ml-1.5" style={{ color: 'var(--orange)' }}>({pct}%)</span>
                                </span>
                            </div>

                            <div className="rt-track">
                                <div
                                    className="rt-fill"
                                    style={{
                                        backgroundColor: isComplete ? 'var(--green)' : 'var(--orange)',
                                        transform: `scaleX(${pct / 100})`,
                                    }}
                                />
                            </div>

                            {cls.lateCount > 0 && (
                                <span className="rt-chip" style={{ color: '#B86E0B' }}>
                                    {content.countersModal.lateIncluded(cls.lateCount)}
                                </span>
                            )}
                        </li>
                    );
                })}

                {classCounts.length === 0 && (
                    <li className="text-center py-8 text-sm italic rt-muted">
                        {content.countersModal.empty}
                    </li>
                )}
            </ul>
        </ModalShell>
    );
}

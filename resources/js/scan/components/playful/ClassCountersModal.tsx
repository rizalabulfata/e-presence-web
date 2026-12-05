import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { useScanI18n } from '../../ScanLocaleContext';
import type { ClassAttendanceCount } from '../../types';
import { ModalShell, Icon, ICON } from './cartoon';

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
            // Map lookup keeps this O(n); the old per-student .find() was O(n²).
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
            accent="var(--sky)"
            onClose={onClose}
        >
            {/* Overall School Progress Card */}
            <div
                className="p-4 rounded-2xl space-y-2.5 text-white"
                style={{ background: 'var(--grape)', border: '3px solid var(--ink)', boxShadow: '4px 4px 0 var(--ink)' }}
            >
                <div className="flex items-center justify-between gap-3 text-xs font-extrabold">
                    <span>{content.countersModal.totalLabel}</span>
                    <span>{content.countersModal.studentsCount(totalPresent, totalAllStudents, overallPercent)}</span>
                </div>
                <div
                    className="w-full h-4 rounded-full overflow-hidden bg-white"
                    style={{ border: '3px solid var(--ink)' }}
                    role="progressbar"
                    aria-valuenow={overallPercent}
                    aria-valuemin={0}
                    aria-valuemax={100}
                >
                    {/* scaleX instead of width: animates on the GPU without layout */}
                    <div
                        className="h-full w-full origin-left rounded-full transition-transform duration-500"
                        style={{ background: 'var(--sun)', transform: `scaleX(${overallPercent / 100})` }}
                    />
                </div>
            </div>

            {/* Class Breakdown List */}
            <ul className="space-y-3 max-h-[42vh] overflow-y-auto pr-1 pb-1">
                {classCounts.map((cls) => {
                    const pct = cls.totalStudents > 0 ? Math.round((cls.arrivedCount / cls.totalStudents) * 100) : 0;
                    const isComplete = cls.arrivedCount >= cls.totalStudents && cls.totalStudents > 0;

                    return (
                        <li
                            key={cls.className}
                            className="p-3.5 rounded-2xl space-y-2 bg-white"
                            style={{ border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                        >
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-2 min-w-0">
                                    <span className="text-sm font-black truncate">{cls.className}</span>
                                    {isComplete && (
                                        <span
                                            className="text-[10px] font-extrabold px-2 py-0.5 rounded-full shrink-0"
                                            style={{ background: 'var(--mint)', border: '2px solid var(--ink)' }}
                                        >
                                            {content.countersModal.completeBadge}
                                        </span>
                                    )}
                                </div>
                                <span className="text-xs font-black shrink-0">
                                    {cls.arrivedCount}{' '}
                                    <span style={{ color: 'var(--muted)' }} className="font-bold">/ {cls.totalStudents}</span>
                                    <span className="ml-1" style={{ color: 'var(--grape)' }}>({pct}%)</span>
                                </span>
                            </div>

                            <div
                                className="w-full h-3.5 rounded-full overflow-hidden"
                                style={{ background: 'var(--cream)', border: '3px solid var(--ink)' }}
                            >
                                <div
                                    className="h-full w-full origin-left rounded-full transition-transform duration-500"
                                    style={{
                                        background: isComplete ? 'var(--mint)' : 'var(--grape)',
                                        transform: `scaleX(${pct / 100})`,
                                    }}
                                />
                            </div>

                            {cls.lateCount > 0 && (
                                <div
                                    className="inline-block text-[10px] font-extrabold px-2 py-0.5 rounded-full"
                                    style={{ background: 'var(--sun)', border: '2px solid var(--ink)' }}
                                >
                                    {content.countersModal.lateIncluded(cls.lateCount)}
                                </div>
                            )}
                        </li>
                    );
                })}

                {classCounts.length === 0 && (
                    <li className="text-center py-8 text-sm font-bold" style={{ color: 'var(--muted)' }}>
                        {content.countersModal.empty}
                    </li>
                )}
            </ul>
        </ModalShell>
    );
}

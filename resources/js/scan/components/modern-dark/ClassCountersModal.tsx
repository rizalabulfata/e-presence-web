import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { useScanI18n } from '../../ScanLocaleContext';
import type { ClassAttendanceCount } from '../../types';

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

        const loadCounters = async () => {
            const allPersons = await db.persons.filter((p) => p.type === 'student').toArray();
            const allTodayAttendance = await db.attendance_today.toArray();
            const attendanceMap = new Set(allTodayAttendance.map((a) => a.person_id));

            // Group by class group
            const groups: { [key: string]: { total: number; arrived: number; late: number; id: number | null } } = {};

            for (const p of allPersons) {
                const className = p.class_group_name || content.countersModal.noClass;
                if (!groups[className]) {
                    groups[className] = { total: 0, arrived: 0, late: 0, id: p.class_group_id };
                }
                groups[className].total += 1;

                if (attendanceMap.has(p.id)) {
                    groups[className].arrived += 1;
                    const att = allTodayAttendance.find((a) => a.person_id === p.id);
                    if (att?.status === 'late') {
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

            setClassCounts(list);
            setTotalPresent(allTodayAttendance.length);
            setTotalAllStudents(allPersons.length);
        };

        loadCounters();
    }, [isOpen, content.countersModal.noClass]);

    if (!isOpen) return null;

    const overallPercent = totalAllStudents > 0 ? Math.round((totalPresent / totalAllStudents) * 100) : 0;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div className="bg-white w-full max-w-lg rounded-3xl p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[85vh] space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">{content.countersModal.title}</h2>
                        <p className="text-xs text-slate-500">{content.countersModal.subtitle}</p>
                    </div>
                    <button
                        onClick={onClose}
                        aria-label={content.pairingModal.closeAria}
                        className="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {/* Overall School Progress Card */}
                <div className="bg-gradient-to-r from-indigo-500 to-indigo-600 p-4 rounded-2xl text-white space-y-2 shadow-sm">
                    <div className="flex items-center justify-between text-xs font-semibold">
                        <span>{content.countersModal.totalLabel}</span>
                        <span>{content.countersModal.studentsCount(totalPresent, totalAllStudents, overallPercent)}</span>
                    </div>
                    <div className="w-full h-2.5 bg-indigo-700/50 rounded-full overflow-hidden">
                        <div
                            className="h-full bg-white rounded-full transition-all duration-500"
                            style={{ width: `${overallPercent}%` }}
                        />
                    </div>
                </div>

                {/* Class Breakdown List */}
                <div className="flex-1 overflow-y-auto space-y-2.5 pr-1">
                    {classCounts.map((cls) => {
                        const pct = cls.totalStudents > 0 ? Math.round((cls.arrivedCount / cls.totalStudents) * 100) : 0;
                        const isComplete = cls.arrivedCount >= cls.totalStudents && cls.totalStudents > 0;

                        return (
                            <div
                                key={cls.className}
                                className="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-2"
                            >
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center space-x-2">
                                        <span className="text-sm font-bold text-slate-800">{cls.className}</span>
                                        {isComplete && (
                                            <span className="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">
                                                {content.countersModal.completeBadge}
                                            </span>
                                        )}
                                    </div>
                                    <span className="text-xs font-bold text-slate-700">
                                        {cls.arrivedCount} <span className="text-slate-400 font-normal">/ {cls.totalStudents}</span>
                                        <span className="ml-1 text-[11px] text-indigo-600 font-extrabold">({pct}%)</span>
                                    </span>
                                </div>

                                <div className="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                    <div
                                        className={`h-full rounded-full transition-all duration-500 ${isComplete ? 'bg-emerald-500' : 'bg-indigo-600'}`}
                                        style={{ width: `${pct}%` }}
                                    />
                                </div>

                                {cls.lateCount > 0 && (
                                    <div className="text-[10px] text-amber-600 font-medium">
                                        {content.countersModal.lateIncluded(cls.lateCount)}
                                    </div>
                                )}
                            </div>
                        );
                    })}

                    {classCounts.length === 0 && (
                        <div className="text-center py-8 text-xs text-slate-400">
                            {content.countersModal.empty}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
